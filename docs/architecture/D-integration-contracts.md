# D — Integration Contracts

Deliverable **D** from master plan §17. Defines how systems in the ecosystem talk to each other:
transport, authentication, response envelopes, errors, pagination, idempotency, versioning and change
notification.

Companion to [C-domain-ownership.md](C-domain-ownership.md) (who owns what) and
[E-shared-data-model.md](E-shared-data-model.md) (what identity crosses boundaries).

**Status:** proposed. This document is frozen and versioned at the Phase 3 exit gate. Until then it is
the target that Phase 2 work is written towards.

Last updated: 2026-08-15

---

## 1. Principles

1. **HTTP only.** No cross-database joins, no shared tables, no direct SQL into another system's
   database. One PostgreSQL cluster with a database per system is an operational convenience, not an
   integration mechanism.
2. **One contract shape everywhere.** PIP, PMD, TAX and the registry expose the same envelope, the
   same error format, the same pagination and the same auth model. A client written against one is
   structurally a client for all.
3. **Read-mostly.** Cross-system writes are rare and explicit. The default interaction is a read plus
   a locally stored reference envelope.
4. **Degradation is visible.** An unreachable system produces labelled stale data or an explicit
   error, never a silent zero.
5. **AI is a client, not a peer.** Hermes authenticates like any other machine client and has no
   privileges a human user would not have.

---

## 2. What PIP does today

Recorded precisely, because the contract below is partly a change to it.

| Aspect | Today |
|--------|-------|
| Base path | `/api/v1`, set via `apiPrefix` in `bootstrap/app.php` |
| Auth | Sanctum **cookie/session** SPA mode (`$middleware->statefulApi()`), CSRF via `/sanctum/csrf-cookie` |
| Machine auth | None. `User` has `HasApiTokens` but no token is ever issued |
| Success envelope | Laravel API Resources — single as `{"data": {…}}`, collection as `{"data": […]}` |
| Delete response | `{"message": "Deleted"}` |
| Errors | Laravel defaults. `withExceptions()` in `bootstrap/app.php` is empty |
| Validation errors | `{"message": "…", "errors": {"field": ["…"]}}`, HTTP 422 |
| Authorisation | `abort_if($model->user_id !== $request->user()->id, 403)` per action |
| **Pagination** | **None.** Every `index()` calls `->get()` and returns the full set |
| Idempotency | None. `POST /ingest` creates a duplicate on retry |
| Versioning policy | None beyond the `v1` path segment |
| Machine-readable spec | None |

The absence of pagination is the most urgent of these. Every list endpoint returns every row the user
owns, so response size grows without bound and any client written today encodes that assumption. It
must be fixed before another system depends on the surface. It is recorded as gap **G22**.

---

## 3. Transport and topology

All inter-system traffic is HTTP over the Contabo loopback interface. Nothing except the SPA and its
API is exposed publicly.

```
Browser ──HTTPS──> nginx ──> PIP (php-fpm)
                     │
Hermes ──127.0.0.1───┘        (localhost only, service token)
PMD ────127.0.0.1────┘
TAX ────127.0.0.1────┘
```

Hermes listens on no TCP port of its own, so PIP-to-Hermes calls are localhost or an `ssh -L` tunnel
during local development. The env keys are identical either way; only values differ.

---

## 4. Authentication

Two mechanisms, deliberately separate.

### 4.1 Human — Sanctum cookie session

The SPA calls `/sanctum/csrf-cookie`, then `POST /api/v1/auth/login`, and the browser carries session
and XSRF cookies. `client.ts` already resets CSRF state on HTTP 419 and retries.

**Human users (decided 2026-08-12):**

| Rule | Detail |
|------|--------|
| Admin-only provisioning | Only an admin creates users, disables them, and resets passwords. No self-registration. |
| Shared PIP intelligence | All authorised humans see the same PIP market/knowledge/deals data. `user_id` is provenance, not a private tenancy. |
| Profile management (Phase 2) | Admin UI + API in PIP: list users, create user, reset password, set `admin` / `user` role. Additive — must not break seed login or smoke tests. |
| Cross-system single profile (Phase 3 / H) | One human identity authenticates to PIP, PMD, TAX, DS. Until then, only PIP has a backend to log into. |

Human `admin` / `user` roles apply in PIP. PIP has **no** Personal/Business entity switch.

TAX (Phase 6) adds a different rule: personal tax profiles are **per human user**; business tax
profiles are visible only when an admin assigns that user to the business ownership entity. That
assignment model is not implemented in PIP.

### 4.2 Machine — Sanctum personal access tokens with abilities

Each non-human consumer gets a dedicated service user and a token carrying explicit abilities.

| Consumer | Service user | Abilities |
|----------|-------------|-----------|
| Hermes | `hermes@service.local` | `pip:read`, `pip:ingest` |
| PMD | `pmd@service.local` | `pip:read`, `registry:resolve` |
| TAX | `tax@service.local` | `pmd:read` |
| DS | `ds@service.local` | `pip:read`, `pmd:read`, `tax:read` |

Ability naming is `{system}:{capability}`. Defined capabilities: `read`, `ingest`, `write`, `admin`.
A route requires its ability through the `abilities` middleware; a token without it receives 403, not
404 — the resource exists, the caller simply may not use it that way.

**Rules.** Tokens are issued by an artisan command and never appear in git. Each system stores the
tokens it holds in its own `.env`. Tokens are per consumer, never shared, so one can be revoked
without affecting others. A service user is never granted `admin`. Service tokens are rejected on
browser-session routes and vice versa.

*Acceptance (Phase 3.2): a token holding only `pip:read` receives 403 from `POST /api/v1/ingest`.*

**Implemented 2026-08-15.** PIP now enforces this via `App\Http\Middleware\EnsureTokenAbility`
(aliased `abilities`), which scopes machine requests only: the presence of a bearer token is the
machine signal, so session-authenticated humans keep full PIP access (C §7a) while every service
token is held to the abilities it was issued. A missing ability is a 403 `code: forbidden`, not 404.
Tokens are issued/rotated by `php artisan service:token {consumer}` for `hermes`, `pmd`, `ds`
(`tax`'s token carries `pmd:read` and is issued by PMD in Phase 5). Tokens are non-expiring by
default (see D-Q4).

---

## 5. Response envelope

### 5.1 Single resource

```json
{ "data": { "id": 12, "type": "property", "attributes": "…" } }
```

Matches Laravel's default and today's behaviour. No change.

### 5.2 Collection — paginated from Phase 2.8

```json
{
  "data": [ … ],
  "meta": { "current_page": 1, "from": 1, "to": 50, "per_page": 50, "total": 213, "last_page": 5 },
  "links": { "first": "…", "last": "…", "prev": null, "next": "…" }
}
```

This is Laravel's native paginator shape and is the contract. Default `per_page` 50,
maximum 200. `page` and `per_page` are query parameters.

Adding pagination changes the shape of every list response, so it is a **breaking change to the SPA**
and must land with the frontend update in the same deployment. This is the clearest early candidate
for the expand-migrate-contract discipline of deliverable I: ship pagination behind an opt-in
`?paginate=1` first, migrate the SPA, then make it the default.

### 5.3 Money and decimals

Money crosses a boundary as a **decimal string** with an explicit currency, never a float:

```json
{ "amount": "1050000.00", "currency": "ZAR" }
```

This is already how Laravel serialises `decimal:2` casts, and the frontend already coerces with
`Number()` before arithmetic. Formalising it as the contract prevents a future client reintroducing
binary floating-point into money maths, and prevents the Contabo blank-screen class of bug.

### 5.4 Confidence

Anything carrying confidence across a boundary exposes `presentation_level` — one of `fact`, `likely`,
`uncertain`, `speculative`, `unsupported`. The raw numeric confidence may be included as
`confidence_raw` for debugging but is **not** part of the contract, because two systems' 0.72 do not
mean the same thing.

---

## 6. Error envelope

Standardised on Laravel's existing shape, extended with a machine-readable code.

```json
{
  "message": "Human readable summary.",
  "code": "evidence_required",
  "errors": { "evidence_ids": ["At least one evidence record is required."] },
  "meta": { "request_id": "01J…" }
}
```

`message` is always present. `code` is a stable snake_case identifier that clients may branch on —
`message` is not, and may be reworded at any time. `errors` appears only for validation failures.
`request_id` correlates a client-visible failure with a server log line.

| Status | When |
|--------|------|
| 400 | Malformed request |
| 401 | No or invalid credentials |
| 403 | Authenticated but not permitted, including a token missing an ability |
| 404 | Resource does not exist, or is not visible to this caller |
| 409 | Conflict — e.g. an idempotency key replayed with a different body |
| 422 | Validation failed |
| 429 | Rate limited |
| 500 | Unhandled server error; `message` is generic, detail goes to logs only |
| 503 | A dependency the caller needs is unavailable |

Ownership-entity violations return **403 with `code: "entity_scope_violation"`**, never an empty 200.
Silently returning nothing would let a caller conclude there are no business expenses when it simply
lacked access — exactly the confusion master plan §14 warns about.

*Implementation: `withExceptions()` in `bootstrap/app.php` is currently empty; this envelope is
registered there so every endpoint inherits it.*

---

## 7. Idempotency

`POST /ingest` today creates a duplicate property on every retry, because
`PropertyListingHandler::handle()` calls `Property::create()` unconditionally. Two independent fixes
are needed and both should land.

### 7.1 Natural idempotency (Phase 2.4)

Ingesting a listing upserts on `(external_source, external_id)` rather than creating. Re-ingesting the
same listing updates the one property and appends a price point **only if the price actually changed**
— `ListingPriceHistoryService` already dedupes unchanged prices.

*Acceptance: ingesting the same listing twice yields one property and one price point.*

### 7.2 Idempotency keys (Phase 3)

Any unsafe cross-system request may carry `Idempotency-Key: <uuid>`. The server stores key, request
digest and response for 24 hours.

| Situation | Response |
|-----------|----------|
| Key unseen | Process normally, store the result |
| Key seen, identical digest | Return the stored response, `Idempotency-Replayed: true` |
| Key seen, different digest | 409 `code: "idempotency_key_reuse"` |

Required on every machine-originated write. Optional for the SPA.

---

## 8. Versioning and deprecation

The `v1` path segment exists but no policy governs it. The policy:

**Additive changes are not breaking** and ship within `v1`: new endpoints, new optional request
fields, new response fields. Every client must therefore ignore unknown response fields — clients that
validate strictly against a closed schema will break, and that is the client's fault.

**Breaking changes** — removing or renaming a field, changing a type, changing the meaning of a value,
adding a required request field, or changing a default — require a new version segment.

**Deprecation.** A deprecated endpoint returns `Deprecation: true` and a `Sunset` header with the
removal date, minimum 90 days out. Deprecations are listed in the OpenAPI document. No endpoint is
removed while a known consumer still calls it.

Because the whole ecosystem is self-hosted with a known, small set of consumers, a `v2` means
coordinating four clients rather than a public migration. That makes breaking changes cheap enough to
do properly and expensive enough to avoid casually.

---

## 9. Machine-readable specification

Phase 2.8 produces `docs/api/openapi.yaml` — OpenAPI 3.1 covering every `/api/v1` route, the envelopes
above, every error code, and the security schemes.

The spec is the contract. Where the spec and the implementation disagree, that is a bug in one of them,
and the smoke test should be extended to catch it. PMD, TAX, DS and Hermes clients are generated or
hand-written against the spec, never against observed behaviour.

---

## 10. Change notification

TAX must notice when a PMD figure it references changes. Polling an outbox is the mechanism for Phase
3.4; webhooks are deliberately deferred.

### 10.1 Outbox

Each system writes an append-only `outbox_events` row inside the same transaction as the change it
describes, so an event cannot be lost or invented:

```
outbox_events
  id           bigserial primary key
  entity       text          -- 'expense', 'property', 'lease'
  entity_id    bigint
  entity_uid   uuid null
  change       text          -- 'created' | 'updated' | 'deleted'
  checksum     text          -- new material checksum, null on delete
  occurred_at  timestamptz
```

The checksum is the reference-envelope checksum from [E](E-shared-data-model.md) §4, implemented in
Phase 3.3 as `sha256:<hex>` over key-sorted, type-stable JSON (`App\Domain\Reference\Checksum`), with
per-entity material fields declared via `ChecksumSource`. Phase 3.4 wires this primitive into the
outbox.

### 10.2 Polling endpoint

```
GET /api/v1/changes?since=<cursor>&limit=100
```

```json
{
  "data": [
    { "id": 88213, "entity": "expense", "entity_id": 4211,
      "entity_uid": "0193f8c2-…", "change": "updated",
      "checksum": "sha256:9c1a…", "occurred_at": "2026-08-12T10:00:00Z" }
  ],
  "meta": { "cursor": "88213", "has_more": false }
}
```

The cursor is the opaque event id, not a timestamp — timestamps collide and clocks move. Consumers
persist their cursor. Replay from an older cursor is always safe because consumers treat events as
"something changed, go and re-read," never as the change itself. Events carry no payload beyond the
checksum, for exactly that reason.

*Acceptance (Phase 3.4): TAX polling picks up a new PMD expense within one cycle, and a changed amount
moves the affected tax treatment into the review queue.*

### 10.3 Why not webhooks

Webhooks need retry logic, dead-letter handling, signature verification and an endpoint that is up
when the sender fires. Polling every few minutes across four co-located systems is sufficient, has no
delivery guarantees to get wrong, and fails visibly. Webhooks arrive later via Hermes if a real
latency requirement appears.

---

## 11. Contracts per consumer

### 11.1 Hermes → PIP (Phase 4.1)

A `PIP-MCP` server exposes a narrow tool set, each tool a thin HTTP call to `http://127.0.0.1/api/v1`
with the `hermes` service token. **No tool touches the database directly.**

| Tool | Endpoint | Ability |
|------|----------|---------|
| `search_properties` | `GET /search?q=` | `pip:read` |
| `get_property` | `GET /properties/{id}` | `pip:read` |
| `get_deals` | `GET /deals` | `pip:read` |
| `ingest_listing` | `POST /ingest` | `pip:ingest` |
| `ingest_document` | `POST /ingest` | `pip:ingest` |

**The guardrail (master plan §7 and §10, roadmap 4.3):** anything Hermes supplies is written as
`Evidence` with `source_type = hermes`, plus a `KnowledgeFact` with `verification_status = unverified`.
Hermes may never update a field on `properties` directly and may never create a verified fact. Its
confidence flows through `ConfidenceEngine`, which already returns `unsupported` when evidence count is
zero — so an unevidenced Hermes claim cannot present as a fact.

*Acceptance: a Hermes-supplied price cannot appear as a verified fact without a human verification
step.*

### 11.2 PIP → Hermes (Phase 4.2)

`app/Infrastructure/Hermes/HermesClient.php` behind a `HermesClientInterface`, with a Null
implementation, following the existing `AiProviderInterface` pattern. Gated on `HERMES_ENABLED`,
`HERMES_BASE_URL`, `HERMES_TOKEN` — keys Track A has already added to `.env.example`. Disabled by
default locally. Use cases: OCR beyond Tesseract, listing enrichment, research summaries. Every
response becomes evidence, never a direct write.

### 11.3 PMD → Registry

`POST /registry/resolve` with identity claims, returns a `property_uid`. See
[E](E-shared-data-model.md) §3.3 for resolution rules. PMD calls this before creating any property.

### 11.4 TAX → PMD

`GET /changes` polling plus `GET /expenses/{id}` to re-read. TAX stores reference envelopes, never
copies of amounts (C §6.2).

### 11.5 DS → everything

Read-only, all three systems, aggregating in memory. DS persists nothing but caches, and every cached
figure is rendered with its `as_of`. Never a silently stale money figure.

---

## 12. Rate limiting and timeouts

| Setting | Value |
|---------|-------|
| Human session routes | Laravel default throttle |
| Service tokens | 300 requests/minute per token |
| `POST /ingest` | 60/minute per token |
| Client timeout, cross-system | 10s connect, 30s read |
| Retries | 3 attempts, exponential backoff, only on 429/502/503/504 and only for idempotent requests |

A cross-system call never retries a non-idempotent write without an idempotency key.

---

## 13. What Phase 2 must do to honour this

| Item | Phase | Note |
|------|-------|------|
| Pagination on every list endpoint | 2.8 | **G22.** Breaking; ship opt-in first, migrate the SPA, then default |
| Error envelope with codes | 2.8 | Register in the empty `withExceptions()` |
| OpenAPI 3.1 document | 2.8 | `docs/api/openapi.yaml` |
| Ingest upsert on `(external_source, external_id)` | 2.4 | Natural idempotency |
| `presentation_level` in `KnowledgeFactResource` | 2.1 | Wire `ConfidenceEngine` |
| Ownership scope returning 403 not empty 200 | 2.5 | |
| Search delete on destroy | 2.3 | Also handle soft delete, restore, force delete |
| Admin user management + shared PIP reads | 2.x | Admin create/reset/disable; stop scoping PIP lists by `user_id` for tenancy |

---

## 14. Open questions

| # | Question | Needs deciding by |
|---|----------|-------------------|
| D-Q1 | Cursor or offset pagination? Offset is simpler and the datasets are small; cursor is correct for the append-only tables. Possibly offset for entities, cursor for timelines and price points. | Phase 2.8 |
| D-Q2 | Does PIP need an outbox, or is it read-only to the rest of the ecosystem? Depends on **C-Q4**. | Phase 3.4 |
| D-Q3 | Where does the registry sit in the ability namespace — `registry:resolve` as its own system, or an ability on each caller? | **Resolved 2026-08-15**: `registry:resolve` is its own ability, issued to PMD (Phase 3.2) |
| D-Q4 | Do service tokens expire, and if so who rotates them? Non-expiring tokens are simpler but weaker. | **Resolved 2026-08-15**: non-expiring by default (self-hosted, small consumer set); rotation is `php artisan service:token {consumer}`, which revokes the consumer's previous token |
| D-Q5 | Should `request_id` be accepted from the caller for cross-system tracing, or always server-generated? | Phase 3 |
