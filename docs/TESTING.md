# Testing — runbook

How to run, write and troubleshoot tests across the PropertySystem ecosystem. The architecture is
specified in [docs/architecture/M-testing-architecture.md](architecture/M-testing-architecture.md) —
read it first for the principles; this document is the practical reference.

## Quick reference

| Goal | Command |
|------|---------|
| Fast loop (unit + architecture, no Docker) | `./scripts/test.sh fast` |
| PIP-MCP tools only | `python3 -m unittest discover -s PIP/mcp/tests -v` |
| Before a commit / PR | `./scripts/test.sh standard` |
| Release validation (adds acceptance) | `./scripts/test.sh full` |
| One app only | `./scripts/test.sh fast pip` |
| One test | `cd PIP/backend && vendor/bin/phpunit --filter Section7C` |
| One layer | `cd PIP/backend && vendor/bin/phpunit --testsuite Unit` |
| Format check | `cd PIP/backend && vendor/bin/pint --test` |
| Static analysis | `cd PIP/backend && vendor/bin/phpstan analyse` |
| Composer (PHP 8.3, host-UID bind mount) | `./scripts/pip-composer.sh install` |
| Mutation (CI) | `.github/workflows/mutation.yml` (weekly / manual) |

The orchestrator `scripts/test.sh` takes a profile (`fast`, `standard`, `full`) and an optional app
(`pip`, `pmd`, `tax`, `ds`). Omit the app to run every app that has a suite.

## Profiles

- **`fast`** — Unit + Architecture + Pint + PHPStan, per app, plus `vitest run` for frontends. Runs on bare
  PHP with no Docker, no database, no network. Target: seconds.
- **`standard`** — adds Integration and Functional. Requires the Docker compose stack and a `*_testing`
  database. Run before every commit/PR.
- **`full`** — adds Playwright acceptance (`pip-critical` against 5174, `pmd-critical` against 5176) and `PIP/testing/smoke-test.sh`. Run in CI/release. Pass `pmd` to run only the PMD acceptance spec.

## Layers

| Layer | Directory | Base class | Needs DB | Needs network |
|-------|-----------|-----------|----------|---------------|
| Unit | `tests/Unit` | `Tests\Support\UnitTestCase` | no | no |
| Architecture | `tests/Architecture` | `PHPUnit\Framework\TestCase` | no | no |
| Integration | `tests/Integration` | `Tests\Support\IntegrationTestCase` | yes | no (stray blocked) |
| Functional | `tests/Functional` | `Tests\Support\FunctionalTestCase` | yes | externals faked |

## Writing a new test

### Unit (a pure calculation)

```php
namespace Tests\Unit\Tax;

use App\Domain\Tax\Section7CCalculator;      // TAX Phase 6
use Tests\Support\UnitTestCase;

final class Section7CCalculatorTest extends UnitTestCase
{
    public function test_section_7c_shortfall_matches_known_vector(): void
    {
        $result = (new Section7CCalculator($this->rules('2026/27')))
            ->calculate(loan: 180_000_00, actualRateBps: 400, officialRateBps: 775);

        $this->assertMoney(6750_00, $result->deemedDonationCents);
    }
}
```

Rules: no Laravel boot, no `RefreshDatabase`, no `now()`, no `Http`. Inject a clock and a rule repository;
use `tests/Fixtures/SarsRules/{tax_year}.json` for the latter.

### Integration (service → repository → DB)

```php
namespace Tests\Integration;

use Tests\Support\IntegrationTestCase;

final class PropertyPersistenceTest extends IntegrationTestCase
{
    public function test_property_round_trips_through_repository(): void
    {
        $property = Property::factory()->create();
        $this->assertDatabaseHas('properties', ['id' => $property->id]);
    }
}
```

`IntegrationTestCase` refreshes the database per test, blocks stray HTTP, and refuses to run unless the
connection is a `*_testing` database.

### Functional (real HTTP)

```php
namespace Tests\Functional\Api;

use Tests\Support\FunctionalTestCase;

final class PropertyEndpointTest extends FunctionalTestCase
{
    public function test_creating_a_property_persists_it(): void
    {
        $this->actingAsSanctumUser();
        $this->postJson('/api/v1/properties', [/* valid payload */])->assertCreated();
    }
}
```

Do not mock the application under test; only `Http::fake()`/container-bind true externals.

### Acceptance (Playwright)

See `tests-e2e/critical-workflows/`. Add a spec only when a user-visible workflow completes.

## Where fixtures live

- Model factories: `{PIP,PMD,TAX}/backend/database/factories/`.
- Scenario builders: `tests/Support/Builders/`.
- SARS rule fixtures: `tests/Fixtures/SarsRules/{tax_year}.json`.
- Exact financial vectors: `tests/Fixtures/Vectors/` (each cites its source section in K or L).

## How financial test vectors are created

1. Take the worked example from [K](architecture/K-tax-engine.md) or [L](architecture/L-pmd-financial-engine.md)
   (e.g. K §6.5, L §6.1).
2. Express inputs and expected outputs in integer cents.
3. Add them to a vector file that cites the source section.
4. Consume them with a PHPUnit data provider that calls the real production class.

Never recompute the expected value inside the test.

## How database tests work

- Backend tests use PostgreSQL 16 + PostGIS — **not SQLite** — because PostGIS, `jsonb` and decimal
  semantics do not survive the swap.
- `scripts/ensure-testing-dbs.sh` creates `pip_testing` / `pmd_testing` / `tax_testing` idempotently.
- `RefreshDatabase` migrates once and wraps each test in a transaction that rolls back on completion.
- A guard aborts any test that would touch a database whose name does not end in `_testing`.

## Reading a financial failure

Money assertions print the inputs:

```
Failed asserting Section 7C deemed donation.
EXPECTED: R6,750.00
ACTUAL:   R7,200.00
INPUT:    loan=R180,000.00  actual_rate=4.00%  official_rate=7.75%
RULE:     SECTION_7C_OFFICIAL_RATE v2026-07  tax_year=2026/27
```

Work left-to-right: confirm the rule version and tax year are the ones you intended; confirm the inputs
match the vector; then inspect the production code for the difference.

## Troubleshooting

| Symptom | Cause / fix |
|---------|-------------|
| Unit test fails with "database" or "connection" | The test is booting Laravel — it belongs in Integration or must drop the framework |
| Integration/Functional fails with "Refusing to run database tests" | The suite is pointed at live `pip`/`pmd`/`tax` (or APP_ENV is not `testing`). Use Docker + `pip_testing` / `pmd_testing` / `tax_testing`. On Contabo run `PIP/testing/smoke-test.sh`, not phpunit. |
| `test.sh standard` refuses on `/opt/propertysystem` | Intentional live-tree lock. Smoke-test the deployed app; do not PHPUnit production. |
| Functional test hangs | A real external was called — `Http::preventStrayRequests()` or a fake is missing |
| Acceptance test is flaky | Reduce it; flakiness is a defect, not acceptable |
| Coverage gate blocks CI | Check `scripts/coverage-gate.php` output for the namespace below threshold |
| `toFixed` / decimal mismatch | Coerce Laravel decimal strings before currency math (see handoff note 7) |
| `vendor/bin` owned by `nobody`/`root`; Infection/Pint bin missing | Composer ran as root inside Docker. Recover with `./scripts/pip-composer.sh install` (or `docker run --rm -v "$PWD/PIP/backend:/app" alpine chown -R "$(id -u):$(id -g)" /app/vendor`). Prefer the wrapper over `docker-compose exec app composer …`. |
| Host `composer install` rejects Infection/Pint (`php ^8.3`) | Host PHP is 8.2; Contabo/CI are 8.3. Use `./scripts/pip-composer.sh`, not bare host Composer. |
| Local Infection needs pcov/xdebug | Host has neither by design (M §7.1 fast loop). Mutation runs in `mutation.yml` on PHP 8.3 + pcov; locally use the Dockerfile `dev` target (pcov) if you need an interactive run. |

## How CI executes tests

See `.github/workflows/`:

- `ci-fast.yml` — push/PR: Pint, PHPStan, Unit + Architecture, Vitest.
- `ci-standard.yml` — PR: PostGIS + redis services, Integration + Functional + coverage gate.
- `ci-full.yml` — main/tag/nightly: PIP compose + smoke + `pip-critical`; PMD compose + `pmd-critical`.
- `mutation.yml` — weekly/manual: Infection over `app/Domain`.
