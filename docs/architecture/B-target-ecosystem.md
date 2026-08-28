# B — Target Ecosystem

Deliverable **B** from master plan §17. Expands `docs/ROADMAP.md` §2.1 into a statement of what the
ecosystem is *for*, what each system may and may not do, and the order in which the parts are built.

Companion to [C-domain-ownership.md](C-domain-ownership.md) (who owns what data) and
[D-integration-contracts.md](D-integration-contracts.md) (how the systems talk). This document
answers "what is each system allowed to be", the other two answer "what does it own" and "how does it
talk".

Last updated: 2026-08-16 (PMD scope expanded to a financial and portfolio engine — §1, §3.2, §3.4, §5;
TAX scope expanded earlier the same day — §3.3, §5)

---

## 1. One ecosystem, not one monolith

The system is a **personal + business property intelligence, management and tax ecosystem** for
Buckley's Dynasty Investments. It is deliberately **not** one application. Master plan §12 is the
governing instruction: *do not automatically create a shared database for everything; first determine
which system owns each entity and which merely references it.*

The split is not cosmetic. "What is Unit 12 listed at" (market intelligence), "what did we pay for
Unit 12 and who is the tenant" (operations) and "how is the rental income treated for tax" (tax) are
three different domains with three different owners, three different retention rules and three
different failure consequences. Collapsing them into one app makes every one of those concerns a
query-time filter rather than a structural boundary.

The five systems, and the one shared component:

| Code | Role | Status today |
|------|------|--------------|
| **PIP** | Property Intelligence Platform — external **market** intelligence: listings, asking-price history, comparables, deal scoring, market knowledge | Full Laravel + React app; the only backend |
| **PMD** | Property Management — system of record for **owned** stock, and the deterministic **financial and portfolio engine** over it: purchases, bonds and amortisation, tenants, leases, income, expenses, cash flow, portfolio position, scenarios and acquisition capacity ([L](L-pmd-financial-engine.md)) | Laravel API + amber React SPA (`PMD/`) |
| **TAX** | Tax intelligence — personal, business and trust **tax** profiles; versioned SARS rules, section 7C and exposure monitoring, evidence-first ([K](K-tax-engine.md)) | Vite shell only |
| **DS** | Decision/portfolio layer — read-only aggregation for a unified view | Vite shell only |
| **Hermes** | Existing AI/orchestration gateway; a **client** of PIP, never a system of record | Running at `/home/hermes/.hermes` on Contabo; zero integration |
| **Registry** | The one genuinely shared identity component: mints `property_uid` | Not built; designed in [E](E-shared-data-model.md) §3 |

---

## 2. Topology

One PostgreSQL cluster, one database per system, **no cross-database joins**. Systems read each other
only over HTTP on the Contabo loopback interface. Nothing except the SPA and its API is exposed
publicly.

```
Browser ──HTTPS──> nginx ──> PIP (php-fpm)
                     │
Hermes ──127.0.0.1───┘        (localhost only, service token)
PMD ────127.0.0.1────┘
TAX ────127.0.0.1────┘
DS ─────127.0.0.1────┘
```

- **PIP** owns `pip` database; **PMD** `pmd`; **TAX** `tax`. The registry starts as a `registry`
  schema inside `pip`, accessed only over HTTP, so it can be promoted to its own database later with
  a connection-string change (E §3.5).
- **Hermes** listens on no TCP port of its own; PIP-to-Hermes calls are localhost or an `ssh -L`
  tunnel during development.
- The transport and auth rules for these edges are [D](D-integration-contracts.md) §3–§4.

---

## 3. What each system may and may not do

The ownership matrix in [C](C-domain-ownership.md) §3 answers "who writes what". This section answers
the wider question of what behaviour each system is permitted. Every "must not" below is a testable
rule, not a style preference.

### 3.1 PIP — market intelligence

| May | Must not |
|-----|----------|
| Own listings, asking-price history, comparables, deal scores, market knowledge, market documents | Store a purchase price, a bond, a tenant, a lease, or any expense as its own fact |
| Record every market observation as `Evidence` with provenance | Update a `properties` field from Hermes output directly — AI writes evidence and unverified facts only |
| Compute financial/risk/investment scores on *market* assumptions | Mint a definitive `property_uid` once the registry exists — only provisional uids before then |
| Expose the whole intelligence pool to every authorised human (shared reads) | Enforce Personal vs Business scope — PIP has no entity scope; that lives in PMD/TAX |
| Use Ollama (default) → OpenAI (fallback) → Null, fully offline-capable | Present a zero-evidence fact as `fact` — `ConfidenceEngine` returns `unsupported` at zero evidence |

### 3.2 PMD — owned stock and the financial engine

Scope expanded 2026-08-16 from owned-property record-keeping to a **deterministic financial and portfolio
engine**. Full specification: [L-pmd-financial-engine.md](L-pmd-financial-engine.md).

| May | Must not |
|-----|----------|
| Own purchases, acquisition costs, bonds, tenants, leases, rental income, expenses, valuations (owned), property documents | Write an asking price or a market valuation as its own — that is PIP's SoR |
| Own `ownership_entities` (Personal, Buckley's Dynasty, …), which **are** the property profiles, and the per-entity access grants | Create a property record without resolving `property_uid` through the registry |
| Enforce entity-scoped access on all money and owned-property tables; let a user hold several entities and switch between them | Silently mix Personal and business rows in a query, or aggregate across entities without an `integrate` grant on each — separation is structural and tested |
| Own the **bond model**: rate history, movements, statements, and a reconstructed and projected **amortisation schedule** splitting interest, capital, additional capital and advances | Approximate amortisation mechanics where the real schedule is required, or silently adjust a schedule to match a statement (L §4.2) |
| Compute property cash flow, single-entity portfolio position, strategy statuses, acquisition capacity and scenarios, deterministically | Let AI produce a rand amount, a rate, a date or a status — AI explains figures it did not compute (L §20) |
| Model time as monthly periods, historical through projected, and label every value `ACTUAL` / `CALCULATED` / `PROJECTED` / `ASSUMED` / `WARNING` / `REQUIRES REVIEW` | Let a projection overwrite an actual, or a scenario write to a recorded bond, lease or expense (L §10.2, §11.2) |
| Hold interest, vacancy, reserve and strategy thresholds as **versioned, effective-dated data** resolved per calculation | Hard-code a rate, a vacancy assumption or a threshold in application logic, or default silently when one cannot be resolved (L §5.1) |
| Publish rental income, expenses, the **bond interest/capital split** and valuations to TAX as reference envelopes | Decide deductibility, capital-vs-revenue treatment or any other tax question — that is TAX's SoR (L §15.2) |
| Own shareholder-loan *references* where such a loan funded a property | Own a shareholder/director loan or its section 7C consequences (C §3.1) |

### 3.3 TAX — tax intelligence and exposure monitoring

Scope expanded 2026-08-16 from document classification to a **forward-looking tax exposure engine**. Full
specification: [K-tax-engine.md](K-tax-engine.md).

| May | Must not |
|-----|----------|
| Own tax profiles, tax years, classifications, treatments, tax documents | Re-key a PMD transaction amount as authoritative — it stores a reference envelope, never a copy of the money |
| Reference PMD transactions by `{system, entity, id, checksum}` | Silently follow a changed PMD amount — a checksum mismatch flags the treatment for review |
| Own **tax entities** (personal / business / trust) and per-profile access grants | Let a user reach another user's profile without a grant, or let a platform admin see every profile implicitly |
| Own the **versioned SARS rules repository** — every rate, threshold, exemption and official interest rate as dated data | Hard-code a SARS value in application logic, or fall back to a default when no rule resolves (K §4, §19) |
| Own **shareholder/director loans** and their forecasting | Own a bank bond, a property, rental income or an expense — those are PMD's SoR |
| Compute **section 7C deemed donations**, donations-exemption utilisation, interest exposure and marginal-bracket projections | Let a deemed donation increase a loan's principal — actual liability and tax calculation are separate (K §6.5) |
| Raise threshold warnings *before* a limit is reached, on configurable bands | Wait until a threshold has been exceeded to report it |
| Accept **proposed** rule changes from Hermes and cron as `PENDING_REVIEW` | Let automation activate a tax rule — activation is a human, audited action (K §13.4) |
| Recalculate future and open-year projections when a rule changes | Rewrite a completed tax year, except to flag a genuinely retrospective change for review |
| Label every value `CALCULATED` / `PROJECTED` / `WARNING` / `REQUIRES REVIEW` | Present a tax optimisation calculation as a definitive legal or tax ruling |

### 3.4 DS — decision layer

| May | Must not |
|-----|----------|
| Aggregate PIP + PMD + TAX into **cross-system** portfolio views, in memory | Persist any domain data beyond a cache |
| Cache with an explicit, rendered `as_of` staleness marker | Serve a stale money figure without a staleness label |
| Interleave timeline events from multiple systems for display | Store its own copy of another system's timeline |
| Render PMD's single-entity portfolio figures alongside PIP market valuations and TAX consequences | **Recompute** a portfolio figure PMD already computed — two engines produce two answers and no way to tell which is right (C §3.2) |

### 3.5 Hermes — orchestration, not authority

| May | Must not |
|-----|----------|
| Call PIP over localhost with a scoped service token (read, ingest) | Touch the database directly — every tool is a thin HTTP call |
| Produce `Evidence` (`source_type = hermes`) and **unverified** `KnowledgeFact`s | Update a field on `properties`, or create a *verified* fact |
| OCR beyond Tesseract, listing enrichment, research summaries | Decide a score, a deal, or a tax treatment — mathematics and humans do that |
| Research SARS sources and **propose** versioned tax-rule changes as `PENDING_REVIEW` | Activate a tax rule, or source a SARS value from anything other than SARS (K §13) |

### 3.6 Registry — identity only

| May | Must not |
|-----|----------|
| Mint and resolve `property_uid` from identity claims | Store market data, financial data or ownership — it is deliberately boring because its corruption is unrecoverable |
| Record every resolution as an auditable alias | Do fuzzy address matching — a bad merge is worse than a duplicate (E §3.3) |

---

## 4. Data flow in steady state

1. **PIP** discovers a listing, resolves it to a `property_uid`, records it as evidence plus a price
   point, and scores the deal.
2. **PMD** buys the property, resolves the *same* `property_uid`, and records purchase, bond, tenant,
   lease and expenses.
3. **TAX** polls PMD's `GET /changes`, records references (not copies) with checksums, and proposes
   treatments that a human confirms. Independently of PMD, it resolves SARS rules by tax year, computes
   section 7C exposure on the shareholder loans it owns, tracks donations-exemption utilisation, and warns
   before a threshold is reached.
4. **DS** reads all three, joins on `property_uid` and the reference envelopes, and renders a single
   portfolio view with provenance and `as_of` on every figure.
5. **Hermes** assists at each step as a client — enriching, OCR-ing, summarising — always writing
   evidence and unverified facts, never authority.

A change anywhere never cascades as a destructive overwrite. PMD correcting an amount is *detected* by
TAX via checksum, never silently absorbed. The worked example is C §6.2.

---

## 5. Build order and the critical path

The order is fixed by dependency, not preference:

```
Phase 0 ops → Phase 1 docs (this) → Phase 2 PIP hardening → Phase 3 contracts
                                                          ├→ Phase 4 Hermes
                                                          ├→ Phase 5 PMD ──┐
                                                          │                ├→ Phase 6.11-6.12 TAX + PMD data
                                                          ├→ Phase 6.0-6.10 TAX rules engine, 7C, donations
                                                          │                └→ Phase 7 DS
                                                          └────────────────── → Phase 8 discovery
```

**Revised 2026-08-16.** The TAX rules engine, loans, section 7C, donations tracking and rule-change
automation (6.0–6.10) depend on the Phase 3 contracts, not on PMD — a deemed donation needs a loan, a tax
year and a SARS official rate, none of which PMD owns. Only PMD-sourced rental/expense/bond references and
the dashboard rendering them (6.11–6.12) sit behind Phase 5.

**Revised 2026-08-16 — Phase 5 is substantially larger than "PMD CRUD".** The original Phase 5 was a
thirteen-table schema plus six build steps. With [L](L-pmd-financial-engine.md) it becomes fourteen
sub-phases: entities and grants, acquisition, the bond and amortisation engine, the period model, cash
flow, portfolio, strategy rules, acquisition capacity, scenarios, monitoring, the outbox and the dashboard.
The critical path does not move — it is still the gate everything downstream waits on — but its length
does, and Phase 7 (DS) now consumes computed PMD figures rather than raw rows.

**Critical path: Phase 2.4 (property identity) → Phase 3 (contracts) → Phase 5 (PMD).** Everything
else can slip without stalling the ecosystem. The reason is structural: until `property_uid` exists,
PMD cannot say "this owned property is the same building PIP was tracking", and until the contracts
exist, PMD/TAX/DS/Hermes cannot be written safely.

Two rules govern the sequence:

1. **Stabilise before depending.** No system is built against an unverified surface. PIP gets
   pagination, error envelopes and an OpenAPI spec (Phase 2.8) *before* any other system encodes
   assumptions about its API.
2. **Contracts before consumers.** PMD, TAX, DS and Hermes clients are generated or hand-written
   against `docs/api/openapi.yaml`, never against observed behaviour (D §9).

---

## 6. What is deliberately deferred

| Deferred | Reason | Lands in |
|----------|--------|----------|
| Cross-system single human login | Only PIP has a backend today; identity needs PMD/TAX first | Phase 3 / H |
| Webhooks for change notification | Polling an outbox is sufficient and has no delivery guarantees to get wrong | Phase 3.4 (webhooks later via Hermes) |
| Fuzzy property matching in the registry | A silent bad merge corrupts two histories at once | Never (E §3.3) |
| Listing discovery / scraping | The easiest place to poison the knowledge base; every fetch is evidence-first | Phase 8 |
| Personal/Business scope inside PIP | PIP is shared market intelligence; entity scope belongs to PMD/TAX | Never in PIP (C §7a) |
