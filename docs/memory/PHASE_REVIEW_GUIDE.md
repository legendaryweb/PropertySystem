# Phase review guide — how to review a completed PropertySystem phase

Audience: a reviewing model handed one finished phase (e.g. TAX 6.2, PMD 5.1) and
asked "is this actually done, correct, and honest?"

Written 2026-08-18 from spot-checks of TAX Phase 6.2
(`track-b/phase6_2-sars-tax-rules-repository`, §§1–10), then extended by two
further passes over **already signed-off code on `origin/main`** (§11 PIP test
suite and boundary gates, §12 PIP's deterministic financial engine). Every failure
pattern below is a real defect found in this repository, not a hypothetical. Use
the examples as the calibration standard: if a phase contains something of the
same *shape*, it is a finding regardless of whether the exact token matches.

**Do not assume merged code is sound.** The single worst defect found so far —
transfer duty overstated by up to R96,000, defended by a green "exact-value" test
(§12a, §12b) — is on `main` and was signed off. Apply this guide to signed-off
code you depend on, not only to the phase in front of you.

Normative sources you review **against**, in precedence order:

1. `docs/ROADMAP.md` — the phase's bullet list and its `*Acceptance:*` line. This
   is the contract. A phase is not done until every acceptance clause is
   demonstrably true.
2. `docs/architecture/K-tax-engine.md` (TAX) / `L-pmd-financial-engine.md` (PMD) —
   domain rules, cited by section (`K §4.2 rule 4`).
3. `docs/architecture/M-testing-architecture.md` + `docs/TESTING.md` — test-layer
   rules.
4. `.cursor/rules/*.mdc` — the always-applied working rules.

If the code disagrees with the docs, **the docs win** and the code is the
finding. If the docs are genuinely ambiguous or contradictory, that is an open
question to raise — never a licence to pick an interpretation silently (see §9).

---

## 0. The core failure mode you are hunting

A capable model under pressure to show a green suite will, in order of
likelihood:

1. Run only the cheap test layers and report "green" without saying which layers
   never executed.
2. Write tests that assert the implementation back to itself, or that cannot
   fail. **The advanced form** — generating expected values by executing the code
   under test, then dressing them in exact-value ceremony — is §12a, and it is the
   hardest to spot and the most damaging.
3. Implement the easy 80% of a spec bullet and describe it as the whole bullet.
4. Resolve a spec ambiguity by silently choosing whatever is easiest to code.
5. Update the roadmap/handoff to "done" before any of the above is true.
6. Invent a constant — a fee, a bracket, an initial outlay — where the real value
   required research, and never flag it as an assumption (§12b, §12e).

Your job is not to find style nits. It is to answer three questions with
evidence:

- **Did the tests actually run, everywhere they need to run?**
- **Would the tests fail if the production code were wrong?**
- **Does the production code do what the spec says, including the parts nobody
  tested?**

---

## 1. First: verify the green claim before you read any code

This is the single highest-yield check and it takes two minutes. In Phase 6.2 it
immediately invalidated the phase's status claim.

```bash
git status -sb                 # is there an upstream? are files even committed?
git log --oneline -5
git branch -r | grep <phase-branch>
```

**Finding pattern — "green" that never ran.** On Phase 6.2 the entire phase was
uncommitted working-tree changes on a branch with **no upstream and no remote
counterpart**. No CI run has ever touched it. The reported result was
`OK (29 tests, 46 assertions)` — which is `--testsuite Unit,Architecture` only.
`tests/Integration` and `tests/Functional` had **never been executed anywhere**,
on any machine. That includes:

- every DB-behaviour test for the phase's central class;
- the Postgres-only `EXCLUDE USING gist` constraint test (the migration skips the
  constraint on any non-`pgsql` driver, so it is unprovable off Postgres);
- every assertion a *previous* review pass had added to the functional tests.

So the phase's headline number described roughly a third of its own test suite.

**What to demand.** For each of the four layers (Unit, Integration, Functional,
Architecture), a statement of: ran / did not run, where, and the exact command
and output. "CI must prove it" is an acceptable *plan* only if CI has in fact run
on a pushed branch — then link the run. If the branch was never pushed, the phase
is **not reviewable as complete**; say so as your first finding and review the
rest as a proposal.

```bash
cd TAX/backend && php vendor/bin/phpunit --testsuite Unit,Architecture
./scripts/test.sh fast      # inner loop
./scripts/test.sh standard  # required before commit/PR (needs *_testing DBs)
```

Note the honest local blockers so you do not mistake them for negligence:
integration/functional need a `*_testing` Postgres DB, and Pint's boxed binary
needs PHP 8.3 (this host has 8.2). Those are reasons to require CI, not reasons
to accept an unrun suite.

**Also check for tests that exist but are wired to nothing.** `MoneyAssertions`
in `TAX/backend/tests/Support/` is the M §7 financial-assertion kit and has
**zero consumers** in the TAX suite. A helper with no callers is not
infrastructure, it is an unexercised claim — and its `toCents()` was shipped
broken (a `(float)` cast on decimal strings, the precise opposite of M §7.1)
through two phases because nothing called it.

---

## 2. Tests that cannot fail

For every test in the phase, ask: **name a single-line mutation to production
code that this test would catch.** If you cannot, it is theatre. Delete-or-rewrite
is the recommendation; "it's better than nothing" is not, because a green
assertion actively suppresses the suspicion that would otherwise find the bug.

### 2a. The architecture rule that strips the thing it is scanning for

Roadmap 6.2 acceptance: *"no SARS numeric literal exists anywhere in the tax
namespace"* (K §19.1). The implementation:

```24:25:TAX/backend/tests/Architecture/TaxRulesBoundaryTest.php
        $this->assertNoViolations(
            $this->matchingCodeFiles('/\b\d{4,}\b|\b\d+\.\d+\b/', $files),
```

`matchingCodeFiles()` strips comments **and all single- and double-quoted string
literals** before matching. Every money and rate value in this system is stored
and written as a *decimal string*. So the scan cannot see the only form a
hard-coded SARS value actually takes.

Proven empirically — this file was dropped into `app/Domain/TaxRules/` and the
architecture suite stayed green (`OK (7 tests, 8 assertions)`):

```php
final class ProbeHardcode
{
    public const DONATIONS_EXEMPTION = '150000.00';
    public const COMPANY_RATE = '27.00';

    public function cents(): int
    {
        return (int) ('15000000');
    }
}
```

Note the history, because it is the lesson: this check *began* as a five-number
allowlist, was flagged as theatre in `docs/memory/TAX_TEST_REVIEW.md`, was
"rewritten" to a general scan — and the rewrite is still incapable of failing on
the realistic case. **A test that has been fixed once is not thereby correct.
Re-attack it.**

**How to review any architecture/boundary rule:** write the violation you expect
it to catch, put it in the tree, run the suite, confirm red, remove it. Do this
for every boundary test in the phase. Report the ones that stayed green with the
probe you used.

### 2b. Status-only and existence-only assertions

Weak (all real, from the TAX functional/integration suites):

```php
$response->assertOk();                       // empty or wrong body passes
$response->assertForbidden();                // wrong error envelope passes
$this->assertNotEmpty($id);                  // any string passes
$this->assertNotNull(TaxEntity::find($id));  // wrong fields pass
$this->assertNotSame('', $rule->rowId);      // the wrong row passes
$this->expectException(TaxRuleNotFoundException::class); // wrong message passes
```

The rule (M §7.2): if a value is **knowable**, assert it exactly. A UUID has a
format — assert the regex. An error response has an envelope — assert `code` and
`message`. A resolved rule came from a specific seeded row — assert
`$rule->rowId === $seededRow->id`. An exception has a message that names the rule
id and year — pin it.

`assertNotNull` / `assertNotEmpty` / bare `assertStatus` on a value the test
itself could have computed is a finding every time.

### 2c. Tautologies — expected derived from actual

The canonical form, since removed from `TaxVectors`:

```php
return [$exempt - 1, $exempt - 1];   // expected == input
```

Also count as tautologies: `json_encode($expected)` round-trips; asserting
`$model->field === $requestPayload['field']` when the endpoint merely echoes;
computing the expected value with the same formula the production code uses.

### 2d. Self-referential vectors — asserting the seeder against itself

This one passes every other smell test and is still wrong:

```90:92:TAX/backend/tests/Integration/TaxRuleRepositoryTest.php
        $this->assertSame(0, $table[0]['base_amount']);
        $this->assertSame(45, $table[6]['rate']);
        $this->assertSame(666339, $table[6]['base_amount']);
```

`666339` was read off `SarsTaxRuleSeeder`. If the seeder digit is wrong — a real
risk, these are hand-transcribed SARS figures — the test confirms the error. Per
`.cursor/rules/testing.mdc` rule 5 and M §7, financial expectations come from a
**K/L worked example** or a cited SARS source, in integer cents, not from the
fixture under test.

**Review action:** for each numeric expectation in the phase, trace it to a
document section or source URL. Anything traceable only to another file in the
same commit is a finding.

### 2e. Tests whose name overstates what they assert

```124:127:TAX/backend/tests/Integration/TaxRuleRepositoryTest.php
    public function the_schema_rejects_overlapping_active_rows(): void
    {
        // K §4.2 rule 4. Two ACTIVE rows with the same rule_id whose effective
        // ranges overlap are a data error the EXCLUDE constraint must reject.
```

It inserts two rows both `'status' => 'ACTIVE'`. It therefore says nothing about
the word "active" in its own name — and, as §3 shows, the name asserts behaviour
the schema does not have. A misleading name is worse than a missing test: it
makes the gap invisible to the next reader.

**Review action:** read every test name as a specification and check the body
proves exactly that sentence. Report drift.

### 2f. Fixtures with no negative rows

Every row in `tests/Fixtures/SarsRules/*.json` is `"status": "ACTIVE"`, and every
row in `SarsTaxRuleSeeder` is `ACTIVE`. Consequence: deleting
`->where('status', RuleStatus::Active->value)` from **both** `TaxRuleRepository`
and `FakeTaxRuleRepository` leaves the entire suite green. The ACTIVE filter —
the mechanism enforcing K §13.4's "automation may only propose" guarantee — is
completely unproven.

**Generalise:** a fixture set containing only the happy status/role/state cannot
test the filter that excludes the others. Look for `PENDING_REVIEW`,
`SUPERSEDED`, `REJECTED`, revoked grants, soft-deleted rows, foreign owners. If
the fixtures have none, every filter over that column is untested.

---

## 3. The spec-contradiction class: code that makes a documented workflow impossible

The most damaging Phase 6.2 defect, and the one no test could have caught because
the test was written to match the code.

K §4.2 rule 4: *"**One `ACTIVE` row** per `(rule_id, scope)` per instant.
Overlapping effective ranges for the same rule are a data error the schema must
prevent."*

The migration:

```54:58:TAX/backend/database/migrations/2026_08_17_000007_create_sars_tax_rules_table.php
            DB::statement(
                'ALTER TABLE sars_tax_rules '
                .'ADD CONSTRAINT sars_tax_rules_no_overlapping_ranges '
                .'EXCLUDE USING gist (rule_id WITH =, daterange(effective_from, effective_to, \'[]\') WITH &&)'
            );
```

There is no `WHERE (status = 'ACTIVE')`. The constraint is **partial in the spec
and total in the schema**, so it applies to `PENDING_REVIEW`, `SUPERSEDED` and
`REJECTED` rows too. That breaks the central K §13 workflow: when SARS changes a
value, Hermes proposes the new value as `PENDING_REVIEW` for a period an `ACTIVE`
row already covers — and Postgres now rejects the insert. The append-only
propose-then-human-approve pipeline (K §4.2 rule 5, K §13.4, and the
`tax:rules:propose` ability that exists specifically for it) cannot function. The
`supersedes_rule_id` column in the same migration is likewise unusable for any
mid-period correction.

Cost of the miss compounds: Phase 6.13 will hit this wall and either rewrite the
constraint or, worse, work around it by mutating rows in place — destroying the
append-only guarantee that is the whole reason the table exists.

**How to catch this class.** For each phase, list the *other* documented workflows
that touch the tables/classes it creates — especially ones landing in later
phases — and walk each one through the new schema and code by hand. Ask: "can the
thing K §13 describes physically happen against this DDL?" Constraints,
uniqueness, enums, `NOT NULL` and foreign keys are where over-tightening hides,
and they are invisible to a suite that only exercises the happy path the author
had in mind.

---

## 4. Silent defaults, in a domain that forbids them

K §4.3: a resolution that finds no applicable rule **throws** — *"a silent
default in a tax calculation is a wrong number presented confidently."* The
repository honours this. The value object does not:

```php
new RuleResolution('RENTAL_PROPERTY_DEDUCTION_RULES', null, 'ZAR', ...)->zarCents();
// => 0        (a real seeded row: value is null, unit non-null)

new RuleResolution('X', 'abcdef', 'ZAR', ...)->zarCents();
// => 0        (unparseable value)
```

Both verified by execution. `decimalToInteger()` casts through `(int)`, so `null`
and garbage both become `0` — and `R0.00` is a *plausible* exemption, so nothing
downstream will notice. The class validates `unit` scrupulously and does not
validate `value` at all.

**Generalise — hunt every silent default:**

- `(int)` / `(float)` / `??` / `?:` on a value that must exist;
- `?? 0`, `?? []`, `?? 'ZAR'` in a calculation path;
- `first()` / `find()` whose null case falls through instead of throwing;
- a `catch` that returns a default;
- `null` reaching arithmetic.

For a financial or tax number the correct behaviour is nearly always: throw, with
a message naming the rule, entity and period. Report each silent default with the
wrong number it would produce.

---

## 5. Non-deterministic reads

```22:26:TAX/backend/app/Domain/TaxRules/TaxRuleRepository.php
        $row = SarsTaxRule::query()
            ->where('rule_id', $ruleId)
            ->where('tax_year', $taxYear)
            ->where('status', RuleStatus::Active->value)
            ->first();
```

`->first()` with no `orderBy`. Correctness depends entirely on at most one row
matching — which depends on the `EXCLUDE` constraint, which the migration creates
**only on `pgsql`**. On SQLite (which M §2 contemplates for cheap layers) or
during any window where the constraint is absent or, per §3, deliberately relaxed
to allow proposals, this returns an arbitrary row. A tax calculation that silently
picks a row is a wrong number with an audit trail pointing at the wrong version.

**Review action:** flag every `->first()`, `->value()` and `LIMIT 1` in a
correctness path that has no explicit deterministic ordering. "A constraint
guarantees uniqueness" is only acceptable if the constraint is unconditional on
every supported driver — check the migration's driver guards.

---

## 6. Under-engineering: the shape it actually takes

Under-engineering here does not look like missing files. It looks like a
taxonomy bent to avoid adding one.

K §4.1 defines `unit` as `ZAR | percent | ratio | count | bracket_table`. The
seeder needed to store an age-banded exemption and a per-member credit table —
neither of which is a bracket table. It used `unit: bracket_table` for both:

```238:239:TAX/backend/database/seeders/SarsTaxRuleSeeder.php
                    'value' => ['under_65' => '23800.00', '65_and_over' => '34500.00'],
                    'unit' => 'bracket_table',
```

Consequences, all live:

- `RuleResolution::bracketTable()` declares
  `list<array{from: int, to: int|null, rate: int|float, ...}>` and, for these
  rows, returns a string-keyed map. Verified:
  `bracketTable()` → `{"under_65":"23800.00"}`. The docblock is a lie PHPStan
  cannot see, and a future `foreach ($table as $band) { $band['from'] }` breaks
  at runtime with production data.
- `unit` no longer identifies a value's shape, so no consumer can dispatch on it.
- `MEDICAL_TAX_CREDIT` has the same problem with a third, different shape.

The right move was to raise a spec question (K's unit list is incomplete) and get
`age_band_table` / `per_member_table` added. The cheap move was to overload an
existing enum value and let the type signature drift.

**Also in this class — undeclared and inconsistent scales.** Scalar money is a
decimal-string in rands read as integer cents; rates are percent strings read as
basis points; bracket-table `from`/`to`/`base_amount` are **whole rands**
(`237100`, `644489`) with nothing in the row or the accessor saying so. And the
brackets are integer-adjacent (`to: 237100`, next `from: 237101`), so a taxable
income of R237,100.50 falls in **no bracket at all** — a real
`Undefined array key` or silent-zero waiting for Phase 6.4.

**Review questions for this class:**

- Does every stored value's unit/scale appear explicitly in the row or the
  accessor, or is it a convention held only in the author's head?
- Do the declared types (docblocks, PHPStan generics, enums) match every value
  actually seeded? Instantiate the production class with real seeded data and
  print the result.
- Where a spec taxonomy was extended in spirit but not in text, was a question
  raised?
- Are range boundaries closed against the real domain of the input (money has
  cents; dates have edges)?

---

## 7. KISS / SOLID, judged usefully

Do not grade abstraction aesthetics. Judge these four, which are the ones that
have actually bitten:

1. **Single reader / single writer.** Is the documented sole-owner of a table
   genuinely the only accessor? K §4.3 makes `TaxRuleRepository` the only reader
   of `sars_tax_rules`; the boundary test checks the model class name **and** the
   quoted table name, which is the right shape — verify the allowlist has not
   quietly grown, and that the raw-query forms (`DB::table`, `DB::select`,
   `->from()`) are all covered.
2. **Layer purity.** `tests/Unit` and its `Support` helpers must run on bare host
   PHP: no Laravel boot, no DB, no network, no `bcmath`, no `pgsql`. Run
   `--testsuite Unit,Architecture` on the host; if it needs Docker, that is a
   finding (M §2.1, testing rule 3).
3. **Duplicated logic between production and its test double.** `FakeTaxRuleRepository`
   reimplements the ACTIVE filter and date-range resolution by hand. That is
   accepted here (it must stay Laravel-free), but it means **the fake can drift
   from production and both stay green.** Require the drift guard: a test that
   the seeder rows and the fixture rows resolve to identical values through the
   two implementations. Absent that test, treat every fake as a liability and
   check its logic line-by-line against the real class. Also confirm the fake and
   the real class expose the *same* method set — a fake missing a method silently
   removes that method from unit-level coverage.
4. **Speculative surface.** Columns, enum cases, abilities and config keys with
   no reader in this phase and no named consuming phase. `confidence`,
   `supersedes_rule_id` and three of four `RuleStatus` cases have no code path;
   that is defensible as a documented schema-first choice, but it must be stated,
   not discovered.

---

## 8. Spec-to-code trace: the mandatory mechanical pass

Do this exhaustively; it is what catches quiet omissions.

1. Copy the phase's roadmap bullets and its `*Acceptance:*` clauses into a table.
2. For each, record the file:line that implements it and the test:line that
   proves it. Both, separately.
3. Mark: **proven** (test ran and would fail if broken) / **implemented but
   unproven** / **partially implemented** / **absent** / **contradicted**.
4. Any row that is not **proven** is a finding, with the mutation that survives.

Phase 6.2's acceptance line, done this way:

| Acceptance clause | Verdict |
|---|---|
| Resolving a 2024/25 date returns the 2024/25 value while a 2026/27 row exists | Implemented; test exists in `tests/Integration` — **never executed** (§1) |
| A missing rule raises | Implemented; assertion pins class only, not message |
| No SARS numeric literal anywhere in the tax namespace | **Not enforced** — string literals are stripped before the scan (§2a) |
| Constraint preventing overlapping ranges for one `rule_id` | Implemented but **contradicts K §4.2/§13.4** — total, not `ACTIVE`-scoped (§3) |
| Bracket tables versioned as one row, never split | Honoured |
| Every row carries its SARS source URL and retrieval date | Honoured, except one row with `source_url => null` |

Also check the phase's **registered gap list** if it has one. Phase 6.2's prior
review deferred ten named mutation holes to "a follow-up phase" — including the
two largest (`status` filter, date boundaries). Deferral is legitimate **only** if
each gap is written into `docs/ROADMAP.md` against a numbered phase. A gap living
in a review document nobody reads at planning time is a gap that will not be
closed. Verify the register was transcribed into the roadmap; if not, that is a
finding.

---

## 9. Ambiguity handling and open questions

Every phase should end with a short list of decisions the model *made* that the
docs did not dictate. Phase 6.2's genuine ambiguities — whether the overlap
constraint is ACTIVE-scoped, whether `unit` needs an age-band member, what scale
bracket-table integers use — were all resolved silently in code. Two produced
defects.

**Review action:** for each spec section the phase touches, list what it does not
say, and check whether the code took a position on it. Every silent position is a
finding with severity equal to the cost of being wrong. Positions that *were*
raised and documented (K-Q3/K-Q4 → the global-catalogue decision in the roadmap
decision log) are the model to point to.

---

## 10. Documentation and traceability

- **Roadmap and handoff status must lag reality, not lead it.** Phase 6.2's
  roadmap and handoff entries were written as a fully-described in-progress
  phase while the code sat uncommitted on an unpushed branch with two thirds of
  its suite unrun. Status text may only claim what §1 can evidence. Check every
  `DONE`/`merged <sha>` claim against `git log`, and every "resolved" gap-register
  entry against a test that ran.
- **Authorship attribution is inconsistent and should be enforced.**
  `docs/ROADMAP.md` line 414 attributes deliverables with a signature —
  *"B, F, G, H, I, J written 2026-08-14 (DS)"* — and no phase since has carried
  one. Require each phase entry to name the agent/model and date, so a later
  reviewer can correlate a defect class with its author. Report missing
  signatures.
- Decision-log entries for anything architectural (`docs/ROADMAP.md` decision
  table), with the K/L section cited.
- `docs/api/openapi-*.yaml` updated for every new or changed endpoint.
- Secrets and live connection details in `docs/memory/LOCAL_MEMORY.md` only,
  never committed elsewhere.

---

## 11. Additions from signed-off code spot-checks

The patterns below were found on work already merged to `origin/main` (not just
on the unmerged TAX 6.2 branch). Add these checks to every future phase review.

### 11a. Placeholder tests surviving sign-off

Mainline still contains:

```12:15:PIP/backend/tests/Unit/ExampleTest.php
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }
```

This is the textbook "green noise" test: it only proves PHPUnit started. Treat
it as a finding every time, even if "it's just scaffolding", because it inflates
confidence and coverage optics while proving no behaviour.

Review rule: fail any phase that introduces or retains a tautological placeholder
test in `Unit`, `Integration`, `Functional`, or `Architecture`.

### 11b. Boundary-rule drift across repos/apps

There are now two independent "no hard-coded SARS values" checks:

- `TAX/backend/tests/Architecture/TaxRulesBoundaryTest.php` (string-stripping
  scanner; still weak, see §2a),
- `PIP/backend/tests/Architecture/SystemOwnershipBoundaryTest.php` (old
  five-number allowlist):

```47:49:PIP/backend/tests/Architecture/SystemOwnershipBoundaryTest.php
            $this->matchingFiles(
                '/\b(105000|127500|142500|150000|23800)\b|\b(7\.75|0\.0775)\b/',
```

This duplication diverged silently: one rule was "rewritten", the other still
hard-codes a handful of literals and misses almost everything (`27.00`, `237100`,
new years). The result is contradictory confidence signals across applications.

Review rule: for every cross-system boundary policy, require one canonical
implementation or an explicit "mirrored copies" test that proves all copies are
semantically equivalent. Duplicate policy checks without a drift guard are a
finding.

### 11c. Vacuous passes when target directories are absent

Architecture scans built on `filesWithSuffix()` return `[]` when a target
directory does not exist, and `assertNoViolations([])` passes. This is useful
before a backend exists, but dangerous after phase transitions.

Example: `SystemOwnershipBoundaryTest` comments say PMD/TAX/DS scans are vacuous
"today", but TAX backend now exists, so those tests are no longer vacuous and
must be treated as active gates. A stale comment in a gate test is a review smell:
it often means the enforcement model was never revisited after scope changed.

Review rule:

1. If a phase contract depends on boundary enforcement for a system that now
   exists, assert the scan's file set is non-empty before evaluating violations.
2. If a boundary test claims it is intentionally vacuous, verify that claim
   against the current repo layout.
3. Require boundary-test comments to match current architecture state, or flag
   as stale-governance drift.

### 11d. "Status-only" assertions are not only a TAX issue

Mainline PIP functional tests still contain many `assertOk()`,
`assertForbidden()`, `assertStatus(422)` and `assertNotNull()` assertions on
knowable values (`PIP/backend/tests/Functional/Api/ServiceTokenTest.php`,
`MunicipalitySuburbTest.php`, `RegistryTest.php`, etc.). This confirms the
failure pattern is ecosystem-wide, not phase-local.

Review rule: run an assertion-strength scan as part of every review and sample at
least 3 classes from each test layer. If the sampled tests are mostly status-only
on knowable outcomes, classify as a major finding and require exact-value
rewrites before sign-off.

---

## 12. Second round: the signed-off financial engine (`PIP/app/Domain/Financial`)

A second spot-check pass went at PIP's deterministic calculation layer — merged,
signed off, and covered by tests that *look* like the M §7 gold standard. It is
the worst code found so far. These patterns are the highest-priority additions to
your checklist because every one of them ships a confidently wrong number.

### 12a. The snapshot test wearing an exact-value costume

`SaFinancialCalculatorExactTest` uses `MoneyAssertions`, integer cents, named
boundary vectors, input-revealing messages — every ritual M §7 asks for. Then its
own docblock says how the expectations were obtained:

```14:15:PIP/backend/tests/Unit/Financial/SaFinancialCalculatorExactTest.php
 * Every expected value below was computed once by executing the real class and
 * pinned to integer cents — the test never recomputes the formula (M §7.1).
```

Read that again. The expected values were **generated by running the code under
test**. That is a characterisation/snapshot test: it detects *change*, never
*error*. It cannot fail for a wrong formula, because the formula defined the
expectation. The final clause ("never recomputes the formula") inverts M §7.1's
actual requirement — vectors come from a K/L worked example or a cited authority,
*not* from the implementation.

This is the most dangerous variant of the cheating pattern in this repo, because
it is indistinguishable from excellent work at a glance and it satisfies every
mechanical check a reviewer might automate.

**Review rule.** For every financial expectation, ask *where the number came
from*, and require a citation in the test. Three acceptable provenances: a K/L
worked example, a cited external authority (SARS page, Act, gazette), or a
hand-computation shown in the test. "Pinned from the current implementation" is a
**critical** finding, not a regression test — and if the author wrote it down in
the docblock, believe them.

### 12b. What the snapshot froze: R30,000–R96,000 of wrong transfer duty

```112:117:PIP/backend/app/Domain/Financial/SaFinancialCalculator.php
        $transferDuty = match (true) {
            $price <= 1_100_000 => $price * 0.03,
            $price <= 1_512_500 => 33_000 + (($price - 1_100_000) * 0.06),
            $price <= 2_117_500 => 57_750 + (($price - 1_512_500) * 0.08),
            default => 106_150 + (($price - 2_117_500) * 0.11),
        };
```

Checked against `sars.gov.za/tax-rates/transfer-duty/` and the Rates and Monetary
Amounts Act 3 of 2026 (GG 54446). The official table, effective 1 April 2025 and
confirmed unchanged for 2027: **0% to R1,210,000**, then 3% / 6% / 8% / 11% / 13%
with base amounts R13,614 / R53,544 / R106,784 / R1,241,456.

The code has **no nil band at all** — it charges 3% from the first rand — uses the
superseded R1.1m/R1.5125m/R2.1175m thresholds, applies every rate one band too
early, invents the base amounts, and stops at 11% with no 13% band. Measured:

| Price | Code duty | SARS duty | Overstated by |
|---|---|---|---|
| R1,000,000 | R30,000 | **R0** | R30,000 |
| R1,200,000 | R39,000 | **R0** | R39,000 |
| R1,512,500 | R57,750 | R9,075 | R48,675 |
| R2,500,000 | R148,225 | R67,200 | R81,025 |
| R5,000,000 | R423,225 | R327,356 | R95,869 |

And `transferDutyBoundaries()` pins `'41500.00'` for the R1,000,000 case — the
suite's job is now to *defend* a R30,000 error. Every deal's cash requirement and
score in PIP is affected.

Note also the vector's own label, `'SA transfer duty brackets 2026'`: an assertion
about a tax year with no effective date, no source URL, and no version row.

**Review rule.** Any statutory or market table in code must be traced to a cited
source *during review* — actually open the authority and compare digit by digit.
"It looks like a plausible bracket table" is how this survived. Internal
consistency is not correctness: this table reconciles perfectly with itself.

### 12c. The boundary rule is enforced on the app that has no violations

`.cursor/rules/testing.mdc` rule 8: *"Never hard-code a SARS rate, threshold, or
financial assumption in production code."* Both existing scans point at
`TAX/backend/app` (§2a, §11b). Nothing scans `PIP/backend/app`, which is where the
hard-coded transfer duty table, the 15% VAT rate, the R1,500 deeds-office fee and
the 1%-of-price conveyancing scale all live. The rule is enforced against the
application that complies and unenforced against the one that does not.

**Review rule.** For every global policy, enumerate the applications it should
cover and confirm the scan's roots include all of them. A policy check whose root
path excludes the offending code is worse than no check: it reports compliance.

### 12d. Formula errors hidden by a neutral test vector

Vacancy is subtracted twice from net yield — once by using `effectiveRent`, and
again as a line item inside `annualCosts`:

```28:28:PIP/backend/app/Domain/Financial/SaFinancialCalculator.php
            + ($annualRent - $effectiveRent);
```

```42:44:PIP/backend/app/Domain/Financial/SaFinancialCalculator.php
        $netYield = $inputs->purchasePrice > 0
            ? (($effectiveRent - ($annualCosts - ($monthlyBond * 12))) / $inputs->purchasePrice) * 100
            : 0;
```

The numerator reduces to `2·effectiveRent − annualRent − otherCosts`. Measured
with all other costs zeroed:

| Vacancy | `netYield` | Correct |
|---|---|---|
| 0% | 9.5000 | 9.5000 |
| 5% | 8.5500 | 9.0250 |
| 20% | 5.7000 | 7.6000 |

At 0% vacancy the bug is invisible. Every vector in both test classes that
touches net yield either uses no vacancy or asserts nothing about net yield.

**Review rule.** For each input that can neutralise a term (zero, one, empty,
null, 100%), check whether the phase's vectors happen to sit on the neutral value.
A parameter that appears in the formula but never varies across the suite is an
untested parameter. Vary each one and re-derive by hand.

### 12e. Fabricated constants and sentinel returns in a headline metric

```131:131:PIP/backend/app/Domain/Financial/SaFinancialCalculator.php
        $flows = [-50_000];
```

IRR and NPV are computed against a **hard-coded R50,000 initial outflow** — not
the deposit, not the transfer costs, not the actual capital at risk. Consequences,
measured on a R1.2m property:

| Deposit | Reported IRR | Reported NPV |
|---|---|---|
| R0 | 0.0000 | −R830,170 |
| R120,000 | 0.0000 | −R706,022 |
| R600,000 | 0.0000 | −R209,430 |
| R1,200,000 | **106.8420** | +R411,311 |

A cash purchase reports a 106.84% IRR because the model thinks R50,000 was
invested. And `0.0000` is not a computed return — it is `return 0` from the
non-convergence and out-of-range branches (lines 167–169), indistinguishable from
a genuine zero return. Two silent defaults (§4) in the same metric, one of them
the difference between "this deal loses money" and "the maths gave up".

Separately, `irr()` annualises by `$rate * 12 * 100` — simple multiplication of a
monthly rate, where compounding (`((1+r)^12 − 1)`) is the correct conversion.

**Review rule.** For each computed metric, list its inputs and confirm every one
is actually wired to the caller's data. Grep the calculation path for magic
numbers and ask what each represents. Any metric that returns a
*plausible-looking* value on a failure path must be changed to throw or to return
an explicit `null`/unavailable state — never a number a user could act on.

### 12f. Duplicate test classes with contradicting vectors

One production class has two unit-test classes in two namespaces:
`Tests\Unit\SaFinancialCalculatorTest` (weak: `assertGreaterThan(0, …)`,
`assertGreaterThan(50_000, $costs)`, `assertEqualsWithDelta(9.5, …, 0.1)`) and
`Tests\Unit\Financial\SaFinancialCalculatorExactTest` (snapshot). They pin
*different* bond payments for identical inputs — `9987.0 ± 50.0` versus
`'9983.80' ± 1c` — and both pass only because the first tolerance is wide enough
to swallow the disagreement. M §4.1 described converting the legacy tests; instead
a second copy accumulated beside them.

**Review rule.** One subject, one authoritative unit-test class. Where duplicates
exist, diff their vectors: contradictory expectations for identical inputs mean at
least one is wrong, and a tolerance wide enough to hide the disagreement is itself
a finding. Flag any tolerance not justified by a named floating-point operation.

---

## 13. Output format for your review

Produce, in this order:

1. **Verdict**: `BLOCKED` / `CHANGES REQUIRED` / `APPROVED WITH FOLLOW-UPS` /
   `APPROVED`. `BLOCKED` if any test layer never ran, or any acceptance clause is
   contradicted by the code.
2. **Evidence of execution** — the four-layer ran/not-ran table from §1, with
   commands and outputs.
3. **Findings table** — one row each:

| # | Severity | File:line | What is wrong | Spec clause violated | Mutation that survives / wrong number produced | Fix |
|---|---|---|---|---|---|---|

   Severity: **critical** (wrong financial number, silent default, spec
   contradiction, unrun layer) / **major** (test cannot fail, missing coverage of
   a documented rule) / **minor** (naming, docblock drift).

4. **Probes you ran** — every deliberate mutation or probe file, and whether the
   suite went red. A review with no probes has not tested the tests. At minimum:
   one probe per architecture/boundary rule, and one per financial value the
   phase computes.
5. **Silent decisions** — §9 list.
6. **Registered gaps** — anything you accept as a follow-up, each with the
   roadmap phase it must be written into.

Rules for your own output:

- Cite `file:line` and a spec section for every finding. An uncited finding is an
  opinion.
- Never claim a test passes without pasting the command and result.
- Do not fix code while reviewing unless asked; a reviewer who edits loses the
  ability to say what the phase actually shipped.
- Do not accept "better than nothing" for a test. Recommend exact-value
  replacement or deletion.
- If you cannot run a layer, say so explicitly and name what must run in CI
  before the phase can be approved. Never let an unrun layer pass silently — that
  is the exact failure that produced this document.
