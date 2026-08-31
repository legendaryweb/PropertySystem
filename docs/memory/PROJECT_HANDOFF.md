# PropertySystem — project handoff / memory

Last updated: 2026-08-31  
Repo: https://github.com/legendaryweb/PropertySystem  
Canonical branch: **`origin/main`**  
Master plan PDF: [Property-Intelligence-Ecosystem-Master-Project-Plan.pdf](./Property-Intelligence-Ecosystem-Master-Project-Plan.pdf)  
Branch inventory: [BRANCH_REVIEW.md](./BRANCH_REVIEW.md)

---

## 1. Mission (from master plan)

Long-term **personal + business** property intelligence, management, and tax ecosystem for **Buckley's Dynasty Investments**.

**Not** one monolith. Several specialised systems with clear ownership, shared info where appropriate, unified UX later via DS.

### Systems

| Code | Role |
|------|------|
| **PIP** | Property Intelligence Platform — market/opportunity intelligence (exists; primary active codebase) |
| **PMD** | Property Management — SoR for owned stock and the deterministic **financial & portfolio engine** over it: ownership entities as self-service profiles, bond amortisation, cash flow, portfolio position, strategy rules, scenarios, acquisition capacity ([deliverable L](../architecture/L-pmd-financial-engine.md)) |
| **TAX** | Tax intelligence — personal/business/trust tax profiles; versioned SARS rules, section 7C, exposure monitoring; evidence-first ([deliverable K](../architecture/K-tax-engine.md)) |
| **DS** | Unified decision / presentation layer — aggregates; does not own domain DBs |
| **Hermes** | Existing cloud AI/automation/orchestration — **not** the primary database |

### Non‑negotiable principles

1. Knowledge / data before AI  
2. Evidence before conclusions  
3. Mathematics decides; AI explains  
4. Local-first AI (Ollama default, OpenAI fallback)  
5. Every important fact needs provenance / evidence  
6. History is append-only where it matters  
7. Clear data ownership; avoid duplicate SoR  
8. Personal vs business logically separated  
9. Document major architecture decisions  

### Critical constraint

- **Do not** rewrite PIP or replace the stack without discovery + written rationale.  
- **Do not** build the whole ecosystem at once.  
- Stabilise PIP → contracts → PMD/TAX → DS; Hermes integrates progressively.  
- Master plan “first task” was architecture discovery; much implementation has since landed on `main` — treat discovery as ongoing documentation, not a freeze on already-merged work.

---

## 2. Monorepo layout (current)

```
PropertySystem/
  PIP/                 # Full Laravel + React app (primary)
  PMD/                 # Laravel + React SPA (owned stock, financial engine)
  TAX/                 # Laravel backend + React SPA (tax management)
  DS/                  # Thin Vite shell only
  packages/ui/         # Shared UI kit (@property-system/ui)
  .cursor/             # Cloud Agent install/start
  docs/memory/         # This handoff folder
```

### PIP stack (do not casually replace)

- Backend: Laravel 12, PHP 8.4, PostgreSQL (+ PostGIS), Redis, OpenSearch, Ollama  
- Frontend: React 19, TypeScript, Vite, Tailwind, TanStack Query  
- Deploy: Contabo bare-metal Ubuntu (PHP/Postgres/Redis/nginx); local Docker Compose (+ nobind kit)

Default login (local seed): see `PIP/README.md` (historically `admin@pip.local` / `password`).

---

## 3. What has been built recently (on `main`)

See [BRANCH_REVIEW.md](./BRANCH_REVIEW.md) for full mapping. Headline:

| Phase | On main | Content |
|-------|---------|---------|
| Bootstrap | yes | Monorepo folders; original PIP |
| **P1** | yes | Centurion seed, optional Ollama, no-bind Compose |
| **N1** | yes | Shared UI kit `packages/ui`. Empty lists use `EmptyState`; real 4xx/5xx use inline `PageError` + Retry; list routes wrap `Page` so the main pane is never a void |
| Hotfix | yes | Laravel decimal-as-string coercions (blank Contabo UI) |
| **N2** | yes | TAX / PMD / DS thin frontend shells |
| **N3** | yes | Properties list/detail, ErrorBoundary |
| Contabo docs | yes | SPA no-cache headers for `index.html` / `/` |
| **P2** | yes | Asking-price history (`listing_price_points`) + UI + tests |
| Agent env | yes | `.cursor` install/start scripts |
| Vite aliases | **not yet** | Branch `cursor/contabo-vite-ui-aliases-6cf2` only |
| **Phase 3.1** | yes | Property registry (`registry` schema, `POST /registry/resolve`, `registry:reconcile`, local uid minting removed) — merged 2026-08-17 (`6a4a975`) |
| **Phase 3.2** | yes | Service-to-service tokens + abilities (`service:token`, `EnsureTokenAbility`, scoped routes; `pip:read` rejected by `POST /ingest`) — merged 2026-08-17 (`6a4a975`) |
| **Phase 3.3** | yes | Reference envelope + checksums (`App\Domain\Reference\`: `Checksum`, `ReferenceEnvelope`, `ChecksumSource`; `Property`/`Deal` expose `checksum`) — merged 2026-08-17 (`6a4a975`) |
| **Phase 3.4** | yes | Outbox + change polling (`outbox_events` append-only table, `OutboxRecorder` + `RecordsOutboxEvents` trait on `Property`/`Deal` writing material changes in-transaction, `GET /api/v1/changes` cursor poll gated by `pip:read`). D-Q2 resolved: PIP's outbox is permanent (DS polls it) — merged 2026-08-17 (`6a4a975`) |
| **TAX scope expansion** | docs only | 2026-08-16 — deliverable **K** written, Phase 6 rewritten as 6.0–6.12, ownership/access revisions in B, C, D, G, H |
| **Testing architecture** | yes | 2026-08-16/17 — deliverable **M** written ([`docs/architecture/M-testing-architecture.md`](../architecture/M-testing-architecture.md)) + [`docs/TESTING.md`](../TESTING.md) runbook, and **Phase 3.5 implemented + merged** (`6a4a975`): PIP suite reorganised into Unit / Integration / Functional / Architecture + Fixtures / Support (116 tests pass), four phpunit testsuites, composer `test:*`/`lint`/`analyse` scripts, `scripts/test.sh` orchestrator, Larastan level 5 + baseline, `pint.json`, four GitHub Actions workflows (`ci-fast`, `ci-standard`, `ci-full`, `mutation`), financial vector kit (`MoneyAssertions`, K/L vectors, `FakeTaxRuleRepository`, SARS JSON, exact-value `SaFinancialCalculator` tests), architecture boundary tests, `coverage-gate.php` + pcov dev target, Playwright `tests-e2e/`, `infection.json` scoped to `app/Domain`, and `scripts/ensure-testing-dbs.sh` + the PMD/TAX bootstrap template (M §4.3). A follow-up guard (refuse DB tests on a non-`*_testing` DB, M §9) landed on `track-b/phase6-tax-backend-bootstrap` (`1623103`) |
| **Phase 6.0** | yes | TAX backend bootstrap — Laravel 12 app in `TAX/backend` against the `tax` DB: Sanctum session auth + `tax:read`/`tax:write`/`tax:rules:propose` abilities, `ErrorEnvelope` + `paginateOrAll`, one trivial `TaxEntity` resource (migration/model/controller/resource/routes), M-standard test structure + K vectors/SARS fixtures, `docs/api/openapi-tax.yaml`, CI matrix extended to TAX — **merged 2026-08-17** (`9e3cb2b`) |
| **Phase 6.1** | yes | Tax entities, profiles and access grants (G31, K §2/§3) — **merged 2026-08-17** (`28e8cc1`) |
| **Phase 6.2** | yes | SARS tax rules repository rewrite (G24, G25, K §4): `sars_tax_rules` with split self-FK (RF-030) and ACTIVE-scoped overlap (RF-001), domain `TaxRuleRepository` interface + Eloquent reader, catalogue JSON 2024/25–2026/27, `age_band_table`/`per_member_table`, four-layer tests — **merged 2026-08-18** (`3ff8cce`) |
| **Phase 6.3–6.7, 6.10, 6.8(TAX-side), 6.12(dashboard) + listing SPA** | working tree (pending merge) | Deterministic engines (`LoanForecastEngine`, `Section7cEngine`, `DonationsAllowanceTracker`, `ThresholdEngine`, `InterestExposureEngine`, `ScenarioEngine`, `RuleChangeImpactEngine`) + `WarningComposer`; proposal/approval workflow (`RuleProposal`, `tax:rules:propose`, admin decision, no-silent-activation); Tax Health endpoint + value labelling (`CALCULATED`/`PROJECTED`/`WARNING`/`REQUIRES REVIEW`); K §20 seeders (`TaxProfileSeeder`, `TaxLoanSeeder`); `openapi-tax.yaml` extensions; money-columns architecture test; full React listing SPA (api client, list/detail pages, scenario calculator, dashboard, donations view, rules queue) with Vitest — **implemented 2026-08-19** |

**Local checkout note:** workspace `main` may still be at the initial commit. Always `git fetch` + sync to `origin/main` before coding.

---

## 4. Domain ownership (target — from master plan)

| Concern | Owner | Notes |
|---------|-------|-------|
| Listings, asking prices, comps, deal scoring | **PIP** | External market |
| Owned property ops, tenants, leases, expenses | **PMD** | Personal + business entities, self-service with per-entity grants |
| Bonds, amortisation, cash flow, portfolio position, strategy, scenarios, acquisition capacity | **PMD** | Added 2026-08-16. Deterministic engines over PMD's own records; DS renders them and recomputes nothing |
| Tax profiles, SARS docs, tax classification | **TAX** | References PMD transactions; does not re-key blindly |
| Versioned SARS rules, shareholder loans, section 7C, donations allowances | **TAX** | Revised 2026-08-16. PMD keeps bank bonds; SARS values are versioned data, never hard-coded |
| Cross-app UX, portfolio views | **DS** | Aggregation only |
| OCR, workflows, cross-system jobs | **Hermes** | Orchestration, not SoR |

PIP listing “Unit X asking R1.1m” ≠ PMD “purchased Unit X for R1.05m” — related, different ownership.

---

## 5. Immediate agent guidance (takeover)

When continuing this project:

1. **Pull `origin/main`** first; do not build on stale local `main`.  
2. Read `PIP/README.md`, `PIP/docs/architecture.md`, `PIP/docs/contabo-deploy.md`.  
3. Prefer small, testable increments aligned with master plan phases.  
4. Preserve append-only / evidence patterns (price history is the template).  
5. TAX/PMD/DS shells are placeholders — **do not** dump full domain backends into PIP without contracts.  
6. Contabo: never cache SPA `index.html`; hashed `/assets/*` may be immutable.  
7. Coerce Laravel decimal **strings** before `toFixed` / currency math in the frontend.  
8. Update this memory when merging meaningful work or changing architecture.  
9. **TAX work follows [deliverable K](../architecture/K-tax-engine.md), not the old Phase 6 text.** Never hard-code a SARS rate, threshold or exemption; R150,000 is the 2026/27 donations exemption, not a permanent section 7C limit. Hermes and cron may only propose `PENDING_REVIEW` rules — a human activates them.
10. **PMD work follows [deliverable L](../architecture/L-pmd-financial-engine.md), not the old thirteen-table Phase 5 text.** Ownership entities are the property profiles: user-created, per-entity grants, cross-entity views fail closed. Never hard-code an interest, vacancy or threshold assumption — they are versioned rows resolved per calculation. Bonds are amortised properly, never approximated. A projection never overwrites an actual, and PMD decides no tax question.
11. **Testing follows [deliverable M](../architecture/M-testing-architecture.md) and [`docs/TESTING.md`](../TESTING.md).** Four layers (Unit / Integration / Functional / Acceptance) plus Architecture tests. Retain PHPUnit 11 + Laravel testing (do not introduce Codeception/Pest); Playwright for browser acceptance. Unit tests run on bare PHP (no Docker, no DB, no network, no `bcmath`); integration/functional need the `*_testing` Postgres DB and are guarded against production. Financial tests assert exact expected values from K/L vectors — never `assertNotNull`, never recompute the formula in the test.

### Suggested next steps (priority)

Full phase-by-phase detail — gap register, ownership matrix, acceptance criteria — lives in
[docs/ROADMAP.md](../ROADMAP.md). Summary:

1. ~~Merge vite aliases / delete stale `cursor/*`~~ — done (Track A, 2026-08-12).  
2. ~~**Track B Phase 1:** architecture deliverables C, D, E~~ — done 2026-08-12 (signed off).  
3. ~~**Track B Phase 2:** property identity columns (G5) + ingest dedupe~~ — done 2026-08-12/15 (live on Contabo).  
4. ~~GitHub deploy key on Contabo~~ — done 2026-08-15 (read-only, `deploy.sh` git-pulls `origin/$DEPLOY_REF`).  
5. Point a domain + HTTPS (Certbot) at Contabo when ready — **deferred** while this is a personal VPS on bare IP.  
6. ~~**Track B Phase 3.1:** property registry~~ — done 2026-08-15, **merged 2026-08-17** (`6a4a975`).  
7. ~~**Phase 3.2:** service tokens + abilities~~ — done 2026-08-15, **merged 2026-08-17** (`6a4a975`).  
8. ~~**Phase 3.3:** reference envelope + checksums~~ — done 2026-08-15, **merged 2026-08-17** (`6a4a975`).  
9. ~~**TAX scope expansion:** deliverable K + Phase 6 rewrite~~ — done 2026-08-16 (documentation only).  
10. ~~**PMD scope expansion:** deliverable L + Phase 5 rewrite (5.0–5.13)~~ — done 2026-08-16 (documentation only; no PMD code).  
11. ~~**Phase 3.4:** outbox `GET /changes?since=`~~ — done 2026-08-16, **merged 2026-08-17** (`6a4a975`): `outbox_events` + `RecordsOutboxEvents` on `Property`/`Deal` + `GET /api/v1/changes` cursor poll, `pip:read`-gated. PIP's outbox is permanent (D-Q2 resolved).  
12. ~~**Phase 3.5 testing architecture (deliverable M) + implementation**~~ — done 2026-08-16, **merged 2026-08-17** (`6a4a975`): four-layer suite + CI + financial kit + mutation + `ensure-testing-dbs.sh` + PMD/TAX template (M §4.3).
13. ~~**Phase 6.0 (TAX backend bootstrap)**~~ — **merged 2026-08-17** (`9e3cb2b`): Laravel app in `TAX/backend`, PIP-mirrored auth/envelopes/pagination, trivial `TaxEntity` resource, M test structure + K vectors, `openapi-tax.yaml`, CI matrix.
14. ~~**Phase 6.1 (tax entities, profiles and access grants, G31)**~~ — **merged 2026-08-17** (`28e8cc1`): `tax_years` / `tax_profiles` / `profile_grants` / `tax_entity_relationships`, `GrantLevel` enum, fail-closed `ScopeViolationException`, scoped visibility, four K §3.3 isolation assertions.
15. ~~**Phase 6.2 (SARS tax rules repository, G24/G25)**~~ — **merged 2026-08-18** (`3ff8cce`).
16. **Phase 6.3–6.7, 6.10, TAX-side 6.8, 6.12 dashboard + value labelling, and the listing SPA — implemented (pending merge)** on the working tree: the deterministic engines, `WarningComposer`, the proposal/approval workflow, Tax Health + value labelling, K §20 seeders, `openapi-tax.yaml` extensions, money-columns architecture test, and the full React listing SPA with Vitest. **Remaining TAX work:** merge + standard test run, then defer 6.8 scanner execution / 6.9 cron (Phase 4 Hermes) and 6.11 PMD integration / 6.12 document OCR (Phase 5).
17. Then Phase 5.0 (PMD backend bootstrap) — TAX 6.0–6.10 are parallel-safe with PMD, so the order is a capacity decision, not a dependency. Phase 7 (DS) should not start before PMD 5.8, or DS will be written against rows it would be tempted to add up itself.

---

## 5b. Track A DevOps handoff (2026-08-12)

**Live PIP is up** at `http://169.58.168.18/` (nginx; Apache disabled). Smoke: `/up` 200, login 200.

| Item | Detail |
|------|--------|
| Deploy path | `/opt/propertysystem` (now a git working tree) |
| Sync from workstation | `scripts/sync-to-contabo.sh` then `ssh root@HOST 'bash /opt/propertysystem/scripts/deploy.sh'` |
| Env contract | `PIP/.env.example` + `PIP/docs/env.md` — same keys live/local |
| Backups | `/usr/local/sbin/backup-postgres.sh` nightly 02:15 → `/var/backups/postgres` |
| Cluster DBs | `pip`, `pmd`, `tax` (empty pmd/tax roles ready) |
| Local lean | `cd PIP && docker-compose up -d postgres redis app nginx frontend` |
| Gotcha | `.env` must be `pip:www-data` mode `640`; `storage/` group-writable by `www-data` |

Engineering may assume Contabo nginx + lean local stack work. Do not invent deploy scripts; request new `.env` keys via Ops if needed.

---

## 6. Ops crumbs

- Contabo VPS referenced in docs: `169.58.168.18` (bare-metal; co-resident Hermes).  
- Production Contabo v1 scope in docs: PHP / Postgres / Redis / nginx — **not** full OpenSearch/Ollama stack unless explicitly expanded.  
- Local: `PIP/docker-compose.yml` and `PIP/docker-compose.nobind.yml`.

---

## 7. Security note

Never commit PATs, `.env`, or production credentials. Rotate any token that was pasted into chat.
