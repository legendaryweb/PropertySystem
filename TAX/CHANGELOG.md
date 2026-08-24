# Changelog — TAX (Tax Management)

The **tax management** subsystem of the PropertySystem ecosystem
(year-round collection of slips and money facts, versioned SARS rules,
shareholder/director loans, section 7C, running year-end estimate, year-end
pack — deliverable **K**). A human files with SARS; TAX prepares and evidences.

This file records **what has actually been done** — features, fixes and schema
changes that exist in code — not planned work. It is grounded in `git` history
(commit hashes referenced where useful) and is the companion to
[`docs/ROADMAP.md`](../docs/ROADMAP.md) and
[`docs/architecture/K-tax-engine.md`](../docs/architecture/K-tax-engine.md).

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Version markers are dates until formal tags exist.

---

## [Unreleased]

Implemented on branch `track-b/tax-management-engine`.

### Added
- **ITR12 personal particulars.** Marital status (never married / married / widow /
  divorced or separated) and nature of marriage (in / out of community, with
  accrual) live on the person — not on shareholding/trust links. RSA ID number
  fills date of birth from the first six digits. Date of birth is day / month /
  year selects (no broken native calendar). Sidebar **Personal details**, Home
  **Personal details**, and People **Set up personal details** all open the form.
- **Money follows the ITR12 layout.** Expected amount fields sit in SARS sections
  (IRP5, investment income, rental of fixed property, other receipts, medical,
  donations) instead of one code dropdown. Amounts are year totals dated to the
  tax-year end. Hover (or focus) a field or the “?” on a section title for a
  plain-language ITR12 explainer.
- **Tax management engine.** Home shows who, the tax year and a running
  year-end estimate. Nav: Home, Slips, Money, Loans, People and companies,
  Year-end pack, What-if. Admin: Users and SARS rule proposals.
- **Taxpayer attributes** on `tax_entities`: date of birth (rebates),
  disability (AMTC via `DISABILITY_MEDICAL_RULES`), medical-scheme months and
  dependants (MSFTC via `MEDICAL_TAX_CREDIT`). Platform `is_admin` does not
  see these without a grant.
- **SARS-shaped line catalogue** (`database/data/tax_line_catalogue.json`)
  including medical and PMD property codes. Deductibility is data.
- **Slips.** Drag one or many photos/PDFs onto Slips (or take a photo on a phone).
  **Tesseract** (local, free) reads the image. A catalogue of known shops (Clicks,
  Dis-Chem, Unitas, Bronberrick, Chamberlains) and common items proposes medical
  vs property, date, line amounts and whether each line is claimable. Gaps the
  extractor cannot read are listed. Confirm one slip at a time; the calculated
  total is the sum of item cents. Claimable lines become confirmed money facts.
  The original file is kept (F). Shared OCR lives in `packages/ocr` for PMD.
- **PMD ingest stub** — `POST /api/v1/ingest` with ability `tax:ingest`.
  Envelope `{system, entity, id, checksum}`; mismatch is 409 and
  `REQUIRES REVIEW`, amount is not silently restated.
- **Loan movements** — `POST /api/v1/tax-loans/{id}/movements` (append-only)
  plus create/edit UI. Rate is entered as a percent and stored as `rate_bps`.
- **Year-end pack** — `GET /api/v1/tax-profiles/{id}/year-end-pack`. TAX
  prepares; a human files. No eFiling.
- **Admin user provisioning** — list/create/update/reset-password. New logins
  see no tax data until granted.
- **`tax:ensure-admin`** and `scripts/dev-up.sh` so the local admin login
  exists after a reboot without a support incident.
- **Shared shell** — light/dark theme and collapsible sidebar in
  `@property-system/ui` (TAX teal accent; PIP keeps blue).
- Catalogue rows for rebate ages, standard AMTC rate and income floor so
  those values never live in PHP.

### Fixed
- **Malformed JSON is 400 `invalid_json`.** Same contract as PIP.
- **Namespaced CSRF cookie** `tax-xsrf-token` so PIP and TAX can share
  `localhost` without clobbering each other's XSRF token.
- **PHPUnit never RefreshDatabase's live `tax`.** `GuardsTestDatabase` on
  `Tests\TestCase` (M §9) aborts unless the connection is `*_testing`.
  `tests/bootstrap.php` also overwrites Docker-injected `$_SERVER['DB_*']`
  so Laravel `env()` cannot silently point tests at the interactive database.

### Added
- **Deterministic engines** (`TAX/backend/app/Domain/Tax/`):
  `LoanForecastEngine`, `Section7cEngine`, `DonationsAllowanceTracker`,
  `ThresholdEngine`, `InterestExposureEngine`, `ScenarioEngine`,
  `RuleChangeImpactEngine`, plus `WarningComposer`.
- **Rule proposal/approval workflow (K §13, TAX-side)** — `RuleProposal` model +
  migration, `POST /api/v1/rules/proposals` (gated `tax:rules:propose`, always
  `PENDING_REVIEW`), admin `index`/`decision` endpoints, no-silent-activation
  guard test. Hermes scanner execution deferred to Phase 4.
- **Tax Health endpoint + value labelling (K §17/§18)** —
  `GET /api/v1/tax-profiles/{id}/tax-health` returning labelled figures
  (`CALCULATED` / `PROJECTED` / `WARNING` / `REQUIRES REVIEW`).
- **K §20 seeders** — `TaxProfileSeeder` (Darren Buckley, Buckley Dynasty
  Investments, Buckley Heritage Trust + 998/1/1 shareholding) and
  `TaxLoanSeeder` (the two related-party loans).
- **`docs/api/openapi-tax.yaml` extensions** — loans, forecast, scenario,
  tax-health and rule-proposal schemas.
- **Money-columns architecture test** and full four-layer test coverage.
- **Listing SPA (frontend)** — `TAX/` shell is now a full React listing SPA:
  API client with decimal-string coercion, Login, Tax Health dashboard,
  entities/profiles/loans/tax-years lists + detail, rules queue (admin),
  scenario calculator (A/B/C/D), donations/threshold view; Vitest in the fast
  test loop.

### Changed
- `openapi-tax.yaml` tag and path set expanded to cover the full API surface.

## [2026-08-19] — Phase 6.2 merged (`3ff8cce`)

### Added
- **SARS tax rules repository (K §4, closes G24/G25)** — append-only
  `sars_tax_rules` with split self-referential `supersedes_rule_id` FK
  (RF-030) and ACTIVE-scoped overlap exclusion (RF-001); domain
  `TaxRuleRepository` interface + Eloquent reader (returns value **plus row id**,
  throws on miss); catalogue JSON for 2024/25 → 2026/27
  (`TAX/backend/database/data/sars_tax_rules.json`); `age_band_table` /
  `per_member_table` units (RF-019). No SARS numeric literal in `TAX/backend/app`
  (architecture scan).

## [2026-08-17] — Phase 6.1 merged (`28e8cc1`)

### Added
- **Tax entities, profiles and access grants (K §2/§3, closes G31)** —
  `tax_entities` (personal / business / trust), `tax_profiles`,
  `tax_years` (real 1 Mar → last-day-Feb periods), `profile_grants`
  (`owner`/`admin`/`integrate`/`view`), `tax_entity_relationships`
  (shareholding / connected-person / beneficiary-founder); `GrantLevel` enum;
  fail-closed `ScopeViolationException` (`entity_scope_violation`); four
  K §3.3 isolation assertions.

## [2026-08-17] — Phase 6.0 merged (`9e3cb2b`)

### Added
- **TAX backend bootstrap** — Laravel 12 app in `TAX/backend` against the `tax`
  database: Sanctum session auth + `tax:read`/`tax:write`/`tax:rules:propose`
  abilities, `ErrorEnvelope` + `paginateOrAll`, a trivial `TaxEntity` resource
  (migration/model/controller/resource/routes), M-standard test structure with
  K vectors / SARS fixtures, `docs/api/openapi-tax.yaml`, CI matrix extended to
  TAX.

### Security
- Machine tokens are ability-scoped; `tax:rules:propose` cannot write an
  `ACTIVE` rule (activation is a human, audited action).
