# PIP-MCP

Stdio MCP server so Hermes can read PIP and file evidence-backed listings. Each
tool is a thin HTTP call to `http://127.0.0.1/api/v1`. **No database access. No
TCP listen.**

Specified by [`docs/architecture/D-integration-contracts.md`](../../docs/architecture/D-integration-contracts.md) §11.1 and
roadmap Phase 4.1.

## Tools

| Tool | PIP endpoint | Ability |
|------|----------------|---------|
| `search_properties` | `GET /search?q=` | `pip:read` |
| `get_property` | `GET /properties/{id}` | `pip:read` |
| `get_deals` | `GET /deals` | `pip:read` |
| `ingest_listing` | `POST /ingest` | `pip:ingest` |
| `ingest_document` | `POST /ingest` | `pip:ingest` |

Ingest from the `hermes` service user is written as `Evidence` with
`source_type = hermes` plus an **unverified** `KnowledgeFact`. Hermes never
updates `properties.listing_price` and never creates a verified fact.

## Run

```bash
export PIP_API_BASE=http://127.0.0.1/api/v1
export PIP_TOKEN=...          # php artisan service:token hermes
python3 PIP/mcp/server.py     # stdio JSON-RPC, no bind
```

## Tests

```bash
python3 -m unittest discover -s PIP/mcp/tests -v
```

## Hermes

Catalog entry: [`hermes/optional-mcps/pip/manifest.yaml`](../../hermes/optional-mcps/pip/manifest.yaml).
Config snippet: [`hermes/config.pip-mcp.yaml`](../../hermes/config.pip-mcp.yaml).
Transport is **stdio only** — the server is not exposed on any public port.
