# G — AI Architecture

Deliverable **G** from master plan §10 ("Maths decides; AI explains"). Defines where AI is allowed in
the ecosystem, the exact provider chain, and the hard guardrails that keep AI out of decisions. All
code paths below exist in `PIP/backend/app/Services/Ai`, `app/Infrastructure/Ai` and
`app/Infrastructure/Ocr`.

Companion to [C-domain-ownership.md](C-domain-ownership.md) §6.3 (what AI may never decide),
[B-target-ecosystem.md](B-target-ecosystem.md) §3.5 (Hermes as a client) and
[F-document-architecture.md](F-document-architecture.md) (OCR).

Last updated: 2026-08-24 (TAX Tesseract via packages/ocr)

---

## 1. Governing principle

> **Maths decides; AI explains.**

AI is a *reader and explainer* of evidence, never a *decider*. Determinations that have financial or
legal consequence — a score, a deal, a tax treatment, a verified fact — are produced by deterministic
code (`DealEngineService`, `CalculationService`, `ConfidenceEngine`) or a human. AI's output is always
routed into the evidence/fact pipeline as **unverified** material, and every fact requires at least one
evidence record before it can exist (`KnowledgeService::createFact` throws otherwise).

Two corollaries:

1. **The system must work with zero AI.** Deterministic rules + local Tesseract OCR + the `Null`
   provider mean every code path degrades gracefully to "no AI" without failing.
2. **AI output is never authoritative.** No `properties`/`deals`/`knowledge_facts.verified` field is
   ever updated directly from an LLM response.

---

## 2. Component map

```
                ┌────────────────────────────────────────────────────────────┐
 Ingest/Docs ──▶│ AiDecisionPipeline::run(task, data, facts)                 │
                │                                                            │
                │  1. RuleEngine::extract(task, data)  ── deterministic? ──▶ rules
                │  2. RuleEngine::needsAi(...) = false  ─────────────▶ "No AI required"
                │  3. loop [default, fallback]:                                │
                │       isAvailable? → cache hit? → provider.complete()       │
                │       confidence ≥ threshold  (or openai)  → cache + return │
                │  4. NullProvider ──▶ "AI unavailable"                       │
                └────────────────────────────────────────────────────────────┘
                       │                       │
              (prompt) │                       │ (response)
                PromptBuilder            AiResponseCache (by input hash)
```

OCR is **not** part of this pipeline. PIP calls `OcrProviderInterface` from
`PdfDocumentHandler::processOcr` and caches in `ocr_cache` keyed by checksum
(F §5). TAX calls the shared `PropertySystem\Ocr` contract from
`SlipIntakeService`. Both default to local Tesseract and must work with the
Null provider. OCR text is derived (F); catalogues and humans decide tax treatment.

---

## 3. The decision order

`AiDecisionPipeline::run` short-circuits in a fixed order. Each stage that fires prevents the next.

### 3.1 Rules first — deterministic extraction

`RuleEngine::extract` resolves a task to a pure function when one exists:

| Task | Rule | Confidence |
|------|------|-----------|
| `extract_listing_price` | regex `R\s+<amount>`, only if > R100 000 | `0.8` |
| `extract_levies` | regex `lev(y|ies) of R<amount>` | `0.75` |

A rule hit returns immediately with `provider = "rules"`. This is the cheapest, most predictable and
most trustworthy path, and it is used first deliberately — a regex does not hallucinate.

### 3.2 "No AI required"

`RuleEngine::needsAi` returns `false` for tasks that have no rule and no input text to reason over. The
pipeline returns `provider = "rules"`, confidence `1.0`, message `"No AI required"`.

### 3.3 Provider chain — Ollama → OpenAI → Null

Tasks that genuinely need a model (`summarize_document`, `explain_deal`, `resolve_conflict`, or any
task carrying `raw_text`/`content`) proceed to the LLM chain:

```
default = AI_PROVIDER           (default 'ollama')
fallback = AI_FALLBACK_PROVIDER (default 'openai')
threshold = AI_CONFIDENCE_THRESHOLD (default 0.75)
```

For each provider in `[default, fallback]`:

1. `isAvailable()` — Ollama pings its base URL; OpenAI checks the key is set. Skip if unavailable.
2. `AiResponseCache` lookup by `input_hash` (task + facts + output schema + provider) — return cache if hit.
3. `complete()` — if `confidence ≥ threshold`, **or** the provider is `openai`, cache and return.

If neither provider produces an acceptable response, `NullProvider::complete` returns
`{"message": "AI unavailable", "available": false}` at confidence `0`. The caller decides how to surface
that — the pipeline never fabricates.

Providers:

| Provider | Endpoint / model | Notes |
|----------|------------------|-------|
| `OllamaProvider` | `OLLAMA_URL` (default `localhost:11434`), `llama3.2` | Local-first; JSON output format; confidence default `0.7` (or `0.3` if empty) |
| `OpenAiProvider` | `api.openai.com`, `gpt-4o-mini` | Used as fallback or when explicitly configured; confidence default `0.85` |
| `NullProvider` | — | Always "available", always returns unavailable-response; the safe end of the chain |

### 3.4 Response cache

`AiResponseCache` is keyed by `input_hash = AiRequest::cacheKey(provider)`. Identical
task+facts+schema+provider requests are answered from cache and marked `fromCache = true`, avoiding
repeat spend and repeat nondeterminism for the same input.

---

## 4. Prompting

`PromptBuilder::build(task, facts, outputSchema)` produces an `AiRequest`. The output schema defaults to
`{summary: string, confidence: number}`; callers may override it. Providers are asked for **valid JSON
only**; non-JSON output is coerced to `{summary: <text>}` rather than failing.

---

## 5. Where AI output lands

AI never writes to `properties`, `deals`, or a `verified` fact. Its two legitimate sinks are:

1. **`Evidence`** (via ingest or Hermes): `source_type = Document | Hermes | …`, with a checksum and a
   confidence. Evidence is provenance, not a claim.
2. **`KnowledgeFact` as `Unverified`**: `KnowledgeService::createFact` defaults to
   `VerificationStatus::Unverified`, requires ≥1 evidence id, runs the value through
   `ConfidenceEngine::calculate`, and stores a `presentation_level`. A fact with zero evidence would be
   rejected before the confidence engine runs.

Facts are **append-only**: a new value for the same `fact_key` *supersedes* the old one
(`supersedes_id`, old row marked `Superseded`) — it never mutates history. This makes "AI corrected an
old claim" auditable rather than destructive.

---

## 6. Guardrails (testable)

1. **No evidence, no fact.** `createFact([])` throws `InvalidArgumentException`.
2. **Unverified by default.** Every fact starts `Unverified` unless a human (or the deterministic
   verifier) promotes it.
3. **Zero-evidence ⇒ unsupported.** `ConfidenceEngine` returns the `unsupported` presentation level when
   there is no evidence — AI cannot mint a "fact" out of nothing.
4. **AI can't decide money.** Deal scoring and financial/risk/investment calculations are deterministic
   services, not prompts. The LLM's `explain_deal` output explains a score it did not compute.
5. **Offline-safe.** `AI_PROVIDER=null` (or simply no Ollama/OpenAI reachable) degrades to the `Null`
   provider; rules and Tesseract still function.
6. **Provenance preserved.** Every AI-originated ingest carries `source_type` and a checksum, so a bad
   AI output is traceable to its input and reversible.
7. **AI can't decide tax** (added 2026-08-16). In TAX, AI may never activate a tax rule, confirm a tax
   treatment, compute a deemed donation, or resolve a connected-person question. It reads SARS sources,
   extracts a *candidate* value with a confidence, and explains figures computed by deterministic engines.
   Every SARS value is versioned data resolved by tax year, never model knowledge and never a literal in
   code ([K](K-tax-engine.md) §4, §19).
8. **AI can't decide property finance** (added 2026-08-16). In PMD, AI may never compute or adjust an
   amortisation figure, a balance, a yield, a cash-flow number or an equity position; never decide a
   strategy status, a warning, a repayment strategy or an acquisition date; never post or confirm a
   financial record; and never resolve or change an assumption. It may read a bond statement, levy
   statement or invoice and **propose** a record for a human to confirm, explain a figure deterministic
   code produced, and point out inputs that look missing or stale. The rule of thumb: if the output is a
   rand amount, a rate, a date or a status, deterministic code produced it
   ([L](L-pmd-financial-engine.md) §20).

---

## 7. Hermes (target)

Hermes (master plan Phase 4) is the *future* AI surface, and it inherits every guardrail above as a
**client**:

- Runs at `/home/hermes/.hermes` on Contabo; calls PIP over `127.0.0.1` with a scoped service token
  (D §4, H §4). It touches **no** database directly.
- Its tools do the work PIP's local AI does not: OCR beyond Tesseract, listing enrichment, research
  summaries.
- Its outputs enter PIP as `Evidence` (`source_type = hermes`) and **unverified** facts only — never a
  `properties` field write, a score, a deal decision, or a `verified` flag.

Until Phase 4 is built, Hermes is **zero-integration**: it has no credentials to PIP and no pipeline
feeds it. This is deliberate — the contracts in [D](D-integration-contracts.md) must land before any
external AI can touch the knowledge base.

### 7.1 SARS research for TAX (added 2026-08-16)

Hermes gains a second responsibility in Phase 6.8: periodically checking authoritative SARS sources for
changes to tax rates, thresholds, exemptions, official interest rates, section 7C guidance, donations tax,
income-tax brackets, interest exemptions, company and trust rates, medical/disability rules,
rental-property rules, Interpretation Notes, Binding General Rulings, Public Notices, Budget announcements
and official tax guides.

It inherits every guardrail above, plus three specific to tax:

1. **SARS only.** SARS is the sole authoritative source for a SARS rule. Commentary, news and
   accounting-firm summaries may *prompt a check*; they may never supply the value. A proposal whose
   `source_url` is not a SARS source is rejected at validation, not at review.
2. **Propose, never activate.** Hermes writes `PENDING_REVIEW` rows and nothing else. Its token carries
   `tax:rules:propose` (D §4.2), which cannot activate a rule, edit an existing one, or reach profile
   data. Activation is a session-authenticated human with an `admin` grant.
3. **Unverifiable means inert.** If Hermes cannot verify a change against a SARS source, it records a
   research item for manual checking and activates nothing.

This is the tax-domain form of §5: Hermes's output is *material for a decision*, never the decision. The
pipeline, from cron through approval to recalculation, is [K](K-tax-engine.md) §13–§15.
