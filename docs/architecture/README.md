# Architecture deliverables

The documents required by master plan §17, written during Phase 1 of the Track B roadmap.

| ID | Document | Status | Content |
|----|----------|--------|---------|
| A | [A-current-pip-architecture.md](A-current-pip-architecture.md) | **Done** 2026-08-12 | What PIP actually is today, verified against the code |
| B | [B-target-ecosystem.md](B-target-ecosystem.md) | **Done** 2026-08-14 (DS) | Target topology; what each system may and may not do |
| C | [C-domain-ownership.md](C-domain-ownership.md) | **Done** 2026-08-12 | Which system owns which entity, with worked examples |
| D | [D-integration-contracts.md](D-integration-contracts.md) | **Done** 2026-08-12 | Transport, auth, envelopes, errors, idempotency, versioning, change notification |
| E | [E-shared-data-model.md](E-shared-data-model.md) | **Done** 2026-08-12 | `property_uid` registry, identity fields, reference envelope |
| F | [F-document-architecture.md](F-document-architecture.md) | **Done** 2026-08-14 (DS) | Storage layout, checksum dedupe, original preservation, OCR as derived data |
| G | [G-ai-architecture.md](G-ai-architecture.md) | **Done** 2026-08-14 (DS) | Rules → cache → Ollama → OpenAI → Null; Hermes responsibilities; what AI may never decide |
| H | [H-security-model.md](H-security-model.md) | **Done** 2026-08-14 (DS) | Personal vs business separation, service tokens, ability scopes |
| I | [I-migration-strategy.md](I-migration-strategy.md) | **Done** 2026-08-14 (DS) | Expand-migrate-contract against live data |
| J | Development roadmap | **Done** 2026-08-14 (DS) | Lives at [`docs/ROADMAP.md`](../ROADMAP.md) |
| K | [K-tax-engine.md](K-tax-engine.md) | **Proposed** 2026-08-16 | TAX engine: versioned SARS rules, section 7C, donations-tax thresholds, exposure warnings, Hermes/cron rule research |
| L | [L-pmd-financial-engine.md](L-pmd-financial-engine.md) | **Proposed** 2026-08-16 | PMD engine: ownership entities as profiles with grants, bond amortisation, property and portfolio cash flow, strategy rules, acquisition capacity, scenarios, versioned assumptions |
| M | [M-testing-architecture.md](M-testing-architecture.md) | **Proposed** 2026-08-16 | Testing architecture: four layers, execution profiles, financial vectors, coverage/mutation, architecture tests, CI, test-as-you-build |

**DS** = completed by the DeepSeek agent in this development cycle (2026-08-14). Deliverables A, C, D, E
were written earlier (2026-08-12) and are the Phase 1 exit gate.

**C, D and E are the Phase 1 exit gate.** They constrain every schema and API decision in Phases 2
through 7, so they are worth reading before writing code against this ecosystem.

## Reading order

- New to the project: A, then C, then the master plan PDF in `docs/memory/`.
- About to change PIP's schema: A §4, E §2, C §5.
- About to add an endpoint or write a client: D.
- About to start PMD or TAX: C, then E, then D — in that order.
- About to start TAX specifically: add **K** after those three. K is normative for Phase 6; the roadmap's
  Phase 6 is only the sequencing. Note that K supersedes parts of C §7/§7a (TAX owns its tax entities;
  profiles are self-service with per-profile grants).
- About to start PMD specifically: add **L** after those three. L is normative for Phase 5; the roadmap's
  Phase 5 (5.0–5.13) is only the sequencing. Note that L supersedes C §7a's admin-assigned PMD entities
  (ownership entities are the property profiles, self-service, with per-entity grants) and splits the
  portfolio aggregate: PMD calculates a single entity's position, DS combines across systems (C §3.2).
- Writing or running tests: read **M** (the testing architecture) and [`docs/TESTING.md`](../TESTING.md)
  (the runbook). M is normative for Phase 3.5 and the test structure every later phase (5.0, 6.0, …) adopts.

## Ground rule

These documents describe verified reality and explicitly-labelled proposals, nothing in between.
Deliverable A in particular contains no aspirational claims: where an older document describes a
capability that does not exist in code, A says so. Keep it that way — a discovery document that
flatters the codebase is worse than none.
