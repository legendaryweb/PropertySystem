# Review Failure Register

Purpose: one canonical list of review failures that must be fixed and re-verified.

Last updated: 2026-08-18
Sources consolidated:
- `docs/memory/TAX_TEST_REVIEW.md`
- `docs/memory/PHASE_REVIEW_GUIDE.md`

Status legend:
- `OPEN` = confirmed failure, not yet fixed
- `IN_PROGRESS` = implementation underway
- `VERIFY` = code changed, awaiting explicit test/probe evidence
- `CLOSED` = fixed and proven with command output/probe

---

## How to close an item

An item may be marked `CLOSED` only when all are present:
1. Code fix linked (commit SHA or PR link).
2. Test evidence linked (exact command + output).
3. Probe evidence linked (deliberate mutation/probe that now fails as expected).
4. Any deferred follow-up written into `docs/ROADMAP.md` with a target phase.

---

## Critical failures (wrong numbers, blocked workflow, or false-green gate)

| ID | Status | Area | Failure | Evidence | Required fix | Close criteria |
|---|---|---|---|---|---|---|
| RF-001 | OPEN | TAX 6.2 schema | `sars_tax_rules` overlap constraint is total, not `ACTIVE`-scoped; blocks propose/approve workflow (`PENDING_REVIEW` rows can be rejected). | `TAX/backend/database/migrations/2026_08_17_000007_create_sars_tax_rules_table.php`; K §4.2, §13.4 | Make exclusion constraint conditional on `status='ACTIVE'` (or equivalent enforceable design), preserve append-only semantics. | Integration test proves overlapping `PENDING_REVIEW` with existing `ACTIVE` is insertable; overlapping `ACTIVE` is rejected. |
| RF-002 | OPEN | TAX architecture test | "No hard-coded SARS values" gate strips string literals, so real hard-coded decimal strings pass. | `TAX/backend/tests/Architecture/TaxRulesBoundaryTest.php`; probe class with `'150000.00'` stayed green | Rewrite scan so it catches realistic hard-coded values without false positives; add probe harness test. | Deliberate hard-coded value probe in `app/` fails architecture suite. |
| RF-003 | OPEN | PIP financial engine | Transfer duty table is materially wrong (thresholds/rates/base amounts), overstating duty by ~R30k–R96k in sampled cases. | `PIP/backend/app/Domain/Financial/SaFinancialCalculator.php`; validated against SARS transfer-duty table + GG 54446 | Replace hard-coded table with versioned source-backed model/fixture; include effective dates and source provenance. | Exact-value tests derived from authoritative source pass; old wrong vector fails. |
| RF-004 | OPEN | PIP financial engine | Net yield double-counts vacancy loss (`effectiveRent` plus explicit vacancy line in costs). | `SaFinancialCalculator.php` net-yield path; measured outputs deviate at non-zero vacancy | Correct net-yield formula; add vectors at multiple vacancy levels (0%, 5%, 20%+). | New vectors pass; old behavior fails targeted regression probe. |
| RF-005 | OPEN | PIP financial engine | IRR/NPV use fabricated `-50_000` initial cash flow instead of real initial outlay; returns implausible results (e.g., 106% IRR). | `SaFinancialCalculator.php` `projectCashFlows()`; runtime probe across deposit values | Compute initial outlay from real inputs (deposit + transaction costs + any required assumptions, versioned). | IRR/NPV vary correctly with outlay; probe confirms no hard-coded sentinel base remains. |
| RF-006 | OPEN | PIP financial engine | Failure-path sentinel returns (`0`) for IRR/non-finite values are indistinguishable from true zero return. | `SaFinancialCalculator.php` (`return 0` branches) | Replace sentinel numeric default with explicit error/null state and contract-level handling. | Tests assert failure mode is explicit and cannot be misread as valid result. |
| RF-007 | OPEN | Cross-app governance | Hard-coded-financial-assumption policy is not enforced across all apps; PIP escapes scans focused on TAX. | Boundary test roots in `TAX/backend/app`; hard-coded PIP values undetected | Add policy gate covering every applicable backend (`PIP`, `TAX`, later `PMD`/`DS`) and keep rule parity. | Probe in `PIP/backend/app` fails as expected. |

---

## Major failures (test quality, determinism, stale or misleading controls)

| ID | Status | Area | Failure | Evidence | Required fix | Close criteria |
|---|---|---|---|---|---|---|
| RF-008 | OPEN | TAX reviewability | Phase reported green without Integration/Functional execution and without remote CI run on the branch. | Branch had no upstream; only Unit+Architecture output recorded | Require four-layer execution evidence before completion status can be claimed. | CI run link + local/CI command outputs for all layers attached. |
| RF-009 | OPEN | PIP unit tests | Placeholder tautology test exists (`assertTrue(true)`). | `PIP/backend/tests/Unit/ExampleTest.php` | Remove placeholder tests or replace with meaningful assertions. | File removed or replaced; suite still passes. |
| RF-010 | OPEN | TAX unit/integration | Expectations sourced from implementation/seeder values rather than independent authority (self-referential vectors). | `TaxRuleRepositoryTest` bracket constants; guide §2d | Re-source expectations from K/L worked examples or authoritative source docs. | Test docs cite independent source; mutation of seeder value fails tests. |
| RF-011 | OPEN | PIP financial tests | "Exact-value" tests generated expected values by running production class (snapshot disguised as exact). | `SaFinancialCalculatorExactTest` docblock lines 14–15 | Replace with independently derived vectors (source-cited). | At least one independently computed vector catches deliberately wrong formula mutation. |
| RF-012 | OPEN | TAX fixtures | Fixture set has only `ACTIVE` rows; status filter behavior (`PENDING_REVIEW`, `SUPERSEDED`, `REJECTED`) unproven. | `tests/Fixtures/SarsRules/*.json`, seeder rows all ACTIVE | Add negative-state fixtures and tests for status filtering and resolution semantics. | Removing status filter causes at least one test failure. |
| RF-013 | OPEN | TAX integration | Date-boundary resolution under-tested (`effective_to` edge transitions). | `TaxRuleRepositoryTest` tests mid-period points only | Add edge-date vectors on every period boundary. | Removing upper-bound predicate makes boundary test fail. |
| RF-014 | OPEN | TAX integration | Exception tests pin class only, not diagnostic message context. | `TaxRuleRepositoryTest` missing-message tests | Assert exception messages include rule id and year/date context. | Message assertions present and passing. |
| RF-015 | OPEN | PIP architecture | Duplicate/divergent boundary policies between PIP and TAX (allowlist vs generalized scan), allowing governance drift. | `PIP/tests/Architecture/SystemOwnershipBoundaryTest.php` vs TAX equivalent | Canonicalize policy logic or add parity test ensuring equivalent behavior. | One canonical implementation or parity test in place; probes fail consistently in both apps. |
| RF-016 | OPEN | Architecture governance | Stale "vacuous today" assumptions in boundary test comments as system topology changed (TAX backend now exists). | `SystemOwnershipBoundaryTest` commentary vs current repo | Require non-empty scan assertions for systems that now exist; update stale boundary docs/comments. | Tests fail when expected directories exist but scan set is empty. |
| RF-017 | OPEN | Test assertions (ecosystem-wide) | Many status-only / existence-only assertions where exact values are knowable. | PIP/TAX functional + integration spot checks (`assertOk`, `assertForbidden`, `assertNotNull`, `assertNotEmpty`) | Strengthen assertions to envelope fields, DB state, exact IDs/values, and message contracts. | Sampled suites show exact-value assertions on key paths; regression probes fail correctly. |
| RF-018 | OPEN | Determinism | Non-deterministic row selection risk via unordered `->first()` on correctness paths. | `TaxRuleRepository::get()` and `getOn()` use `first()` | Enforce deterministic ordering or guaranteed uniqueness in every supported driver/config. | Tests prove deterministic behavior when multiple candidate rows exist. |
| RF-019 | OPEN | Type contract integrity | `RuleResolution::bracketTable()` typed as bracket list but seeded data also uses non-bracket object shapes under same unit. | `RuleResolution.php`, `SarsTaxRuleSeeder.php` | Expand taxonomy (`unit`/shape), align type contracts and accessors with real data shapes. | Type/accessor tests for each shape; invalid shape throws. |

---

## Open test-surface gaps explicitly registered

These are missing/weak coverage areas that should be tracked as failures until closed.

| ID | Status | Area | Gap | Required fix | Close criteria |
|---|---|---|---|---|---|
| RF-020 | OPEN | TAX auth/scope | K §3.2 invisibility (`404` for foreign real UUID vs `403`) not comprehensively proven. | Add functional tests with real foreign-owned entities/profiles. | Tests assert `404 + not_found` on foreign valid UUIDs. |
| RF-021 | OPEN | TAX grants | K §3.3 grant isolation matrix incomplete (revoke immediacy, fail-closed cross-profile, pagination isolation). | Add dedicated grant isolation tests per clause. | All four K §3.3 assertions covered with explicit tests. |
| RF-022 | OPEN | TAX entities | Creator-only update/delete and grant-level matrix (admin requirement, last-owner revoke `409`) under-tested. | Add functional/integration matrix tests for grant levels and edge rules. | Matrix test set passes and fails on policy mutation. |
| RF-023 | OPEN | TAX fixture parity | Seeder ↔ fixture equivalence guard incomplete across years/rule sets. | Add tests comparing resolution parity between seeder-backed repository and fixture-backed fake. | Intentional fixture drift fails parity test. |

---

## Source-to-register completeness map

This section ensures the source reviews were fully captured and nothing was silently omitted.

### `docs/memory/TAX_TEST_REVIEW.md` mapping

- Architecture gate theatre / allowlist weakness -> `RF-002`, `RF-015`
- Overlap constraint workflow contradiction -> `RF-001`
- Status-only and existence-only assertions -> `RF-017`
- Placeholder `ExampleTest` -> `RF-009`
- Fixture/state drift and ACTIVE-only blind spot -> `RF-012`, `RF-023`
- Weak row-id/message/date-boundary assertions -> `RF-013`, `RF-014`, `RF-017`
- Grant isolation / invisibility / creator-only / grant-level matrix gaps -> `RF-020`, `RF-021`, `RF-022`
- Seeder-self-assertion and non-independent expectations -> `RF-010`
- Unordered resolution risk (`first()`) -> `RF-018`
- Type-shape mismatch (`bracket_table` overloading) -> `RF-019`
- Missing integration/functional execution evidence -> `RF-008`

### `docs/memory/PHASE_REVIEW_GUIDE.md` spot-check additions mapping

- Signed-off PIP transfer-duty financial defect -> `RF-003`
- Net-yield vacancy double-count -> `RF-004`
- IRR/NPV fabricated outlay and sentinel zeros -> `RF-005`, `RF-006`
- Snapshot-disguised exact-value testing pattern -> `RF-011`
- Cross-app policy scan coverage hole -> `RF-007`
- Vacuous/stale boundary assumptions and drift -> `RF-016`
- Duplicate/divergent boundary/test policy implementations -> `RF-015`

If any new failure is found and not traceable to an `RF-*` row, add it immediately before implementation work starts.

---

## Verification queue (what to run once fixes land)

Minimum verification for any closure attempt:

1. `./scripts/test.sh fast`
2. `./scripts/test.sh standard` (with proper `*_testing` DBs)
3. Targeted architecture probes:
   - inject hard-coded numeric/string literals in governed namespaces;
   - inject disallowed cross-boundary table access;
   - ensure suite fails.
4. Targeted financial probes:
   - transfer duty boundary values from authoritative SARS table;
   - vacancy non-zero vectors;
   - IRR outlay sensitivity vectors.

If any item above is skipped, affected failures stay `VERIFY`, not `CLOSED`.

