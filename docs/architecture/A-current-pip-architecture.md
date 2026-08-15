# A — Current PIP Architecture

Deliverable **A** from master plan §17. Describes PIP **as it is today**, verified against the code on
`origin/main` at commit `e365696`. Nothing in this document is aspirational: where a capability is
described in an older document but does not exist in code, that is stated explicitly.

Last verified: 2026-08-12

---

## 1. Scope and role

PIP is the Property Intelligence Platform: the system concerned with the **external property market**.
It discovers, records and scores properties that might represent an investment opportunity. It is
explicitly **not** the operational system of record for property we already own — that is PMD's role
(see [C-domain-ownership.md](C-domain-ownership.md)).

PIP is the only system in the monorepo with a backend. PMD, TAX and DS are Vite shells with a single
"Coming Soon" route each.

---

## 2. Stack, as actually installed

| Layer | Technology | Notes |
|-------|-----------|-------|
| Framework | Laravel 12 (`v12.66.0` in `composer.lock`) | |
| PHP | `^8.2` declared in `composer.json` | Master plan says 8.4; the constraint in the repo is 8.2 |
| Database | PostgreSQL 16 | |
| PostGIS | **Docker image only** | No spatial column, no spatial index, no PHP spatial package, no spatial query anywhere in `app/`. `latitude`/`longitude` are plain `decimal(10,7)` |
| Cache / queue | Redis | |
| Search | OpenSearch via `opensearch-project/opensearch-php` | Optional; SQL fallback exists |
| AI | Ollama (default), OpenAI (fallback), Null | |
| OCR | Tesseract (default), Null | |
| Frontend | React 19, TypeScript, Vite, Tailwind, TanStack Query, Recharts | |
| Auth | Laravel Sanctum, **cookie/session SPA mode** (not bearer tokens) | |

**Unused dependency:** `openai-php/laravel ^0.20.0` is declared in `composer.json` but no application
code imports `OpenAI\` or resolves its client. `Infrastructure/Ai/OpenAiProvider.php` calls
`https://api.openai.com/v1/chat/completions` through the Laravel `Http` facade instead. The package
should be either adopted or removed; carrying it implies an integration that does not exist.

---

## 3. Request lifecycle

`PIP/docs/architecture.md` documents this layering, and the code does follow it:

```
HTTP request
  → routes/api.php                     (prefix api/v1, middleware auth:sanctum)
  → app/Http/Controllers/Api/V1/*      (validation via FormRequest, authorisation via user_id check)
  → app/Actions/*                      (single use case, optional — only 4 exist)
  → app/Services/*                     (orchestration, transactions, timeline writes)
  → app/Domain/*                       (pure calculation, no I/O)
  + app/Infrastructure/*               (OpenSearch, AI providers, OCR — all behind interfaces)
  → app/Models/*                       (Eloquent: data and relationships only)
```

The `Actions` layer is thin and partial. Only four actions exist:

| Action | Called from |
|--------|-------------|
| `AppendTimelineEventAction` | `TimelineController@store` |
| `CreateKnowledgeFactAction` | `KnowledgeFactController@store` |
| `IngestDataAction` | `IngestController@store` |
| `RunDealPipelineAction` | `DealController@rescore` |

Every other controller calls a service or the model directly. This is a documented inconsistency, not
a defect — but any claim that PIP has a uniform Action layer is wrong.

---

## 4. Database schema

**23 migrations**, all `Schema::create`. There is not a single `Schema::table` alter migration in the
repository, so no expand-migrate-contract pattern has yet been exercised against live data (relevant
to deliverable I). 28 tables are created by migrations, plus Laravel's own `migrations` table.

### 4.1 Framework tables

`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`

### 4.2 Reference / entity tables

All follow the same shape: `id`, `user_id` (FK cascade), business columns, `metadata jsonb`,
`timestamps`, `softDeletes`.

| Table | Business columns | Foreign keys |
|-------|-----------------|--------------|
| `municipalities` | `name`, `province` | — |
| `suburbs` | `name`, `postal_code` | `municipality_id` |
| `developers` | `name`, `contact_email`, `contact_phone` | — |
| `managing_agents` | `name`, `contact_email`, `contact_phone` | — |
| `body_corporates` | `name`, `registration_number` | — |
| `estate_agents` | `name`, `agency`, `contact_email`, `contact_phone` | — |
| `complexes` | `name`, `construction_year`, `unit_count` | `suburb_id`, `developer_id`, `managing_agent_id`, `body_corporate_id` |

### 4.3 `properties` — the central table

| Column | Type |
|--------|------|
| `id` | bigint PK |
| `user_id` | FK → `users`, cascade delete |
| `complex_id`, `suburb_id`, `estate_agent_id` | nullable FKs, null on delete |
| `address` | string |
| `latitude`, `longitude` | `decimal(10,7)` nullable |
| `bedrooms`, `bathrooms` | `unsignedTinyInteger` nullable |
| `listing_price` | `decimal(14,2)` nullable |
| `monthly_levies`, `monthly_rates` | `decimal(12,2)` nullable |
| `description` | text nullable |
| `metadata` | jsonb nullable |
| `created_at`, `updated_at`, `deleted_at` | |

**There are no property identity columns.** No `erf_number`, `scheme_name`, `scheme_number`,
`unit_number`, `title_deed_number`, `external_source`, `external_id` or `property_uid` exists anywhere
in the schema or the codebase. The only identifier is the autoincrement `id` and a free-text `address`.
This is the single largest structural gap and it blocks both deduplication within PIP and any
cross-system property reference. See [E-shared-data-model.md](E-shared-data-model.md).

`metadata` is doing undeclared work: `DealEngineService::defaultFinancialInputs()` reads
`estimated_rent`, `deposit`, `bond_rate`, `bond_term_years`, `monthly_insurance`, `vacancy_percent`,
`maintenance_percent` and `management_percent` out of it, each with a hardcoded fallback. These are
financial modelling assumptions stored in an unvalidated JSON blob.

### 4.4 Knowledge and evidence tables

**`evidence`** — `user_id`, `source`, `source_type`, `document_id` (nullable FK), `url`,
`captured_date`, `verified_date`, `confidence decimal(5,4)` default 0.5, `verified boolean` default
false, `checksum`, `entity_type`, `entity_id`, timestamps. Indexed on `(entity_type, entity_id)`.
Polymorphic by string, with no polymorphic constraint.

**`knowledge_facts`** — `user_id`, `entity_type`, `entity_id`, `fact_key`, `fact_value jsonb`,
`confidence decimal(5,4)`, `verification_status` string default `unverified`, `source_count`,
`evidence_count`, `last_verified_at`, `supersedes_id` (self-referencing FK), timestamps. Indexed on
`(entity_type, entity_id, fact_key)`.

**`fact_evidence`** — pivot, unique on `(knowledge_fact_id, evidence_id)`.

**`observations`** — subjective notes: `type`, `content`, `entity_type`, `entity_id`, `observed_at`.
Deliberately separate from facts so a personal impression never becomes a fact.

**`timeline_events`** — `entity_type`, `entity_id`, `event_type`, `payload jsonb`, `occurred_at`,
`created_by`, `created_at` only. **No `updated_at`**, and no `user_id` — ownership is implied by
`created_by`. Indexed on `(entity_type, entity_id, occurred_at)`.

**`calculation_snapshots`** — `engine`, `engine_version`, `entity_type`, `entity_id`, `inputs jsonb`,
`outputs jsonb`, `calculated_at`, `created_at` only. Storing the engine version alongside inputs and
outputs is what makes a calculation reproducible after the engine changes.

### 4.5 Market tables

**`deals`** — `user_id`, `property_id`, `stage`, `investment_score`, `risk_score`,
`composite_rank` (all `decimal(8,4)`), `notified`, `notified_at`, `dismissed_at`, `metadata`.
Unique on `(user_id, property_id)` — one deal per user per property.

**`listing_price_points`** — `property_id`, `user_id`, `amount decimal(14,2)`, `currency char(3)`
default ZAR, `observed_at`, `source`, `evidence_id`, `previous_amount`, `metadata`, `created_at` only.
Indexed on `(property_id, observed_at)`. This is the reference implementation of append-only history.

**`inspections`** — `property_id`, `type`, `findings`, `inspected_at`, `metadata`.

### 4.6 Cache tables

`ai_response_cache` — unique `input_hash`, `provider`, `task`, `request_json`, `response_json`,
`confidence`, `created_at`.
`ocr_cache` — unique `checksum`, `provider`, `text`, `created_at`. Keying OCR on the document checksum
means the same file is never OCR'd twice.

### 4.7 The ownership problem

**Every domain table keys on `user_id` and nothing else.** There is no concept of an ownership entity
— no Personal versus Buckley's Dynasty Investments distinction anywhere in the schema. Master plan §4
and §14 require this separation and make it a hard security requirement ("the system must make it
difficult to accidentally associate a personal expense with the business"). A single-user
`user_id` column cannot express it. See §2.5 of `docs/ROADMAP.md`.

---

## 5. Models

20 Eloquent models in `app/Models/`. Conventions actually followed:

- `SoftDeletes` on the reference entities and `Property`/`Complex`
- An `AppendOnly` trait (`app/Concerns/`) on `TimelineEvent`, `CalculationSnapshot` and
  `ListingPricePoint`, which throws on update and delete. `tests/Feature/TimelineAppendOnlyTest.php`
  proves this holds.
- Money and coordinates cast as `decimal:2` / `decimal:7`, which PHP serialises to JSON as **strings**.
  This is the root cause of the historical blank-screen bug on Contabo, and why the frontend coerces
  with `Number(value)` before any arithmetic.
- `metadata` cast to `array` throughout.

`User` has `HasApiTokens` (Sanctum) but defines no Eloquent relationships.

---

## 6. Domain engines

Four engines in `app/Domain/`, all pure — no I/O, no framework dependency, each carrying a
`VERSION` constant that is written into `calculation_snapshots`.

### 6.1 `Financial/SaFinancialCalculator` (VERSION 1.0.0) — wired

Implements `FinancialCalculatorInterface`, bound in `AppServiceProvider`.

- Effective rent = annual rent × (1 − vacancy%)
- Monthly bond = standard amortisation on (price − deposit); zero-rate case divides evenly
- **SA transfer duty** brackets: 3% to R1.1m; R33,000 + 6% to R1,512,500; R57,750 + 8% to R2,117,500;
  R106,150 + 11% above. Plus conveyancing at `max(R8,000, 1%)`, R1,500 registration, and 15% VAT on
  conveyancing when `entityType === 'company'`
- Gross yield, net yield, ROI, ROE, monthly and annual cash flow
- IRR by Newton-Raphson (100 iterations, 1e-4 tolerance) over a projected cash flow series
- NPV at the supplied discount rate

Two modelling assumptions are hardcoded and worth flagging: `projectCashFlows()` opens the series with
a fixed **−50,000** initial outflow regardless of the actual deposit and transfer costs, and outputs
are clamped to ±9999.9999 percent to fit `decimal(8,4)`. The IRR figure is therefore indicative rather
than an accurate return on actual capital deployed.

### 6.2 `Risk/RiskEngine` (VERSION 1.0.0) — wired

Weighted mean over the eight `RiskCategory` cases, each scored 0–100 where higher means more risk.
Missing categories default to 50. Weights come from `RiskCategory::defaultWeight()`. Aggregates a
trend by majority vote across factors and emits a human-readable description per category.

### 6.3 `Investment/InvestmentEngine` (VERSION 1.0.0) — wired

Fixed weights: yield 0.30, cash flow 0.20, risk-adjusted 0.20, location 0.10, growth 0.10,
liquidity 0.10. Yield score is `netYield × 10` clamped to 0–100; cash flow is centred on 50; the
risk-adjusted component applies a penalty of up to 50% of the yield score.

### 6.4 `Confidence/ConfidenceEngine` (VERSION 1.0.0) — **NOT WIRED**

Fully implemented and never called. Grepping `ConfidenceEngine` across the repository returns only its
own definition file: it is not bound in `AppServiceProvider`, not constructor-injected anywhere, and
has no test.

Its `calculate()` adjusts a raw confidence by evidence count (halved at zero, +0.1 at three or more),
source count (+0.05 per extra source, capped at three), verification status (verified 1.0, pending
0.85, unverified 0.7, disputed 0.5, superseded 0.3) and staleness (×0.9 beyond a year), then maps the
result to a presentation level: `unsupported` whenever evidence count is zero, otherwise `fact` ≥0.85,
`likely` ≥0.6, `uncertain` ≥0.4, else `speculative`.

That zero-evidence guard already satisfies the master plan §10 requirement that AI-generated
information must not be indistinguishable from verified information. The engine is correct; it is
simply not plugged in. Meanwhile the frontend `ConfidenceBadge` renders High/Medium/Low from the raw
`confidence` number, so a zero-evidence fact with a high raw score currently displays as "High".

---

## 7. Services

| Service | Responsibility |
|---------|---------------|
| `CalculationService` | Runs an engine, persists a `CalculationSnapshot`, appends a timeline event |
| `EntitySearchService` | Thin wrapper over `SearchIndexerInterface` — `search`, `index`, `delete` |
| `ListingPriceHistoryService` | Records price points, dedupes unchanged prices, emits listed/reduced/increased timeline events |
| `Knowledge/KnowledgeService` | Fact creation and supersession |
| `Knowledge/EvidenceService` | Evidence CRUD |
| `Knowledge/ObservationService` | Observations plus timeline events |
| `Knowledge/TimelineService` | Append-only timeline writes and queries |
| `Deal/DealEngineService` | Deal scoring pipeline, daily scan, dismissal |
| `Ai/AiDecisionPipeline` | Rules → cache → Ollama → OpenAI → Null |
| `Ai/RuleEngine` | Regex extraction of listing price and levies; decides whether AI is needed at all |
| `Ai/PromptBuilder` | Builds `AiRequest` objects |
| `Ingestion/IngestionPipeline` | Selects a handler, dispatches `IndexEntityJob` on the result |
| `Ingestion/PropertyListingHandler` | Ingests a listing payload |
| `Ingestion/ManualNoteHandler` | Ingests a note as evidence plus observation |
| `Ingestion/PdfDocumentHandler` | Stores a PDF, creates evidence, runs OCR |

### 7.1 `KnowledgeService` — the evidence guarantee

`createFact()` throws `InvalidArgumentException` if `$evidenceIds` is empty, and again if any evidence
ID does not belong to the user. Inside a transaction it looks for an existing non-superseded fact with
the same `(entity_type, entity_id, fact_key)`; if found it marks that row `Superseded` and creates a
**new** row carrying `supersedes_id`, rather than mutating the original. `source_count` is derived from
the distinct `source` values on the linked evidence, and `last_verified_at` from the maximum
`verified_date` among evidence flagged verified.

This is the pattern the rest of the ecosystem should copy. It is also where `ConfidenceEngine` belongs:
`confidence` is currently whatever the caller passes in, with no adjustment for the evidence that was
just counted.

### 7.2 `DealEngineService` — the scoring pipeline

Stages advance `discovered → analysing → researching → scored → ranked → notified`. Financial inputs
come from `defaultFinancialInputs()`, which reads `property.metadata` with hardcoded fallbacks
(R1,000,000 price, R8,000 rent, 10% deposit, 10.5% bond rate, 20 years, R350 insurance, 5% vacancy,
5% maintenance, 8% management). Composite rank is `investmentScore × (1 − riskScore / 200)`.

A deal is "exceptional" when investment score ≥ `deal.thresholds.investment_score`, risk ≤
`deal.thresholds.max_risk_score`, composite rank ≥ `deal.thresholds.composite_rank` and it is not
dismissed. When exceptional it notifies **unconditionally** — there is no global off switch.
`DEAL_NOTIFY_ENABLED` does not exist anywhere in the repository, including `.env.example`;
`config/deal.php` carries only the three thresholds.

`runDailyScan()` chunks all properties by 50 and dispatches `SendDealDigestJob`. It is scheduled at
07:00 daily via `RunDealScanJob`.

### 7.3 `AiDecisionPipeline` — "mathematics decides, AI explains"

The order enforced in code is: rule engine first, and if it returns a deterministic extraction the AI
is never consulted. If `needsAi()` says no, it short-circuits. Only then does it iterate over the
default and fallback providers, checking `ai_response_cache` by `AiRequest::cacheKey(provider)` before
each call, accepting a response when confidence clears `ai.confidence_threshold` (default 0.75) or when
the provider is OpenAI (last resort accepts regardless). If nothing is available it returns
`NullProvider`, so PIP runs fully offline.

---

## 8. Infrastructure

All external systems sit behind interfaces in `app/Contracts/`:

| Interface | Implementations | Binding |
|-----------|----------------|---------|
| `AiProviderInterface` | `OllamaProvider`, `OpenAiProvider`, `NullProvider` | Singleton by `config('ai.default')` |
| `OcrProviderInterface` | `TesseractOcrProvider`, `NullOcrProvider` | By `config('services.ocr.default')` |
| `SearchIndexerInterface` | `OpenSearchIndexer` | Bound directly |
| `FinancialCalculatorInterface` | `SaFinancialCalculator` | Bound directly |
| `IngestionHandlerInterface` | 3 handlers | Not container-bound; composed in `IngestionPipeline` |

This is the ecosystem's main extension seam. A `HermesClient` and a `GeocoderInterface` should follow
the same shape, each with a Null implementation so local development needs no credentials.

---

## 9. Jobs and scheduling

| Job | Trigger |
|-----|---------|
| `IndexEntityJob` | Dispatched from entity controller `store`/`update` and from `IngestionPipeline` |
| `IngestDocumentJob` | Async document ingestion |
| `RunDealScanJob` | Scheduled 07:00 daily |
| `SendDealDigestJob` | Dispatched at the end of `runDailyScan()` |

### 9.1 Search index lifecycle is incomplete

`OpenSearchIndexer::deleteEntity()` and `EntitySearchService::delete()` both exist. **Neither has a
single caller.** Eleven controllers define `destroy()` and every one of them calls Eloquent `delete()`
and returns, leaving the OpenSearch document orphaned. A deleted property remains findable through
`GET /search` until the index is rebuilt.

Note also that most entities use `SoftDeletes`, so "deleted" rows still exist in Postgres. The index
lifecycle needs to handle soft delete, restore and force delete distinctly, not just `destroy()`.

### 9.2 Document indexing

`DocumentController` imports `IndexEntityJob` and never uses it — a stale import. This is worth
stating precisely because the roadmap's gap G4 is misphrased: `DocumentController` exposes only
`index` and `show`, so **there is no document creation endpoint to hook**. Documents are created by
`Ingestion/PdfDocumentHandler` through `POST /ingest`, and `IngestionPipeline` already dispatches
`IndexEntityJob` when the handler result carries `entity_type` and `entity_id`. The real question is
whether `PdfDocumentHandler` returns a document entity in every path; the fix belongs there, not in
the controller.

---

## 10. API surface

All routes are under `/api/v1` (prefix set in `bootstrap/app.php`). Everything except `auth/login`
requires `auth:sanctum`.

```
POST   /auth/login                              (public)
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
CRUD   /properties /complexes /suburbs /municipalities
CRUD   /developers /managing-agents /body-corporates /estate-agents /inspections
GET    /properties/{property}/price-history
GET    /documents
GET    /documents/{document}
POST   /ingest
POST   /calculations/{financial|risk|investment}/{property}
GET    /deals
GET    /deals/{deal}
PATCH  /deals/{deal}/dismiss
POST   /deals/{deal}/rescore
POST   /deals/{deal}/explain
GET    /search?q=
POST   /ai/complete
```

**Contract gaps that block other systems:** there is no OpenAPI specification, no documented error
envelope, no documented pagination contract, no idempotency mechanism on `POST /ingest`, and no
deprecation policy despite the `v1` prefix. PMD, TAX and Hermes cannot be written against this surface
safely until deliverable D fixes that.

Authorisation is a per-controller `user_id` comparison rather than policies or a global scope. That
approach does not extend to ownership entities and will need revisiting for Phase 2.5.

---

## 11. Frontend

`PIP/frontend/src/` — 25 files.

| Route | Component |
|-------|-----------|
| `/login` | `features/auth/LoginForm` |
| `/` | `features/dashboard/DashboardPage` |
| `/properties`, `/properties/:id` | `features/properties/*` |
| `/deals`, `/deals/:id` | `features/deals/*` |
| `/knowledge`, `/knowledge/:type/:id` | `features/knowledge/*` |
| `/ingest` | `features/ingestion/IngestPage` |
| `/search` | `features/search/SearchPage` |
| `/documents/:id` | `features/documents/DocumentDetailPage` |

`api/client.ts` holds an axios instance with `withCredentials: true`, a one-shot `initCsrf()` against
`/sanctum/csrf-cookie`, and an interceptor that resets CSRF state on HTTP 419. `api/endpoints.ts`
provides typed wrappers for every route above.

Formatting helpers live in `types/index.ts`, not a `utils/` folder: `formatCurrency`, `formatPercent`,
`formatScore` and `formatCoord` all coerce with `Number(value)` first, which is the guard against
Laravel's decimal-as-string serialisation.

`components/ui/ConfidenceBadge.tsx` exists and is used on the property detail, entity detail and deal
detail pages. It renders High/Medium/Low from thresholds of 0.75 and 0.5 on the raw number — it does
**not** render the `presentation_level` the `ConfidenceEngine` was designed to produce.

**There is no test runner.** No vitest, no jest, no testing-library, no `test` script, no config file.

---

## 12. Test coverage

10 files in `PIP/backend/tests/`.

| Test | Covers |
|------|--------|
| `Unit/SaFinancialCalculatorTest` | Gross yield, bond payment, transfer costs, scenarios |
| `Unit/RiskEngineTest` | Eight categories, financial risk weighting |
| `Unit/InvestmentEngineTest` | Weighted score, risk penalty |
| `Unit/AiDecisionPipelineTest` | Rules bypass AI; cache hit |
| `Feature/KnowledgeFactTest` | Fact creation requires evidence |
| `Feature/PriceHistoryTest` | Price points on create/update, timeline events, dedupe, ownership |
| `Feature/TimelineAppendOnlyTest` | Append-only enforcement |
| `Feature/ExampleTest`, `Unit/ExampleTest` | Framework scaffolding |

Untested: authentication, ingestion (all three handlers), the deal pipeline end to end, search,
calculation endpoints, and every controller's authorisation check. `ConfidenceEngine` has no test
because it has no caller.

`PIP/testing/smoke-test.sh` runs 11 curl checks (health, CSRF, login, authenticated reads, a 401
check, frontend reachability, proxy login) against a running stack.

---

## 13. What must not be changed

Carried forward from master plan §16 and confirmed as load-bearing:

1. **The layered structure.** Domain stays pure, infrastructure stays behind interfaces.
2. **Append-only history.** The `AppendOnly` trait and its test are a deliberate safety net.
3. **Evidence-before-facts.** `KnowledgeService::createFact()` refusing empty evidence is the
   ecosystem's core invariant, not an inconvenience.
4. **Calculation snapshots with engine versions.** This is what makes a past decision auditable.
5. **AI optionality.** `NullProvider` and `NullOcrProvider` keep PIP working with no AI at all. Every
   new external integration must offer the same.
6. **Sanctum cookie/session auth for the SPA.** Machine-to-machine access should add token abilities
   alongside it, not replace it.
7. **The decimal-string coercion in the frontend.** Removing it reintroduces a production blank page.

---

## 14. Integration points for PMD, TAX, DS and Hermes

| Seam | Where | Readiness |
|------|-------|-----------|
| Property identity | `properties` table | **Blocked** — no identity columns; needs Phase 2.4 then a registry |
| Ownership separation | every domain table | **Blocked** — `user_id` only; needs Phase 2.5 |
| Read API for other systems | `/api/v1` | Works, but unspecified — needs deliverable D and an OpenAPI document |
| Machine authentication | Sanctum `HasApiTokens` on `User` | Available and unused; needs ability scopes |
| Evidence intake from Hermes | `EvidenceService` + `SourceType` enum | Ready; needs a `hermes` source type and the unverified-fact guardrail |
| Confidence signalling | `ConfidenceEngine` | Built, unwired |
| Change notification | — | Does not exist; no outbox, no `GET /changes` |
| Document storage | `documents` + `checksum` | Sound; checksum dedupe and OCR caching already work |

---

## 15. Summary of verified gaps

| # | Gap | Status in code |
|---|-----|----------------|
| G1 | `ConfidenceEngine` never called | Confirmed — zero external references |
| G2 | Deal notifications cannot be disabled | Confirmed, and worse than recorded: the env key does not exist at all |
| G3 | Search delete never invoked on destroy | Confirmed — `deleteEntity()` has zero callers |
| G4 | Document indexing gap | Confirmed but misattributed — belongs to `PdfDocumentHandler`, not `DocumentController` |
| G5 | No property identity fields | Confirmed — structural blocker |
| G6 | No ownership entity model | Confirmed — structural blocker |
| G7 | PostGIS unused | Confirmed — Docker image only, nothing in schema or code |
| G8 | No geocoding | Confirmed — no geocoder anywhere |
| G9 | No listing discovery | Confirmed — `PropertyListingHandler` expects a hand-built payload |
| G10 | No comparables or rental estimation | Confirmed — absent from `app/Domain/` |
| G11 | Zero Hermes integration | Confirmed in code; env keys now exist from Track A |
| G12 | No frontend test runner | Confirmed |
| G13 | No feature tests for deals, ingest, search, auth | Confirmed |
| G14 | `openai-php/laravel` unused | Confirmed |
| G15 | No OpenAPI spec or versioning policy | Confirmed |

Additional findings not in the original register:

| # | Finding |
|---|---------|
| G16 | `PropertyListingHandler::handle()` calls `Property::create()` unconditionally — ingesting the same listing twice creates a duplicate property |
| G17 | `DocumentController` carries a stale unused `IndexEntityJob` import |
| G18 | Financial modelling assumptions live in unvalidated `property.metadata` JSON with hardcoded fallbacks |
| G19 | `SaFinancialCalculator::projectCashFlows()` uses a fixed −50,000 initial outflow, so IRR does not reflect actual capital deployed |
| G20 | Search index lifecycle ignores soft delete, restore and force delete |
| G21 | The `Actions` layer is partial (4 of ~21 controllers), contradicting `PIP/docs/architecture.md` |
