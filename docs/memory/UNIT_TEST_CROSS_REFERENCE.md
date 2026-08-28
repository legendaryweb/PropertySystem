# Unit-test cross-reference

**Date:** 2026-08-26  
**Scope:** `tests/Unit` in PIP, PMD and TAX backends (deliverable [M](../architecture/M-testing-architecture.md) §2.1).  
**Not in scope:** Integration, Functional, Architecture, Playwright, Vitest. Those layers are mentioned only where they are the *only* coverage of a unit-layer subject.

**Method:** Every `*Test.php` under `tests/Unit` was mapped to the `App\Domain` (and related) classes it imports and instantiates. Assertions were classified as exact-value (`assertSame` / `assertCents` / `assertMoneyEquals`), ordinal (`assertGreaterThan` / `assertEqualsWithDelta` with a wide band), or weak (`assertNotNull` / `assertTrue(true)`). Production engines from [L §17.1](../architecture/L-pmd-financial-engine.md) and [K §19](../architecture/K-tax-engine.md) were checked for a dedicated unit test that calls the real class.

Host PHP on this machine is 8.2; Composer platform checks require ≥ 8.3, so the suites were **not re-executed** here. This is a static reliability audit, not a green/red run.

---

## 1. Verdict

**TAX and PMD unit tests mostly do test production code**, with exact known values from K/L vectors. They would fail if the engines’ maths changed. **PIP is mixed:** the SA financial calculator is real and strict; investment/risk scoring is ordinal; one Laravel skeleton test asserts `true === true`; and PIP’s fixture-integrity suite checks TAX/PMD numbers that PIP itself never computes.

The unit layer is a genuine fast loop for the deterministic engines. It is **not** a complete proof of the main system: checksums, registry resolution, Eloquent rule/assumption stores, HTTP, and PMD’s `WarningComposer` / strategy `HEALTHY`→`WATCH` path are missing or only covered slower.

| App | Unit files | Test methods | Domain types | Engines with a unit test that instantiates them |
|-----|------------|--------------|--------------|--------------------------------------------------|
| **TAX** | 21 | 111 | 72 | 12 / 12 calculation engines |
| **PMD** | 20 | 53 | 60 | 13 / 14 of L §17.1 services (`WarningComposer` has none) |
| **PIP** | 9 | 41 | 24 | 4 / 4 scoring/finance engines; `Checksum` has no unit test |
| **DS** | 0 | 0 | — | No backend |

---

## 2. What “testing production code” means here

M §7.2: a unit test must **import and call the production class** and compare output to a **known expected value**. A test that recomputes the formula, or that only asserts a fixture array still contains the same literals, does not protect the system.

Three buckets appear in this suite:

| Bucket | What it actually exercises | Reliable as a regression net? |
|--------|----------------------------|-------------------------------|
| **Production engine** | `new BondAmortisationEngine` / `new Section7cEngine` / … then exact cents | Yes, if the expected value is independent of the implementation |
| **Production helper / enum** | `Money`, `DocumentKind`, `RuleStatus`, `Dates` | Yes for that helper; not a substitute for the engine |
| **Fixture / test double** | `PmdVectors`, `TaxVectors`, `FakeTaxRuleRepository`, `MoneyAssertions` | Guards the *inputs* other tests use. Does not prove an engine. |

TAX engines inject `FakeTaxRuleRepository`, which implements the production `TaxRuleRepository` interface, reads the **production catalogue** (`database/data/sars_tax_rules.json`), and delegates row choice to production `RuleCandidatePicker`. That is the correct unit-layer pattern: maths is live, SARS rows are frozen data. The Eloquent adapter is covered in `TAX/backend/tests/Integration/TaxRuleRepositoryTest.php`, not here.

---

## 3. Per-app cross-reference

### 3.1 TAX — strongest unit layer

Every calculation engine under `app/Domain/Tax` and `app/Domain/TaxRules` that has a public `calculate` / `assess` / `forecast` / `extract` / `pick` is instantiated by a dedicated unit test. Expected values are pinned (`assertSame` on integer cents), often via `TaxVectors` and the SARS catalogue.

| Production class | Unit test | Calls production? | Assertion quality | Notes |
|------------------|-----------|-------------------|-------------------|-------|
| `Section7cEngine` | `Section7cEngineTest` | Yes | Exact K §6.5 (R6,750 deemed donation); official-rate boundary matrix; mid-year split | Also asserts missing rules throw |
| `LoanForecastEngine` | `LoanForecastEngineTest` | Yes | Exact cents; advance vs repayment not netted | Shared with 7C via segments |
| `DonationsAllowanceTracker` | `DonationsAllowanceTrackerTest`, `RuleYearRegressionTest` | Yes | Exact exemption / tax; 2024/25 unchanged when 2026/27 overlay moves | K §19.2 regression guard |
| `ThresholdEngine` | `ThresholdEngineTest` | Yes | K §8 bands including R135,000 → `ORANGE` | Data-provider matrix |
| `InterestExposureEngine` | `InterestExposureEngineTest` | Yes | Exact cents + labels | Catalogue-backed |
| `YearEndEstimateEngine` | `YearEndEstimateEngineTest` | Yes | Exact PIT / rebate / MSFTC / AMTC vectors | `assertNotNull` only on wording |
| `ScenarioEngine` | `ScenarioEngineTest` | Yes | Exact labelled figures | |
| `RuleChangeImpactEngine` | `RuleChangeImpactEngineTest` | Yes | Exact affected-calculation cents | |
| `SlipExtractionEngine` | `SlipExtractionEngineTest` | Yes (`$this->engine()->extract`) | Exact line cents, kind, gaps | Till fixtures, not live OCR |
| `WarningComposer` | `WarningComposerTest` | Yes | Codes / labels | |
| `PmdCategoryMapper` | `PmdCategoryMapperTest` | Yes | Exact mapping + throw on unknown | Boundary with PMD |
| `RuleCandidatePicker` | `RuleCandidatePickerTest` | Yes (static `pick`) | ACTIVE vs SUPERSEDED | Shared by fake and Eloquent |
| `RuleResolution` | `RuleResolutionTest` | Yes | 15 cases; throws on wrong unit | |
| `LineCatalogue` | `LineCatalogueTest` | Yes (production JSON) | Direction / deductibility / ITR12 section | Reads `database/data/tax_line_catalogue.json` |
| `SlipText` | `SlipTextTest` | Yes | Exact normalisation | |
| OCR `DocumentOcr`, `TesseractOcrProvider` | `Ocr/*Test` | Yes | Exact stdout / argv with a recording runner | No live tesseract |

**TAX unit tests that do not call a production engine**

| Test | What it tests | Risk |
|------|---------------|------|
| `FixtureIntegrityTest` | Vector constants + fake repo against catalogue | Intentional fixture guard. Comment states it is not a substitute for engine tests. Those engine tests exist. |
| `FakeTaxRuleRepositoryTest` | The **test double**’s date edges and overlays | Useful, but a fake can drift from Eloquent. Mitigated: both use `RuleCandidatePicker`; Eloquent is integration-tested. |
| `RuleEnumsTest` | Enum helpers only | Fine as a catalogue lock; not maths. |

**TAX production with no dedicated unit test (acceptable or gap)**

| Class | Role | Coverage |
|-------|------|----------|
| `Interest` | Daily accrual in cents | **Indirect** — `Section7cEngine` / `LoanForecastEngine` / TAX `ScenarioEngine` pin exact cents that go through `Interest::accrued`. No isolated test. |
| `YearEndEstimateSerializer` | Array shape for HTTP | **Missing at unit.** Used by controllers; should be Functional. Thin, low risk. |
| `TaxHealthSummary` | DTO | No unit test; assembled in services. |
| `SlipItemCatalogue` / `SlipSupplierCatalogue` | Lookups | Exercised through `SlipExtractionEngine`. |
| Domain `Checksum` / auth enums | Plumbing | Not unit-tested (same pattern as PIP/PMD). |

**K §19.2 unit-layer score**

| Guard | Unit coverage |
|-------|----------------|
| Regression across years | Yes — `RuleYearRegressionTest` |
| No principal inflation (7C) | Yes — `Section7cEngineTest` |
| Exemptions distinct | Yes — donations vs interest engines separately |
| Resolution throws | Yes — missing rule / empty catalogue |
| Rate-period splitting | Yes — mid-year official-rate change |
| No silent activation | Not a unit concern (proposal workflow → Functional/Integration) |
| Grant isolation | Not unit (HTTP/DB) |
| Reproducibility after later versions | Yes — same 2024/25 cents after 2026 overlay |

---

### 3.2 PMD — strong money engines, one missing L service, strategy hole

L §17.1 lists eleven deterministic services. Ten have unit tests that `new` the production class. `WarningComposer` is used by `DashboardController` and has **no unit test**.

| L §17.1 service | Unit test | Calls production? | Assertion quality |
|-----------------|-----------|-------------------|-------------------|
| `AssumptionRepository` (in-memory) | `AssumptionRepositoryTest` | Yes — `InMemoryAssumptionRepository` | Throws on missing; historical vs current row ids |
| `BondAmortisationEngine` | `BondAmortisationEngineTest` | Yes | Exact January 12% / 12.50% / split / extra / advance vectors |
| `BondReconciliationService` | `BondReconciliationServiceTest` | Yes | Exact −1,713c difference; match → null |
| `PeriodBuilder` | `PeriodBuilderTest` | Yes | Actual supersedes projection; annual roll-up sums months |
| `PropertyCashFlowEngine` | `PropertyCashFlowEngineTest` | Yes | L §6.1: profit **+R500**, cash flow **−R900** |
| `PortfolioEngine` | `PortfolioEngineTest` | Yes | Exact 50% share: acquisition 54_700_000c, LTV bps |
| `StrategyRuleEngine` | `StrategyRuleEngineTest` | Yes | Only `RequiresReview` and `Warning` — see gap below |
| `AcquisitionCapacityEngine` | `AcquisitionCapacityEngineTest` | Yes | Exact months/usable after reserve |
| `ScenarioEngine` | `ScenarioEngineTest` | Yes | Base actuals unchanged; modified cents pinned |
| `PerformanceMonitor` | `PerformanceMonitorTest` | Yes | All 13 detection codes + figure pins |
| `WarningComposer` | **none** | — | Dashboard still composes warnings in production |

**Other PMD production classes with unit tests**

| Class | Test | Quality |
|-------|------|---------|
| `CostBasisCalculator` | `CostBasisCalculatorTest` | Exact L §3.1 acquisition vector (`assertCents`) |
| `BondScheduleComposer` | `BondScheduleComposerTest` | Exact projected vs captured instalment; remaining months 240 → 205 after extra |
| `OccupancyEngine` | `OccupancyEngineTest` | Exact vacancy / arrears / write-off cents |
| `LeaseRentSchedule` | `LeaseRentScheduleTest` | Exact rent before/after escalation |
| `StatementProposalParser` | `StatementProposalParserTest` | Exact levy amount/date from vector text |
| `StrategyActuals` | `StrategyActualsTest` | Exact bps; omits LTV without valuation |
| `DocumentKind` | `DocumentKindTest` | Locks L §18 evidence catalogue |
| `Money` / `Rounding` | `MoneyTest` | Decimal round-trip; half-up matches January interest vector |
| `Dates` | `DatesTest` | Support helper, not an engine |

**PMD production with no unit test**

| Class | Why it matters |
|-------|----------------|
| `WarningComposer` | L §17.1 service. Turns detections + strategy statuses into the dashboard warning list. Untested. |
| `Checksum` / `ReferenceEnvelope` | Used on Property, Purchase, BondStatement, Expense, TaxPublisher, … No PMD unit (and no PMD functional checksum test found). Order-stable hashing is only unit-adjacent in PIP Functional `ReferenceEnvelopeTest`. |
| `RegistryResolver` | Interface; HTTP adapter is Infrastructure. Correctly *not* a unit subject — but then Functional/Integration must carry it. |
| `StrategyRuleEngine` `Healthy` / `Watch` | Production implements all four statuses. Unit tests never assert `HEALTHY` or `WATCH`. |

**L §21.5 unit-layer score**

| Guard | Unit coverage |
|-------|----------------|
| Amortisation correctness (pinned daily accrual) | Yes — January vectors, not a full bank-statement reconstruction |
| Rate-period splitting | Yes — 12.00% / 12.50% mid-month |
| Additional repayment separate from scheduled capital | Yes |
| Advance never netted | Yes (also capitalised cost) |
| L §6.1 profit +R500 / cash −R900 | Yes |
| Entity isolation / fail-closed grants | Not unit (HTTP/DB) |
| Projections never overwrite actuals | Yes — `PeriodBuilderTest` + `ScenarioEngineTest` |
| Missing assumption throws | Yes — in-memory; Eloquent in Integration |
| C §6.2b cash −R900→−R1,150; capacity 14→17; `HEALTHY`→`WATCH` | **Not executed against PMD engines.** The numbers live only as literals in **PIP** `PmdVectors::BOND_RATE_CHANGE`, asserted by PIP `FixtureIntegrityTest`. PMD’s own `PmdVectors` has no `BOND_RATE_CHANGE`. |
| No tax logic in PMD | Architecture test, not Unit |

`PmdVectors::TWELVE_MONTH_2026` (twelve independently rounded months) is used in **Functional** cash-flow tests and for February in `BondScheduleComposerTest`. The unit amortisation suite does not walk all twelve months.

---

### 3.3 PIP — real calculator tests plus leftover scaffolding

PIP Domain is smaller. Four engines exist; all are instantiated. Quality varies sharply.

| Production class | Unit test | Calls production? | Assertion quality |
|------------------|-----------|-------------------|-------------------|
| `SaFinancialCalculator` | `SaFinancialCalculatorExactTest` | Yes | Exact transfer-duty brackets (SARS 1 Apr 2025 table); money helper; bond payment within **one cent** |
| `SaFinancialCalculator` | `SaFinancialCalculatorSentinelTest` | Yes | Invalid input throws; IRR null vs 0.0 sentinel (RF-005/006/011) |
| `SaFinancialCalculator` | `SaFinancialCalculatorTest` | Yes | **Mixed.** Net yield 3.212% is a real worked example. Monthly bond uses **± R50** delta. Scenario test is ordinal (high rate → lower cash flow). Overlaps ExactTest. |
| `ConfidenceEngine` | `ConfidenceEngineTest` | Yes | Exact presentation levels (`fact` … `unsupported`) |
| `InvestmentEngine` | `InvestmentEngineTest` | Yes | `assertGreaterThan(50, $score)` and “low risk scores higher than high risk”. **No expected score.** A weight change that still ranks the same would pass. |
| `RiskEngine` | `RiskEngineTest` | Yes | All-40s → 40.0 (±0.01) is exact. High-financial case is only `assertGreaterThan(30, $score)`. |
| `Checksum` | **none in Unit** | Functional `ReferenceEnvelopeTest` calls `Checksum::for` and proves key-order invariance | Fast loop does not cover hashing |

**PIP unit tests that do not test PIP production**

| Test | What it tests | Risk |
|------|---------------|------|
| `ExampleTest` | `assertTrue(true)` | Laravel skeleton. Zero production contact. Always green. |
| `FixtureIntegrityTest` | PIP copies of `TaxVectors` / `PmdVectors` and a PIP `FakeTaxRuleRepository` reading `tests/Fixtures/SarsRules` | **PIP has no section 7C or PMD cash-flow engine.** This suite would stay green if TAX/PMD maths broke. It can also drift from PMD/TAX vector files (already different constant names: `CASH_FLOW_6_1` vs `CASH_FLOW_L61`). |
| `MoneyAssertionsTest` | The **test helper** `Tests\Support\MoneyAssertions` | Valid self-test of the assertion kit; not a product test. |

PIP `FakeTaxRuleRepository` is not used by any PIP Domain class. It exists so Phase 3.5 could land the M financial kit inside PIP before TAX/PMD backends existed.

---

## 4. Do the tests check the main system?

“Main system” here means the engines DS will render and that L/K say must be proven against worked examples — not HTTP glue.

### 4.1 Reliably checked at unit (would fail if maths changed)

- TAX: section 7C deemed donation, donations tax, threshold bands, interest exposure, year-end estimate, loan forecast, slip extraction, rule-year isolation  
- PMD: L §6.1 cash flow identity, January actual/365 amortisation (including split rate, extra, advance), occupancy/arrears/write-off, cost basis, capacity months, scenario “do not mutate actuals”, period supersede, 13 performance detections  
- PIP: transfer duty + conveyancing totals, vacancy-once net yield (POPS-28), IRR/NPV sentinels, confidence presentation levels  

### 4.2 Checked, but too loosely to catch a silent maths change

- PIP `InvestmentEngine` — ordinal only  
- PIP `RiskEngine` — one weighted case is “> 30”  
- PIP `SaFinancialCalculatorTest::it_calculates_monthly_bond_payment` — ±50 rand  
- PMD `StrategyRuleEngine` — never asserts `HEALTHY` or `WATCH`, so C §6.2b’s strategy transition is unenforced  
- PMD `BondReconciliationService` — exact delta, but `assertNotNull` on the item (the difference cents still bite)  
- Several `assertNotNull` on wording / IRR where a specific string or 0.0 is knowable  

### 4.3 Not checked at unit (main-system risk sits elsewhere)

| Concern | Where it actually lives | Unit gap |
|---------|-------------------------|----------|
| PMD `WarningComposer` | Dashboard API | No unit test at all |
| C §6.2b end-to-end (rate → cash → capacity → strategy) | Specified in M §7.3 | PIP fixture literals only; PMD engines never composed |
| Checksum canonicalisation (E §4) | PIP Functional; PMD models | No Unit test in any app |
| Registry resolve-before-create | Functional / HTTP | Correctly not unit |
| Eloquent SARS / assumption stores | TAX/PMD Integration | Fake/in-memory only in Unit |
| Grant fail-closed / 404 | Functional | Not unit |
| DS aggregation | No DS backend tests | Empty |

---

## 5. Layer purity (can the fast loop be trusted?)

| Check | PIP | PMD | TAX |
|-------|-----|-----|-----|
| Extends `Tests\Support\UnitTestCase` (bare PHPUnit, not Laravel `TestCase`) | Yes | Yes | Yes |
| Architecture forbids `RefreshDatabase` / `Tests\TestCase` in Unit | Yes (`UnitLayerBoundaryTest`) | **No equivalent test** | Yes (`UnitLayerBoundaryTest`) |
| No `DB_*`, `Http::`, `bcmath`, `now()` in Unit sources | None found | None found | None found |
| PHPUnit bootstrap | `vendor/autoload.php` only | `tests/bootstrap.php` sets `DB_*` then autoloads — Unit tests do not boot Laravel, but the process env is a testing DB | Same as PMD |
| Formula recompute in the test body | Not found (ExactTest documents hand-computed SARS duty) | `MoneyTest` feeds `Rounding::halfUp` the same integer product as the engine; expected cents are still pinned | Not found |

Conclusion: Unit tests are structurally isolated from the database. PMD should copy PIP/TAX `UnitLayerBoundaryTest` so a future Laravel-booting test cannot land in `tests/Unit` unnoticed.

---

## 6. Inventory of all 50 unit test files

Verdict: **P** = production class with exact values; **P~** = production class, weak/ordinal; **H** = helper/enum; **F** = fixture or test double; **X** = tautology / no production.

### PIP (`PIP/backend/tests/Unit`)

| File | Verdict | Subject |
|------|---------|---------|
| `Financial/SaFinancialCalculatorExactTest.php` | P | Production calculator, SARS duty + bond vectors |
| `Financial/SaFinancialCalculatorSentinelTest.php` | P | Production calculator, failure/sentinel paths |
| `SaFinancialCalculatorTest.php` | P~ | Production calculator; some exact, some ±50 / ordinal |
| `ConfidenceEngineTest.php` | P | Production engine, exact levels |
| `InvestmentEngineTest.php` | P~ | Production engine, ordinal only |
| `RiskEngineTest.php` | P~ | Production engine, mixed |
| `Support/MoneyAssertionsTest.php` | F | Test helper |
| `Fixtures/FixtureIntegrityTest.php` | F | TAX/PMD vector copies, not PIP engines |
| `ExampleTest.php` | X | `assertTrue(true)` |

### PMD (`PMD/backend/tests/Unit`)

| File | Verdict | Subject |
|------|---------|---------|
| `Bond/BondAmortisationEngineTest.php` | P | Production engine + L vectors |
| `Bond/BondScheduleComposerTest.php` | P | Production composer |
| `Bond/BondReconciliationServiceTest.php` | P | Production service |
| `CashFlow/PropertyCashFlowEngineTest.php` | P | L §6.1 |
| `CashFlow/OccupancyEngineTest.php` | P | Production occupancy |
| `Acquisition/CostBasisCalculatorTest.php` | P | L §3.1 |
| `Capacity/AcquisitionCapacityEngineTest.php` | P | Production capacity |
| `Scenario/ScenarioEngineTest.php` | P | Production scenarios; actuals frozen |
| `Period/PeriodBuilderTest.php` | P | Production periods |
| `Portfolio/PortfolioEngineTest.php` | P | Production consolidation |
| `Monitoring/PerformanceMonitorTest.php` | P | Production detections |
| `Strategy/StrategyActualsTest.php` | P | Production actuals mapping |
| `Strategy/StrategyRuleEngineTest.php` | P~ | Production engine; two of four statuses |
| `Assumptions/AssumptionRepositoryTest.php` | P | In-memory production contract |
| `Operations/LeaseRentScheduleTest.php` | P | Production schedule |
| `Documents/StatementProposalParserTest.php` | P | Production parser |
| `Finance/MoneyTest.php` | H | Production money/rounding |
| `Documents/DocumentKindTest.php` | H | Enum catalogue |
| `Support/DatesTest.php` | H | `App\Support\Dates` |
| `Fixtures/FixtureIntegrityTest.php` | F | Vector lock (PMD’s own vectors, consumed by engine tests) |

### TAX (`TAX/backend/tests/Unit`)

| File | Verdict | Subject |
|------|---------|---------|
| `Tax/Section7cEngineTest.php` | P | K §6.5 |
| `Tax/LoanForecastEngineTest.php` | P | Production forecast |
| `Tax/DonationsAllowanceTrackerTest.php` | P | K §7 |
| `Tax/RuleYearRegressionTest.php` | P | K §19.2 |
| `Tax/ThresholdEngineTest.php` | P | K §8 |
| `Tax/InterestExposureEngineTest.php` | P | Production exposure |
| `Tax/YearEndEstimateEngineTest.php` | P | Catalogue-backed PIT |
| `Tax/ScenarioEngineTest.php` | P | Production tax scenarios |
| `Tax/RuleChangeImpactEngineTest.php` | P | Production impact |
| `Tax/SlipExtractionEngineTest.php` | P | Production extraction |
| `Tax/WarningComposerTest.php` | P | Production composer |
| `Tax/PmdCategoryMapperTest.php` | P | Production mapper |
| `Tax/LineCatalogueTest.php` | P | Production catalogue JSON |
| `Tax/SlipTextTest.php` | H | Production text helper |
| `TaxRules/RuleCandidatePickerTest.php` | P | Production picker |
| `TaxRules/RuleResolutionTest.php` | P | Production resolution |
| `TaxRules/RuleEnumsTest.php` | H | Enums |
| `Ocr/DocumentOcrTest.php` | P | Production OCR facade + stubs |
| `Ocr/TesseractOcrProviderTest.php` | P | Production provider + recording runner |
| `Fixtures/FixtureIntegrityTest.php` | F | Vector + catalogue lock |
| `TaxRules/FakeTaxRuleRepositoryTest.php` | F | Test double (interface-compatible) |

---

## 7. Recommended fixes (priority)

1. **Delete or replace `PIP/backend/tests/Unit/ExampleTest.php`.** It cannot fail for any product reason.  
2. **Add `PMD/.../Monitoring/WarningComposerTest.php`** — compose detections + `Watch`/`Warning` strategy rows; assert codes, labels, cents. This is the only L §17.1 hole.  
3. **Extend `StrategyRuleEngineTest`** with `HEALTHY`, `WATCH`, and a “lower is worse” key (cash-flow / yield). Then drive C §6.2b through PMD engines (cash flow + capacity + strategy), not PIP fixture literals.  
4. **Add a Unit `ChecksumTest`** (PIP and/or a shared copy in PMD/TAX): same fields, different key order → same `sha256:`; date/enum normalisation. This is ecosystem plumbing used on every material PMD write.  
5. **Pin `InvestmentEngine` / `RiskEngine` to exact scores** (or delete the ordinal tests and treat them as untested).  
6. **Tighten or remove** `SaFinancialCalculatorTest` bond ±R50; ExactTest already covers the payment.  
7. **Stop duplicating K/L vectors in PIP** unless a PIP engine consumes them. PIP `FixtureIntegrityTest` currently protects documentation copies, not PIP.  
8. **Copy `UnitLayerBoundaryTest` into PMD.**  
9. **Walk `TWELVE_MONTH_2026` in `BondAmortisationEngineTest`** (or a data provider) so the twelve-month vector is not Functional-only.

None of the above requires a new test framework. PHPUnit 11 Unit suite remains the right place.

---

## 8. Bottom line

The unit areas are **not empty shells**. TAX’s tax engines and PMD’s bond/cash-flow/occupancy/cost-basis/scenario/period tests call the real production classes and assert independently sourced cents. That matches M’s governing rule.

They do **not** yet reliably cover every part of the main system that unit tests are supposed to own: PMD warnings, strategy `HEALTHY`/`WATCH`, the C §6.2b cascade, checksums, and PIP’s scoring engines. A handful of tests (`ExampleTest`, PIP fixture integrity, `MoneyAssertionsTest`, `FakeTaxRuleRepositoryTest`) never touch the product’s calculation path at all.

Treat a green `./scripts/test.sh fast` as: *the deterministic engines we bothered to pin have not moved*. Do not treat it as: *PMD dashboard warnings, identity checksums, or PIP deal scores are proven.*
