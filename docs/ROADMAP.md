# PropertySystem — Detailed Development Roadmap

Development Principals KISS & SOLID

Companion to `docs/memory/Property-Intelligence-Ecosystem-Master-Project-Plan.pdf`.
This document is deliverable **J (Development Roadmap)** from master plan §17, and carries enough detail
to hand any phase to an engineer or agent without further interpretation.

Last updated: 2026-08-18
Status legend: **DONE** / **IN PROGRESS** / **NOT STARTED** / **BLOCKED** — **DS** = completed by the DeepSeek agent in this development cycle (2026-08-14)

---

## 0. How to read this document

- **Track A (DevOps)** = servers, git, environments, deployment, backups, database provisioning.
- **Track B (Engineering)** = domain code, schemas, contracts, docs A–J, UI.
- Every phase has: **objective**, **concrete work items** (with real file paths), **acceptance criteria**, and an **exit gate**. Do not start a phase until the previous exit gate is met, unless the phase is marked parallel-safe.

---

## 1. Where we actually are today

### 1.1 Systems

| System | State | Location |
|--------|-------|----------|
| **PIP** | Working application, incomplete feature set | `PIP/` |
| **PMD** | Laravel API + amber SPA (owned stock, bonds, cash flow, portfolio) | `PMD/` |
| **TAX** | Vite shell only, no backend, no schema. **Scope expanded 2026-08-16** to a versioned SARS rules engine with section 7C and exposure monitoring — see [`K-tax-engine.md`](architecture/K-tax-engine.md) | `TAX/` |
| **DS** | Vite shell only, no backend, no schema | `DS/` |
| **Hermes** | Running, zero integration with PIP | `/home/hermes/.hermes` on Contabo |
| **Shared UI** | `@property-system/ui` (Button, Input, Layout, Typography, tokens) | `packages/ui/` |

### 1.2 PIP backend — what exists

**23 migrations → 29 tables live.** Domain tables:

`municipalities`, `suburbs`, `developers`, `managing_agents`, `body_corporates`, `estate_agents`,
`complexes`, `properties`, `documents`, `evidence`, `knowledge_facts`, `fact_evidence`,
`observations`, `timeline_events`, `inspections`, `calculation_snapshots`, `ai_response_cache`,
`ocr_cache`, `deals`, `listing_price_points`

**20 Eloquent models** in `PIP/backend/app/Models/`.

**Domain engines** in `PIP/backend/app/Domain/`:

| Engine | File | Wired? |
|--------|------|--------|
| Financial (SA bond, yield, transfer duty) | `Financial/SaFinancialCalculator.php` | Yes |
| Risk (8 weighted categories) | `Risk/RiskEngine.php` | Yes |
| Investment (weighted score, risk penalty) | `Investment/InvestmentEngine.php` | Yes |
| **Confidence** | `Confidence/ConfidenceEngine.php` | Yes — Phase 2.1 |

**Services** in `PIP/backend/app/Services/`: `Ai/AiDecisionPipeline`, `Ai/RuleEngine`, `Ai/PromptBuilder`,
`Deal/DealEngineService`, `CalculationService`, `Ingestion/IngestionPipeline` (+ `ManualNoteHandler`,
`PropertyListingHandler`, `PdfDocumentHandler`), `Knowledge/{Knowledge,Evidence,Observation,Timeline}Service`,
`ListingPriceHistoryService`, `EntitySearchService`.

**Infrastructure**: `Ai/{Ollama,OpenAi,Null}Provider`, `Ocr/{Tesseract,Null}OcrProvider`, `Search/OpenSearchIndexer`.

**Jobs**: `IndexEntityJob`, `IngestDocumentJob`, `RunDealScanJob` (scheduled 07:00 daily), `SendDealDigestJob`.

**API** — all under `/api/v1`, Sanctum session auth (`PIP/backend/routes/api.php`):

```
POST   /auth/login                         (public)
POST   /auth/logout
GET    /auth/user
GET    /dashboard/summary
GET    /knowledge/facts
POST   /knowledge/facts
GET    /knowledge/facts/{id}
GET    /knowledge/facts/{id}/evidence
CRUD   /evidence
CRUD   /observations
GET    /timeline/{entityType}/{entityId}
POST   /timeline
CRUD   /properties  /complexes  /suburbs  /municipalities
CRUD   /developers  /managing-agents  /body-corporates  /estate-agents  /inspections
GET    /properties/{property}/price-history
GET    /documents            GET /documents/{id}
POST   /ingest
POST   /calculations/{financial|risk|investment}/{property}
GET    /deals                GET /deals/{id}
PATCH  /deals/{id}/dismiss
POST   /deals/{id}/rescore   POST /deals/{id}/explain
GET    /search?q=
POST   /ai/complete
```

### 1.3 PIP frontend — what exists

Routes in `PIP/frontend/src/App.tsx`: `/login`, `/` (dashboard), `/properties`, `/properties/:id`,
`/deals`, `/deals/:id`, `/knowledge`, `/knowledge/:type/:id`, `/ingest`, `/search`, `/documents/:id`.

Sanctum cookie auth via `src/api/client.ts`; typed endpoint wrappers in `src/api/endpoints.ts`.

### 1.4 Confirmed gaps (each one becomes a work item below)

| # | Gap | Evidence |
|---|-----|----------|
| G1 | `ConfidenceEngine` fully implemented but never instantiated anywhere | `app/Domain/Confidence/ConfidenceEngine.php` |
| G2 | Deal notifications cannot be disabled. **Corrected 2026-08-12:** `DEAL_NOTIFY_ENABLED` does not exist anywhere in the repo — not in `.env.example`, not in `config/deal.php`, not in code. `DealEngineService::notify()` fires unconditionally once thresholds pass | `config/deal.php`, `DealEngineService:140` |
| G3 | `OpenSearchIndexer::deleteEntity()` and `EntitySearchService::delete()` exist with **zero callers**; 11 controllers define `destroy()` and none touch the index | `app/Infrastructure/Search/OpenSearchIndexer.php` |
| G4 | Document indexing gap. **Corrected 2026-08-12:** `DocumentController` has only `index`/`show` — there is *no* document creation endpoint to hook. Documents are created by `Ingestion/PdfDocumentHandler` via `POST /ingest`, and `IngestionPipeline` already dispatches `IndexEntityJob` when the handler returns `entity_type`/`entity_id`. The fix belongs in the handler. The controller does carry a stale unused `IndexEntityJob` import | `Ingestion/PdfDocumentHandler.php`, `IngestionPipeline:36` |
| G5 | **No property identity fields** — `properties` has no erf number, scheme number, unit number, or `external_id`; dedupe and cross-system linking are impossible | `database/migrations/..._create_properties_table.php` |
| G6 | **Ownership-entity access in PIP — deferred.** PIP is shared intelligence with no Personal/Business scope. Entity SoR + scoping land in **PMD (Phase 5)**. *Revised 2026-08-16:* both PMD and TAX use **self-service profiles with per-profile/per-entity grants**, not admin assignment (C §7a, K §3, L §2.3). Original G6 ("every table keys on user_id; no ownership entity") remains true as a *schema observation*, but fixing it inside PIP Phase 2 is **cancelled** | C §7a, Phase 2.5 narrowed |
| G7 | **PostGIS is entirely unadopted.** Only the Docker image references it — no spatial column, no spatial index, no PHP spatial package, no spatial query anywhere in `app/`. `latitude`/`longitude` are plain `decimal(10,7)`. Phase 2.6 is a from-scratch adoption, not an improvement — **resolved 2026-08-14 (Phase 2.6)**: `location geography(Point,4326)` + GiST indexes on `properties`/`complexes`, `scopeWithinRadius` | properties migration, `composer.json` |
| G8 | No geocoding service — lat/lng only populated if supplied — **resolved 2026-08-14 (Phase 2.6)**: `GeocoderInterface` + `NullGeocoder`, `GeocodingService` fills missing coords on create | no geocoder in `app/` |
| G9 | No listing discovery/scraping — `property_listing` ingest expects a hand-built payload | `Ingestion/PropertyListingHandler.php` |
| G10 | No comparable-sales / rental-estimate engine, despite master plan §3 requiring both | `app/Domain/` |
| G11 | Zero Hermes integration | no match for "hermes" in `PIP/` |
| G12 | No frontend test runner at all — **resolved 2026-08-14** (Vitest + Testing Library, Phase 2.7) | `PIP/frontend/package.json` |
| G13 | No feature tests for deals, ingest, search, auth — **resolved 2026-08-14** (Phase 2.7) | `PIP/backend/tests/` |
| G14 | `openai-php/laravel` installed but unused (raw `Http` facade instead) | `composer.json` vs `OpenAiProvider` |
| G15 | No API versioning/deprecation policy, no OpenAPI spec — OpenAPI now exists (Phase 2.8); in-code versioning/`Deprecation`/`Sunset` headers remain for Phase 3 | `routes/api.php`, `docs/api/openapi.yaml` |

### 1.5 Additional gaps found during Phase 1 discovery (2026-08-12)

| # | Gap | Evidence |
|---|-----|----------|
| G16 | `PropertyListingHandler::handle()` calls `Property::create()` unconditionally — ingesting the same listing twice creates a duplicate property with its own price history | `Ingestion/PropertyListingHandler.php:34` |
| G17 | `DocumentController` carries a stale unused `IndexEntityJob` import | `DocumentController.php:7` |
| G18 | Financial modelling assumptions (estimated rent, deposit, bond rate, term, insurance, vacancy, maintenance, management) live in unvalidated `property.metadata` JSON with hardcoded fallbacks | `DealEngineService:104-119` |
| G19 | `SaFinancialCalculator::projectCashFlows()` opens the series with a fixed **−50,000** outflow regardless of actual deposit and transfer costs, so IRR does not reflect capital deployed | `SaFinancialCalculator.php:131` |
| G20 | Search index lifecycle ignores soft delete, restore and force delete — most entities use `SoftDeletes`, so "deleted" is not a single event — **resolved 2026-08-15 (Phase 2.3)**: soft delete removes the entity from the index (`destroy()` → `EntitySearchService::delete()` on all 11 controllers, `SearchIndexLifecycleTest`); restore and force-delete are not exposed as API routes, so there is no re-index path to wire in Phase 2 — they land with restore/forceDelete endpoints in a later phase | `app/Models/`, `app/Http/Controllers/Api/V1/` |
| G21 | The `Actions` layer is partial (4 actions for ~21 controllers), contradicting the uniform pipeline described in `PIP/docs/architecture.md` | `app/Actions/` |
| G22 | **No pagination anywhere.** Every `index()` calls `->get()` and returns every row the caller owns. Response size is unbounded and any client written today encodes that assumption — **resolved 2026-08-14 (Phase 2.8)** | all controllers in `app/Http/Controllers/Api/V1/` |
| G23 | `withExceptions()` in `bootstrap/app.php` is empty — no standard error envelope, no machine-readable error codes — **resolved 2026-08-14 (Phase 2.8)** | `bootstrap/app.php:18` |

**G22 must be fixed before another system depends on the API surface**, and it is a breaking change to
the SPA, so it ships opt-in first (see `docs/architecture/D-integration-contracts.md` §5.2).

### 1.6 TAX engine gaps (registered 2026-08-16)

These are not defects in existing code — there is no TAX code. They are the confirmed absences that the
expanded Phase 6 exists to close, registered here so the gap numbering stays continuous. Each maps to a
sub-phase and to a section of [`K-tax-engine.md`](architecture/K-tax-engine.md).

| # | Gap | Lands in |
|---|-----|----------|
| G24 | **No SARS tax-rules repository.** No `sars_tax_rules` table, no rule catalogue, nowhere for a SARS rate/threshold/exemption to live as versioned data | 6.2 (K §4) |
| G25 | **No rule-version resolution.** Nothing resolves "the value that applied on this date / in this tax year", so a historical calculation would silently use today's numbers | 6.2 (K §4.3) |
| G26 | **No section 7C engine.** No deemed-donation calculation, no rate-period splitting, no connected-person determination | 6.4 (K §6) |
| G27 | **No donations allowance tracker.** No per-natural-person annual-exemption utilisation, so nothing can say how much exemption is left | 6.5 (K §7) |
| G28 | **No threshold/warning engine.** No configurable buffer bands, so a threshold can only be reported after it is breached | 6.5 (K §8) |
| G29 | **No Hermes SARS research path.** Hermes has no SARS scanner, no source verification, no `PENDING_REVIEW` proposal queue and no `tax:rules:propose` ability | 6.8 (K §13) |
| G30 | **No TAX cron.** Only PIP schedules anything (`RunDealScanJob`, 07:00 daily). No daily source check, no monthly official-rate check, no annual post-Budget refresh | 6.9 (K §14) |
| G31 | **No self-service tax profiles or access grants.** C §7a assumed admin-assigned business profiles; the required model is user-created profiles with per-profile grants | 6.1 (K §3) |

### 1.7 PMD financial-engine gaps (registered 2026-08-16)

As with §1.6, these are not defects in existing code — there is no PMD code, only a Vite shell of three
files and an empty `pmd` database. They are the confirmed absences that the expanded Phase 5 exists to
close, registered here so the gap numbering stays continuous. Each maps to a sub-phase and to a section of
[`L-pmd-financial-engine.md`](architecture/L-pmd-financial-engine.md).

| # | Gap | Lands in |
|---|-----|----------|
| G32 | **No ownership entities or entity grants.** Nowhere for "Personal" and "Buckley's Dynasty" to exist as separate portfolios, and no per-entity access model — so the master plan §14 separation has nowhere to live | 5.1 (L §2) |
| G33 | **No acquisition cost basis.** No purchase, transfer, registration or legal-cost capture, so every yield would be computed against a purchase price rather than what the property actually cost | 5.3 (L §3.1) |
| G34 | **No bond model beyond a balance.** No rate history, no movements, no advances, no statements — the original Phase 5 `bonds` table held principal, rate, term and start date only | 5.4 (L §4.1) |
| G35 | **No amortisation engine.** Nothing reconstructs or projects a schedule, and nothing splits a repayment into interest, capital and additional capital — which TAX needs and the portfolio depends on | 5.4 (L §4.2) |
| G36 | **No time-series model.** The original Phase 5 was snapshot-only, so a mid-year rate change, a special levy and a vacancy could not coexist in one projection | 5.5 (L §12) |
| G37 | **No versioned assumptions.** No effective-dated store for interest, vacancy, reserve or growth assumptions, so a projection could not name its own basis and could not be reproduced | 5.6 (L §5.1, §17.3) |
| G38 | **No property cash-flow engine.** Nothing computes NOI, financing cost and net cash flow, and nothing distinguishes profitability from cash flow | 5.7 (L §6) |
| G39 | **No portfolio engine.** No per-entity totals, LTV, yields, debt-service ratio or equity position | 5.8 (L §7) |
| G40 | **No strategy rules or statuses.** No configurable reserve, LTV, yield or debt-service targets, so nothing can say whether the portfolio is healthy | 5.9 (L §8) |
| G41 | **No acquisition-capacity engine.** The system could not answer "when can we buy the next one?" — the question the portfolio exists to serve | 5.10 (L §9) |
| G42 | **No scenario engine.** No "what if rates rise / rent falls / we accelerate the bond / we buy another" modelling | 5.11 (L §10) |
| G43 | **No performance monitoring.** No deterministic detection of arrears, expense increases, special levies, rate changes, cash-flow deterioration or unreconciled statements | 5.12 (L §13) |
| G44 | **No value labelling.** Nothing distinguishes `ACTUAL` from `PROJECTED` or `ASSUMED`, so a forecast could be stored and displayed as a fact | 5.5 (L §11, E §6) |
| G45 | **No PMD outbox or material-field definitions.** TAX cannot poll PMD, and without per-entity checksums a changed expense could not be detected (E §4.2) | 5.13 (L §21.3) |

**G5 and G6 are the two structural blockers.** Neither PMD nor TAX can be built correctly until both are resolved, because there would be no way to say "this PMD property is the same building PIP was tracking" or "this expense belongs to the business, not to me personally."

---

## 2. Target architecture

### 2.1 Runtime topology

```mermaid
flowchart TB
  subgraph contabo [Contabo 169.58.168.18 bare metal]
    nginx["nginx :80/:443"]
    fpm["php8.3-fpm"]
    redis[("Redis")]
    hermes["Hermes Agent gateway"]
    subgraph cluster [PostgreSQL 16 single cluster]
      pipdb[("pip")]
      pmddb[("pmd")]
      taxdb[("tax")]
    end
  end
  browser["Browser SPA"] --> nginx --> fpm
  fpm --> pipdb
  fpm --> redis
  hermes -->|"localhost REST + service token"| nginx
  fpm -->|"async enrichment jobs"| hermes
```

One cluster, one database per system, **no cross-database joins**. Systems read each other only over HTTP contracts.

### 2.2 Domain ownership matrix (master plan §12)

`SoR` = system of record (owns writes). `ref` = stores a foreign reference only.

| Entity | SoR | PIP | PMD | TAX | DS |
|--------|-----|-----|-----|-----|-----|
| Person | PMD | – | SoR | ref | ref |
| Organisation / Business | PMD | – | SoR | ref | ref |
| **Ownership Entity** (Personal, Buckley's Dynasty, future) | PMD | – | SoR | ref | ref |
| **Property (physical)** | **Registry** (see §2.3) | ref | ref | – | ref |
| Property Listing | PIP | SoR | – | – | ref |
| Asking-price history | PIP | SoR | – | – | ref |
| Complex / Body Corporate | PIP (market) → PMD (owned) | SoR | ref | – | ref |
| Comparable sales | PIP | SoR | – | – | ref |
| Deal / investment score | PIP | SoR | – | – | ref |
| Purchase price / transfer | PMD | – | SoR | ref | ref |
| Tenant | PMD | – | SoR | – | ref |
| Lease | PMD | – | SoR | ref | ref |
| Rental income | PMD | – | SoR | ref | ref |
| Expense (levy, rates, repair, insurance) | PMD | – | SoR | ref | ref |
| **Bond (bank, property-secured)** | PMD | – | SoR | ref | ref |
| **Bond rate change / amortisation schedule** | PMD | – | **SoR** | ref | ref |
| **Financial period (time series)** | PMD | – | **SoR** | – | ref |
| **Assumption set / strategy rule** | PMD | – | **SoR** | – | ref |
| **Scenario and scenario result** | PMD | – | **SoR** | – | ref |
| **Portfolio calculation (single entity)** | PMD | – | **SoR** | ref | ref |
| **Acquisition-capacity projection** | PMD | – | **SoR** | – | ref |
| **Ownership-entity access grant** | PMD | – | **SoR** | – | – |
| **Shareholder / director loan** | **TAX** | – | ref | **SoR** | ref |
| Valuation | PMD owned / PIP market | SoR (market) | SoR (owned) | ref | ref |
| Document | **owning system** | SoR (market docs) | SoR (property docs) | SoR (tax docs) | ref |
| Evidence / Source | owning system | SoR | SoR | SoR | ref |
| Tax Profile / Tax Year | TAX | – | – | SoR | ref |
| Tax classification of a transaction | TAX | – | – | SoR | ref |
| **Tax entity (personal / business / trust profile)** | **TAX** | – | ref | **SoR** | ref |
| **Profile access grant** | **TAX** | – | – | **SoR** | – |
| **SARS tax rule version** | **TAX** | – | – | **SoR** | ref |
| **Donations allowance / utilisation** | **TAX** | – | – | **SoR** | ref |
| **Section 7C calculation** | **TAX** | – | – | **SoR** | ref |
| Portfolio aggregate views (**cross-system**) | DS | – | – | – | SoR (derived only) |

**Rule:** TAX never re-keys a PMD transaction. It stores `{system: "pmd", transaction_id: N}` plus its own
tax treatment, tax year, and confidence. If PMD changes the amount, TAX must detect the change and flag it.

**Revised 2026-08-16 — the loan split.** PMD stays SoR for **bank bonds** secured over a property: they
are operational debt with statements, and they belong to the property. **TAX becomes SoR for
shareholder/director loans**, because they are related-party instruments whose entire purpose in this
ecosystem is tax: they drive section 7C, they consume a natural person's donations exemption, and they
create the lender's interest income. A shareholder loan has no property to hang from and no bond
statement to reconcile.

**Revised 2026-08-16 — tax entities and grants.** TAX is SoR for its own tax entities and for the grants
that control who may see them. This supersedes C §7's "do not invent a second entity list in TAX" and
C §7a's "business tax is admin-assigned only": profiles are **user-created**, and access is by
**per-profile grant** (`owner` / `admin` / `integrate` / `view`). Where a tax entity corresponds to a PMD
ownership entity, TAX holds a reference to it — PMD remains SoR for the operational entity and the
property/money it owns. Full model: [`K-tax-engine.md`](architecture/K-tax-engine.md) §3.

**Revised 2026-08-16 — PMD becomes a financial engine, and eight rows follow.** Phase 5 is no longer
owned-property CRUD; it is the deterministic financial and portfolio model of owned stock
([`L-pmd-financial-engine.md`](architecture/L-pmd-financial-engine.md)). Modelling a bond properly requires
dated rate changes and an amortisation schedule; modelling time requires periods; modelling the future
requires versioned assumptions, strategy rules, scenarios and capacity projections. PMD is SoR for all of
them because it owns every input they consume.

**Revised 2026-08-16 — the portfolio split.** The `Portfolio aggregate` row above previously made DS the
sole owner of any portfolio view. That is narrowed to **cross-system** views. A **single-entity** portfolio
calculation — LTV, yields, equity, cash flow, capacity — is PMD's, because it is a computation over PMD's
own records requiring the amortisation engine, the period model and the entity's assumptions, none of which
DS can reconstruct over HTTP. DS renders those figures; it never recomputes them and never persists them
(C §3.2).

**Revised 2026-08-16 — PMD entities are self-service.** Ownership entities **are** the property profiles,
and one user routinely holds several (a personal portfolio and one or more business ones). They are
user-created, with access by per-entity grant (`owner` / `admin` / `integrate` / `view`), invisible without
one, and a view combining entities requires `integrate` on each and **fails closed** otherwise. This
supersedes "PMD: admin-assigned entities" and resolves **C-Q5** (C §7a, L §2.3).

### 2.3 Property identity — the decision that unblocks everything

PIP says "Unit 12, Die Hoewes Park Estate is listed at R1.1m." PMD says "we bought Unit 12 for R1.05m."
Today nothing connects those rows. Three options:

| Option | Mechanism | Pros | Cons |
|--------|-----------|------|------|
| **A. Registry service (recommended)** | Small shared `registry` schema minting a `property_uid` (UUID) keyed on deed/erf identifiers; PIP and PMD both store `property_uid` | Single truth for identity; no duplicate ownership; survives re-listing | One more moving part |
| B. PIP is identity master | PMD stores `pip_property_id` | No new component | Makes PMD depend on a market system for owned-stock identity; breaks if property was never in PIP |
| C. Natural key matching | Match on erf/scheme/unit strings at query time | Nothing to build | Fragile; SA address data is messy; guarantees duplicates |

**Decided 2026-08-12: Option A.** Requires adding real identity columns to PIP first (G5):
`erf_number`, `scheme_name`, `scheme_number`, `unit_number`, `title_deed_number`, `external_source`, `external_id`, `property_uid`.

Full design — schema, resolution rules, merge handling, and how PIP mints provisional uids before the
registry exists — is in [`docs/architecture/E-shared-data-model.md`](architecture/E-shared-data-model.md) §3.
**Registry location decided:** a `registry` schema inside the `pip` database for Phase 3.1, accessed
only over HTTP and never by foreign key, so it can be promoted to its own database later with a
connection-string change.

### 2.4 Tax rules are data, not code (added 2026-08-16)

The equivalent structural decision for TAX. A SARS rate, threshold or exemption appearing as a literal in
application logic is a defect, for two reasons: SARS changes them, and a historical tax year must keep
calculating with the value that applied *then*.

```
// Bad — frozen into logic; breaks every historical year the moment SARS changes it
if (donation > 150000) { … }

// Good — resolved per tax year from a versioned repository
taxRules.get("DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION", taxYear)
taxRules.getOfficialInterestRate(currency, date)
taxRules.getPersonalIncomeTaxBracket(taxYear, taxableIncome)
```

R150,000 is the **2026/27 natural-person donations exemption**. It is not a permanent section 7C
threshold, and it is not the personal interest exemption — those are three different things that a
hard-coded constant quietly conflates.

Every SARS value lives in an append-only `sars_tax_rules` table with an effective-date range, a SARS
source URL, a retrieval timestamp and an approval record. Values are superseded, never overwritten, so a
2024/25 calculation is reproducible after a 2026/27 update.

**The automation guardrail.** Research and scheduling may *propose* a rule change; only a human
*activates* one:

```mermaid
flowchart TB
  cron["Cron scheduler"] --> scanner["Hermes SARS source scanner"]
  scanner --> verify["Source verification"]
  verify --> extract["Rule extraction"]
  extract --> compare["Rule comparison"]
  compare --> pending["Pending rule change (PENDING_REVIEW)"]
  pending --> approve["Administrator approval"]
  approve --> repo["Versioned tax rules repository"]
  repo --> engine["Tax calculation engine"]
  engine --> risk["Risk / threshold engine"]
  risk --> dash["Dashboard + notifications"]
```

**Hermes must not modify production tax rules. Cron must not modify production tax rules.** Both may only
create `PENDING_REVIEW` rows; only a verified, human-approved rule becomes `ACTIVE`. This is the tax-domain
form of the Phase 4.3 guardrail ("Hermes output is evidence, never a confirmed fact") and of G's governing
principle, *maths decides; AI explains*. Full specification:
[`K-tax-engine.md`](architecture/K-tax-engine.md) §4, §13, §19.

### 2.5 Portfolio assumptions are data, not code (added 2026-08-16)

The equivalent structural decision for PMD. An interest-rate assumption, a vacancy rate, a maintenance
reserve or a target LTV appearing as a literal in application logic is a defect, for three reasons: the
value changes, a projection must be able to state the basis it used, and a historical projection must
remain reproducible after the assumption moves.

```
// Bad — the reader of the output cannot see the basis, and editing it silently rewrites history
$projectedRate = 0.1175;
if ($ltv > 0.70) { … }

// Good — resolved per entity and effective date, and reported alongside the figure
$rate = $assumptions->get('BOND_PROJECTION_RATE', $entity, $asAt);
$target = $strategy->get('TARGET_LTV', $entity, $asAt);
```

Assumption sets and strategy rules live in append-only, effective-dated tables scoped to an ownership
entity. Values are superseded, never overwritten. Every calculation records the **row ids** it resolved as
well as its own engine version, so a figure produced last quarter can be re-derived from the values and the
logic that produced it. An assumption that cannot be resolved **throws** rather than defaulting — a silent
default produces a confident wrong projection, which is exactly the failure §2.4 guards against for SARS
values.

Changing an assumption or a threshold is therefore a privileged, attributable, human action: no service
token holds `pmd:admin`, and no AI path may set one (H §6b, G §6.8). Full specification:
[`L-pmd-financial-engine.md`](architecture/L-pmd-financial-engine.md) §5.1, §8.3, §17.3.

**Actual is not projected.** Every PMD figure carries one of six labels — `ACTUAL`, `CALCULATED`,
`PROJECTED`, `ASSUMED`, `WARNING`, `REQUIRES REVIEW` (E §6) — and a projection may never overwrite a
recorded fact. Superseded projections are retained, so "what did we think would happen?" stays answerable
(L §11).

---

## 3. Phase plan

### Phase 0 — Operational recovery (Track A) — **DONE**

| Item | Result |
|------|--------|
| Live site restored | Apache disabled, nginx started; PIP reachable at `http://169.58.168.18/` |
| Git recovered | `origin` → SSH, `main` synced, vite-alias branch merged, 10 stale `cursor/*` branches deleted |
| Deploy provenance | `/opt/propertysystem` is a git tree; `scripts/deploy.sh`, `scripts/sync-to-contabo.sh` |
| Backups | `/usr/local/sbin/backup-postgres.sh` nightly 02:15, 14-day rotation, covers `pip pmd tax` |
| Env contract | `PIP/.env.example` canonical; `PIP/docs/env.md` live-vs-local table |
| Local stack | Lean Compose (postgres, redis, app, nginx, frontend); OpenSearch/workers/ollama behind profiles |
| Cluster DBs | `pip`, `pmd`, `tax` + roles, local and live |
| Smoke | 11/11 local, 11/11 live |

**Outstanding Track A follow-ups** (small, not blocking Track B):
- ~~OPS-1 GitHub deploy key on Contabo so the box can `git pull`~~ — **done 2026-08-15**: read-only deploy key as `pip`; `deploy.sh` fetches `origin/$DEPLOY_REF`
- OPS-2 Domain + HTTPS via Certbot — **deferred**: personal VPS stays on bare IP `http://169.58.168.18/` for now; still required before any wider/shared use
- ~~OPS-3 Rotate `pmd`/`tax` bootstrap passwords~~ — **done 2026-08-15**: `scripts/rotate-pmd-tax-passwords.sh` (live + local); secrets in `LOCAL_MEMORY.md`
- ~~OPS-4 `.env` drift check in `deploy.sh`~~ — **done 2026-08-15**: `scripts/check-env-drift.sh`, wired into `deploy.sh`
- ~~OPS-5 Install the `postgis` extension on the live cluster~~ — **done 2026-08-14**: `postgresql-16-postgis-3` (3.4.2) + `CREATE EXTENSION postgis` in `pip`
- ~~Contabo deploy of Phase 2.4 identity + 2.6 geography migrations~~ — **done 2026-08-15** (§7 item 8)
- ~~Phase 2 merge to `origin/main` + first Contabo git-pull deploy~~ — **done 2026-08-15** (PR #11 / #12; live on `main`)

---

### Phase 1 — Architecture discovery deliverables (Track B) — **DONE**

**A, C, D, E written 2026-08-12; B, F, G, H, I, J written 2026-08-14 (DS)** — the exit gate (C, D, E) is met pending sign-off, and the full deliverable set (A–J) is complete.

Master plan §16/§17 demand a written discovery report before significant change. Much is now known; write it down.

**Deliverables**, all under `docs/architecture/`:

| ID | File | Content |
|----|------|---------|
| A | `A-current-pip-architecture.md` | **DONE** — table-by-table schema, model relationships, request lifecycle, engine formulas, caching layers, verified gap register |
| B | `B-target-ecosystem.md` | **DONE (DS)** — §2.1 topology expanded; what each system may and may not do |
| C | `C-domain-ownership.md` | **DONE** — §2.2 matrix expanded with per-field detail and worked examples |
| D | `D-integration-contracts.md` | **DONE** — endpoint shapes, auth, error envelope, idempotency, versioning, change notification |
| E | `E-shared-data-model.md` | **DONE** — `property_uid` registry design, resolution rules, reference envelope |
| F | `F-document-architecture.md` | **DONE (DS)** — Storage layout, checksum dedupe, original-preservation rule, OCR-as-derived-data |
| G | `G-ai-architecture.md` | **DONE (DS)** — Rules → cache → Ollama → OpenAI → Null chain; Hermes responsibilities; what AI may never decide |
| H | `H-security-model.md` | **DONE (DS)** — Personal vs business separation, service tokens, ability scopes, localhost-only surfaces |
| I | `I-migration-strategy.md` | **DONE (DS)** — How PIP evolves without breaking live data; expand-migrate-contract pattern |
| J | `J-roadmap.md` | **DONE (DS)** — Pointer to this file (see `docs/architecture/README.md`) |
| K | [`K-tax-engine.md`](architecture/K-tax-engine.md) | **PROPOSED 2026-08-16** — added outside the original A–J set. TAX engine: versioned SARS rules, section 7C, donations-tax thresholds, exposure warnings, Hermes/cron rule research. Normative for Phase 6 |

**Acceptance:** each document reviewed against the live schema, no aspirational claims about code that does not exist.
**Exit gate:** C, D, and E signed off — these three constrain every later phase.
**Parallel-safe:** yes, can run alongside Phase 2.

---

### Phase 2 — PIP hardening (Track B) — **DONE**

Objective: make PIP trustworthy before other systems depend on it. No new domains.

**2.1 Wire the Confidence engine (G1) — DONE 2026-08-14 (DS)**
- Inject `ConfidenceEngine` into `Services/Knowledge/KnowledgeService.php`
- Compute on fact create/update from `confidence`, `verification_status`, `source_count`, `evidence_count`, `last_verified_at`
- Expose `presentation_level` (`fact` / `likely` / `uncertain` / `speculative` / `unsupported`) through `KnowledgeFactResource`
- Frontend: `ConfidenceBadge.tsx` **already exists** and is used on property detail, entity detail and deal detail. It currently renders High/Medium/Low from the raw number; change it to render `presentation_level`
- *Acceptance:* a fact with zero evidence can never present as `fact`; unit test covers all five levels
- **Scope note (2026-08-12):** smaller than it appears. `ConfidenceEngine::presentationLevel()` already returns `unsupported` whenever evidence count is zero, so the stated acceptance criterion is satisfied by the engine as written. The work is wiring and the badge change, not new logic

**2.2 Honour `DEAL_NOTIFY_ENABLED` (G2) — DONE 2026-08-14 (DS)**
- Add `DEAL_NOTIFY_ENABLED` to `PIP/.env.example` (via Ops) and a `notify_enabled` key to `config/deal.php` — **neither exists today**
- Read `config('deal.notify_enabled')` in `Services/Deal/DealEngineService.php` before both `notify()` and the `SendDealDigestJob` dispatch in `runDailyScan()`
- *Acceptance:* feature test proves no notification dispatched when disabled

**2.3 Search index lifecycle (G3, G4) — DONE 2026-08-14 (DS)**
- Call `EntitySearchService::delete()` from each `destroy()` in `app/Http/Controllers/Api/V1/`
- Dispatch `IndexEntityJob` after document creation
- *Acceptance:* deleting a property removes it from `/search` results (test with SQL fallback and with OpenSearch profile)

**2.4 Property identity columns (G5, G16) — structural — DONE 2026-08-12**
- ✅ Migration `2026_08_12_000001_add_identity_columns_to_properties_table.php` adds `erf_number`, `scheme_name`, `scheme_number`, `unit_number`, `title_deed_number`, `external_source`, `external_id`, `property_uid` (uuid, unique, nullable)
- ✅ **Partial** unique index on `(external_source, external_id)` — `WHERE external_source IS NOT NULL AND external_id IS NOT NULL AND deleted_at IS NULL`, so null identifiers do not collide and a soft-deleted property does not block re-ingest. Valid on both PostgreSQL and SQLite (tests run on SQLite)
- ✅ Supporting index on `(scheme_number, unit_number)` for future registry lookups
- ✅ Provisional `property_uid` (UUIDv7) minted by a `Property::booted()` creating hook, plus in-migration backfill for pre-existing rows. Verified against the 5 seeded Centurion properties
- ✅ `PropertyListingHandler` resolves on `(external_source, external_id)` and updates instead of blind create; absent payload fields no longer null out existing values; ingest result carries `deduplicated`
- ✅ Price history now uses `handlePriceChange` rather than `record`, so a re-ingest at an unchanged price appends nothing on any day
- ✅ `property_uid` **withheld** from `PropertyResource` per E-Q2; identity columns are exposed
- ✅ Validation added to `StorePropertyRequest`, `UpdatePropertyRequest`, `IngestDataRequest` (`external_source` and `external_id` are `required_with` each other)
- *Acceptance met:* 9 feature tests in `tests/Feature/PropertyIdentityTest.php`; verified end-to-end against the running stack — 3 ingests of one listing produced 1 property, 2 price points (initial + drop, correctly chained via `previous_amount`), and 3 evidence rows
- *Reversibility verified:* rollback → seed → re-migrate exercises the backfill over existing rows, which is the live Contabo path. **Note:** roll code back with the schema — the model's uid hook requires the column

**2.5 Ownership entity model (G6) — narrowed 2026-08-12**
- **PIP does not implement Personal/Business access scope** — it is shared market intelligence only (see C §7a)
- G6 as originally stated (entity columns + query scope **inside PIP**) is **deferred to PMD Phase 5**
- Phase 2.5 in PIP is therefore a **no-op or docs-only stub**, not a blocking schema change
- Do **not** add `ownership_entity_id` filters to PIP list/show queries
- *Acceptance:* documented in C; no PIP feature test required for entity isolation (that lands with PMD/TAX)

**2.6 Geocoding (G8) + PostGIS (G7) — DONE 2026-08-14 (DS)**
- ✅ Migration `2026_08_14_000003_add_location_geography_to_properties_and_complexes.php` adds `geography(Point, 4326)` to `properties` and `complexes`, each with a GiST index; guarded to PostgreSQL (no-op on SQLite, which the feature tests run on). `CREATE EXTENSION IF NOT EXISTS postgis` runs automatically — the local Docker image is `postgis/postgis:16-3.4`
- ✅ Backfill: `properties.location` populated from `latitude`/`longitude` via `ST_SetSRID(ST_MakePoint(longitude, latitude), 4326)::geography`; the decimal columns remain the plain-JSON API representation and are never dropped. `complexes.location` starts NULL (no coordinate source yet). `location` is also kept in sync on every property save (`Property::saved()` hook) since PostgreSQL `geography` is not an Eloquent-castable type
- ✅ `Property::scopeWithinRadius($lat, $lng, $km)` — `ST_DWithin` on PostGIS (exact great-circle distance); bounding-box fallback on non-Postgres drivers. Wired as `near=lat,lng,km` on `GET /properties`; malformed/zero input → 422 `validation_failed`
- ✅ Geocoder behind `App\Contracts\GeocoderInterface` with a `NullGeocoder` default (`GEOCODING_DRIVER=null`), bound in `AppServiceProvider`; `GeocodingService` fills missing coordinates on property create (controller + ingest listing handler) only when neither coordinate is supplied
- ✅ Feature tests `tests/Feature/SpatialTest.php` (radius filter, malformed input, geocoding)
- *Acceptance met:* radius filter correct locally; migration reversible (down drops the geography columns and indexes, leaving the decimal columns intact)
- **Track A:** OPS-5 PostGIS package/extension on Contabo done (2026-08-14). Contabo migrate of 2.4 + 2.6 done 2026-08-15 (§7 item 8)

**2.7 Test coverage (G12, G13) — DONE 2026-08-14 (DS)**
- ✅ Backend feature tests: `AuthTest` (login/logout/inactive/unauthenticated), `IngestTest` (manual note, listing + dedupe, pdf), `DealTest` (index/show/dismiss/rescore), `SearchTest` (SQL-fallback search), `CalculationTest` (financial/risk/investment)
- ✅ Frontend: Vitest + Testing Library added; `client.test.ts` (CSRF memoise/reset/419), `ConfidenceBadge.test.tsx`, `LoginForm.test.tsx`, `PropertiesPage.test.tsx` — 12 tests, `npm test` green
- ✅ `PIP/testing/smoke-test.sh` extended with ingest (listing + note) and deal-dismiss round trips → 16 checks when the frontend is up
- *Note:* feature tests run in Docker against PostgreSQL + PostGIS (`pip_testing`). Host PHP without `pdo_pgsql` cannot run them.

**2.8 API contract surface (G15, G22, G23) — DONE 2026-08-14 (DS)**
- ✅ Pagination on every list endpoint (G22) via a shared `Controller::paginateOrAll()` helper; opt-in `?paginate=1`, `per_page` default 50 / max 200. Applied to properties, complexes, suburbs, municipalities, developers, managing agents, body corporates, estate agents, inspections, evidence, observations, documents, deals, knowledge facts, timelines and admin users
- ✅ Standard error envelope (G23) — `App\Exceptions\ErrorEnvelope` registers a machine-readable `code` (`validation_failed`, `not_found`, `unauthenticated`, …) plus a generic message for 404/5xx, wired into the previously empty `withExceptions()`
- ✅ OpenAPI 3.1 spec committed at [`docs/api/openapi.yaml`](api/openapi.yaml) — every `/api/v1` route, the envelopes, every error code, both security schemes; refs self-validate
- ✅ `docs/architecture/D-integration-contracts.md` §5.2 corrected to Laravel's native paginator meta (`current_page`, `from`, `to`, `per_page`, `total`, `last_page`)
- ✅ Feature tests `tests/Feature/ApiContractTest.php` (full-set default, opt-in pagination, `per_page` cap, 404/422/401 envelopes)
- *Acceptance:* pagination is opt-in so the SPA is untouched; making it the default (and migrating the SPA) is the follow-on expand-migrate-contract step
- *Note:* feature tests run in Docker against PostgreSQL + PostGIS (`pip_testing`). Host PHP without `pdo_pgsql` cannot run them.

**2.9 Admin profile / user management + shared PIP intelligence — DONE 2026-08-14 (DS)**
- `users.is_admin` (or equivalent role); seed `admin@pip.local` as admin
- Admin-only API + SPA section: list users, create user, disable user, reset password — **no self-registration**
- Stop treating `user_id` as tenancy for PIP list/show queries: all authorised humans see the same intelligence; keep `user_id` / `created_by` as provenance
- Must remain additive: existing seed login and smoke tests stay green
- Cross-system single login is **out of scope** here — Phase 3 / deliverable H when PMD/TAX backends exist
- *Acceptance:* admin creates a second user; that user logs in and sees the same properties/deals/knowledge as admin; non-admin cannot call user-admin endpoints (403)

**Exit gate:** code complete and tested — 80 passing tests (243 assertions) against PostgreSQL + PostGIS; OpenAPI published with the `near` param. 2.5 no longer blocks Phase 2 (deferred to PMD). 2.9 shipped without breaking seed login/smoke. **Contabo deploy of 2.4 identity + 2.6 geography migrations done 2026-08-15** (§7 item 8).

---

### Phase 3 — Cross-system contracts (Track B) — **DONE** (merged `6a4a975`, 2026-08-17)

Objective: define how systems talk **before** any of them exist, so PMD is not retrofitted.

**3.1 Property registry — DONE 2026-08-15**
- ✅ `registry` schema in the `pip` database (promotable later, per E §3.5), created by reversible migration `2026_08_15_000001_create_registry_tables.php`: `registry.properties`, `registry.property_aliases`, `registry.merge_log`, with normalised lookup columns and indexes
- ✅ `POST /registry/resolve` (routes/registry.php, mounted outside `/api/v1` under `auth:sanctum`) — `ResolveRequest` validates claims; `ResolveController` delegates to `PropertyRegistry`
- ✅ Resolution rules 1–6 per E §3.3 (`App\Services\Registry\PropertyRegistry`): exact on `(source, source_ref)` and `title_deed_number`; strong on `(scheme_number, unit_number)`, `(scheme_name, unit_number, suburb)`, `(erf_number, municipality)`; mints a new uid only when nothing matches. Normalisation case-folds, strips punctuation, drops noise words and concatenates tokens. No fuzzy address matching.
- ✅ `RegistryResolver` contract bound in `AppServiceProvider`; `Property` creation resolves through the registry instead of minting a provisional uid (local minting removed — E §3.6)
- ✅ `properties.property_uid` relaxed from `UNIQUE` to a plain index (`2026_08_15_000002_relax_property_uid_uniqueness.php`) — one physical unit can be several PIP rows (one per listing source), so the uid is a many-to-one reference
- ✅ `registry:reconcile` artisan command walks PIP properties and adopts registry uids, honouring `proposed_uid` only when minting new; idempotent
- ✅ Tests: `RegistryTest` (14 — resolution rules, auth, no-PIP-FK, migration reversibility), `RegistryReconcileTest` (2 — legacy uid adoption, idempotency), plus `PropertyIdentityTest` updated for registry minting
- *Acceptance met:* the same physical unit ingested by PIP and captured by PMD resolves to one `property_uid`; full suite green (96 tests, 293 assertions) against PostgreSQL + PostGIS
- *Note:* the registry is currently called in-process via the `RegistryResolver` contract, so PIP property creation does not fail when the HTTP surface is down; PMD/TAX will call it over HTTP in Phase 5

**3.2 Service-to-service auth — DONE 2026-08-15**
- ✅ `personal_access_tokens` migration published (`2026_08_15_111702_create_personal_access_tokens_table.php`) — `User` already had `HasApiTokens` but no table existed, so `createToken()` was latent until now
- ✅ `Ability` vocabulary (`App\Domain\Auth\Ability`): `pip:read`, `pip:write`, `pip:ingest`, `registry:resolve`. `pmd:*`/`tax:*` are defined by those systems when they exist (PIP enforces only its own + the registry's)
- ✅ `abilities` middleware alias → `App\Http\Middleware\EnsureTokenAbility`. It scopes **machine** requests only: the presence of a bearer token is the machine signal, so session-authenticated humans keep full PIP access (C §7a) while every service token is held to the abilities it was issued (D §4.2 — "rejected on browser-session routes and vice versa")
- ✅ `service:token {consumer}` artisan command issues/rotates a scoped token for `hermes` (`pip:read`, `pip:ingest`), `pmd` (`pip:read`, `registry:resolve`), `ds` (`pip:read`); service users are `*@service.local`, never `admin`, `is_active=false` (token-only). Plain text printed once. `tax` is omitted — its token carries `pmd:read`, enforced by PMD (Phase 5)
- ✅ Routes gated by ability: reads → `pip:read`, `POST /ingest` → `pip:ingest`, direct mutations → `pip:write`, `POST /registry/resolve` → `registry:resolve`; a missing ability is 403 `code: forbidden`
- ✅ Tests: `ServiceTokenTest` (11) — the acceptance, ability scoping, registry gating, session passthrough, command issuance/rotation
- *Acceptance met:* a `pip:read` token receives 403 from `POST /api/v1/ingest`; full suite green (107 tests, 315 assertions)
- *Deferred:* token expiry is non-expiring by default (D-Q4 — self-hosted, rotation is `service:token {consumer}`); service tokens can technically reach `/auth/*` (harmless no-op) — enforced separation only if a need arises

**3.3 Reference envelope — DONE 2026-08-15**
- ✅ `App\Domain\Reference\Checksum` — canonical `sha256:<hex>` digest over an entity's material fields (key-sorted, type-stable JSON), so two processes always agree regardless of field order
- ✅ `App\Domain\Reference\ReferenceEnvelope` — the E §4 shape (`system`, `entity`, `id`, `uid`, `property_uid`, `as_of`, `checksum`, `display`) as an immutable value object with `changed()` for checksum comparison
- ✅ `ChecksumSource` interface + `ComputesChecksum` trait; `Property` and `Deal` declare their **material** field lists (identity + money + scores), excluding cosmetic/internal fields (`description`, `metadata`, `notified`, timestamps)
- ✅ `checksum` exposed on `PropertyResource` and `DealResource` (additive; `property_uid` stays withheld per E-Q2). Model factories `Property::referenceEnvelope()` / `Deal::referenceEnvelope()` assemble the full envelope
- ✅ Tests: `ReferenceEnvelopeTest` (9) — material change moves the checksum, cosmetic change does not, order-independence, canonical shape, `changed()` detection, resource exposure, deal anchoring
- *Acceptance met:* a changed `listing_price` (the money PIP owns today) produces a different checksum while a cosmetic edit does not — the exact mechanism TAX will use to detect a changed PMD expense amount. Full suite green (116 tests, 336 assertions)
- *Note:* the checksum algorithm and per-entity field lists resolve **E-Q3** for PIP's entities; PMD/TAX define their own when built. Transport (outbox carrying the checksum) is 3.4

**3.4 Change notification — DONE 2026-08-16**
- ✅ Append-only `outbox_events` table (`2026_08_16_000001_create_outbox_events_table.php`), exactly D §10.1: `id`, `entity`, `entity_id`, `entity_uid` (uuid, nullable), `change` (created|updated|deleted), `checksum` (null on delete), `occurred_at`. No `updated_at`, no delete path.
- ✅ `OutboxEvent` model + `App\Services\Outbox\OutboxRecorder` service. `RecordsOutboxEvents` trait hooks `created`/`updated`/`deleted` model events, so each outbox row is written **in the same transaction** as the domain change. An `updated` event fires only when `referenceChecksum()` moves — a cosmetic edit records nothing.
- ✅ Wired into `Property` and `Deal` (both `ChecksumSource`s). `Deal` anchors `entity_uid = null` (a deal has no cross-system uid of its own); `Property` carries its `property_uid`.
- ✅ `GET /api/v1/changes?since=<cursor>&limit=100` (`ChangeController`) → `{ data: [...], meta: { cursor, has_more } }`. Cursor is the opaque event `id`, not a timestamp; events carry identity + checksum only, consumers re-read the source. Gated by `abilities:pip:read` (machines scoped; session humans unchanged).
- ✅ Tests: `OutboxEventTest` (6 — created/updated/deleted, cosmetic-no-op, deal score vs internal flag, transactional rollback) + `ChangeNotificationTest` (7 — material change appears with matching checksum, contract shape, ordered/idempotent/replay-safe cursor, `pip:read` gate, no-ability 403, session passthrough, unauthenticated 401). Fast + PHPStan green.
- *Acceptance met:* a material PIP change appears on `/changes` within one poll cycle with the correct checksum.
- *Decided (D-Q2):* PIP's outbox is **permanent** — DS polls it to refresh rendered PIP data, and it is the uniform §10 mechanism rather than a TAX-only convenience; C-Q4 (does TAX reference PIP valuations) stays open until Phase 6 but no longer gates it.
- *Deferred:* webhooks only later via Hermes (D §10.3).

**3.5 Testing architecture and CI — M**
- [`docs/architecture/M-testing-architecture.md`](architecture/M-testing-architecture.md) — deliverable M
  (the four-layer testing system, execution profiles, financial vectors, coverage/mutation, architecture
  tests, CI); [`docs/TESTING.md`](TESTING.md) — the runbook
- Reorganise `PIP/backend/tests` into `Unit/` / `Integration/` / `Functional/` / `Architecture/` /
  `Fixtures/` / `Support/`; split `tests/Feature` by what each test does; add `UnitTestCase`,
  `IntegrationTestCase` (RefreshDatabase + `_testing` DB guard + `preventStrayRequests`), `FunctionalTestCase`
- Rewrite `phpunit.xml` into four `<testsuite>` elements; add `composer test:fast|standard|full|unit`,
  `lint`, `analyse`; add `scripts/test.sh` (`fast|standard|full [app]`)
- Larastan level 5 with a committed baseline; `pint.json`; `scripts/coverage-gate.php` per-namespace
  thresholds; `tests/Fixtures/Vectors` + `MoneyAssertions` + `FakeTaxRuleRepository` + `SarsRules/{tax_year}.json`
- `tests/Architecture` encoding C §6.3 violations and the M layer rules; pcov in a `dev` Docker target;
  Infection scoped to `app/Domain`; `tests-e2e/` (Playwright) with the PIP login→calculation workflow
- `.github/workflows/`: `ci-fast.yml` (push/PR: Pint, PHPStan, Unit+Architecture, Vitest),
  `ci-standard.yml` (PR: PostGIS+redis, Integration+Functional+coverage), `ci-full.yml`
  (main/tag/nightly: compose, acceptance, smoke), `mutation.yml` (weekly)
- *Acceptance:* `./scripts/test.sh fast` runs on bare PHP in seconds; `test.sh standard` is green (all 116
  existing tests still pass after the reorganise); CI `ci-fast` + `ci-standard` are green and required on
  `main`; a tampered `app/Domain` calculation is caught by an exact-value unit test

**Exit gate:** deliverable D frozen and versioned; registry live in local and Contabo; deliverable M written
and the PIP suite reorganised behind the four-layer structure with CI running.

---

### Phase 4 — Hermes integration (Track B, with Track A for server wiring) — **IN PROGRESS**

Hermes is [Nous Research hermes-agent](https://github.com/NousResearch/hermes-agent) at `/home/hermes/.hermes`:
MCP support (`mcp_serve.py`, `optional-mcps/`), cron scheduler, skills, chat gateways. It listens on no TCP port,
so integration is localhost-only.

**4.1 Hermes → PIP (primary direction) — DONE 2026-08-18 — Grok 2026-08-18**
- Create `hermes` service user + scoped token (Phase 3.2)
- ✅ `PIP/mcp/` stdio MCP server exposing `search_properties`, `get_property`, `get_deals`, `ingest_listing`, `ingest_document`. Each tool is a thin HTTP call to `http://127.0.0.1/api/v1` (`pip_mcp/client.py`); no database driver, no TCP bind.
- ✅ Catalog entry at `hermes/optional-mcps/pip/manifest.yaml` plus `hermes/config.pip-mcp.yaml` (stdio only — no `url:`). Track A copies the catalog onto Contabo Hermes (`/home/hermes/.hermes`) and points `PROPERTYSYSTEM_ROOT` at the sandbox checkout.
- ✅ Guardrail (4.3): Hermes ingest stamps `Evidence.source_type = hermes` and an **unverified** `KnowledgeFact`; `properties.listing_price` is not written. `ServiceIngestPolicy` + `HermesIngestTest`.
- Tests: `python3 -m unittest discover -s PIP/mcp/tests -v` (search_properties and get_deals at minimum); PHP unit `ServiceIngestPolicyTest`; architecture `PipMcpBoundaryTest`.

**4.2 PIP → Hermes (secondary)**
- `app/Infrastructure/Hermes/HermesClient.php`, gated by `HERMES_ENABLED` / `HERMES_BASE_URL` / `HERMES_TOKEN`
- Use cases: document OCR beyond Tesseract, listing enrichment, research summaries
- Local dev: disabled by default, or via `ssh -L` tunnel to Contabo — same env keys either way

**4.3 The non-negotiable guardrail**
- Anything Hermes produces is written as `Evidence` with `source_type = hermes` plus an **unverified** `KnowledgeFact`
- Never a confirmed fact; never a direct field update on `properties`
- Confidence flows through the Phase 2.1 engine
- *Acceptance:* a Hermes-supplied price cannot appear as a verified fact without a human verification step

**Exit gate:** Hermes can read PIP deals and file an evidence-backed listing, with an audit trail showing provenance.

---

### Phase 5 — PMD (Track B) — **COMPLETE** (engine, API, SPA and four-layer tests)

**Scope expanded 2026-08-16.** The original Phase 5 was a thirteen-table schema and six build steps: record
owned stock, its tenants, its money and its documents. That remains the foundation (5.1–5.3), but it is no
longer the objective. The objective is the **deterministic financial and portfolio engine** over owned
stock — what each property costs, earns and owes; how fast the debt reduces; whether the portfolio is
healthy; and when the next acquisition is realistic.

Full specification: [`docs/architecture/L-pmd-financial-engine.md`](architecture/L-pmd-financial-engine.md)
— deliverable L. Every sub-phase below cites the L sections it implements. L is normative; this section is
the sequencing. Separate Laravel app against the `pmd` database.

**Four structural decisions this phase rests on** (all logged in §6):

1. Ownership entities **are** the property profiles, are **user-created**, and access is by per-entity grant
   — superseding admin assignment and resolving C-Q5 (§2.2).
2. PMD owns **single-entity** portfolio calculation; DS owns cross-system combination and recomputes
   nothing (§2.2, C §3.2).
3. Assumptions and strategy thresholds are **versioned data, never code**, and every calculation is
   reproducible (§2.5).
4. PMD supplies the money facts; **TAX decides every tax question**, including the treatment of the bond
   interest PMD splits out (L §15).

**5.0 PMD backend bootstrap**
- Laravel app against the existing `pmd` database (roles and nightly backups provisioned in Phase 0)
- Mirror PIP's conventions deliberately: Sanctum session auth for humans, service tokens + `abilities`
  middleware for machines (3.2), `ErrorEnvelope` codes, pagination, feature tests against PostgreSQL
- Bootstrap the **M-standard test structure** (`tests/Unit|Integration|Functional|Architecture|Fixtures|Support`,
  four phpunit testsuites, `_testing` DB guard) — see M §4.3 (template), §4, §9; adopt it before the first engine test
- Money as **bigint cents** in PostgreSQL, serialised as decimal strings with explicit `ZAR` (D §5.3; architecture test forbids float/decimal columns)
- *Acceptance:* `/up` green, login works, one trivial resource round-trips through the standard envelopes,
  `docs/api/openapi-pmd.yaml` published

**5.1 Ownership entities, grants and profile switching (G32) — L §2**
- `ownership_entities` (personal / company / trust / partnership) with **UUID keys from the first
  migration** (E §5), optional reference to the corresponding TAX tax entity
- `entity_grants`: `owner` / `admin` / `integrate` / `view`; self-service creation; grant issue and revoke
- Every money and owned-property table carries a non-null `ownership_entity_id` (C §7.1)
- *Acceptance:* the five isolation assertions in L §2.4 — no cross-user leakage without a grant, immediate
  revocation, **cross-entity aggregates fail closed**, no ungranted entity on any pagination page, and no
  query mixing Personal and business without an explicit authorised aggregate request

**5.2 Properties and registry resolution — L §16**
- `properties` keyed on a `property_uid` resolved through the registry over **HTTP** (3.1); no property is
  created without one
- Owned-view `complexes`, `body_corporates`, `agm_records`; `documents`, `evidence`, `timeline_events`
  following PIP's evidence-first pattern (F)
- *Acceptance:* a unit already in PIP resolves to the **same** uid from PMD; PMD writes no asking price and
  no market valuation, by test

**5.3 Acquisition and cost basis (G33) — L §3.1**
- `purchases`, `acquisition_costs` (transfer duty, transfer, registration, legal, other), `valuations`
  (owned view, with basis and evidence)
- Total acquisition cost and actual capital invested are **derived**, never entered
- *Acceptance:* every yield in later sub-phases divides by total acquisition cost, not purchase price —
  PIP's fixed-outflow shortcut (G19) is not reproduced anywhere in PMD

**5.4 Bond and amortisation engine (G34, G35) — L §4**
- `bonds`, `bond_rate_changes` (append-only), `bond_movements` (repayments, additional repayments,
  advances), `bond_statements`, `amortisation_periods`, `bond_reconciliation_items`
- `BondAmortisationEngine` reconstructs history and projects forward, splitting **interest / capital /
  additional capital / advances** per period, with **mandatory rate-period splitting** at every rate change
- A statement that disagrees with the schedule raises a reconciliation item; it is never silently absorbed
  and never silently ignored (L-Q1)
- `bonds` is **bank bonds only**. Shareholder/director loans are TAX's (§2.2, Phase 6.3)
- *Acceptance:* a reconstructed schedule matches a real bond statement to the cent; a mid-period rate change
  produces the sum of segments, not an annual approximation; an extra payment shortens the term and is
  reported separately from the scheduled capital component; a re-advance increases principal and is never
  netted against a repayment

**5.5 Time-series model and value labelling (G36, G44) — L §11, §12**
- `financial_periods` at property and entity grain, monthly base, with period kind `historical` /
  `current` / `projected`; annual figures are roll-ups of months, never independently computed
- The six-label vocabulary (`ACTUAL` / `CALCULATED` / `PROJECTED` / `ASSUMED` / `WARNING` /
  `REQUIRES REVIEW`) applied to every financial value (E §6)
- *Acceptance:* an actual arriving for a projected period **supersedes** the projection rather than editing
  it, and the superseded projection remains queryable

**5.6 Versioned assumptions (G37) — L §5.1, §17.3**
- Append-only, effective-dated `assumption_sets` / `assumptions` scoped to an ownership entity;
  `AssumptionRepository` is the only reader and **throws** when nothing resolves
- Every calculation persists its engine version plus the assumption row ids it used
- *Acceptance:* no rate, vacancy or growth literal exists anywhere in the PMD financial namespace; a
  historical calculation re-runs to the same cent after a later assumption version exists

**5.7 Tenancy, income, expenses and property cash flow (G38) — L §3.2, §3.3, §6**
- `tenants`, `leases`, `lease_escalations`, `rental_invoices`, `rental_receipts`, `vacancies`, `arrears`,
  `tenant_deposits`; `expenses`, `expense_categories` (levies, **special levies**, rates, insurance,
  maintenance, repairs, utilities, management fees, legal, other), `maintenance_events`
- `PropertyCashFlowEngine`: gross → vacancy-adjusted → NOI → financing → net cash flow, debt reduction,
  equity movement
- *Acceptance:* the L §6.1 worked example reproduces exactly — a property showing **+R500 profit and −R900
  cash flow** in the same period; contractual and received rental never substitute for one another

**5.8 Portfolio engine (G39) — L §7**
- `PortfolioEngine` per ownership entity: totals, LTV, gross and net yield, debt-service ratio, equity, cash
  position, debt position
- Cross-entity aggregate views computed at read time under `integrate`, naming every entity included, with
  per-entity subtotals, persisted nowhere
- *Acceptance:* no code path sums across entities implicitly; a missing `integrate` grant returns 403
  `entity_scope_violation`, never a smaller total

**5.9 Strategy rules and statuses (G40) — L §8**
- Append-only, effective-dated `strategy_rules` per entity (minimum cash reserve, target and maximum LTV,
  minimum yield, minimum net cash flow, maximum debt-service ratio, deposit target, acquisition-cost
  reserve, vacancy assumption, maintenance reserve, target bond repayment rate)
- `StrategyRuleEngine` → `HEALTHY` / `WATCH` / `WARNING` / `REQUIRES REVIEW`, thresholds configurable with
  defaults, output always showing the threshold and the actual value
- Changing a rule is privileged and attributable (H §6b)
- *Acceptance:* no threshold literal in code; a status is never rendered as a bare word; a rule change
  appends a row and leaves prior statuses explicable

**5.10 Acquisition-capacity engine (G41) — L §9**
- `AcquisitionCapacityEngine` over the L §9.1 inputs, producing the L §9.2 output shape with its assumptions
  named and the result labelled `PROJECTED`
- *Acceptance:* the projection never consumes a strategy-protected cash reserve, never claims bank approval,
  and never presents months-to-capacity as a commitment

**5.11 Scenario engine (G42) — L §10**
- `scenarios`, `scenario_modifications`, `scenario_results`; the five scenario families (bond, rental,
  interest, expense, acquisition), composable within one scenario
- Side-by-side comparison over a shared base position and shared periods
- *Acceptance:* a scenario run leaves every `ACTUAL` row untouched, by test; the engine presents the
  trade-off between accelerating a bond, retaining cash and acquiring again without declaring a winner

**5.12 Performance monitoring and warnings (G43) — L §13**
- `PerformanceMonitor` + `WarningComposer` for the thirteen detections in L §13, each stating the figures
  and the threshold behind it, hedged where projected
- *Acceptance:* deterministic detections only — no AI-generated warning, and no warning without its numbers

**5.13 Outbox, TAX integration and dashboard (G45) — L §15, §19, §21.3**
- `outbox_events` + `GET /changes` (3.4) covering rental income, expenses, bonds, **bond interest per
  period** and valuations; per-entity material-field lists declared so checksums are meaningful (E §4.2)
- `pmd:read` / `pmd:write` / `pmd:admin` abilities; TAX's service token issued with `pmd:read` (D §4.2)
- Dashboard: the five panels in L §19 — portfolio, property, financing, forecast, warnings — with
  profitability and cash flow shown side by side and no bare numbers for projections or warnings
- *Acceptance:* TAX polling picks up a new PMD expense within one cycle and a corrected amount flags rather
  than silently restating (D §10.2); PMD contains no deductibility logic, no SARS value and no section 7C
  reference anywhere

**Rules carried over from PIP** (unchanged)
- Append-only history: `timeline_events`, statements, rate changes and price-like series are never edited in
  place
- Every material fact needs evidence (F)
- Personal vs business is structural and tested, not a query-time filter

**Exit gate:** one real property fully captured — purchase, bond, lease, twelve months of expenses — with
its **net cash flow correct to the cent against a manual spreadsheet**, its amortisation schedule matching
the bank's statement to the cent, both its profitability and its cash flow displayed, its portfolio position
and strategy statuses computed for its ownership entity, and an acquisition-capacity projection that names
every assumption it used.

---

### Phase 6 — TAX (Track B) — **IN PROGRESS** (6.0 merged `9e3cb2b`; 6.1 merged `28e8cc1`; 6.2 merged `3ff8cce`; 6.3–6.10 and TAX-side 6.8 implemented; **tax management engine** on `track-b/tax-management-engine`: slips, line items, PMD ingest stub, running estimate, year-end pack, admin users)

**Scope.** TAX is a **tax management system**: a year-round engine that collects
facts (slips, confirmed money lines, related-party loans, PMD property money),
confirms SARS meaning from versioned catalogue data, and keeps a running year-end
outcome. A human files with SARS; TAX prepares the pack (K §1.2). The
forward-looking exposure engine (section 7C, donations, scenarios) remains.

Full specification: [`docs/architecture/K-tax-engine.md`](architecture/K-tax-engine.md) — deliverable K.
Every sub-phase below cites the K sections it implements. K is normative; this section is the sequencing.

**Three structural decisions this phase rests on** (all logged in §6):

1. TAX is SoR for shareholder/director loans, tax entities and profile access grants (§2.2).
2. Profiles are **user-created**, access is by **per-profile grant** — superseding C §7a admin assignment.
3. Trust is a **first-class profile type**, not a business variant.

**Parallel-safety.** 6.0–6.10 need **no PMD data** — a section 7C calculation needs a loan, a tax year and
a SARS official rate, none of which PMD owns. They are therefore **parallel-safe with Phase 5** and gated
only on Phase 3 contracts. Only 6.11 and 6.12 genuinely depend on PMD (§4 dependency graph).

**6.0 TAX backend bootstrap — DONE (merged `9e3cb2b`, 2026-08-17)**
- Laravel app against the existing `tax` database (roles and nightly backups already provisioned, Phase 0)
- Mirror PIP's conventions deliberately: Sanctum session auth for humans, service tokens + `abilities`
  middleware for machines (3.2), `ErrorEnvelope` error codes, `paginateOrAll()`, OpenAPI spec, feature
  tests against PostgreSQL
- Bootstrap the **M-standard test structure** and seed `tests/Fixtures/Vectors` from K's worked examples
  (K §6.5, §8, §9.4, §20) before the first engine test — see M §4.3 (template), §4, §7, §9
- Money as `decimal` columns, serialised as decimal strings with explicit `ZAR` (D §5.3)
- *Acceptance:* `/up` green, admin login works, one trivial resource round-trips through the standard
  envelopes, `docs/api/openapi-tax.yaml` published

**6.1 Tax entities, profiles and access grants (G31) — K §2, §3 — DONE (merged `28e8cc1`)**
- `tax_entities` (personal / business / trust), `tax_profiles` (entity + tax year), `tax_years` carrying
  **real** start/end dates — 1 March → last day of February for individuals and trusts, configurable
  per company (K §14.4)
- `profile_grants`: `owner` / `admin` / `integrate` / `view`; self-service profile creation; grant issue
  and revoke
- Profile relationships: shareholding, connected-person, beneficiary/founder (K §2.3)
- *Acceptance:* the four isolation assertions in K §3.3 — no cross-user leakage without a grant, revocation
  is immediate, a cross-profile calculation **fails closed** rather than silently omitting the other side,
  and no ungranted profile appears on any pagination page

**6.2 SARS tax rules repository (G24, G25) — K §4 — DONE (merged `3ff8cce`)**
- Append-only `sars_tax_rules` with the full column set (K §4.1). Self-referential
  `supersedes_rule_id` FK is added in a second `Schema::table` call (Postgres rejects it inside
  `Schema::create`, RF-030). Overlap exclusion is **ACTIVE-scoped** (`WHERE status = 'ACTIVE'`) so a
  `PENDING_REVIEW` proposal can share dates with a live row (K §4.2 rule 4, K §13.4, RF-001)
- Domain `TaxRuleRepository` interface; Eloquent implementation is the only reader. Returns value
  **plus the row id**; throws on miss. Resolves `ACTIVE` and `SUPERSEDED`; prefers ACTIVE when a
  same-period correction overlaps; ignores `PENDING_REVIEW` / `REJECTED`. Never unordered `first()`
- Catalogue is JSON (`TAX/backend/database/data/sars_tax_rules.json`) for 2024/25 → 2026/27, including
  every official-rate change in those years, each row carrying its SARS source URL and retrieval date.
  The seeder inserts; it never overwrites
- Bracket tables versioned as one row (`unit = bracket_table`). Age bands and per-member credits use
  `age_band_table` / `per_member_table` (K §4.1 extended — do not overload `bracket_table`, RF-019)
- Rows are **global** to the installation (K-Q4). Rule activation (K-Q3) remains Phase 6.8
- *Acceptance:* resolving a rule for a 2024/25 date returns the 2024/25 value while a 2026/27 row exists;
  a missing rule raises; no SARS numeric literal exists in `TAX/backend/app` (architecture scan, including
  decimal strings, RF-002)

**6.3 Loans and forecasting — K §11 — DONE**
- Shareholder/director loans as a TAX-owned entity: principal, rate, accrual frequency, payment
  frequency, interest paid, interest unpaid, capitalisation setting, repayments, advances, maturity
- **Accrued-but-unpaid interest does not compound** unless the agreement capitalises it — the setting is
  per loan, from the agreement, never a system default
- Forecast balances forward, emitting the constant-balance period segments 6.4 consumes
- *Acceptance:* an unpaid-interest loan and a capitalising loan with identical inputs produce different
  balances, and the non-capitalising one does not compound

**6.4 Section 7C engine (G26) — K §6 — DONE**
- `Section7cEngine`: `DEEMED_DONATION = OFFICIAL_RATE_INTEREST − ACTUAL_INTEREST`, floored at zero,
  computed per segment of constant balance and constant official rate, summed across the tax year
- **Rate-period splitting is mandatory** — never one annual rate when SARS specified several
- Connected-person and exclusion determination; anything inconclusive is `REQUIRES REVIEW`, not assumed
- *Acceptance:* a mid-year official-rate change produces the sum of segments, not an annual approximation;
  **and a 7C run leaves the loan balance untouched** (K §6.5 — R180,000 stays R180,000; it does not become
  R186,750)

**6.5 Donations allowance tracker + buffer ladder (G27, G28) — K §7, §8 — DONE**
- Per-natural-person, per-tax-year tracker: annual exemption, donations made, 7C deemed donations, other
  taxable donations, remaining exemption, taxable donation, estimated donations tax
- `AVAILABLE_EXEMPTION = ANNUAL_EXEMPTION − DONATIONS_ALREADY_USING_EXEMPTION`;
  `TAXABLE_DONATION = MAX(0, TOTAL_RELEVANT_DONATIONS − AVAILABLE_EXEMPTION)`
- `ThresholdEngine` with **configurable** bands, defaulting GREEN 0–70 / AMBER 70–85 / ORANGE 85–95 /
  RED 95–100 / CRITICAL >100
- *Acceptance:* multiple loans and multiple donations in one tax year consume **one** shared exemption; a
  R135,000 projection against a R150,000 exemption reports `ORANGE` with the K §8 message wording

**6.6 Personal interest and marginal-bracket projection — K §9 — DONE**
- Interest received, interest accrued, applicable exemption, taxable interest, marginal effect
- Projected taxable income = employment + projected taxable interest + other; report the marginal rate on
  the **incremental** amount, not an average
- *Acceptance:* the donations exemption and the interest exemption resolve **independently** (K §9.1); the
  UI never renders "interest may not exceed R23,800" — it renders the K §9.4 wording with the figure and
  age band resolved from the rules table

**6.7 Scenario / loan-optimisation analysis — K §10 — DONE**
- Scenarios A (0%), B (contractual), C (official rate), D (user-defined), each producing the full
  thirteen-figure output list in K §10
- **No automatic preference** for the highest or lowest rate — the trade-off is genuinely two-sided
- *Acceptance:* raising the rate visibly reduces 7C exposure *and* increases the lender's taxable interest
  in the same comparison table

**6.8 Hermes SARS scanner + approval workflow (G29) — K §13 — TAX-side DONE (scanner deferred to Phase 4 Hermes)**
- Source scanner, source verification, extraction, comparison, `PENDING_REVIEW` proposal queue, admin
  diff view, approve/reject, activation with effective date, previous version marked `SUPERSEDED`
- SARS is the **only** authoritative source — a non-SARS `source_url` is rejected at validation
- Hermes holds `tax:rules:propose` and nothing that can write an `ACTIVE` row (D §4.2)
- *Acceptance:* a proposal cannot reach `ACTIVE` without a human approval, by test; an unverifiable change
  is recorded as a research item and activates nothing
- **This pass built** the TAX-side proposal/approval workflow: `RuleProposal` model + migration,
  `POST /api/v1/rules/proposals` (gated `tax:rules:propose`), admin `index`/`decision` endpoints, and the
  no-silent-activation guard test. The Hermes scanner execution itself stays deferred (Phase 4 Hermes).

**6.9 Cron cadence (G30) — K §14**
- **Daily:** SARS source-change checks (checksum the retrieved source) where practical
- **Monthly:** official interest rate — required, since it can move with the repo rate and a missed change
  silently corrupts every 7C figure for the affected period
- **Annually:** complete post-Budget refresh of brackets, company/trust rates, donations rates and
  exemptions, interest exemptions, medical/disability rules
- All scheduling works from the profile's **real** tax-year dates, including the February leap boundary —
  the tax year does not start on 1 January
- *Acceptance:* jobs create proposals only; a scheduled run with rules changed at source leaves every
  `ACTIVE` row untouched

**6.10 Rule-change impact engine — K §15 — DONE**
- On approval: identify affected loans/profiles/years (possible because every calculation records the rule
  row ids it used), recalculate **future and open-year** projections, display the K §15 change summary,
  require acknowledgement for material changes
- **Never rewrite completed tax years**; flag them only where the SARS change is retrospective
- *Acceptance:* the regression guard — updating 2026/27 rules leaves every 2024/25 figure identical to the
  cent, and a historical calculation re-runs reproducibly with its original rule versions

**6.11 PMD integration — the only PMD-gated part — K §12 — STUB on `track-b/tax-management-engine`**
- Gated on **PMD 5.13** for live outbox polling; the TAX-side ingest contract is in place now
- `POST /api/v1/ingest` (`tax:ingest`) accepts `{system, entity, id, checksum}` plus a proposed line.
  Idempotent on that envelope. Checksum mismatch → 409, line flagged `REQUIRES REVIEW`, amount not
  restated (C §6.2, K §12)
- TAX decides deductibility from the line catalogue; PMD decides no tax question
- Full `GET /changes` polling still waits on PMD 5.13

**6.12 Dashboard, documents and classification — K §17, §18 — documents + running estimate DONE (Hermes OCR deferred)**
- Tax Health dashboard plus **Home running estimate** (who + year + expected outcome)
- Document capture with original preservation + checksum (F). Local Tesseract
  reads photos/PDFs; the catalogue proposes lines; **only a human confirms**.
  Hermes remains for OCR *beyond* Tesseract (G)
- Classification with explicit confidence remains for Hermes; the review queue is live
- Year-end pack v1 for a human to file. No eFiling
- *Acceptance:* nothing unconfirmed presents as confirmed; the review queue is the only path to a
  confirmed treatment

**Seed configuration (6.1, K §20) — DONE (`TaxProfileSeeder`, `TaxLoanSeeder`)**

| Type | Entity |
|------|--------|
| Personal | Darren Buckley |
| Business | Buckley Dynasty Investments (Pty) Ltd |
| Trust | Buckley Heritage Trust |

Ownership: Buckley Heritage Trust 998 shares, Darren 1, Minette 1.

| # | Lender → Borrower | Principal | Date | Interest | Purpose |
|---|-------------------|-----------|------|----------|---------|
| 1 | Darren → Buckley Dynasty Investments | R1,320,000 | December 2024 | 0% | Property investment / La Raigne funding |
| 2 | Darren → Buckley Dynasty Investments | R180,000 | August 2026 | 4% | Villa Sole / property funding |

**Entry into the system implies nothing about compliance.** Neither loan is assumed section 7C-compliant
because it was captured. The engine flags both for 7C analysis across every tax year they span.

**Tax management SPA — DONE on `track-b/tax-management-engine`.** Home (who / year / running estimate /
Add slip); Slips; Money (review queue); Loans create/edit/movements; People and companies (taxpayer
attributes + open year + grants); Year-end pack; What-if; admin Users + SARS rule proposals. Shared
`@property-system/ui` shell: light/dark and collapsible sidebar (TAX teal, PIP blue). Vitest covers Home,
Layout, and endpoints.

**Exit gate:** a user enters *"I want to lend the company R500,000"* and immediately sees proposed loan
balance, actual interest under each scenario, section 7C deemed donation, remaining annual donations
exemption, estimated donations tax, personal interest income, personal income-tax impact, company tax
impact, net tax impact, risk level, recommended buffer, and whether the transaction requires professional
review — **plus** the regression test proving a 2026/27 rule update leaves 2024/25 calculations unchanged,
and monitoring that continues after the loan exists (K §21).

---

### Phase 7 — DS (Track B) — **NOT STARTED**

Aggregation and presentation only. **No domain database.**

**Revised 2026-08-16.** DS now *renders* PMD's computed portfolio figures rather than assembling them from
raw rows. A single-entity portfolio position, an amortisation schedule, a strategy status and an
acquisition-capacity projection are PMD calculations (§2.2, C §3.2); DS combines them with PIP market
valuations and TAX consequences, labels each with its source, `as_of` and value label (E §6), and
**recomputes none of them**. Cross-entity aggregates inherit PMD's `integrate` requirement — DS cannot
assemble a combined view its caller is not authorised to see.

- Read-only clients for PIP, PMD, TAX
- Portfolio value, cash flow by property, opportunities, tax outstanding items, upcoming lease expiries, alerts
- Answers the master plan §19 questions, each traceable to the owning system
- Caching with explicit staleness display — never silently serve stale money figures

**Exit gate:** every §19 question answered from real data with a visible provenance trail.

---

### Phase 8 — Discovery and automation (Track B) — **NOT STARTED**

Deliberately last, because it is the easiest place to poison the knowledge base.

- Listing discovery (G9) — respecting each source's terms; every fetch stored as `Evidence`
- Comparable sales and rental estimation engines (G10) — pure maths, AI only explains
- Scheduled market-change digests via Hermes cron
- Alerting on levy increases, price drops, new stock in target areas

---

## 4. Dependency graph

```mermaid
flowchart LR
  P0["Phase 0 Ops DONE"] --> P1["Phase 1 Docs A-K"]
  P0 --> P2["Phase 2 PIP hardening"]
  P1 --> P3["Phase 3 Contracts"]
  P2 --> P3
  P3 --> P4["Phase 4 Hermes"]
  P3 --> P5["Phase 5 PMD"]
  P3 --> P6a["Phase 6.0-6.10 TAX rules engine, 7C, donations"]
  P5 --> P513["Phase 5.13 PMD outbox + checksums"]
  P513 --> P6b["Phase 6.11-6.12 PMD refs, dashboard, documents"]
  P6a --> P6b
  P4 --> P6a
  P5 --> P7["Phase 7 DS"]
  P6b --> P7
  P4 --> P8["Phase 8 Discovery"]
  P7 --> P8
```

Critical path: **Phase 2.4 → Phase 3 → Phase 5**. PIP entity-scoping (old 2.5) no longer sits on the critical path; PMD owns that. Everything else can slip without stalling the ecosystem.

**Revised 2026-08-16 — TAX partially unblocked.** The tax rules engine, loans, section 7C, donations
tracking, interest monitoring, scenarios and rule-change automation (6.0–6.10) depend on Phase 3
contracts, not on PMD: a section 7C figure needs a loan, a tax year and a SARS official rate, none of
which PMD owns. Only PMD-sourced rental/expense/bond references and the dashboard that displays them
(6.11–6.12) sit behind Phase 5. Phase 4 is a soft dependency of 6.8 — the SARS scanner runs through
Hermes, though the rules repository and every calculator work without it, with rules entered manually.

**Revised 2026-08-16 — Phase 5 is longer, and its tail is what unblocks others.** Phase 5 grows from six
build steps to fourteen sub-phases (5.0–5.13). The critical path does not change shape, but two dependencies
sharpen: **6.11 needs only 5.13** (the outbox and material-field definitions), not the whole of Phase 5, so
TAX can integrate as soon as PMD publishes; and **Phase 7 consumes computed PMD figures**, so it should not
begin until 5.8 exists, or DS will be written against rows it would be tempted to add up itself.

---

## 5. Risks

| Risk | Impact | Mitigation |
|------|--------|------------|
| Building PMD before property identity exists | Duplicate, unlinkable property records; expensive rework | Phase 2.4 + 3.1 are hard gates |
| Personal/business mixing | Wrong tax treatment; real financial consequence | Phase 2.5 entity scope, enforced by tests |
| Hermes writing unverified data as fact | Knowledge base loses trustworthiness | Phase 4.3 guardrail; evidence-first writes only |
| Single Contabo box hosting everything | One outage takes down the ecosystem | Nightly dumps in place; consider off-box backup copy |
| Live DB has no staging twin | Migrations tested only locally | `scripts/pull-live-db.sh` before every structural migration |
| Scope creep into DS early | Nothing finished properly | DS is Phase 7 and aggregation-only, by definition |
| **SARS values hard-coded** | Every historical tax year silently recalculates with today's numbers the moment SARS changes one; a wrong figure presented confidently | §2.4 rules-as-data; `TaxRuleRepository` is the only reader; a missing rule throws instead of defaulting; K §19.2 regression guard |
| **Automation silently replacing a rule** | An unreviewed extraction becomes the basis of a tax decision | Hermes/cron may only create `PENDING_REVIEW`; activation is a human action; `tax:rules:propose` cannot write `ACTIVE` (K §13.4) |
| **Retrospectively recalculating closed tax years** | A filed return no longer reconciles to the system | 6.10 recalculates future/open years only; retrospective SARS changes flag for review, never restate (K §15) |
| **Confusing a deemed donation with loan principal** | The company's balance sheet is overstated and every later 7C period inflates | The R180,000-stays-R180,000 test in 6.4 (K §6.5) |
| **Treating engine output as a tax ruling** | A planning aid drives a filing decision unreviewed | Mandatory `CALCULATED` / `PROJECTED` / `WARNING` / `REQUIRES REVIEW` labelling; no bare numbers for the last three (K §18) |
| **Cross-profile calculation with a missing grant** | A plausible-looking wrong number from a half-visible relationship | Cross-profile calculations fail closed, by test (K §3.3); the same rule for PMD cross-entity aggregates (L §2.4) |
| **Simplified bond maths** | Every cash-flow, portfolio and capacity figure inherits the error, and TAX receives a wrong interest split | Full amortisation with mandatory rate-period splitting; the schedule must match a real statement to the cent (5.4, L §4.2) |
| **Assumptions hard-coded in PMD** | Projections cannot state their basis, and editing a constant silently rewrites every historical projection | Versioned, effective-dated assumption and strategy tables; `AssumptionRepository` is the only reader; a missing assumption throws (§2.5, L §5.1) |
| **A projection stored or displayed as an actual** | A forecast becomes a fact by storage, and the portfolio reports money it never received | Six-value labelling on every figure; projections supersede rather than overwrite; scenario runs leave `ACTUAL` rows untouched, by test (L §10.2, §11) |
| **DS recomputing PMD's portfolio figures** | Two financial engines, two answers, no way to tell which is right | Single-entity calculation is PMD's; DS renders and never recomputes (§2.2, C §3.2) |
| **Profitability confused with cash flow** | A portfolio that drains cash reads as healthy | Both are computed and both are displayed, side by side, with the L §6.1 worked example as a test |
| **PMD drifting into tax logic** | Two systems answer the same tax question differently | PMD publishes amounts and evidence only; a test asserts no deductibility logic, no SARS value and no section 7C reference in the PMD namespace (L §15.2) |

---

## 6. Decisions taken

| Date | Decision | Where |
|------|----------|-------|
| 2026-08-12 | One PostgreSQL cluster, one database per system, no cross-database joins | §2.1 |
| 2026-08-12 | Property identity via a shared registry minting `property_uid` (Option A) | §2.3 |
| 2026-08-12 | Adopt PostGIS properly rather than dropping it | §Phase 2.6 |
| 2026-08-12 | Hermes output is always evidence, never a confirmed fact | §Phase 4.3 |
| 2026-08-12 | Registry lives as a `registry` schema in the `pip` database until PMD ships; HTTP-only access, no cross-schema foreign keys | E §3.5 |
| 2026-08-12 | `ownership_entities` is created in PIP first and carries a UUID, so PMD can take over as SoR without re-keying — **the PIP interim copy was cancelled** (Phase 2.5 narrowed); the UUID requirement stands and applies to PMD's first migration | C §7, E §5 |
| 2026-08-12 | Suburbs and municipalities are denormalised per system rather than shared reference data | E §7 |
| 2026-08-12 | Money crosses system boundaries as a decimal **string** plus explicit ISO 4217 currency, never a float | D §5.3 |
| 2026-08-12 | Confidence crosses boundaries as `presentation_level`, not a raw number | D §5.4 |
| 2026-08-12 | Change notification is outbox polling, not webhooks | D §10.3 |
| 2026-08-12 | No fuzzy address matching in the registry — a bad merge is worse than a duplicate | E §3.3 |
| 2026-08-12 | Human users are admin-provisioned only; PIP intelligence is shared across users (`user_id` = provenance, not tenancy) | C §7a, D §4.1 |
| 2026-08-12 | Cross-system single human profile deferred to Phase 3 / H; PIP admin user UI is Phase 2.9 | D §4.1, Phase 2.9 |
| 2026-08-12 | **PIP has no Personal/Business entity scope** — information system only. G6/2.5 deferred to PMD | C §7–7a |
| 2026-08-12 | TAX: personal tax is per-user; business tax is admin-assigned only — **superseded 2026-08-16** | C §7a, Phase 6 |
| 2026-08-16 | **TAX is SoR for shareholder/director loans.** PMD keeps bank bonds; related-party loans are tax instruments, not property debt | §2.2, K §2.3 |
| 2026-08-16 | **TAX is SoR for tax entities and profile access grants.** Profiles are user-created; access is per-profile (`owner`/`admin`/`integrate`/`view`). Supersedes admin-assigned business tax and C §7's "no second entity list in TAX" | §2.2, C §7a, K §3 |
| 2026-08-16 | **Trust is a first-class profile type**, not a business variant — own rate table, own donations position, own connected-person relationships | K §2.1 |
| 2026-08-16 | **SARS rules are versioned data, never code.** Append-only `sars_tax_rules`, resolved by tax year or date; superseded, never overwritten; a missing rule throws rather than defaulting | §2.4, K §4 |
| 2026-08-16 | **Hermes and cron may only propose tax rules.** `PENDING_REVIEW` is the only status automation can write; activation is a human, audited action | §2.4, K §13.4 |
| 2026-08-16 | **A section 7C deemed donation never increases loan principal** — actual liability and tax calculation are separate concepts | K §6.5 |
| 2026-08-16 | **TAX 6.0–6.10 are parallel-safe with PMD Phase 5**; only 6.11–6.12 are PMD-gated | §4, Phase 6 |
| 2026-08-16 | **PMD is a financial and portfolio engine**, not owned-property CRUD: bonds are amortising instruments, time is modelled as periods, and the portfolio, strategy, capacity and scenario engines are deterministic | §2.2, Phase 5, L |
| 2026-08-16 | **PMD ownership entities are the property profiles, are user-created, and access is per-entity** (`owner`/`admin`/`integrate`/`view`). Supersedes admin assignment; resolves **C-Q5** | §2.2, C §7a, L §2.3 |
| 2026-08-16 | **PMD owns single-entity portfolio calculation; DS owns cross-system combination.** DS renders PMD's figures and recomputes none of them | §2.2, C §3.2, B §3.4 |
| 2026-08-16 | **Portfolio assumptions and strategy thresholds are versioned data, never code**; every calculation records its engine version and the rows it resolved; a missing assumption throws | §2.5, L §5.1, §17.3 |
| 2026-08-16 | **A projection never overwrites an actual**, and a scenario never writes to a recorded value. Six-label value provenance across PMD, TAX and DS | E §6, L §10.2, §11 |
| 2026-08-16 | **PMD does not reuse PIP's financial code.** `SaFinancialCalculator` / `DealEngineService` compute on market assumptions with known defects (G18, G19); PMD's engine is separate and computes on captured records | L §16 |
| 2026-08-16 | **PMD supplies the bond interest/capital split to TAX** and decides no tax question; TAX consumes the split rather than deriving interest from a repayment | L §15, Phase 6.11 |
| 2026-08-16 | **PIP's outbox is permanent** (resolves D-Q2). DS polls it to refresh rendered PIP data, and it is the uniform §10 change-notification mechanism rather than a TAX-only convenience; C-Q4 (does TAX reference a PIP valuation) stays open until Phase 6 but no longer gates it | D §10, D-Q2 |

## 7. Immediate next actions

| Order | Action | Track |
|-------|--------|-------|
| ~~1~~ | ~~Write deliverables **C**, **D**, **E**~~ — done + signed off 2026-08-12 | B |
| ~~2~~ | ~~Phase 2.4 property identity migration + ingest dedupe~~ — done 2026-08-12 | B |
| ~~3~~ | ~~Phase 2.5 ownership entity model~~ — deferred to PMD Phase 5 (PIP has no entity scope) | B |
| ~~4~~ | ~~Phase 2.1–2.3 quick correctness fixes (confidence, notify flag, index lifecycle)~~ — done 2026-08-14 (DS) | B |
| ~~5~~ | ~~Phase 2.9 admin user management + shared PIP reads~~ — done 2026-08-14 (DS) | B |
| ~~6~~ | ~~Phase 2.7 test coverage~~ — done 2026-08-14 (DS) | B |
| ~~6b~~ | ~~Phase 2.8 pagination + error envelope + OpenAPI~~ — done 2026-08-14 (DS) | B |
| ~~6c~~ | ~~Phase 1 architecture docs B, F, G, H, I~~ — done 2026-08-14 (DS) | B |
| ~~7~~ | ~~Phase 2 (2.1–2.9) code complete + tested locally (80 tests)~~ — done 2026-08-15 | B |
| ~~8~~ | ~~Deploy the 2.4 identity + 2.6 geography migrations to Contabo~~ — done 2026-08-15 (`sync-to-contabo.sh` + `deploy.sh`; batch 3) | A |
| ~~9~~ | ~~OPS-1 deploy key, OPS-3 password rotation~~ — done 2026-08-15 | A |
| ~~10~~ | ~~Merge Phase 2 to `origin/main`~~ — done 2026-08-15 (PR #11) | A/B |
| ~~11~~ | ~~Contabo first git-pull deploy from `main`~~ — done 2026-08-15 (`b209b9e`; `/up`+SPA+login 200) | A |
| ~~12~~ | ~~OPS-2 domain + HTTPS~~ — **deferred** (personal VPS / bare IP for now; required later) | A |
| ~~13~~ | ~~Phase 3.1 — property identity registry~~ — done 2026-08-15 (registry schema, `/registry/resolve`, reconcile, local minting removed) | B |
| ~~14~~ | ~~Phase 3.2 — service-to-service tokens + abilities~~ — done 2026-08-15 (`service:token`, `EnsureTokenAbility`, scoped routes; `pip:read` rejected by `POST /ingest`) | B |
| ~~15~~ | ~~Phase 3.3 — reference envelope + checksums~~ — done 2026-08-15 (`Checksum`, `ReferenceEnvelope`, per-entity material fields; `PropertyResource`/`DealResource` expose `checksum`) | B |
| ~~16~~ | ~~TAX scope expansion — deliverable **K**, Phase 6 rewrite, ownership/access revisions across B, C, D, G, H~~ — done 2026-08-16 (documentation only; no TAX code) | B |
| ~~17~~ | ~~PMD scope expansion — deliverable **L**, Phase 5 rewrite (5.0–5.13), ownership/access/portfolio revisions across B, C, D, E, G, H~~ — done 2026-08-16 (documentation only; no PMD code) | B |
| ~~18~~ | ~~Phase 3.4 — outbox + `GET /changes?since=`~~ — done 2026-08-16 (`outbox_events` + `RecordsOutboxEvents` on Property/Deal + `GET /api/v1/changes` cursor poll, `pip:read`-gated; D-Q2 resolved: PIP's outbox is permanent) | B |
| ~~19~~ | ~~Phase 6.0 — TAX backend bootstrap~~ — done 2026-08-17, **merged `9e3cb2b`** (`TAX/backend` Laravel app, PIP-mirrored auth/envelopes/pagination, trivial `TaxEntity` resource, M test structure + K vectors, `openapi-tax.yaml`, CI matrix) | B |
| ~~21~~ | ~~Phase 6.1 — Tax entities, profiles and access grants (G31, K §2/§3)~~ — done 2026-08-17, **merged `28e8cc1`** | B |
| ~~22~~ | ~~Phase 6.2 — SARS tax rules repository (G24, G25, K §4)~~ — done 2026-08-18, **merged `3ff8cce`**: `sars_tax_rules` with split self-FK (RF-030) and ACTIVE-scoped overlap (RF-001), domain `TaxRuleRepository` + Eloquent reader, catalogue JSON 2024/25–2026/27, `age_band_table`/`per_member_table` (RF-019), four-layer tests | B |
| ~~23~~ | ~~Phase 6.3–6.7, 6.10, TAX-side 6.8, 6.12 dashboard + value labelling, and the listing SPA~~ — implemented 2026-08-19 (pending merge): deterministic engines (`LoanForecastEngine`, `Section7cEngine`, `DonationsAllowanceTracker`, `ThresholdEngine`, `InterestExposureEngine`, `ScenarioEngine`, `RuleChangeImpactEngine`), `WarningComposer`, proposal/approval workflow (`RuleProposal`, `tax:rules:propose`, admin decision), Tax Health endpoint + value labelling, K §20 seeders, `openapi-tax.yaml` extensions, money-columns architecture test, and the full React listing SPA with Vitest | B |
| ~~20~~ | ~~Phase 5.0–5.13 — PMD financial engine, API, SPA and four-layer tests~~ — implemented 2026-08-24 (`PMD/backend` Laravel app, bigint-cents schema, L engines, Sanctum SPA on 5176, Vitest + PHPUnit + Playwright `pmd-critical`) | B |
| ~~26~~ | ~~Phase 4.1 — PIP-MCP server (Hermes → PIP)~~ — done 2026-08-18 (Grok): `PIP/mcp/` stdio tools, `hermes/optional-mcps/pip`, ingest guardrail | B |
