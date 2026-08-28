# H — Security Model

Deliverable **H** from master plan §16. Defines who can authenticate, what they can do, and how the
systems authenticate to each other. States what exists in code today versus what is designed for later
phases — no aspirational claims.

Companion to [D-integration-contracts.md](D-integration-contracts.md) §4 (auth on the wire) and
[C-domain-ownership.md](C-domain-ownership.md) §7a (personal vs business).

Last updated: 2026-08-16 (PMD entity grants §6, privileged assumption/threshold changes §6b; TAX profile
grants §6, tax-rule activation §6a)

---

## 1. Principles

1. **Least privilege by default.** Every route requires authentication unless it is explicitly public
   (only `POST /auth/login` is public today). Admin is a role, not the default.
2. **Localhost-first.** Only the PIP SPA and its API are public. PMD/TAX/DS/Hermes talk to PIP over
   the Contabo loopback interface — never over the public internet (D §3).
3. **Personal and business are separated structurally**, not by a query-time filter (C §7a).
4. **No secrets in the repo.** `.env` and `docs/memory/LOCAL_MEMORY.md` are gitignored; deploy scripts
   preserve the live `.env` rather than ship a new one.

---

## 2. Human authentication (current)

PIP uses **Sanctum stateful (cookie-session) auth**, not bearer tokens, for the browser SPA:

- `bootstrap/app.php` registers `$middleware->statefulApi()`, so Sanctum treats the SPA origin as
  stateful and the frontend calls `/sanctum/csrf-cookie` first (`api/client.ts` `initCsrf`).
- `POST /auth/login` → `Auth::attempt([...credentials, 'is_active' => true])`. The `is_active` filter is
  part of the credential check, so a deactivated user **cannot authenticate** at all.
- On success the session is regenerated (`session()->regenerate()`); on logout it is invalidated and the
  CSRF token regenerated.
- CSRF is enforced on stateful (cookie-authenticated) requests; a `419` response is surfaced by the
  frontend client, which resets its CSRF state and re-fetches the cookie.
- PIP and TAX issue **distinct XSRF cookie names** (`pip-xsrf-token`, `tax-xsrf-token`). Session cookies
  are already unique via `APP_NAME`. They still share `SESSION_DOMAIN=localhost` so each SPA can reach
  its API on another port; browsers ignore ports when storing cookies, so a shared `XSRF-TOKEN` would
  let logging into one portal invalidate the other.

Everything else sits behind `Route::middleware('auth:sanctum')`. A missing/invalid session yields the
standard `401 unauthenticated` envelope.

## 3. Authorization (current)

Three levels exist in code:

| Level | Mechanism | Applies to |
|-------|-----------|------------|
| Anonymous | no middleware | `POST /auth/login` only |
| Authenticated user | `auth:sanctum` | all intelligence reads and writes: properties, deals, calculations, knowledge, ingest, search, documents, evidence, observations, timeline |
| Administrator | `admin` alias → `EnsureUserIsAdmin` | `GET/POST /admin/users`, `PATCH /admin/users/{user}`, `POST /admin/users/{user}/reset-password` |

`EnsureUserIsAdmin` checks `$request->user()?->is_admin` and returns `403 forbidden` otherwise. The
admin surface manages users (`name`, `email`, `password`, `is_admin`, `is_active`); an admin can
deactivate a user (blocking future login) and reset another user's password, but passwords are hashed
(`User::$casts['password' => 'hashed']`) and never returned (`User::$hidden`).

**Shared reads.** PIP intelligence (properties, knowledge facts, evidence, deals) is shared across all
authenticated users. `user_id` on these rows is retained as *provenance* ("who recorded this"), not as a
tenancy filter. This is deliberate: market intelligence is a shared pool, and the personal/business
split does **not** belong in PIP (C §7a).

## 4. Machine-to-machine authentication (implemented 2026-08-15)

`User` already `use HasApiTokens` (Sanctum), but until Phase 3.2 no token-issuing command existed and no
other system was a client. The design, from D §4.2, is now implemented:

- Each consumer system (Hermes, PMD, DS — `tax` is issued by PMD later) gets a **service token** — a
  Sanctum personal access token — issued to a dedicated service user (`*@service.local`, `is_active=false`
  so it is token-only and cannot log in over a password session).
- Tokens carry **ability scopes** (`pip:read`, `pip:ingest`, `pip:write`, `registry:resolve`). A token can
  read and ingest but never administer users or mint facts as `verified`; `admin` is never granted to a
  service user.
- Tokens are issued **manually** via `php artisan service:token {consumer}`; there is no public token
  endpoint, the plain text is printed once, and service tokens are never embedded in frontend code or git.
- `App\Http\Middleware\EnsureTokenAbility` (aliased `abilities`) scopes machine requests only — the
  presence of a bearer token is the machine signal, so session humans keep full PIP access (C §7a) while
  service tokens are held to their abilities. A missing ability is 403 `code: forbidden`.
- Requests arrive on `127.0.0.1`; the nginx/IPtables boundary keeps these surfaces off the public
  interface (D §3).

This is the *one* place where a machine acts as a first-class actor, and it inherits every guardrail in
[G](G-ai-architecture.md) §6.

## 5. Network surfaces

```
public:  https://<host>/          → SPA (index.html, assets)   [never cached: / and index.html]
public:  https://<host>/api/v1/*  → PIP API                     [session + CSRF]
private: 127.0.0.1                → PIP API for PMD/TAX/DS/Hermes [service token]
offline: localhost:11434 (Ollama), localhost:9200 (OpenSearch)   [never exposed]
```

- HTTPS terminates at nginx; php-fpm listens on the loopback.
- `index.html` and `/` are **never** cached (Contabo SPA blank-page pitfall — see workspace rules).
- OpenSearch, Ollama and the PostgreSQL port bind to localhost only.

## 6. Personal vs business separation

The split is structural and lives in the systems that own money and tax data, not in PIP:

- **PIP** holds market intelligence with no entity scope — by design.
- **PMD** (revised 2026-08-16) owns `ownership_entities` — which **are** the property profiles — and
  enforces entity-scoped access on every owned-property and financial table. Entities are **user-created**,
  with access by explicit **per-entity grant**: `owner`, `admin`, `integrate`, `view`. The creator holds
  `owner`. With no grant an entity is invisible: it does not list, and direct access to its ids returns 404
  rather than 403 (D §6). A platform admin is **not** implicitly granted every entity. One user routinely
  holds several entities — a personal portfolio and one or more business ones — and a view combining them
  requires `integrate` on each. This supersedes the earlier "PMD entities are admin-assigned" model
  (C §7a, L §2.3).
- **TAX** (revised 2026-08-16) holds **user-created** tax profiles — personal, business and trust — with
  access by explicit **per-profile grant**: `owner`, `admin`, `integrate`, `view`. The creator holds
  `owner`. With no grant a profile is invisible: it does not list, and direct access to its ids returns
  404 rather than 403 (D §6). A platform admin is **not** implicitly granted every profile — tax data is
  not a shared pool the way PIP market data is. This supersedes the earlier "business tax is
  admin-assigned" model (C §7a, K §3).

The rule is enforced by tests that assert the cross-entity and cross-user isolation, not by a runtime
`WHERE user_id = ?` that a future refactor could drop (C §7a). For TAX specifically, the required
assertions include that a **cross-profile calculation fails closed** when a grant is missing — silently
omitting one side of a section 7C calculation would produce a plausible-looking wrong number, which is
worse than an error (K §3.3). PMD carries the same requirement for **cross-entity aggregates and
scenarios** (L §2.4): a portfolio LTV computed over half the debt must be an error, not a smaller number.

Grants do not propagate between systems. A grant on a PMD ownership entity confers nothing on the
corresponding TAX profile, and vice versa — two grant tables, two decisions.

## 6a. Tax-rule activation is a privileged action (added 2026-08-16)

Activating a SARS rule version changes the basis of every future tax calculation, so it is treated as a
privileged, audited and attributable action rather than ordinary data entry:

| Control | Rule |
|---------|------|
| Who | A session-authenticated human holding an `admin` grant. Never a service token |
| No machine path | No ability activates a rule. Hermes holds only `tax:rules:propose`, which can create a `PENDING_REVIEW` row and nothing else (D §4.2). Cron likewise proposes only |
| Source-bound | A proposal whose `source_url` is not a SARS source is rejected at validation |
| Attributable | Every activation records the approving administrator, the approval timestamp, the Hermes retrieval timestamp, the previous and new values, and the SARS publication and effective dates (K §16.1) |
| Irreversible history | Rule rows are never edited or deleted — superseded only. Rejected proposals are retained too: "we considered this and declined" is audit material |
| Reproducible | Every calculation records the rule row ids it resolved, so any historical figure can be re-derived from the exact values used (K §16.3) |

The security property this buys: no automated process, and no compromised service token, can change what
the system believes South African tax law says.

## 6b. Changing a PMD assumption or strategy threshold is a privileged action (added 2026-08-16)

The same reasoning as §6a, applied to the values that drive every PMD projection. An interest-rate
assumption, a vacancy assumption, a maintenance reserve or a target LTV is not ordinary data entry:
changing one silently moves every cash-flow forecast, every strategy status and every acquisition-capacity
figure the system produces, retrospectively as well as forward.

| Control | Rule |
|---------|------|
| Who | A session-authenticated human holding an `admin` or `owner` grant on that ownership entity. Never a service token — `pmd:admin` is not issued to machines (D §4.2) |
| Scoped | An assumption set and a strategy rule belong to one ownership entity. Changing Buckley's target LTV cannot touch the personal portfolio |
| Versioned | Changes append a new effective-dated row; the previous row is retained. Values are superseded, never edited (L §5.1, §8.3) |
| Attributable | Every change records who made it, when, the previous and new values, and the effective date |
| Reproducible | Every calculation records the assumption and strategy row ids it resolved, so a figure produced last quarter can be re-derived from the values that produced it (L §17.3) |
| No silent default | An assumption that cannot be resolved raises. There is no fallback value, because a defaulted assumption produces a confident wrong projection |
| Never AI | No AI path may set or change an assumption (G §6.8) |

The security property this buys: nobody — and nothing — can quietly change what the system believes about
the future and have every historical projection change with it.

## 7. Current vs target

| Aspect | Current | Target |
|--------|---------|--------|
| Human auth | ✅ Sanctum stateful session + CSRF | Same |
| Inactive-user blocking | ✅ `is_active` in credential check | Same |
| Admin role | ✅ `is_admin` + `EnsureUserIsAdmin` | Same |
| User management API/UI | ✅ `/admin/users` + `AdminUsersPage` | Same |
| Service tokens | ✅ `service:token` issuance, ability scopes, `EnsureTokenAbility`, localhost-only | Same (D §4.2) |
| Personal/business scope | ❌ not in PIP (by design) | PMD per-entity grants; TAX per-profile grants (Phase 5/6) |
| Tax-rule activation control | ❌ no TAX code exists | Human-only, audited, no machine ability (§6a) |
| PMD assumption/threshold control | ❌ no PMD code exists | Human-only, entity-scoped, versioned, audited (§6b) |
| Rate limiting | ❌ `429` exists in the error envelope but no throttler is wired | Add `throttle` middleware to auth + ingest endpoints |
| Cross-system login | ❌ only PIP has users today | Phase 3: shared identity once PMD/TAX exist |

---

## 8. Guardrails

1. **`is_active` is checked at login**, so deactivation is effective immediately for new sessions and at
   next request for existing sessions (session is also invalidated server-side on deactivation via the
   admin flow).
2. **Passwords are one-way hashed** and excluded from every resource and every response.
3. **Admin is additive, not substitutive** — an admin route still requires `auth:sanctum` (the `admin`
   middleware sits inside the authenticated group).
4. **Service tokens are never the SPA's credential**; the SPA stays on the session cookie, machines use
   scoped tokens.
