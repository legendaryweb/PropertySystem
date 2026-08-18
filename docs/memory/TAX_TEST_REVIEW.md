# TAX test suite review — cheating, tautology, and missing integration

Reviewed on **2026-08-17** against the working tree on the Phase 6.2 branch
(`sars_tax_rules`, `TaxRuleRepository`, `RuleResolution`, `SarsTaxRuleSeeder`)
on top of the Phase 6.0/6.1 merges.

Normative sources: `docs/architecture/M-testing-architecture.md` (deliverable M)
and `docs/architecture/K-tax-engine.md` §3, §4, §19.

Scope rule for this pass: patch existing cheating/weak tests and realign the
fixture layer. Untested gaps are registered below for a follow-up phase, not
silently added.

## Headline

The Phase 6.2 `RuleResolutionTest` rewrite is genuine — the tautological
`json_encode($expected)` round-trip is gone, and the value-object tests now pin
independently known cents/bps against real production code. The rot is
elsewhere:

1. The SARS fixture layer does not mirror production at all (`FakeTaxRuleRepository`
   returns raw arrays with invented keys; `tests/Fixtures/SarsRules/2026-27.json`
   uses a shape and a rule_id that exist nowhere in production). M §12's "mirroring
   the `sars_tax_rules` row shape" is not met, and `FixtureIntegrityTest` — the only
   unit-layer thing near the rule repository — was asserting the fixture's own
   made-up keys.
2. The architecture "no hard-coded SARS value" check is a five-number allowlist,
   not a rule. K §19.1 is not actually enforced.
3. The functional suite is 12 honest / 16 weak: status-only assertions
   (`assertOk`, `assertForbidden`) and `assertNotEmpty($id)` where specific values
   are knowable.
4. `ExampleTest` (`assertTrue(true)`) still exists.

## Verdict per test class

| Class | Verdict | One-line reason |
|---|---|---|
| `tests/Unit/ExampleTest.php` | **cheating** | `assertTrue(true)` proves PHPUnit runs, nothing else. |
| `tests/Unit/TaxRules/RuleResolutionTest.php` | **honest** | Decimal-string input, independently known cents/bps, exact exception messages. Rewrite after the tautology incident actually bites. |
| `tests/Unit/Fixtures/FixtureIntegrityTest.php` | **weak / misleading** | Legitimate as a fixture guard (M §7.3) but it asserts fixture-owned invented keys and reads as engine coverage for `TaxRuleRepository`. It is not. |
| `tests/Fixtures/SarsRules/2026-27.json` + `tests/Support/FakeTaxRuleRepository.php` | **wrong shape** | `value_cents`/`value_bps`/`unit: "bps"` and rule_id `DONATIONS_THRESHOLD_BANDS` match neither K §4.4 nor the seeder. The fake is not a stand-in for the real repository (drift the review brief explicitly flags). |
| `tests/Fixtures/Vectors/TaxVectors.php` | **partial cheating** | `donationsBoundaries()` returns `[$exempt - 1, $exempt - 1]` — expected equals input. `section7cBoundaries()` is fine (expected cents from K §6.5). |
| `tests/Support/MoneyAssertions.php` | **wrong layer / drift** | Zero consumers; `toCents()` routes decimal strings through `(float)`, the opposite of M §7.1's integer-cent discipline. |
| `tests/Integration/TaxRuleRepositoryTest.php` | **honest, three gaps** | Exact values from seeder rows; `assertNotSame('', $rule->rowId)` is weak (row id is knowable); official-rate dates check only mid-period points, not boundaries; exception tests pin class only. |
| `tests/Integration/TaxEntityPersistenceTest.php` | **weak** | `assertNotEmpty($id)` / `assertNotNull(find)`; proves the factory works, not persistence semantics. |
| `tests/Functional/Api/ApiContractTest.php` | **honest, one gap** | Envelope shape tested; the 404 test uses a non-existent ID, never a foreign user's real resource (K §3.2 invisibility). |
| `tests/Functional/Api/AuthTest.php` | **weak** | Login failures assert `422` with no envelope; `logout_returns_ok` passes if logout is a no-op. |
| `tests/Functional/Api/ServiceTokenTest.php` | **weak** | Four of nine methods are status-only (`assertForbidden`/`assertCreated`/`assertOk` without envelope or DB row). |
| `tests/Functional/Api/TaxEntityTest.php` | **weak** | `assertNotEmpty($id)` where a UUID and full field parity are knowable; creator-only update/delete branches untested. |
| `tests/Architecture/UnitLayerBoundaryTest.php` | **honest** | Enforces M §10 rule 3. |
| `tests/Architecture/ProductionCodeBoundaryTest.php` | **honest** | Enforces M §10 rules 1–2. |
| `tests/Architecture/TaxRulesBoundaryTest.php` | **theatre** | SARS-literal check is a five-number allowlist that cannot catch `27.00`, `0.0875`, `237100`, or any future value; the "only reader" check matches a class name only. |

Missing test files (registered): `GrantIsolationTest`, `ProfileGrantTest`,
`TaxProfileTest`, `TaxEntityRelationshipTest`, `TaxYearTest` do not exist. The
entire K §3.3 grant-isolation surface and the K §3.2 404-not-403 invisibility
rule are unproven.

## Findings table

| File | Test method | What's wrong | Production bug it would miss | Recommended fix |
|---|---|---|---|---|
| `tests/Unit/ExampleTest.php` | `the_test_harness_runs_on_bare_php` | `assertTrue(true)` | Any. Blank test. | **Delete.** |
| `tests/Fixtures/SarsRules/2026-27.json` | whole file | `value_cents`/`value_bps`/`unit:"bps"`; rule_id `DONATIONS_THRESHOLD_BANDS` not in K §4.4 or seeder | Fixture drift makes the fake silently diverge from real repository behaviour | **Rewrite** to mirror the `sars_tax_rules` columns; values from `SarsTaxRuleSeeder`. |
| `tests/Support/FakeTaxRuleRepository.php` | `get()` | Returns raw array; no `getOn`/`getOfficialInterestRate`; no `TaxRuleNotFoundException` | Cannot stand in for `TaxRuleRepository` in any engine test | **Rewrite** to return `RuleResolution` and throw the production exception. |
| `tests/Unit/Fixtures/FixtureIntegrityTest.php` | `sars_rule_fixture_exposes_known_values` | Asserts fixture's own invented keys | Engine stays green while fake diverges from real rules | **Retitle + rewrite**; assert resolved values (cents/bps) through the fake. |
| `tests/Fixtures/Vectors/TaxVectors.php` | `donationsBoundaries()` | `[$exempt - 1, $exempt - 1]`: expected == input | Tautology generator | **Remove** (no consumers). |
| `tests/Support/MoneyAssertions.php` | `toCents()` | `(float)` cast on decimal strings; zero consumers | Float drift; not the M §7.1 path | **Fix** parsing; consumers come with the engine phase. |
| `tests/Architecture/TaxRulesBoundaryTest.php` | `tax_backend_never_hardcodes_a_sars_value` | Five-number allowlist; comments scanned | `27.00`, `0.0875`, `237100`, future rates pass | **Rewrite** to scan real numeric literals excluding comments/strings. |
| `tests/Architecture/TaxRulesBoundaryTest.php` | `tax_rule_repository_is_the_only_reader...` | Matches `SarsTaxRule` class name only | `DB::table('sars_tax_rules')` in `app/` passes | **Add** table-name scan. |
| `tests/Functional/Api/ServiceTokenTest.php` | `a_tax_write_token_can_create` | `assertCreated()` only | 201 with no DB write / wrong body passes | **Assert** `data.name` + `assertDatabaseHas`. |
| `tests/Functional/Api/ServiceTokenTest.php` | `a_tax_read_token_can_read_tax_data` | `assertOk()` only | Empty/wrong data passes | **Seed** an entity; assert it appears. |
| `tests/Functional/Api/ServiceTokenTest.php` | `a_token_without_abilities_cannot_read` | `assertForbidden()` only | Wrong envelope passes | **Add** `code`/`message` assertions (mirror the first method). |
| `tests/Functional/Api/ServiceTokenTest.php` | `a_tax_read_token_cannot_write_directly` | `assertForbidden()` only; duplicate of first test | Wrong envelope passes | **Merge** or add envelope assertions. |
| `tests/Functional/Api/ServiceTokenTest.php` | `a_session_human_is_not_ability_scoped` | `assertCreated()` only | 201 without persistence passes | **Assert** DB row. |
| `tests/Functional/Api/AuthTest.php` | `login_fails_with_wrong_password` / `inactive_user_cannot_login` | `assertStatus(422)` only | 401/403 or wrong envelope passes | **Add** `code: validation_failed` + `errors.email.0`. |
| `tests/Functional/Api/AuthTest.php` | `logout_returns_ok` | 200 + message only | Logout no-op passes | **Follow-up** request must be `401`. |
| `tests/Functional/Api/TaxEntityTest.php` | `an_entity_can_be_created_and_read_back` | `assertNotEmpty($id)`; POST echoes input | UUID format / missing fields pass | **Assert** UUID regex + full GET field parity. |
| `tests/Integration/TaxEntityPersistenceTest.php` | `a_tax_entity_round_trips_through_eloquent` | `assertNotEmpty`/`assertNotNull` | Wrong id/fields pass | **Replace** with exact equality. |
| `tests/Integration/TaxRuleRepositoryTest.php` | `resolves_a_year_scoped_rule_with_its_row_id` | `assertNotSame('', $rule->rowId)` | Wrong row returned passes | **Assert** equals the seeded row's id. |

## Gaps not tested at all (register — follow-up phase)

These are mutations the current suite survives. K §19.2 and M §11 demand them.

1. **`status = ACTIVE` filter** (`TaxRuleRepository::get` and `getOn`). Every
   seeder row is `ACTIVE`, so deleting `->where('status', ...)` keeps the suite
   green. This is the largest mutation hole in Phase 6.2. Fix: an integration
   test that inserts a `PENDING_REVIEW` row for a rule_id/tax_year and asserts
   resolution still throws / ignores it.
2. **Date boundary resolution** (`getOn`). No test at the period edges the seeder
   defines: `2025-11-30` vs `2025-12-01`, `2026-05-31` vs `2026-06-01`, and the
   open-ended `2026-06-01`. Dropping the `effective_to` upper bound (K §4.2 rule
   3 — "resolution is by date, not by latest") stays green today.
3. **Exception messages** (`TaxRuleNotFoundException`). Both `forTaxYear` and
   `forDate` throw the same class; tests pin the class only. Assert the message
   that names the rule id / year / date.
4. **K §19.2 regression guard.** No test that resolving 2024/25 (or 2025/26)
   values is unchanged by the presence of 2026/27 rows. Adding a 2026/27 row that
   alters an earlier resolution would pass the suite.
5. **Grant isolation (K §3.3).** All four assertions untested or partial:
   (a) User A cannot read/write/reference User B's profile without a grant —
   missing; (b) revoked grant takes effect immediately, including cached
   calculations — missing; (c) cross-profile calculation fails closed
   (`ScopeViolationException` → `entity_scope_violation`) — missing;
   (d) listing never returns an ungranted profile on any pagination page —
   partial (pagination mechanics only, single user).
6. **K §3.2 default invisibility.** No test asserts a foreign user's real entity/
   profile UUID returns `404` + `not_found` rather than `403`.
7. **Creator-only update/delete.** `TaxEntityController::update`/`destroy` abort
   with 403 for non-creators; untested. Grant-based `visibleTo` (non-creator with
   `integrate` grant) untested.
8. **Grant-level matrix.** `ProfileGrantController` admin requirement, last-owner
   revoke → `409`, `StoreGrantRequest` enum validation — untested.
9. **`getOfficialInterestRate` non-ZAR.** Covered in integration, but the
   `InvalidArgumentException` is class-only; pin the message.
10. **Seeder ↔ fixture alignment.** There is no test that `SarsTaxRuleSeeder`
    rows and `tests/Fixtures/SarsRules/*.json` rows resolve to the same values.
    The realignment below shrinks the shape drift, but an equivalence test is the
    durable guard (fixture rules are currently only unit-resolvable for 2026/27;
    the seeder carries 34 rows across three tax years).

## What was patched in this pass

See the diff for this branch. Summary:

- Deleted `tests/Unit/ExampleTest.php`.
- Rewrote `tests/Fixtures/SarsRules/*.json` to mirror the `sars_tax_rules` row
  shape with values copied from `SarsTaxRuleSeeder`; dropped the invented
  `DONATIONS_THRESHOLD_BANDS` rule_id.
- Rewrote `FakeTaxRuleRepository` to return production `RuleResolution` objects,
  expose `get`/`getOn`/`getOfficialInterestRate`, and throw the production
  `TaxRuleNotFoundException` — still bare PHP (no Laravel boot) for M §2.1.
- Retitled and rewrote `FixtureIntegrityTest` as a fixture guard that asserts
  resolved values (15_000_000 cents, 775 bps) through the fake.
- Removed the `donationsBoundaries()` tautology provider from `TaxVectors`.
- Replaced the five-number SARS-literal allowlist in `TaxRulesBoundaryTest` with
  a numeric-literal scan (comments/strings excluded) and added a
  `sars_tax_rules` table-name scan.
- Fixed `MoneyAssertions::toCents()` to parse decimal strings without `float`.
- Added error-envelope and exact-value assertions to the status-only functional
  tests in `ServiceTokenTest`, `AuthTest`, `TaxEntityTest`, and
  `TaxEntityPersistenceTest`.

## What was run

- `php vendor/bin/phpunit --testsuite Unit,Architecture` — **OK (29 tests, 46 assertions)**
  on host PHP 8.2.30 after all patches.
- Mutation check on the fixture guard: with the 2026/27 donations exemption
  temporarily set to `"150000.01"`, `FixtureIntegrityTest` fails with
  `Failed asserting that 15000001 is identical to 15000000.` — the guard bites,
  then the fixture was restored.
- The architecture numeric-literal scan was verified to flag code-position
  literals (`const X = 150000;`) while ignoring docblock examples (`K §3.2`,
  `9.25`).

## What was not run

- `tests/Integration` and `tests/Functional` were not run locally: no Docker
  daemon, no PostgreSQL `tax_testing` database available in this environment
  (phpunit.xml requires `pgsql`/`tax_testing`). The overlap-constraint test in
  `TaxRuleRepositoryTest` depends on the `EXCLUDE USING gist` constraint, which
  only exists on `pgsql` per the migration driver guard. CI must prove the
  integration and functional suites green, including:
  - the functional envelope assertions added to `ServiceTokenTest`, `AuthTest`,
    `TaxEntityTest`, `TaxEntityPersistenceTest` (they exercise real HTTP and the
    `tax_testing` DB);
  - `TaxEntityTest::an_entity_can_be_created_and_read_back` UUID + field-parity
    assertions;
  - `AuthTest::logout_returns_ok`'s follow-up 401 (depends on the session
    driver behaviour under the array driver).
- `composer lint` (Pint) and `composer analyse` (PHPStan) were not run: Pint's
  boxed binary requires PHP 8.3, the host has 8.2. CI must prove them.
- Mutation testing (Infection) was not run (scoped to `app/Domain`, weekly CI
  cadence per M §11).

## Mutation sanity matrix for the patched suite

| Mutation | Detected by | Status after this pass |
|---|---|---|
| Wrong cents/bps scale in `RuleResolution` | `RuleResolutionTest` exact values | caught |
| `RuleResolution` unit-mismatch checks removed | `RuleResolutionTest` exception messages | caught |
| `getOn` returns latest row instead of date row | `resolves_the_official_rate_across_period_boundaries` | caught |
| `get` returns SUPERSEDED/PENDING row | nothing | **gap** (register 1) |
| `effective_to` upper bound dropped | nothing | **gap** (register 2) |
| `getOn`/`get` stop throwing on miss | class-only assertions | caught but weak — messages not pinned (register 3) |
| Grant check removed from a profile route | nothing | **gap** (register 5–8) |
| `visibleTo` dropped from a listing | nothing | **gap** (register 5d) |
