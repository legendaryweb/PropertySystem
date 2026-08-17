# M — Testing Architecture (unit, integration, functional, acceptance, architecture, coverage)

Deliverable **M**, added 2026-08-16. Establishes the automated-testing system for the whole ecosystem so
that the PMD, TAX, PIP and DS functionality specified in Phases 5–7 is built test-first, and so that the
deterministic financial engines in [K](K-tax-engine.md) and [L](L-pmd-financial-engine.md) are proven
against known values rather than merely executed.

Companion to [C-domain-ownership.md](C-domain-ownership.md) §6 (the ownership boundaries this document's
architecture tests enforce), [D-integration-contracts.md](D-integration-contracts.md) (the HTTP contracts
functional tests exercise), [E-shared-data-model.md](E-shared-data-model.md) (money/decimal and reference
envelope shapes), [K-tax-engine.md](K-tax-engine.md) §19 (TAX testing requirements), and
[L-pmd-financial-engine.md](L-pmd-financial-engine.md) §21 (PMD testing requirements).

Status: **proposed**. The PIP backend already runs a working PHPUnit 11 suite (25 classes, ~116 tests)
against PostgreSQL + PostGIS; that suite is retained and reorganised, not replaced. PMD and TAX have no
backend and no tests. Where this document describes PIP's existing suite it records verified reality;
where it describes PMD/TAX/DS it is the specification an engineer implements in the phases that build
those systems.

Last updated: 2026-08-16

---

## 1. Purpose and non-goals

### 1.1 Purpose

A reliable, lightweight, maintainable testing system that grows with the system. Tests execute the real
production code, assert expected results, detect regressions, and run fast enough to belong in the
day-to-day feedback loop. Testing is part of every implementation phase, not a retrospective.

### 1.2 Non-goals

| Not a goal | Why |
|------------|-----|
| 100% coverage | Coverage identifies untested code; it never proves quality (§8). A tautological test that asserts the production formula against itself is worthless at any coverage level |
| Browser tests for every UI element | Acceptance tests are few, deliberate, and fragile by nature (§5) |
| Testing against production data | Never. Integration/functional tests run only against a `*_testing` database (§9) |
| Calling Hermes or live SARS from normal tests | Unit tests are offline and deterministic; Hermes/SARS are fixture-backed (§12) |
| A test framework embedded in production | Tests depend on production; production never depends on tests (§4.5) |
| Replacing the PIP stack | The PHPUnit/Laravel ecosystem already in PIP is retained (see §3) |

### 1.3 The governing principle, restated for testing

[G](G-ai-architecture.md) §1 says *maths decides; AI explains*. For testing that hardens into three rules:

1. **Test the actual production code, never a copy of it.** A test that re-implements a calculation and
   compares it to itself proves nothing (§7.2).
2. **Assert exact expected values wherever one is knowable.** `assertNotNull` is only acceptable when no
   specific value can be stated; for money, an exact value is almost always knowable (§7).
3. **Every figure is reproducible and every rule versioned.** A calculation records which rule/assumption
   rows produced it, so a test can pin an expected value to a specific version (§7, §12).

---

## 2. Testing layers

The four layers follow a testing pyramid: many fast unit tests at the base, a shrinking number of
integration and functional tests, and a small set of acceptance tests at the tip. Each layer is a
separate PHPUnit testsuite and a separate directory, and the layers are physically isolated.

```mermaid
graph TD
    subgraph fast ["FAST profile — bare PHP, no Docker, no DB, no network"]
        Unit["Unit — pure domain calculations, validators, rules"]
        Arch["Architecture — boundary & convention enforcement"]
    end
    subgraph standard ["STANDARD profile — Docker + PostgreSQL"]
        Integration["Integration — service → repository → test DB"]
        Functional["Functional — HTTP → route → controller → response"]
    end
    subgraph full ["FULL profile — CI / release"]
        Acceptance["Acceptance — Playwright critical workflows"]
    end
    Unit --> Integration --> Functional --> Acceptance
```

### 2.1 Unit

Fast, isolated, deterministic. Pure domain code with no framework boot, no database, no HTTP, no external
API, no Hermes, no cron, no network.

- Extends `Tests\Support\UnitTestCase` (a bare `PHPUnit\Framework\TestCase`).
- Subjects: tax calculations (section 7C, donations, interest, exemptions), bond amortisation, rental and
  portfolio calculations, acquisition-capacity calculations, domain services, validators, rules engines,
  data transformations.
- Dependencies are mocked/stubbed or, better, passed as value objects and injected clocks/repositories.
- Unit tests must run on the developer's host PHP with no extensions (see §9.3 and §7.1).

### 2.2 Integration

Verifies multiple application components together: application service → repository → test database.

- Extends `Tests\Support\IntegrationTestCase` (`RefreshDatabase`, `Http::preventStrayRequests()`).
- Subjects: property/bond/lease/rental persistence, portfolio calculations over persisted data, TAX↔PMD
  integration, repository behaviour, the Hermes/rule-import mechanism (source → parser → proposed rule →
  validation → `PENDING_REVIEW`).
- Physically separate from Unit; requires the PostgreSQL + PostGIS test database (§9).

### 2.3 Functional / API

Tests the actual HTTP/application interface. A real request traverses routing, authentication, middleware,
FormRequest validation, controller, application service and response. The production path executes; the
application under test is never mocked (only true externals — OpenSearch, OpenAI, Hermes, geocoding — are
faked via `Http::fake()` / container bindings).

- Extends `Tests\Support\FunctionalTestCase`, using `getJson`/`postJson`/`patchJson`/`deleteJson`.

### 2.4 Acceptance

Browser end-to-end tests for only the most important workflows, kept deliberately small (§5). Run with
Playwright against the compose stack, not with PHPUnit.

### 2.5 Architecture

A fifth, lightweight suite that enforces the ownership boundaries of [C](C-domain-ownership.md) §6.3 and
the layer rules of this document. Plain PHPUnit tests using filesystem scanning; no new framework (§10).

---

## 3. Testing technology

### 3.1 Decision: PHPUnit 11 + Laravel native testing, not Codeception

The original brief suggested Codeception with PHPUnit underneath, but reserved the right to deviate if
inspection revealed a concrete reason. It did:

1. PIP already runs **PHPUnit 11.5** with Laravel's native testing layer (`RefreshDatabase`,
   `Sanctum::actingAs`, `Http::fake`, `assertJsonPath`) across 25 classes and ~116 tests. Introducing
   Codeception would add a second runner and require migrating an already-passing suite for no functional
   gain.
2. Codeception's Laravel module historically **trails new Laravel majors**; Laravel 12 support is a live
   version risk with no compensating benefit here.
3. PHPUnit 11 `<testsuite>` elements already provide everything the four layers need, without an extra
   `codeception.yml` + per-suite config layer.

Pest is likewise not introduced — it is not "newer and therefore better", and the existing suite is
PHPUnit-class style. The stack is:

| Package | Role | Status |
|---------|------|--------|
| `phpunit/phpunit ^11.5` | All four PHP test layers | Already present in PIP |
| `laravel/pint` | Formatting + `--test` in CI | Already present; config added (§6) |
| `larastan/larastan ^3` | Static analysis, level 5 | Added (Phase 3.5) |
| `infection/infection ^0.29` | Mutation testing, `app/Domain` only | Added (§11) |
| `@playwright/test` | Acceptance (all four SPAs) | Added at repo root (§5) |
| `vitest` | Frontend unit tests | Already in PIP frontend |

Architecture tests use no new framework — they are plain PHPUnit tests over `symfony/finder` (already a
Laravel dependency) plus token scanning.

### 3.2 Why Playwright for acceptance

PIP/PMD/TAX/DS are standalone Vite/React SPAs that talk to Laravel APIs over HTTP — not Blade pages served
by Laravel. Laravel Dusk is designed for Laravel-served pages and would need one install per backend.
Playwright drives a real browser against the whole stack, one tool covers all four frontends, and it is
CI-friendly (traces and screenshots on failure).

---

## 4. Directory structure

The requested single `tests/` tree cannot apply verbatim: PIP, PMD and TAX are three separate Laravel
applications with separate `composer.json`, autoloaders and databases. The structure is therefore
**replicated per application**, with an ecosystem-level orchestrator and one shared acceptance suite.

```
PropertySystem/
├── PIP/backend/tests/
│   ├── Unit/                  # no framework boot, no DB, no network
│   │   ├── Domain/
│   │   └── Support/
│   ├── Integration/           # DB + container, no HTTP
│   ├── Functional/            # real HTTP through routes/middleware/controllers
│   │   └── Api/
│   ├── Architecture/          # boundary and convention enforcement
│   ├── Fixtures/              # deterministic data + financial vectors
│   │   ├── SarsRules/         # versioned SARS rule fixtures (JSON)
│   │   └── Vectors/           # exact input/output vectors from K and L
│   └── Support/               # UnitTestCase, IntegrationTestCase, assertions, builders
│
├── PMD/backend/tests/         # same shape, created at Phase 5.0
│   └── Unit/{Bond,CashFlow,Portfolio,Acquisition}/ ...
├── TAX/backend/tests/         # same shape, created at Phase 6.0
│   └── Unit/{Section7C,Donations,Interest,Rules}/ ...
│
├── tests-e2e/                 # Playwright, ecosystem-wide
│   ├── critical-workflows/
│   └── fixtures/
│
└── scripts/test.sh            # fast | standard | full [app]
```

### 4.1 Existing suite migration

`tests/Feature/*` splits by what each test actually does:

- **`tests/Functional/Api/`** — the HTTP-driven tests (every test that issues `getJson`/`postJson`/
  `patchJson`/`deleteJson` through a real route): `AuthTest`, `ApiContractTest`, `DealTest`,
  `PropertyIdentityTest`, `SearchTest`, `ServiceTokenTest`, `AdminUserTest`, `RegistryTest`,
  `CalculationTest`, `DealNotificationTest`, `KnowledgeFactTest`, `ReferenceEnvelopeTest`, `ExampleTest`,
  `SpatialTest`, `IngestTest`, `PriceHistoryTest`, `SearchIndexLifecycleTest`.
- **`tests/Integration/`** — the non-HTTP service/repository/model tests: `RegistryReconcileTest`
  (artisan command over the DB), `TimelineAppendOnlyTest` (append-only model guards), and
  `AiDecisionPipelineTest` (moved out of `Unit` because it reads/writes `AiResponseCache`).
- **`tests/Unit/`** — the pure domain tests (`InvestmentEngineTest`, `SaFinancialCalculatorTest`,
  `ConfidenceEngineTest`, `RiskEngineTest`, `ExampleTest`) are converted from `Tests\TestCase` to a bare
  `Tests\Support\UnitTestCase`, so they no longer boot Laravel.

This is a namespace rename plus a base-class change, mechanical and behaviour-preserving: all 116 tests
must still pass afterwards (verified: 116 discovered — Unit 11, Integration 8, Functional 97).

### 4.2 Isolation between layers

| Layer | Base class | Laravel boot | Database | Network | Notes |
|-------|-----------|--------------|----------|---------|-------|
| Unit | `UnitTestCase` | no | no | no | bare PHPUnit |
| Architecture | `PHPUnit\Framework\TestCase` | no | no | no | filesystem scans |
| Integration | `IntegrationTestCase` | yes | `RefreshDatabase` | stray requests blocked | `_testing` DB guard |
| Functional | `FunctionalTestCase` | yes | `RefreshDatabase` | externals faked | real HTTP kernel |
| Acceptance | n/a (Playwright) | — | — | local compose | few workflows |

### 4.3 Bootstrap template for PMD and TAX backends

Phases 5.0 (PMD) and 6.0 (TAX) replicate PIP's test structure exactly, then adjust the namespace and
database name. The template, in bootstrap order:

1. **Directories** — create `tests/{Unit,Integration,Functional/Api,Architecture,Fixtures/{Vectors,SarsRules},Support}/`.
   TAX seeds `Fixtures/SarsRules` from K's worked examples; PMD omits it (no SARS rules in PMD).
2. **Support base classes** — copy from `PIP/backend/tests/Support/` (same `Tests\Support` namespace):
   `UnitTestCase`, `IntegrationTestCase` (keep `RefreshDatabase` + `preventStrayRequests`, but point the
   `_testing` guard at the app's own DB prefix), `FunctionalTestCase`, `ArchitectureTestCase`,
   `MoneyAssertions`.
3. **`phpunit.xml`** — four `<testsuite>` elements (Unit / Architecture / Integration / Functional),
   `<source><include>app</include></source>`, and `<php><env>` forcing `DB_DATABASE={app}_testing` with
   `force="true"`. Copy PIP's and change `pip_testing` → `{app}_testing`.
4. **Composer scripts** — copy `test:fast`, `test:unit`, `test:standard`, `test:full`, `test:coverage`,
   `test:mutation`, `lint`, `analyse`; add `larastan/larastan` (level 5 + committed baseline) and
   `infection/infection ^0.29` scoped to the app's domain namespaces.
5. **Config files** — `pint.json` (laravel preset), `phpstan.neon` + baseline, and `infection.json` scoped
   to the app's domain (PMD: `Bond`/`CashFlow`/`Portfolio`/`Acquisition`; TAX:
   `Section7C`/`Donations`/`Interest`/`Rules`).
6. **Database** — `scripts/ensure-testing-dbs.sh {app}` provisions `{app}_testing` (§9).
7. **Vectors first** — seed `tests/Fixtures/Vectors` from L (PMD) or K (TAX) worked examples *before* the
   first engine test, and pin them with a `FixtureIntegrityTest` exactly as PIP does (§7.3, §12).

Adopt the template **before** the first engine test is written; retrofitting it afterwards is what this
deliverable exists to prevent.

---

## 5. Acceptance (browser) tests

Deliberately few. Initial and future critical workflows:

1. **PIP (now):** login → search → open a property → run a calculation → see the result.
2. **PMD (Phase 5):** create property → configure financing → create tenant → record rental → view property
   performance.
3. **TAX (Phase 6):** create shareholder loan → calculate tax impact → see the warning.

No browser test for individual UI elements. Flakiness is treated as a defect, and a failing acceptance test
fails only the `full` pipeline (§6), never the fast loop.

---

## 6. Test execution profiles

Three profiles, defined as Composer scripts and an orchestrator.

Per application (Composer scripts, e.g. `PIP/backend`):

```
composer test:fast      # phpunit --testsuite Unit,Architecture            (< 5s, no Docker)
composer test:standard  # phpunit --testsuite Unit,Architecture,Integration,Functional
composer test:full      # standard + coverage gate (acceptance runs from repo root)
composer test:unit      # phpunit --testsuite Unit --filter Section7C      (single layer/test)
composer lint           # pint --test
composer analyse        # phpstan analyse
```

Ecosystem orchestrator `scripts/test.sh`:

```
./scripts/test.sh fast       # every app's Unit + Architecture + static analysis
./scripts/test.sh standard   # + Integration + Functional in Docker, + vitest
./scripts/test.sh full       # + Playwright acceptance + PIP/testing/smoke-test.sh
./scripts/test.sh fast pip   # scope to one app
```

`composer test` remains an alias of `test:standard` so no existing habit breaks. The guiding requirement:
`vendor/bin/phpunit --testsuite Unit` must not launch browsers, boot the HTTP kernel, or require the
complete application stack.

---

## 7. Financial calculation testing

### 7.1 Money and precision

Laravel serialises decimals as strings. Assertions normalise both sides to integer cents in pure PHP —
**no `bcmath`**, because the developer host runs bare PHP 8.2 with no extensions and the fast loop must not
depend on one. A `MoneyAssertions` trait (in `Tests\Support`) does the comparison and, on failure, prints
the inputs:

```
Failed asserting Section 7C deemed donation.
EXPECTED: R6,750.00
ACTUAL:   R7,200.00
INPUT:    loan=R180,000.00  actual_rate=4.00%  official_rate=7.75%
RULE:     SECTION_7C_OFFICIAL_RATE v2026-07  tax_year=2026/27
```

### 7.2 Anti-tautology rule

Tests import and call the production class (`Section7CCalculator`, `BondAmortisationEngine`,
`SaFinancialCalculator`, …) and compare its output to a **known expected value**. A test that recomputes
the formula inside the test body is a review-blocking error. Mutation testing (§11) is the mechanical proof
that the assertions actually bite.

### 7.3 Test vectors (exact values, sourced)

`tests/Fixtures/Vectors/` holds exact input/output vectors as PHP arrays consumed by data providers, each
citing its source section so a doc change and a test change travel together.

| Source | Vector |
|--------|--------|
| [K §6.5](K-tax-engine.md) | Loan R180,000 at 4% → actual interest R7,200; official 7.75% → R13,950; deemed donation **R6,750**; loan balance **unchanged at R180,000** |
| [K §8](K-tax-engine.md) | Bands R105,000 / R127,500 / R142,500 / R150,000; R135,000 → `ORANGE`, R145,000 → `RED`, R155,000 → `CRITICAL` |
| [K §9.4](K-tax-engine.md) | Personal interest exemption **R23,800** resolved from the rules table, never a literal |
| [K §20](K-tax-engine.md) | Seed loans: R1,320,000 at 0% (Dec 2024); R180,000 at 4% (Aug 2026) |
| [L §6.1](L-pmd-financial-engine.md) | Rental R9,500 − expenses R3,100 = NOI **R6,400**; − interest R5,900 = profit **R500**; − capital R1,400 (total payment R7,300) = net cash flow **−R900** |
| [C §6.2b](C-domain-ownership.md) | +0.5% on 1 Oct → cash flow −R900 → **−R1,150**; capacity 14 → **17 months**; strategy `HEALTHY` → `WATCH` |

### 7.4 Boundary matrices

Data-provider matrices per engine:

- Donations exemption: R149,999.99 / R150,000.00 / R150,000.01.
- Interest rates: 0%; contractual; exactly the official rate; one basis point below; one basis point above
  (section 7C shortfall must be exactly zero at and above the official rate).
- Loan principal: R0, R1, R180,000, R1,320,000, R50,000,000.
- Dates: 1 March; last day of February; leap-year February; loan starting mid-year; loan ending mid-year;
  **official rate changing mid-year** (asserting the split-segment sum equals the whole).
- Repayments: none; partial; full; multiple in one year; re-advance (must increase principal, not net off).
- Bond amortisation: first period; final period; an additional repayment shortening the term.

### 7.5 Failure paths

Equal weight to invalid inputs: negative principal, invalid rate, unknown tax year, **missing SARS rule
must throw rather than default**, missing assumption must throw, invalid date range, duplicate transaction,
cross-entity aggregate without a grant must fail closed, ungranted profile must 404.

---

## 8. Coverage

pcov (fast, ~5% overhead) in the Docker dev stage. Measure first, then ratchet. Initial gates, enforced
per-namespace by `scripts/coverage-gate.php` reading the clover report (PHPUnit has no native per-path
minimum):

| Scope | Target |
|-------|--------|
| `app/Domain/**` | 90% line, and every public calculation method covered |
| `app/Services/**` | 75% |
| `app/Http/Controllers/**` | 60% (functional tests provide this naturally) |
| `app/Infrastructure/**`, `app/Providers/**` | no gate (thin adapters over externals) |
| repository floor | 65%, raised deliberately, never lowered silently |

Coverage identifies untested code; it is explicitly not the definition of quality. The domain gate is
backed by mutation testing (§11), the real quality signal.

---

## 9. Database testing

- **PostgreSQL 16 + PostGIS, not SQLite.** PostGIS spatial queries, `jsonb` and decimal semantics all
  differ; SQLite would give false confidence on exactly the money and geography code that matters.
- One `*_testing` database per app: `pip_testing` (exists), `pmd_testing`, `tax_testing`.
  `scripts/ensure-testing-dbs.sh` provisions them idempotently (generalising the existing
  `ensure-pip-testing-db.sh`).
- `RefreshDatabase` (migrate once, wrap each test in a transaction) is the default; `DatabaseTruncation`
  only where a test needs committed state.
- **Production-safety guard** on `Tests\TestCase` (`GuardsTestDatabase`): abort unless the connection's
  database name ends in `_testing` **and** `APP_ENV === 'testing'`. The check runs in
  `beforeRefreshingDatabase()` so `RefreshDatabase` never migrates a live database. Functional tests
  inherit this (they previously did not). `scripts/test.sh standard|full` also refuses to run from
  `/opt/propertysystem` (Contabo) unless `PROPERTYSYSTEM_ALLOW_DB_TESTS=1`. CI and local Docker still
  use `pip_testing`. This makes "never test against production data" structural, not aspirational.
- Unit tests get no database connection; the architecture suite fails any Unit test that resolves one.

---

## 10. Architecture tests

`tests/Architecture/` encodes [C §6.3](C-domain-ownership.md)'s named violations as executable rules,
plus this document's layer rules. Plain file/token scans, run in the FAST profile:

- No file under `app/` references `Tests\`, `PHPUnit\`, `Mockery\` or `Faker\` (test-suite removability, §4.5).
- `app/Domain/**` never references `Illuminate\Database`, `Illuminate\Http`, facades or `env()` (the domain
  stays pure and unit-testable).
- No Unit test extends `Tests\TestCase`, uses `RefreshDatabase`, or names a `DB_` env var.
- No numeric SARS literal (rate or threshold) in the TAX namespace — all values resolve through the rule
  repository (K §19.1).
- PMD namespaces contain no tax concepts (deductibility, section 7C, SARS); TAX writes no PMD-owned
  property or bond table.
- PIP never writes registry-owned property identity fields; no system mints `property_uid` locally.
- DS persists no financial fact — cache tables only, with a staleness column.
- No AI/LLM class is reachable from a financial calculation path (AI explains, maths decides).
- Every money column is `decimal`, never `float` (scanned from migrations).

---

## 11. Mutation testing

Infection scoped to `app/Domain` only (later: PMD's `Bond`/`CashFlow`/`Portfolio`/`Acquisition`, TAX's
`Section7C`/`Donations`/`Interest`). Never the full app — mutating HTTP glue teaches nothing and is slow.

Targets: MSI 85, covered-MSI 90 for financial namespaces, introduced as a report first and promoted to a
hard gate once the initial noise is triaged. Cadence: weekly scheduled CI, manual dispatch, and required
before tagging a release. Never on the developer's inner loop.

Purpose, in one sentence: *"If the production calculation is deliberately changed, do the tests detect the
error?"*

---

## 12. Fixtures and test data

- Model factories for every domain table as it is created (today only `UserFactory` exists) — the default
  fixture mechanism for Integration and Functional tests.
- Immutable **scenario builders** in `tests/Support/Builders/` for multi-object graphs (property + ownership
  entity + bond + tenant + lease + rentals), so a workflow test reads as intent rather than 40 lines of setup.
- **SARS rule fixtures** as versioned JSON in `tests/Fixtures/SarsRules/{tax_year}.json`, mirroring the
  `sars_tax_rules` row shape. Unit tests inject a `FakeTaxRuleRepository` backed by these; Integration tests
  seed the real table from them. A SARS website change therefore can never break the unit suite.
- Fixed clock everywhere: `Carbon::setTestNow()` in Integration/Functional, an injected clock in Unit. No
  `now()` in a domain calculation.
- Fixed faker seed; no random money values in assertions.
- Test data is deterministic, offline, and independent of production data and live SARS.

### 12.1 Hermes / SARS boundary

Hermes is never called from Unit or Integration calculation tests. A separate, small Integration suite
covers the import mechanism (source → parser → proposed rule → validation → `PENDING_REVIEW`) against
recorded fixture payloads, and asserts no path reaches `ACTIVE` without a human.

---

## 13. Test isolation

- Tests never depend on execution order. A test that passes only because another ran first is invalid.
- Each test establishes its required state and cleans up after itself (transaction rollback, fakes reset).
- Parallel execution for the Unit suite is considered where it pays; the database suites stay serialised on
  one schema.
- Stray HTTP requests are blocked in Integration tests (`Http::preventStrayRequests()`).

---

## 14. CI strategy

GitHub Actions (`legendaryweb/PropertySystem`). Four workflows:

| Workflow | Trigger | Contents | Required |
|----------|---------|----------|----------|
| `ci-fast.yml` | every push and PR | pint `--test`, phpstan, Unit + Architecture, vitest | yes |
| `ci-standard.yml` | every PR | PostGIS + redis services, migrate `*_testing`, Integration + Functional + coverage gate | yes |
| `ci-full.yml` | merge to `main`, tags, nightly | compose stack, Playwright acceptance, smoke-test.sh | no (release) |
| `mutation.yml` | weekly, manual | Infection over `app/Domain` | no |

No `continue-on-error` on required suites; a failing required test fails the stage. Branch protection on
`main` requires `ci-fast` and `ci-standard`. Known test failures are never silently ignored.

---

## 15. Test failure reporting

A failure must make clear: test name, layer, expected value, actual value, relevant input, relevant
rule/version, stack trace, and environment. Financial failures surface their input assumptions (see §7.1).
Money comparisons go through `MoneyAssertions` so the input block is always present.

---

## 16. Test-as-you-build workflow

A sub-phase is not complete until:

1. Expected behaviour is stated, with numbers where money is involved.
2. Test vectors and boundary cases are written into `tests/Fixtures/Vectors/` — before or alongside the code.
3. Production code is implemented.
4. Unit tests cover the calculation, its boundaries and its failure paths.
5. Integration tests cover persistence and cross-service behaviour where the sub-phase touches them.
6. Functional tests cover any new endpoint, through the real route.
7. Acceptance coverage only if the sub-phase completes a user-visible workflow.
8. `./scripts/test.sh standard` is green and the domain coverage gate holds.
9. The roadmap `*Acceptance:*` line is demonstrably satisfied by a named test.

"The code compiles" and "the endpoint returns 200" are not completion. Phases 5 and 6 already write their
acceptance criteria as testable assertions (L §21.5, K §19.2); this workflow makes those the gate.

---

## 17. Responsibilities

| Who | Responsibility |
|-----|----------------|
| Engine author | Unit tests + vectors + boundary matrix for every calculation |
| Service author | Integration tests for persistence and cross-service behaviour |
| Endpoint author | Functional test through the real route |
| Phase owner | Acceptance test only where a user workflow completes |
| Reviewer | Rejects tautological tests, missing failure paths, order-dependent tests |
| CI | Runs the profiles; fails the appropriate stage on any required failure |

---

## 18. What must never be done

- Never call Hermes from a unit test.
- Never use live SARS data in a unit test (fixtures only, §12).
- Never run tests against a production or non-`_testing` database (§9).
- Never write a test that recomputes the production formula and compares it to itself (§7.2).
- Never assert `assertNotNull` when an exact expected value is known (§7).
- Never hard-code a SARS rate, threshold or financial assumption in production code (K §19.1, L §17.3).
- Never make production code depend on `Tests\`, `PHPUnit\`, `Mockery\` or `Faker\` (§4.5).
- Never silently ignore a failing required test in CI.
- Never let a test depend on execution order.
- Never introduce a second overlapping test runner without a recorded reason (§3.1).
- Never make a unit test require a database, a browser, or network access.

---

## 19. Open questions

| # | Question | Needs deciding by |
|---|----------|------------------|
| 1 | Final coverage thresholds after the first measured baseline (the §8 figures are initial) | Phase 3.5 sign-off |
| 2 | MSI / covered-MSI targets after the first Infection run is triaged | Phase 3.5 sign-off |
| 3 | Whether Unit tests run in parallel (xdist-style) or stay serialised | Phase 3.5, if the suite grows |
| 4 | Where the shared Playwright suite's test data/secrets (seed login) live in CI | Phase 3.5, with Ops |
