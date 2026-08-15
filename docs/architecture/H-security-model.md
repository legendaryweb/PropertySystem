# H — Security Model

Deliverable **H** from master plan §16. Defines who can authenticate, what they can do, and how the
systems authenticate to each other. States what exists in code today versus what is designed for later
phases — no aspirational claims.

Companion to [D-integration-contracts.md](D-integration-contracts.md) §4 (auth on the wire) and
[C-domain-ownership.md](C-domain-ownership.md) §7a (personal vs business).

Last updated: 2026-08-15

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
- **PMD** owns `ownership_entities` and the user↔entity assignment, and enforces entity-scoped access on
  all owned-property and financial tables.
- **TAX** keeps personal tax per-user and business tax admin-assigned; user A can never read user B's
  personal tax.

The rule is enforced by tests that assert the cross-entity and cross-user isolation, not by a runtime
`WHERE user_id = ?` that a future refactor could drop (C §7a).

## 7. Current vs target

| Aspect | Current | Target |
|--------|---------|--------|
| Human auth | ✅ Sanctum stateful session + CSRF | Same |
| Inactive-user blocking | ✅ `is_active` in credential check | Same |
| Admin role | ✅ `is_admin` + `EnsureUserIsAdmin` | Same |
| User management API/UI | ✅ `/admin/users` + `AdminUsersPage` | Same |
| Service tokens | ✅ `service:token` issuance, ability scopes, `EnsureTokenAbility`, localhost-only | Same (D §4.2) |
| Personal/business scope | ❌ not in PIP (by design) | PMD/TAX enforce it (Phase 5/6) |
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
