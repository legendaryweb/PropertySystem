# PropertySystem memory

Persistent context for humans and Cursor agents taking over this monorepo.

| File | Purpose |
|------|---------|
| [PROJECT_HANDOFF.md](./PROJECT_HANDOFF.md) | Ecosystem vision, current state, branch review, next actions |
| [BRANCH_REVIEW.md](./BRANCH_REVIEW.md) | Per-branch code inventory (merged vs still open) |
| [UNIT_TEST_CROSS_REFERENCE.md](./UNIT_TEST_CROSS_REFERENCE.md) | 2026-08-26 audit: unit tests vs production Domain engines (M §7) |
| [Property-Intelligence-Ecosystem-Master-Project-Plan.pdf](./Property-Intelligence-Ecosystem-Master-Project-Plan.pdf) | Authoritative master plan (source PDF) |
| `LOCAL_MEMORY.md` | **Gitignored.** Live endpoints, session notes, secrets — not uploaded |
| [LOCAL_MEMORY.example.md](./LOCAL_MEMORY.example.md) | Template for creating `LOCAL_MEMORY.md` |

Cursor always-apply rule: `.cursor/rules/property-ecosystem.mdc` (points here).

**Source of truth branch:** `origin/main` (local `main` may lag — pull before work).

Agents: read `LOCAL_MEMORY.md` when present for deploy host / live connect details; update it as ops knowledge changes. Do not commit it.
