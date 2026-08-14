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

**DS** = completed by the DeepSeek agent in this development cycle (2026-08-14). Deliverables A, C, D, E
were written earlier (2026-08-12) and are the Phase 1 exit gate.

**C, D and E are the Phase 1 exit gate.** They constrain every schema and API decision in Phases 2
through 7, so they are worth reading before writing code against this ecosystem.

## Reading order

- New to the project: A, then C, then the master plan PDF in `docs/memory/`.
- About to change PIP's schema: A §4, E §2, C §5.
- About to add an endpoint or write a client: D.
- About to start PMD or TAX: C, then E, then D — in that order.

## Ground rule

These documents describe verified reality and explicitly-labelled proposals, nothing in between.
Deliverable A in particular contains no aspirational claims: where an older document describes a
capability that does not exist in code, A says so. Keep it that way — a discovery document that
flatters the codebase is worse than none.
