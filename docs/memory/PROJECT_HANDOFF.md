# PropertySystem — project handoff / memory

Last updated: 2026-08-15  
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
| **PMD** | Property Management — owned/managed properties (personal + business entities); SoR for owned stock |
| **TAX** | Tax information & intelligence — personal/business tax profiles; evidence-first |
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
  TAX/                 # Thin Vite shell only
  PMD/                 # Thin Vite shell only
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
| **N1** | yes | Shared UI kit `packages/ui` |
| Hotfix | yes | Laravel decimal-as-string coercions (blank Contabo UI) |
| **N2** | yes | TAX / PMD / DS thin frontend shells |
| **N3** | yes | Properties list/detail, ErrorBoundary |
| Contabo docs | yes | SPA no-cache headers for `index.html` / `/` |
| **P2** | yes | Asking-price history (`listing_price_points`) + UI + tests |
| Agent env | yes | `.cursor` install/start scripts |
| Vite aliases | **not yet** | Branch `cursor/contabo-vite-ui-aliases-6cf2` only |
| **Phase 3.1** | **on branch** | Property registry (`registry` schema, `POST /registry/resolve`, `registry:reconcile`, local uid minting removed) — branch `track-b/phase3-property-registry` |
| **Phase 3.2** | **on branch** | Service-to-service tokens + abilities (`service:token`, `EnsureTokenAbility`, scoped routes; `pip:read` rejected by `POST /ingest`) — branch `track-b/phase3-property-registry` |
| **Phase 3.3** | **on branch** | Reference envelope + checksums (`App\Domain\Reference\`: `Checksum`, `ReferenceEnvelope`, `ChecksumSource`; `Property`/`Deal` expose `checksum`) — branch `track-b/phase3-property-registry` |

**Local checkout note:** workspace `main` may still be at the initial commit. Always `git fetch` + sync to `origin/main` before coding.

---

## 4. Domain ownership (target — from master plan)

| Concern | Owner | Notes |
|---------|-------|-------|
| Listings, asking prices, comps, deal scoring | **PIP** | External market |
| Owned property ops, tenants, leases, expenses | **PMD** | Personal + business entities |
| Tax profiles, SARS docs, tax classification | **TAX** | References PMD transactions; does not re-key blindly |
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

### Suggested next steps (priority)

Full phase-by-phase detail — gap register, ownership matrix, acceptance criteria — lives in
[docs/ROADMAP.md](../ROADMAP.md). Summary:

1. ~~Merge vite aliases / delete stale `cursor/*`~~ — done (Track A, 2026-08-12).  
2. ~~**Track B Phase 1:** architecture deliverables C, D, E~~ — done 2026-08-12 (signed off).  
3. ~~**Track B Phase 2:** property identity columns (G5) + ingest dedupe~~ — done 2026-08-12/15 (live on Contabo).  
4. ~~GitHub deploy key on Contabo~~ — done 2026-08-15 (read-only, `deploy.sh` git-pulls `origin/$DEPLOY_REF`).  
5. Point a domain + HTTPS (Certbot) at Contabo when ready — **deferred** while this is a personal VPS on bare IP.  
6. ~~**Track B Phase 3.1:** property registry~~ — done 2026-08-15 (branch `track-b/phase3-property-registry`, not yet merged).  
7. ~~**Phase 3.2:** service tokens + abilities~~ — done 2026-08-15 (same branch, not yet merged).  
8. ~~**Phase 3.3:** reference envelope + checksums~~ — done 2026-08-15 (same branch, not yet merged).  
9. **Next:** Phase 3.4 outbox `GET /changes?since=`.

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
