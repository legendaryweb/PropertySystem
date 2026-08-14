# I — Migration Strategy

Deliverable **I** from master plan §16. Defines how PIP's schema and API evolve against **live
Contabo data** without a destructive rewrite. The governing pattern is
**expand → migrate → contract**, applied at both the schema level (Laravel migrations) and the contract
level (the API).

Last updated: 2026-08-14

---

## 1. The one rule

> Never rewrite live data destructively. Every change lands as an **additive or guarded** migration,
> proves itself on the new shape, and only then contracts the old shape away.

A destructive migration (drop a column, change a type, rewrite a table) is only acceptable when the
data can be regenerated, is genuinely disposable, or has already been copied to its new home by an
earlier migration. Anything else is a rollback risk against a production database we cannot recreate by
hand.

---

## 2. Expand → migrate → contract

Three stages, always in this order, each its own deploy:

### 2.1 Expand — add without removing

Introduce the new shape alongside the old. Examples already in the tree:

- `add_identity_columns_to_properties_table` added `property_uid`, `external_source`, `external_id` and
  friends as **nullable** columns with a partial unique index — existing rows are untouched and the
  nullable columns cannot collide.
- `add_admin_columns_to_users_table` added `is_admin` / `is_active` with sensible defaults, leaving every
  existing user valid (active, non-admin) after deploy.

### 2.2 Migrate — backfill in place, idempotently

Move data into the new shape with code that is safe to run more than once and safe against a partial
failure:

- The property identity migration **backfills** `property_uid` for pre-existing rows in-migration, and a
  `Property::booted()` hook mints one for new rows — so the same logic runs at migrate time and at
  runtime.
- `PropertyListingHandler` resolves on `(external_source, external_id)` and updates rather than
  blind-creates, so re-ingest converges instead of duplicating (the migrate stage for live listings).

### 2.3 Contract — remove only after the new shape is proven

Only once the new shape is the sole writer and is covered by tests do we drop the old:

- **Pagination** (Phase 2.8) shipped **opt-in** (`?paginate=1`); the default list response is unchanged,
  so the SPA is untouched. Making pagination the default and migrating the SPA is the explicit
  follow-on *contract* step — it has not happened yet.
- The provisional `property_uid` stays until the registry exists; only then does the minting logic
  contract into a registry call (E §3.5).

---

## 3. Migration discipline (schema)

Laravel migrations are the source of truth; every one must:

1. **Be additive or guarded by default.** Prefer `addColumn`, `createTable`, nullable columns, partial
   indexes. Avoid destructive changes without an explicit reason in the migration comment.
2. **Backfill idempotently.** A backfill that inserts duplicate or conflicting rows on re-run is a bug;
   use `updateOrCreate`, `ON CONFLICT`, or "only where null" guards.
3. **Stay reversible where cheap.** A `down()` that drops an added column is acceptable; a `down()` that
   drops user data is not. The property identity migration's reversibility was verified by
   rollback → seed → re-migrate, because that is the live Contabo path.
4. **Roll back with the schema.** If a column requires a model hook (`Property::booted()` needs
   `property_uid`), code and schema are deployed together — never ship the model change ahead of the
   migration.

---

## 4. Migration discipline (contracts)

The same pattern governs the API, because other systems will encode assumptions about it:

1. **Ship behind a flag first.** Any change to a response shape (pagination, renamed fields, envelope
   changes) is opt-in until consumers migrate (D §5.2).
2. **Never break a published contract silently.** The error envelope and OpenAPI spec
   ([`docs/api/openapi.yaml`](../api/openapi.yaml)) are the contract; a change to either is a breaking
   change unless it is additive.
3. **Version the API, don't version the data.** Breaking changes get a new `/v2` prefix rather than an
   in-place semantic change (D §7).

---

## 5. The deploy path

`scripts/deploy.sh` is the canonical release mechanism and encodes the safety order:

1. `composer install --no-dev` (production dependencies only)
2. **`php artisan migrate --force`** — runs pending migrations non-interactively against live data
3. `npm ci && npm run build` (frontend)
4. `config:cache` / `route:cache` / `view:cache`
5. restart the queue worker (`supervisorctl restart pip-worker:*`)
6. health checks on `/up` and `/`

`scripts/sync-to-contabo.sh` pushes the git tree while **excluding** `.env`, `vendor/`, `node_modules/`,
`LOCAL_MEMORY.md` and the master-plan PDF — so a deploy can never overwrite the live environment or leak
local secrets. The live `.env` is preserved and its permissions are reset to `640` on deploy.

`scripts/pull-live-db.sh` refreshes the local database from a **sanitised** dump: sessions,
`password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches` and `failed_jobs` are stripped
before load, so developers work against realistic live data without live sessions or queued jobs.

---

## 6. Known gaps and mitigations

| Gap | Risk | Mitigation / plan |
|-----|------|-------------------|
| `deploy.sh` runs `migrate --force` with no pre-migration backup | A bad migration corrupts the only live DB | Add a `pg_dump` snapshot step to `deploy.sh` before `migrate` (backup to a timestamped path, keep N) |
| No explicit migration test harness in CI | A migration works locally but not against live data | `pull-live-db.sh` + run `migrate` against the sanitised dump before any release |
| Backfill correctness relies on manual review | Silent data loss during a backfill | Every backfill migration ships with a rollback→re-migrate check (as done for property identity) |
| No cross-system migration yet (only PIP exists) | Future PMD/TAX migrations could break PIP contracts | Systems migrate independently; contracts pin the *API*, not the schema (D §1) |

---

## 7. Guardrails

1. **Additive first.** If a change can be expressed as an addition, it must be.
2. **Backfills are idempotent and verified both directions.**
3. **Contract only after expand + migrate are proven and tested.**
4. **Deploy preserves the environment** — `.env`, storage and secrets are never shipped from a
   workstation.
5. **Live data is only ever read or sanitised** by the pull script; it is never mutated from a
   workstation.
