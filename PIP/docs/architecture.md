# Property Intelligence Platform — Architecture

## Vision

PIP is a **knowledge-first** property intelligence system. The knowledge base is the primary asset; properties are one data source among many. The platform compounds intelligence over decades to support better investment decisions.

## Principles

1. **Knowledge First** — every ingestion enriches the graph
2. **Mathematics Decides** — financial, risk, and investment engines are pure PHP
3. **AI Explains** — AI never calculates scores or invents facts
4. **AI is Optional** — `NullProvider` enables full offline operation
5. **Local-First AI** — Ollama default; OpenAI fallback only
6. **Evidence Required** — no unsupported facts
7. **Append-Only History** — timelines and snapshots are never overwritten
8. **Reproducible Calculations** — inputs + engine version + outputs stored
9. **Everything Cached** — AI, OCR, calculations, search

## Layer Architecture

```
HTTP (Controllers, Requests, Resources)
    ↓
Actions (single use cases)
    ↓
Services (orchestration)
    ↓
Domain (pure business logic) + Infrastructure (external systems)
    ↓
Models (Eloquent — data + relationships only)
```

## AI Decision Pipeline

```
Data → RuleEngine → KnowledgeBase → Need AI?
  → No: return deterministic result
  → Yes: check cache → Ollama → confidence OK? → store
                              → else OpenAI → store
```

OpenAI is **only** referenced in `Infrastructure/Ai/OpenAiProvider.php`.

## Entity Graph

```
Property → Complex → Suburb → Municipality
Complex → Developer, ManagingAgent, BodyCorporate
Property → EstateAgent
Evidence → supports KnowledgeFact
Observation → references Entity (never overwrites facts)
TimelineEvent → belongs to Entity (append-only)
```

## Deal Engine Workflow

Daily: **Discover → Analyse → Calculate → Research → Score → Rank → Notify**

Only exceptional properties (configurable thresholds) trigger notifications.

## Local Processing Stack

| Function | Tool |
|----------|------|
| OCR | Tesseract (default) |
| Search | OpenSearch |
| Queue/Cache | Redis |
| AI (local) | Ollama |
| AI (fallback) | OpenAI |
| Database | PostgreSQL + PostGIS |

## API

All routes prefixed `/api/v1`. Sanctum session auth for SPA.

See `backend/routes/api.php` for the complete route tree.
