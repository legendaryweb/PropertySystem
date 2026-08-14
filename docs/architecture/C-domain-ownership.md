# C — Domain Ownership

Deliverable **C** from master plan §17, expanding `docs/ROADMAP.md` §2.2 with per-field detail and
worked examples. This document, together with [E](E-shared-data-model.md) and
[D](D-integration-contracts.md), is the Phase 1 exit gate: it constrains every schema decision in
Phases 2 through 7.

Last updated: 2026-08-12

---

## 1. Why ownership must be settled first

Master plan §12 is explicit: *"Do not automatically create a shared database for everything. First
determine which system owns each entity and which systems merely reference it."*

The failure mode this prevents is concrete. PIP records "Unit 12 is listed at R1,100,000." PMD records
"we bought Unit 12 for R1,050,000." If both systems believe they own "the property," you get two rows
that drift apart, and the answer to "what did we pay?" depends on which screen you are looking at.
Worse, in the tax context that ambiguity has financial consequences.

The rule is therefore: **exactly one system may write a given fact. Every other system references it.**

---

## 2. Definitions

| Term | Meaning |
|------|---------|
| **SoR** | System of Record. Owns writes. Its value is authoritative. Exactly one per entity. |
| **ref** | Stores a reference envelope pointing at the SoR. May cache a display copy, must never treat it as authoritative, must be able to detect that the source changed. |
| **derived** | Computes a value from data it does not own. Never persisted as if it were a fact. |
| **–** | The system has no legitimate interest in this entity. |

A reference is not a foreign key. There are **no cross-database joins** in this ecosystem — one
PostgreSQL cluster, one database per system, and all cross-system reads go over HTTP. The shape of a
reference is defined in [E-shared-data-model.md](E-shared-data-model.md) §4.

---

## 3. The ownership matrix

| Entity | SoR | PIP | PMD | TAX | DS |
|--------|-----|-----|-----|-----|-----|
| Person | PMD | – | SoR | ref | ref |
| Organisation / Business | PMD | – | SoR | ref | ref |
| **Ownership Entity** | PMD | ref | SoR | ref | ref |
| **Property (physical)** | Registry | ref | ref | – | ref |
| Property Listing | PIP | SoR | – | – | ref |
| Asking-price history | PIP | SoR | – | – | ref |
| Complex (market view) | PIP | SoR | ref | – | ref |
| Complex (owned view) | PMD | ref | SoR | – | ref |
| Body corporate | PIP market / PMD owned | SoR (market) | SoR (owned) | – | ref |
| Comparable sales | PIP | SoR | – | – | ref |
| Rental estimate (market) | PIP | SoR | – | – | ref |
| Deal / investment score | PIP | SoR | – | – | ref |
| Risk assessment | PIP | SoR | – | – | ref |
| Purchase / transfer | PMD | – | SoR | ref | ref |
| Tenant | PMD | – | SoR | – | ref |
| Lease | PMD | – | SoR | ref | ref |
| Rental income | PMD | – | SoR | ref | ref |
| Expense | PMD | – | SoR | ref | ref |
| Loan / Bond | PMD | – | SoR | ref | ref |
| Bond statement | PMD | – | SoR | ref | ref |
| Valuation (market) | PIP | SoR | ref | – | ref |
| Valuation (owned) | PMD | – | SoR | ref | ref |
| Document | owning system | SoR (market) | SoR (property) | SoR (tax) | ref |
| Evidence / Source | owning system | SoR | SoR | SoR | ref |
| Timeline event | owning system | SoR | SoR | SoR | ref |
| Tax profile / Tax year | TAX | – | – | SoR | ref |
| Tax treatment of a transaction | TAX | – | – | SoR | ref |
| Deduction claim | TAX | – | – | SoR | ref |
| Portfolio aggregate | DS | – | – | – | derived |

---

## 4. The three genuinely contested entities

Most rows above are obvious. Three are not, and these are where the ecosystem will break if the
reasoning is not written down.

### 4.1 Property — owned by neither PIP nor PMD

A physical property outlives its relationship to any one system. It exists before PIP ever sees a
listing, it may be bought without ever having appeared in PIP, and it continues to exist after PMD
sells it.

Making either system the identity master creates an asymmetry that eventually hurts:

- **PIP as master** means PMD cannot capture a property bought off-market, because there is no PIP row
  to hang it from. It also makes owned-stock identity depend on a market-intelligence system, which
  inverts the importance of the two.
- **PMD as master** means PIP cannot track a listing for a property nobody owns — which is almost
  every listing PIP handles.

So neither owns it. A small **registry** mints a `property_uid`, and both systems store that uid
alongside their own row. PIP owns "the listing for the property with uid X." PMD owns "our ownership
of the property with uid X." Neither owns "the property."

The design of that registry is deliverable [E](E-shared-data-model.md). What matters here is the
ownership consequence: **`property_uid` is immutable and neither PIP nor PMD may mint one locally.**

### 4.2 Complex and body corporate — split by perspective

The same complex appears in both systems with genuinely different data:

| PIP knows | PMD knows |
|-----------|-----------|
| Name, suburb, unit count, construction year | The same, plus our actual levy invoices |
| Developer and managing agent as market context | Trustee contacts, AGM minutes, our voting record |
| Typical levy observed in listings | The levy we actually pay, from a statement |
| Reputation signals gathered as evidence | Special levy resolutions affecting our units |

These are not the same fact wearing different hats. "Listings in this complex advertise levies around
R1,850" is a market observation owned by PIP. "Our levy for Unit 12 in September was R1,910" is an
operational record owned by PMD, backed by a statement.

**Rule:** PIP owns the market view, PMD owns the owned view, both link through `property_uid` at the
property level and a shared complex reference. Neither overwrites the other. Where they disagree, DS
displays both with their provenance rather than picking a winner.

### 4.3 Documents and evidence — owned by whoever captured them

There is a strong temptation to build one document store for the ecosystem. Resist it, for two reasons.

First, security. Master plan §14 requires that personal and business information be logically separated
and that it be *difficult* to associate the wrong document with the wrong entity. A single shared
document table makes that separation a query concern rather than a structural one.

Second, lifecycle. A SARS assessment belongs to a tax year and is retained on SARS's schedule. A lease
belongs to a property and a tenant. A listing screenshot is market evidence with no retention value
after the listing dies. These have different owners, different retention rules and different access
rules.

**Rule:** each system owns the documents it captures, and stores them with the same evidence-first
pattern PIP already implements. Cross-system document references use the envelope from
[E](E-shared-data-model.md) §4. Where the same physical PDF genuinely lands in two systems (an invoice
that is both a PMD expense record and TAX supporting evidence), the checksum is what proves they are
the same file — and TAX references the PMD document rather than storing a second copy.

---

## 5. Per-field ownership for the tables that exist today

PIP's current tables, mapped to their future ownership. This is the concrete input to Phases 2.4 and
2.5.

| PIP table | Future disposition |
|-----------|-------------------|
| `properties` | Stays in PIP as the **listing-side view**. Gains `property_uid` (ref to registry) and identity columns in Phase 2.4. PMD gets its own `properties` table keyed on the same uid. |
| `listing_price_points` | Stays in PIP permanently. PMD never writes asking prices. |
| `deals`, `calculation_snapshots` | Stay in PIP. Pure market analysis. |
| `complexes` | Splits by perspective per §4.2. PIP keeps the market view. |
| `body_corporates` | Splits per §4.2. |
| `suburbs`, `municipalities` | Stay in PIP as reference data. PMD and TAX reference by uid or simply denormalise the name — this is low-risk reference data, not a contested SoR. |
| `developers`, `managing_agents`, `estate_agents` | Stay in PIP (market participants). PMD may reference a managing agent it actually contracts with. |
| `inspections` | Stays in PIP for pre-purchase inspections. PMD gets its own maintenance inspections — different entity, same name; do not merge. |
| `documents`, `evidence`, `knowledge_facts`, `observations`, `timeline_events` | Stay in PIP for market intelligence. PMD and TAX each get their own, following the same pattern. |
| `ai_response_cache`, `ocr_cache` | Per-system infrastructure. Never shared. |
| `ownership_entities` (Phase 2.5) | **Temporarily** created in PIP so scoping can be built and tested before PMD exists. PMD becomes SoR when it is built; PIP's copy becomes a ref. See §7. |

---

## 6. Worked examples

### 6.1 The same unit, tracked end to end

1. PIP ingests a listing: "Unit 12, Die Hoewes Park, R1,100,000." It calls the registry with the erf
   and scheme identifiers and receives `property_uid = 0193f8c2-…`. It stores a `properties` row with
   that uid, an `Evidence` record for the listing page, and a `listing_price_point` at R1,100,000.
2. The price drops to R1,050,000. PIP appends a **second** price point with
   `previous_amount = 1100000` and a `price_reduced` timeline event. The first row is never edited.
3. We buy it for R1,050,000. PMD calls the registry with the same identifiers, gets **the same uid
   back**, and creates its own property row plus a `purchases` row.
4. PIP's row still says "was listed at R1.05m." PMD's row says "we paid R1.05m." These are two
   different facts that happen to share a number. Neither system is wrong, and neither overwrites the
   other.
5. DS shows one property card, joining on `property_uid`, and labels each figure with its source.

Note what does not happen: PIP is never told we bought it, and PIP does not stop tracking the listing.
If the unit is relisted in five years, PIP handles it exactly as before and it still resolves to the
same uid.

### 6.2 A plumbing invoice that is both an expense and a deduction

1. PMD records an expense: property uid X, category `repairs`, R2,500, incurred 2026-08-05, with the
   invoice PDF as a document and an evidence row.
2. TAX polls `GET /changes` on PMD, sees a new expense, and creates a `transaction_reference` holding
   `{system: "pmd", entity: "expense", id: 4211, checksum: "…"}` — **not** a copy of the amount as an
   authoritative figure.
3. TAX adds its own `tax_treatment`: deductible against rental income, tax year 2027, confidence
   `proposed`, awaiting human confirmation.
4. PMD later corrects the amount to R2,750. The checksum changes. On its next poll TAX detects the
   mismatch and moves the treatment into a "needs review" queue rather than silently updating.

Step 4 is the whole point of the checksum. Without it, TAX would either silently carry a stale figure
into a tax return or would have to re-verify everything on every run.

### 6.3 Where the boundary is violated

Concrete things that must never happen, each mapping to a test:

| Violation | Why it is wrong |
|-----------|-----------------|
| PMD writes an asking price | Asking prices are PIP's SoR; PMD would create a second, divergent history |
| PIP stores a purchase price | PIP is a market system; a purchase price in PIP has no evidence chain and no ownership entity |
| TAX re-keys a PMD expense amount as its own record | Master plan §6 — reference, do not re-enter |
| DS persists a portfolio value | DS is derived-only; a persisted aggregate goes stale invisibly |
| Hermes updates a field on `properties` directly | Master plan §7 — Hermes is orchestration, never SoR. It writes evidence and unverified facts only |
| Any system mints a `property_uid` locally | Two uids for one building defeats the entire design |
| A query returns personal and business rows together without an explicit opt-in | Master plan §14 |

---

## 7. Ownership entities: the sequencing problem

Master plan §4 and §14 require every property, transaction and document to belong to an ownership
entity — Personal, Buckley's Dynasty Investments, or a future entity. PMD is the natural SoR for that
list, since it is the operational system.

But PMD does not exist yet, and PIP already needs the concept: without it there is no way to build or
test the personal/business separation, and retrofitting a scope onto a populated schema is far more
expensive than building it in.

**Decision (revised 2026-08-12):** PIP does **not** need ownership entities for access control —
it is shared market intelligence only. **PMD** is SoR for `ownership_entities` when Phase 5 builds
it (UUID keys from day one). TAX consumes those entities: personal tax stays **per user**; business
tax is **admin-assigned**. Do not invent a second entity list in TAX.

The earlier plan to create `ownership_entities` inside PIP in Phase 2.5 for "early scoping practice"
is **cancelled for PIP access**. Phase 2.5 in the roadmap is narrowed accordingly; structural work
that remains for Phase 2 is property identity (2.4) and shared multi-user PIP (2.9), not entity
tenancy.

### 7.1 What "logically separated" means in practice

Applies to **PMD and TAX**, not to PIP market data:

1. **Column.** Money and owned-property tables get a non-null `ownership_entity_id` (or, for personal
   tax, a `user_id` that owns that personal tax profile).
2. **Scope.** Queries cannot silently mix Personal and business, or two users' personal tax.
3. **Test.** Feature tests prove isolation.

PIP market rows have **no** ownership-entity access filter. Separation of personal vs business money
is enforced where the money lives.

---

## 7a. Human users vs ownership entities (revised 2026-08-12)

These are different concepts. Do not collapse them.

| Concept | What it is | Example |
|---------|------------|---------|
| **User (login profile)** | A person who can sign in | Darren (admin), a partner, later an accountant |
| **Ownership entity** | Whose assets/transactions | Personal, Buckley's Dynasty Investments |

### PIP — shared intelligence, no Personal/Business scope

PIP is a **market information system**. It does **not** use ownership-entity access control.

| Rule | Detail |
|------|--------|
| Shared data | Every authorised human sees the same listings, knowledge, deals, documents |
| No entity switch | Users do not pick Personal / Buckley's inside PIP |
| Provenance only | `user_id` / `created_by` = who ingested/edited, **not** tenancy |
| Multi-user still required | Admin creates login profiles; they share one intelligence pool |

**Earlier "Model A for PIP" is superseded.** Model A/B/C language applies to **PMD and TAX business**, not to PIP.

Today the code filters almost every query with `where('user_id', $request->user()->id)` (private
datasets). Phase 2.9 moves PIP to the shared pool above.

**Phase 2.5 consequence:** do **not** add `ownership_entity_id` to PIP market tables for access
control. Ownership entities are a **PMD / TAX** concern. Defer creating `ownership_entities` as a
PIP access mechanism; PMD becomes SoR when built (Phase 5). G6 as originally written (entity scope
inside PIP) is **narrowed** — see roadmap Phase 2.5.

### Admin-managed users

- Only an **admin** may create users, disable them, and reset passwords. No self-registration.
- Phase 2.9: user admin UI + API inside PIP — additive; must not break seed login or smoke tests.
- Phase 3 / deliverable H: one human identity across PIP, PMD, TAX, DS.

### TAX — personal separated; business by admin assignment

| Tax surface | Access |
|-------------|--------|
| **Personal tax** | Belongs to that **login user**. User A never sees User B's personal tax. |
| **Business tax** | Only ownership entities / business tax profiles **assigned by an admin**. |

Personal tax is **user-scoped**. Business tax is **assignment-scoped**. This is the §14 separation
PIP does not need.

### PMD (preview — confirm in Phase 5)

Owned stock and money are entity-scoped (Personal vs Buckley's). Which users may act for which entity
defaults to the same rule as TAX business: **admin-assigned**.

### Access model by system

| System | Access model |
|--------|--------------|
| **PIP** | Shared intelligence; no entity scope |
| **TAX personal** | Per login user (hard separation) |
| **TAX business** | Admin-assigned entities only |
| **PMD** | Admin-assigned entities (assumed until Phase 5) |

---

## 8. Consequences for each phase

| Phase | Constraint imposed by this document |
|-------|-------------------------------------|
| 2.4 | `properties` gains identity columns **and** a `property_uid` that PIP does not mint itself once the registry exists. Until then PIP may mint provisionally, and the registry reconciles. |
| 2.5 | **Narrowed:** PIP does not implement entity-scoped access. Ownership-entity SoR deferred to PMD (Phase 5). Optional: document-only stub; no PIP query filters by entity |
| 2.9 | Admin-only user management in PIP; PIP reads become shared-intelligence; `user_id` retained as provenance |
| 3.1 | The registry is a separate component owned by neither PIP nor PMD |
| 3 / H | One human login profile works across PIP, PMD, TAX, DS |
| 3.3 | Reference envelopes carry a checksum so a consumer can detect source change |
| 4.3 | Hermes writes evidence and unverified facts only — never a field update, never a confirmed fact |
| 5 | PMD creates `ownership_entities` as SoR; admin assignment of users ↔ entities |
| 6 | TAX: personal profiles per user; business profiles by admin assignment; references PMD txs |
| 7 | DS persists nothing except caches with an explicit, displayed staleness |

---

## 9. Open questions

| # | Question | Needs deciding by |
|---|----------|-------------------|
| C-Q1 | Does the registry live in its own database, or as a `registry` schema inside an existing one? | Deliverable E / Phase 3.1 |
| C-Q2 | Do suburbs and municipalities become shared reference data, or does each system keep its own copy? Leaning towards each system denormalising the name, since the risk of drift is low and the coupling cost is high. | Phase 5 |
| C-Q3 | When PMD owns ownership entities, how do TAX and DS learn new entities? | Phase 5 |
| C-Q4 | Does TAX ever need to reference a PIP valuation, or only PMD ones? Affects whether PIP needs a `GET /changes` outbox at all. | Phase 6 |
| C-Q5 | **Resolved for PIP** (no entity scope). For PMD: confirm admin-assigned only vs admins-see-all. | Phase 5 |
