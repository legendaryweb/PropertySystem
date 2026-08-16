# C — Domain Ownership

Deliverable **C** from master plan §17, expanding `docs/ROADMAP.md` §2.2 with per-field detail and
worked examples. This document, together with [E](E-shared-data-model.md) and
[D](D-integration-contracts.md), is the Phase 1 exit gate: it constrains every schema decision in
Phases 2 through 7.

Last updated: 2026-08-16 (PMD financial-engine ownership and access revised — see §3, §3.2, §6.2b, §7,
§7a and [L-pmd-financial-engine.md](L-pmd-financial-engine.md); TAX ownership and access revised earlier
the same day — see §3.1 and [K-tax-engine.md](K-tax-engine.md))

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
| Bond (bank, property-secured) | PMD | – | SoR | ref | ref |
| Bond statement | PMD | – | SoR | ref | ref |
| **Bond rate change** | **PMD** | – | SoR | – | ref |
| **Bond amortisation schedule** | **PMD** | – | SoR | ref | ref |
| **Financial period (time series)** | **PMD** | – | SoR | – | ref |
| **Assumption set / assumption** | **PMD** | – | SoR | – | ref |
| **Strategy rule** | **PMD** | – | SoR | – | ref |
| **Scenario and scenario result** | **PMD** | – | SoR | – | ref |
| **Portfolio calculation (single entity)** | **PMD** | – | SoR | ref | ref |
| **Acquisition-capacity projection** | **PMD** | – | SoR | – | ref |
| **Ownership-entity access grant** | **PMD** | – | SoR | – | – |
| **Shareholder / director loan** | **TAX** | – | ref | SoR | ref |
| Valuation (market) | PIP | SoR | ref | – | ref |
| Valuation (owned) | PMD | – | SoR | ref | ref |
| Document | owning system | SoR (market) | SoR (property) | SoR (tax) | ref |
| Evidence / Source | owning system | SoR | SoR | SoR | ref |
| Timeline event | owning system | SoR | SoR | SoR | ref |
| Tax profile / Tax year | TAX | – | – | SoR | ref |
| Tax treatment of a transaction | TAX | – | – | SoR | ref |
| Deduction claim | TAX | – | – | SoR | ref |
| **Tax entity** (personal / business / trust profile) | **TAX** | – | ref | SoR | ref |
| **Profile access grant** | **TAX** | – | – | SoR | – |
| **SARS tax rule version** | **TAX** | – | – | SoR | ref |
| **Donations allowance / utilisation** | **TAX** | – | – | SoR | ref |
| **Section 7C calculation** | **TAX** | – | – | SoR | ref |
| Portfolio aggregate (**cross-system**) | DS | – | – | – | derived |

### 3.1 Revisions of 2026-08-16 (TAX scope expansion)

Five rows above are new and one is split. Both changes follow from Phase 6 becoming a tax **engine**
rather than a document classifier — see [K](K-tax-engine.md).

**The loan split.** PMD keeps **bank bonds** secured over a property: operational debt, with statements to
reconcile, belonging to a property. **TAX owns shareholder/director loans**, because they are related-party
instruments whose entire significance here is tax — they drive section 7C, they consume a natural person's
donations exemption, and they create the lender's interest income. A shareholder loan has no property to
hang from and no bond statement to reconcile. Where such a loan financed a specific property, TAX records
the `property_uid` as a reference for reporting; the loan itself is not property-scoped.

**Tax entities and grants.** TAX is SoR for its own tax entities and for the grants controlling who may see
them. This **supersedes §7's "do not invent a second entity list in TAX"** and **§7a's "business tax is
admin-assigned only"** — see the revision notes in those sections. Where a TAX entity corresponds to a PMD
ownership entity, TAX holds a reference; PMD remains SoR for the operational entity and the property and
money it owns.

**SARS rule versions.** TAX owns the versioned rules repository (K §4). No other system reads or writes it.
DS may display a rule version as provenance for a figure it renders, never as a value it interprets.

### 3.2 Revisions of 2026-08-16 (PMD financial-engine scope expansion)

Ten rows above are new and one is narrowed. They follow from Phase 5 becoming a **financial and portfolio
engine** rather than an owned-property CRUD system — see [L](L-pmd-financial-engine.md).

**The financial-model rows.** A bond is not a balance, a portfolio position is not a sum of columns, and a
projection is not a snapshot. Modelling any of that requires entities PMD did not previously have: dated
rate changes, an amortisation schedule, monthly periods, versioned assumptions, configurable strategy
rules, scenarios and their results. PMD is SoR for all of them because it owns every input they consume.

**Assumptions and strategy rules are versioned data, not code.** They sit in append-only, effective-dated
tables and are resolved per calculation, exactly as TAX resolves a SARS value (K §4). A projection that
cannot name the assumption row it used is not reproducible, and an assumption baked into application logic
silently changes every historical projection the moment someone edits it (L §5.1, §17.3).

**The portfolio split — the one genuine conflict with this document as previously written.** §3 recorded
`Portfolio aggregate` as DS-derived, and [B](B-target-ecosystem.md) §3.4 says DS may not own calculations.
[L](L-pmd-financial-engine.md) §7 requires PMD to aggregate. Both are kept, by splitting the concept:

| Concept | Owner | Why |
|---------|-------|-----|
| **Single-entity portfolio calculation** — LTV, yields, equity, debt position, cash flow, capacity | **PMD** | It is not an aggregation of other systems' figures. It is a computation over PMD's own records that needs the amortisation engine, the period model and the entity's assumption set. DS cannot reconstruct that over HTTP, and an attempt would make DS a second financial engine |
| **Cross-system portfolio view** — PMD financials beside PIP market valuations and TAX consequences | **DS** | Combination and presentation only, in memory, persisted nowhere, every figure carrying its provenance and `as_of` |

DS therefore renders PMD's portfolio figures; it does not recompute them, and it does not store them.

**Ownership-entity grants.** PMD is SoR for the grants controlling who may see an ownership entity. This
**supersedes §7a's "PMD entities are admin-assigned"** and resolves **C-Q5** — see the revision note in
§7a.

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

### 6.2a A shareholder loan that funded a property (added 2026-08-16)

This example shows the new boundary from §3.1 in motion, and why the loan sits in TAX.

1. Darren lends Buckley Dynasty Investments R180,000 in August 2026 at 4% to fund Villa Sole. The loan is
   created in **TAX** — lender profile Darren (personal), borrower profile the company. TAX records the
   `property_uid` of Villa Sole as a reference so the loan can be reported against the property.
2. PMD owns the property, the purchase, the bank bond over it, the lease and the expenses. It knows nothing
   about the shareholder loan, and does not need to: no bond statement will ever mention it.
3. TAX resolves `SECTION_7C_OFFICIAL_RATE` for each period in the 2026/27 tax year, splits the year at each
   rate change, and computes a deemed donation of R6,750 against actual interest of R7,200.
4. That R6,750 consumes part of Darren's annual donations exemption for 2026/27 — resolved from the rules
   repository for that year, not hard-coded — and the threshold engine reports the resulting utilisation
   band.
5. **The loan balance stays R180,000.** The deemed donation is a donations-tax measure attributed to
   Darren; it is not owed to the company, not owed by the company, and does not accrue interest (K §6.5).
6. Rental income and expenses for Villa Sole reach TAX as PMD reference envelopes with checksums, exactly
   as in §6.2. TAX combines them with the loan interest it owns to project taxable profit.

Note the two ownerships that never blur: PMD owns what the property earns and costs; TAX owns what the
related-party financing means for tax. Neither writes the other's figures.

### 6.2b A bond rate change, followed to its edges (added 2026-08-16)

This example shows the PMD financial engine from §3.2 in motion, and where each other system does and does
not participate.

1. The bank raises the rate on the Villa Sole bond by 0.5% effective 1 October. PMD records a **new**
   `bond_rate_change` row; the previous rate row is closed off and never edited, because every historical
   interest figure was computed with it (L §4.3).
2. `BondAmortisationEngine` recomputes the schedule. October is split at the change date and the segments
   are summed — a single annualised rate would be wrong for the month (L §4.2).
3. Property cash flow for October moves from −R900 to −R1,150. Profitability and cash flow move by
   different amounts, because only the interest component of the instalment changed (L §6.1).
4. The portfolio position for **that ownership entity only** recomputes: financing cost up, debt-service
   ratio up, months-to-capacity out from 14 to 17. Personal-entity figures are untouched; there is no code
   path that sums across entities implicitly (L §7.2).
5. `StrategyRuleEngine` moves the debt-service rule from `HEALTHY` to `WATCH`, and the warning states the
   threshold and the actual value rather than the word alone (L §8.2).
6. The outbox emits a change for the bond and the affected periods. **TAX** re-reads and sees a larger
   bond-interest figure for October — a number PMD computed and TAX consumes — and re-evaluates the
   deductible interest itself. PMD says nothing about deductibility (L §15.2).
7. **PIP** is not involved at any point. The market's view of what Villa Sole is worth has not changed
   because our bank repriced our debt.
8. **DS** shows the new cash-flow figure next to PIP's market valuation and TAX's projected position,
   labels each with its source and `as_of`, and recomputes none of them.

The projection made in September — 14 months to capacity — is not deleted. It is superseded, and remains
queryable as "what we believed in September" (L §11.2).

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
| A SARS rate, threshold or exemption appears as a literal in application logic | It freezes a versioned value into code and breaks every historical tax year the moment SARS changes it (K §19) |
| Hermes or a cron job writes an `ACTIVE` tax rule | Automation may only propose `PENDING_REVIEW`; activation is a human, audited action (K §13.4) |
| A section 7C deemed donation increases the loan principal | Actual liability and tax calculation are separate concepts (K §6.5) |
| A cross-profile tax calculation runs with a missing grant, omitting one side | It produces a plausible-looking wrong number; the calculation must fail closed (K §3.3) |
| PMD decides whether an expense is tax-deductible | Deductibility is TAX's determination; PMD supplies the amount and the evidence (L §15.2) |
| A scenario run writes to a bond, a lease or an expense | A "what if" must never disturb what actually happened (L §10.2) |
| A projected figure is persisted as `ACTUAL`, or overwrites one | The two labels exist precisely so a forecast cannot become a fact by storage (L §11) |
| A cross-entity aggregate runs without an `integrate` grant on every entity | A portfolio LTV over half the debt is worse than an error; it must fail closed (L §2.4) |
| A rand amount, rate or date in PMD is produced by an LLM | Deterministic code produces every financial figure; AI explains it (L §20) |
| An interest rate, vacancy rate or strategy threshold appears as a literal in PMD logic | It makes every projection unreproducible and silently rewrites history when edited (L §5.1, §17.3) |
| DS recomputes a portfolio figure instead of rendering PMD's | Two engines, two answers, and no way to tell which is right (§3.2) |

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

> **Revised again 2026-08-16 — TAX owns its own tax entities.** The sentence above ("do not invent a
> second entity list in TAX") is superseded. PMD remains SoR for `ownership_entities` — the operational
> entity that owns property and money. **TAX is SoR for tax entities**, which are not the same thing: a
> trust with no property still needs a tax profile, a natural person is a taxpayer without being an
> ownership entity, and a user must be able to create a tax profile before PMD exists or without ever
> using PMD. Where the two correspond, the TAX entity holds a reference to the PMD ownership entity, and
> PMD stays authoritative for everything operational. The rest of §7 — PIP has no entity scope, PMD is
> SoR for ownership entities — stands unchanged. See [K](K-tax-engine.md) §2–§3.

> **Revised again 2026-08-16 — PMD ownership entities are self-service.** The sentence "business tax is
> admin-assigned" was already superseded for TAX above; the equivalent assumption for PMD (§7a's "PMD:
> admin-assigned entities") is now superseded too. PMD ownership entities are **created by the user**, with
> access by **per-entity grant**. PMD remains SoR for the entities and for the grants. See §7a and
> [L](L-pmd-financial-engine.md) §2.3.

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

### TAX — self-service profiles, per-profile grants (revised 2026-08-16)

The earlier model on this line was: personal tax per login user, business tax **admin-assigned**. That is
**superseded**. Requiring an administrator to assign every business or trust profile does not match how the
system is used — a user sets up their own personal profile, their own companies and their own trusts, and
shares a profile with a partner or an accountant when they choose to.

| Tax surface | Access |
|-------------|--------|
| **All profiles** (personal, business, trust) | Created by any authenticated user. The creator holds the `owner` grant. |
| **Sharing** | Only through an explicit grant issued by an `owner` or an `admin` grant holder. |
| **Default** | Invisible. With no grant, a profile does not list, and its ids 404 rather than 403 (D §6). |
| **Platform admin** | **Not** implicitly granted every profile. Tax data is not a shared pool the way PIP market data is. |

Grant levels:

| Grant | May |
|-------|-----|
| `owner` | Everything below, plus delete the profile and transfer ownership |
| `admin` | Read/write profile data, issue and revoke grants, activate SARS rule versions for that profile's calculations |
| `integrate` | Read, plus link this profile into another profile's calculations — the cross-entity case section 7C requires |
| `view` | Read-only |

`integrate` exists because the engine's value is cross-entity: a section 7C calculation on a
Darren → company loan needs both profiles. A user may be permitted to run that calculation without gaining
write access to the other side.

Isolation stays **structural and tested** — the four assertions in [K](K-tax-engine.md) §3.3, including
that a cross-profile calculation **fails closed** when a grant is missing rather than silently omitting one
side. This is still the §14 separation PIP does not need; only the mechanism changed, from admin assignment
to explicit grants.

### PMD — self-service ownership entities, per-entity grants (revised 2026-08-16)

The earlier model on this line was: owned stock and money are entity-scoped, and which users may act for
which entity is **admin-assigned**. That is **superseded**, and **C-Q5 is resolved** in favour of the same
model TAX uses.

The asymmetry this document previously argued for — self-service tax profiles, deliberate PMD assignment —
does not survive contact with the actual requirement. One person routinely holds a personal property
portfolio *and* one or more business portfolios, and there is no administrator standing between them and
their own assets. The thing that keeps real property and real money safe is not who performs the creation;
it is that an entity is **invisible without a grant** and that every aggregate **fails closed**.

| PMD surface | Access |
|-------------|--------|
| **All ownership entities** (personal, company, trust, partnership) | Created by any authenticated user. The creator holds the `owner` grant |
| **Sharing** | Only through an explicit grant issued by an `owner` or an `admin` grant holder |
| **Default** | Invisible. With no grant, an entity does not list, and its ids 404 rather than 403 (D §6) |
| **Platform admin** | **Not** implicitly granted every entity. Owned-property money is not a shared pool the way PIP market data is |

Grant levels are identical in name and meaning to TAX's, so a user learns one vocabulary:

| Grant | May |
|-------|-----|
| `owner` | Everything below, plus delete the entity and transfer ownership |
| `admin` | Read/write entity data, issue and revoke grants, change strategy rules and assumption sets (L §8.3, H §6b) |
| `integrate` | Read, plus include this entity in a cross-entity aggregate view or scenario |
| `view` | Read-only |

`integrate` carries the cross-entity case: "across everything I control, what is my total debt and when can
I buy again?" A user may be permitted to include an entity in that answer without gaining write access to
it. Isolation stays **structural and tested** — the five assertions in [L](L-pmd-financial-engine.md) §2.4,
including that a cross-entity aggregate fails closed rather than quietly reporting a portfolio LTV computed
over half the debt.

Grants do not propagate between systems. A `view` grant on a PMD ownership entity confers nothing on the
corresponding TAX profile, and vice versa.

### Access model by system

| System | Access model |
|--------|--------------|
| **PIP** | Shared intelligence; no entity scope |
| **TAX** (personal, business, trust) | Self-service profiles; per-profile grants `owner`/`admin`/`integrate`/`view` (revised 2026-08-16) |
| **PMD** | Self-service ownership entities; per-entity grants `owner`/`admin`/`integrate`/`view` (revised 2026-08-16) |

PMD and TAX now share one access model with two separate grant tables. They are deliberately not one table:
the entities are different concepts (§7 revision note), and a user who shares a portfolio with a partner has
not thereby shared a tax profile with them.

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
| 5 | **Revised 2026-08-16:** PMD creates `ownership_entities` as SoR with **self-service creation and per-entity grants** (§7a), and owns the financial-engine entities in §3.2 — rate changes, amortisation schedules, financial periods, versioned assumptions, strategy rules, scenarios, single-entity portfolio calculations and acquisition-capacity projections. It publishes rental income, expenses and the **bond interest/capital split** to TAX, and decides no tax question ([L](L-pmd-financial-engine.md)) |
| 6 | **Revised 2026-08-16:** TAX owns tax entities, profile grants, shareholder loans, SARS rule versions, donations allowances and section 7C calculations. Profiles are self-service with per-profile grants. It still references PMD transactions rather than re-keying them, and never hard-codes a SARS value (K §4, §19) |
| 7 | DS persists nothing except caches with an explicit, displayed staleness |

---

## 9. Open questions

| # | Question | Needs deciding by |
|---|----------|-------------------|
| C-Q1 | Does the registry live in its own database, or as a `registry` schema inside an existing one? | Deliverable E / Phase 3.1 |
| C-Q2 | Do suburbs and municipalities become shared reference data, or does each system keep its own copy? Leaning towards each system denormalising the name, since the risk of drift is low and the coupling cost is high. | Phase 5 |
| C-Q3 | When PMD owns ownership entities, how do TAX and DS learn new entities? Narrowed 2026-08-16: they learn through PMD's `GET /changes` outbox and hold references (L §21.3). What remains open is whether a TAX profile may *link itself* to a PMD entity the linking user cannot see — leaning no, since a reference that cannot be resolved is a broken reference | Phase 5.12 |
| C-Q4 | Does TAX ever need to reference a PIP valuation, or only PMD ones? Affects whether PIP needs a `GET /changes` outbox at all. | Phase 6 |
| C-Q5 | ~~Which access model does PMD use?~~ **Resolved 2026-08-16 for all three systems:** PIP has no entity scope; TAX uses self-service profiles with per-profile grants; **PMD uses self-service ownership entities with per-entity grants** (§7a, L §2.3). A platform admin is implicitly granted nothing in either PMD or TAX | Resolved |
| C-Q6 | Should a TAX tax entity be *required* to reference a PMD ownership entity once PMD exists, or may the two lists diverge permanently? Divergence is currently allowed, since a taxpayer need not own property — and confirmed from the PMD side (L §2.5): an ownership entity need not have a tax profile either. | Phase 6.11 |
| C-Q7 | Are `sars_tax_rules` rows global to the installation or scoped per owner? Global matches reality (one SARS) but couples unrelated users to one approval queue. Tracked as K-Q4. | Phase 6.2 |
