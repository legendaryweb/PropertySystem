# E — Shared Data Model

Deliverable **E** from master plan §17. Defines the small set of concepts that cross system boundaries:
the property registry that mints `property_uid`, the reference envelope, and the identity fields PIP
must add in Phase 2.4.

Companion to [C-domain-ownership.md](C-domain-ownership.md) (who owns what) and
[D-integration-contracts.md](D-integration-contracts.md) (how they talk).

Last updated: 2026-08-16 (value-provenance vocabulary §6; PMD material fields §4.2)

---

## 1. What is actually shared

Master plan §12 lists twenty-one candidate shared entities. Most of them are not shared at all — they
are owned by one system and referenced by others, which needs a reference envelope but no shared
storage. Only a very small number need genuinely shared identity.

| Concept | Shared how |
|---------|-----------|
| **Property (physical)** | **Shared identity** — a registry mints `property_uid` |
| **Ownership Entity** | **Shared identity** — a UUID minted by PMD (temporarily by PIP, see C §7) |
| Everything else | Owned by one system, referenced through an envelope |

Keeping this list to two entries is deliberate. Every shared identity is a coupling point and a
migration hazard. If a concept can be referenced rather than co-owned, reference it.

---

## 2. The property identity problem

Today PIP identifies a property by an autoincrement `id` and a free-text `address`. That is
insufficient in three separate ways:

1. **Within PIP.** `PropertyListingHandler::handle()` calls `Property::create()` unconditionally.
   Ingesting the same listing twice produces two properties and two independent price histories.
2. **Across systems.** There is no field PMD could match on to say "this is the same building."
3. **Over time.** A unit relisted by a different agent two years later is, to PIP, a brand new property
   with no history.

South African property has better identifiers than an address string, and they should be captured.

### 2.1 Identity fields to add to PIP (Phase 2.4)

| Column | Type | Purpose |
|--------|------|---------|
| `erf_number` | string, nullable | Erf / stand number. Unique within a township, not nationally |
| `scheme_name` | string, nullable | Sectional title scheme name |
| `scheme_number` | string, nullable | Sectional title scheme number (SS number) |
| `unit_number` | string, nullable | Unit / door number within the scheme |
| `title_deed_number` | string, nullable | Strongest identifier when known; rarely present in a listing |
| `external_source` | string, nullable | Which portal or feed the row came from |
| `external_id` | string, nullable | That source's own identifier for the listing |
| `property_uid` | uuid, nullable, indexed (non-unique) | The registry-minted cross-system identity |

Two indexes matter:

- **Unique composite on `(external_source, external_id)`**, partial so that rows with nulls do not
  collide. This is what makes ingest idempotent.
- **Index on `property_uid`**, non-unique. One physical unit can be represented by several PIP rows
  (one per listing source), so `property_uid` is a many-to-one reference, not a row key. Phase 2.4
  minted one provisional uid per row, so it carried a `UNIQUE` constraint that was trivially satisfied;
  Phase 3.1 relaxes it to a plain index once the registry mints one uid per *unit*.

All columns are nullable because listing data is genuinely incomplete — most portal listings give you
a scheme name and unit number at best, and a title deed number almost never. A schema that demands
complete identity would reject most real input.

### 2.2 Why not just match on address

Because South African address data in listings is unreliable in ways that guarantee duplicates:
"Unit 12 Die Hoewes Park", "12 Die Hoewes Park Estate", "Die Hoewes Park Unit 12, Centurion" and
"Unit 12, Die Hoewes Pk" are the same unit. String matching at query time — option C in
`docs/ROADMAP.md` §2.3 — produces duplicates by construction and was rejected for that reason.

---

## 3. The property registry

**Decided 2026-08-12 (roadmap §2.3, option A):** a small registry service mints `property_uid`. Neither
PIP nor PMD owns it; both call it.

### 3.1 Responsibility

The registry does exactly one thing: given a set of identity claims about a physical property, return
a stable UUID — the same one every time, for that property, forever.

It stores no market data, no financial data, no ownership. It is deliberately boring, because it is the
one component whose corruption would be unrecoverable.

### 3.2 Schema

```
registry.properties
  uid                 uuid primary key
  erf_number          text null
  scheme_name         text null
  scheme_number       text null
  unit_number         text null
  title_deed_number   text null
  municipality        text null
  suburb              text null
  normalised_address  text null
  created_at          timestamptz
  updated_at          timestamptz

registry.property_aliases
  id                  bigserial primary key
  uid                 uuid references registry.properties(uid)
  source              text        -- 'pip', 'pmd', 'property24', ...
  source_ref          text        -- that source's identifier
  claimed_identity    jsonb       -- what the caller sent
  confidence          numeric(5,4)
  resolved_by         text        -- 'exact' | 'strong' | 'manual'
  created_at          timestamptz
  unique (source, source_ref)

registry.merge_log
  id                  bigserial primary key
  kept_uid            uuid
  merged_uid          uuid
  reason              text
  merged_at           timestamptz
```

`property_aliases` is what makes the registry auditable: every resolution records what was claimed,
how confidently it matched, and by what rule. `merge_log` exists because duplicates *will* occur and
merging must be recoverable — an append-only record of "uid B was merged into uid A" lets consumers
that cached B follow the pointer.

### 3.3 Resolution rules, in order

`POST /registry/resolve` applies these in sequence and stops at the first hit:

| Order | Rule | Result |
|-------|------|--------|
| 1 | `(source, source_ref)` already in `property_aliases` | Return the existing uid — `exact` |
| 2 | `title_deed_number` matches | Return existing uid — `exact` |
| 3 | `(scheme_number, unit_number)` both present and match | Return existing uid — `strong` |
| 4 | `(scheme_name, unit_number, suburb)` all present and match after normalisation | Return existing uid — `strong` |
| 5 | `(erf_number, municipality)` both present and match | Return existing uid — `strong` |
| 6 | Nothing matches | **Mint a new uid** |

Rules 3 to 5 normalise before comparing: case-fold, collapse whitespace, strip punctuation, and drop
common noise words such as "unit", "estate", "complex" and "no.".

Deliberately absent: fuzzy address matching. It is the one rule that would silently merge two genuinely
different properties, and an incorrect merge is far more damaging than a duplicate. Duplicates are
visible and fixable; a bad merge quietly corrupts two systems' histories at once.

### 3.4 Ambiguity and the review queue

When identity claims are too thin to match and too thin to trust — an address and nothing else — the
registry mints a new uid and flags the alias as low confidence. A review queue surfaces likely
duplicate clusters for a human to merge. Merging writes `merge_log` and leaves the merged uid
resolvable, so a consumer holding the old uid is redirected rather than broken.

### 3.5 Where it lives

**Recommendation:** a `registry` schema inside the existing `pip` database for Phase 3.1, promoted to
its own database when PMD goes live.

The reasoning is that "one more moving part" was the only recorded downside of option A, and this
defers that cost without compromising the design. The registry is accessed **only** over HTTP from day
one, never by direct SQL, and no PIP table takes a foreign key to `registry.properties`. As long as
that discipline holds, moving it later is a connection-string change. If a foreign key ever appears,
the promotion becomes a migration project — so this rule is worth a test.

This resolves open question **C-Q1**.

### 3.6 Provisional uids and reconciliation

Phase 2.4 landed before Phase 3.1, so PIP minted a **provisional** `property_uid` locally in a
`Property::booted()` creating hook. That provisional minting was removed in Phase 3.1: `Property`
creation now resolves through the registry (`POST /registry/resolve` semantics in-process via the
`RegistryResolver` contract), and the registry is the single system of record for `property_uid`.

The one-off reconciliation is the `registry:reconcile` artisan command. It walks every PIP property,
passes its identity claims (plus the current `property_uid` as `proposed_uid`), and rewrites any uid
the registry maps elsewhere. The registry only honours `proposed_uid` when it mints a brand-new uid
(rule 6), so a property that resolves to an existing uid adopts that uid instead of churning it.
Because nothing outside PIP consumed the provisional uids, the rewrite is safe. The command is
idempotent — a second run is a no-op.

---

## 4. The reference envelope

Every cross-system reference uses one shape. Consumers store it whole.

```json
{
  "system": "pmd",
  "entity": "expense",
  "id": 4211,
  "uid": "0193f8c2-7a41-7bb3-9c2e-6f1d84a0b512",
  "property_uid": "0193f8c2-1f0e-70a2-8d44-2b9c7e551aa3",
  "as_of": "2026-08-12T10:00:00Z",
  "checksum": "sha256:3f7a…",
  "display": { "amount": "2500.00", "currency": "ZAR", "label": "Plumbing repair" }
}
```

| Field | Required | Meaning |
|-------|----------|---------|
| `system` | yes | `pip` \| `pmd` \| `tax` \| `registry` |
| `entity` | yes | The owning system's entity name |
| `id` | yes | The owning system's primary key |
| `uid` | where one exists | Stable cross-system identifier |
| `property_uid` | when property-related | Lets a consumer group by property without another call |
| `as_of` | yes | When the referencing system last read the source |
| `checksum` | yes | Digest of the **material** fields, defined by the owning system |
| `display` | no | Cached values for rendering only — never authoritative |

### 4.1 The checksum is the point

`display` exists so DS can render a list without N API calls. `checksum` exists so nobody mistakes that
cache for truth.

The owning system publishes which fields feed its checksum, and computes it over those fields only —
for a PMD expense: amount, currency, incurred date, category and property uid. Cosmetic edits do not
churn it; material edits always do.

**Implemented 2026-08-15 in PIP** (`App\Domain\Reference\`): `Checksum::for()` is `sha256:<hex>` over
key-sorted, type-stable JSON; `Property` and `Deal` implement `ChecksumSource` and declare their
material fields. `PropertyResource`/`DealResource` expose `checksum`, and
`Property::referenceEnvelope()` / `Deal::referenceEnvelope()` assemble the full envelope.

A consumer comparing a stored checksum against a fresh one gets exactly three outcomes:

| Comparison | Meaning | Action |
|------------|---------|--------|
| Same | Nothing material changed | Continue |
| Different | The source changed materially | Flag for review; **never** silently update a confirmed treatment |
| 404 | The source was deleted | Flag as orphaned; never delete the local record |

TAX depends on this. A tax treatment confirmed by a human against R2,500 must not silently follow the
amount to R2,750 — that is how an incorrect return gets filed.

### 4.2 Material fields per system (PMD, added 2026-08-16)

Each owning system declares which fields feed its checksum. PIP's are implemented; PMD declares its own in
Phase 5 for every entity TAX or DS references:

| PMD entity | Material fields |
|------------|-----------------|
| Expense | Amount, currency, category, incurred date, period it relates to, property uid, ownership entity |
| Rental receipt | Amount, currency, received date, period, lease, property uid |
| Bond | Current principal, rate, rate effective date, repayment amount, maturity date, property uid |
| Bond statement | Period, opening balance, interest, total payment, closing balance, bond |
| Bond interest for a period | Period, interest amount, capital amount, rate segments applied, bond |
| Valuation (owned) | Value, currency, basis, valued at, property uid |
| Purchase | Purchase price, transfer date, total acquisition cost, property uid, ownership entity |

Note the bond-interest row: it is a **computed** figure that TAX consumes, so its checksum covers the rate
segments behind it. Recomputing the same period from the same inputs must produce the same checksum, which
is why the amortisation engine is versioned and reproducible (L §17.3). A checksum that changed because an
engine changed is exactly the "flag for review" case in §4.1, not a silent update.

### 4.3 Rules

1. A reference is never a database foreign key across systems.
2. `display` is never read back as an authoritative value, never used in arithmetic that produces a
   reported figure, and always rendered with its `as_of`.
3. Deleting a referenced record never cascades. Consumers flag orphans for a human.
4. A consumer that cannot reach the owning system shows stale data **labelled stale**, never a blank
   and never a silent zero.

---

## 5. Shared identifier conventions

| Rule | Detail |
|------|--------|
| UUID version | UUIDv7 — time-ordered, so it indexes well as a primary key |
| Representation | Lowercase canonical hyphenated string in JSON; native `uuid` in Postgres |
| Immutability | A uid is never reassigned. Merges redirect; they do not rewrite history |
| Local keys stay local | A system's autoincrement `id` is never used cross-system except inside an envelope alongside a uid |
| Ownership entity uid | UUIDv7, minted by PMD from its first migration (the PIP interim copy was cancelled — C §7). TAX and DS reference it; grants never cross systems (C §7a) |

---

## 6. Shared vocabulary

Where two systems exchange a value, the enum must match. These are drawn from PIP's existing
`app/Domain/Knowledge/` enums and extended for the ecosystem.

**Verification status** (5 values, exists today) — `unverified`, `pending`, `verified`, `disputed`,
`superseded`.

**Presentation level** (5 values, produced by `ConfidenceEngine`, not yet exposed) — `fact`, `likely`,
`uncertain`, `speculative`, `unsupported`. This is what crosses a boundary and what a UI renders. The
raw numeric confidence stays internal, because two systems' 0.72 do not mean the same thing.

**Source type** (9 values today) — needs `hermes` adding in Phase 4 so that AI-originated evidence is
distinguishable at a glance, per master plan §10.

**Currency** — ISO 4217, `ZAR` throughout. Money crosses boundaries as a **decimal string** with
explicit currency, never as a float. PIP already serialises decimals as strings and the frontend
already coerces; that convention becomes the contract.

**Value provenance** (6 values, added 2026-08-16) — how a financial figure was produced, and what it means.
Every money or ratio figure PMD and TAX expose carries exactly one:

| Label | Meaning |
|-------|---------|
| `ACTUAL` | A recorded fact, backed by a captured record and usually a document |
| `CALCULATED` | Computed deterministically from `ACTUAL` values only |
| `PROJECTED` | Forecast, using stated assumptions |
| `ASSUMED` | An input value that is an assumption rather than a record |
| `WARNING` | A condition requiring attention |
| `REQUIRES REVIEW` | The system cannot conclusively determine the value or status |

This is one vocabulary deliberately, so DS renders one legend rather than one per system.
[K](K-tax-engine.md) §18 defines the last four for TAX; `ACTUAL` and `ASSUMED` are added by
[L](L-pmd-financial-engine.md) §11 and are purely additive, so no TAX behaviour changes. It is separate
from **presentation level** above: presentation level says how much evidence stands behind a *claim*,
value provenance says how a *number* was produced.

---

## 7. What is deliberately not shared

| Not shared | Why |
|------------|-----|
| Users and authentication | Each system authenticates independently; machine access uses scoped tokens (deliverable D) |
| Documents themselves | Owned by the capturing system (C §4.3). References carry a checksum so the same file is recognisable |
| Knowledge facts | Each system's knowledge base is its own. A fact may cite a cross-system reference as evidence |
| Timeline events | Per-system append-only history. DS interleaves them for display without storing them |
| Calculations | Never shared as results. A consumer wanting a figure asks the owning system to compute it |
| Suburbs and municipalities | Denormalised per system. Low drift risk, high coupling cost — resolves **C-Q2** in favour of denormalisation |

---

## 8. Migration path

| Step | Phase | Action |
|------|-------|--------|
| 1 | 2.4 | Add identity columns to PIP `properties`; partial unique on `(external_source, external_id)`; provisional local uid |
| 2 | 2.4 | `PropertyListingHandler` upserts on `(external_source, external_id)` instead of creating blindly |
| 3 | 2.4 | Backfill the five seeded Centurion properties with provisional uids |
| 4 | 2.5 | `ownership_entities` with a UUID key |
| 5 | 3.1 | ~~Stand up the registry; reconcile PIP's provisional uids; remove local minting~~ — done 2026-08-15 |
| 6 | 3.3 | ~~Implement the envelope and per-entity checksum definitions~~ — done 2026-08-15 (`App\Domain\Reference\`: `Checksum`, `ReferenceEnvelope`, `ChecksumSource`; wired on `Property`/`Deal`) |
| 7 | 5 | PMD resolves through the registry from its first property |

Steps 1 to 3 are additive and reversible — new nullable columns and new indexes only, no data loss on
rollback. That matters because `PIP/backend/database/migrations/` currently contains no alter migration
at all, so this is the first time the expand-migrate-contract pattern (deliverable I) gets exercised
against live data.

---

## 9. Open questions

| # | Question | Needs deciding by |
|---|----------|-------------------|
| E-Q1 | ~~Does the registry expose a merge API?~~ Resolved: admin-only, no API in Phase 3.1. `merge_log` table exists as the audit record; merging is a manual operation for now. | Phase 3.1 |
| E-Q2 | ~~Should `property_uid` be exposed in PIP's public API before the registry is real?~~ Resolved: withheld until Phase 3.1; still withheld post-3.1 — `PropertyResource` does not expose `property_uid`. | Phase 2.4 |
| E-Q3 | Checksum algorithm and field list per entity — needs fixing per entity in deliverable D before TAX is built | **Resolved 2026-08-15** for PIP's entities: `sha256:<hex>` over key-sorted, type-stable JSON (`App\Domain\Reference\Checksum`); `Property` and `Deal` declare material fields (`ChecksumSource`). **Resolved 2026-08-16 for PMD**: field lists in §4.2, same algorithm, declared in Phase 5. TAX defines its own when built |
| E-Q4 | ~~Does the registry need its own evidence trail, or is `property_aliases.claimed_identity` sufficient?~~ Resolved: `claimed_identity` jsonb is sufficient for now; no separate trail. | Phase 3.1 |
