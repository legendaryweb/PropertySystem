# F — Document Architecture

Deliverable **F** from master plan §14. Explains how documents (the raw evidence of the ecosystem) are
stored, identified, de-duplicated, OCR'd and linked back to evidence. Grounded in the **live** PIP
implementation, not in an aspirational design: every file path, column and cache key below exists in
`PIP/backend` today.

Companion to [C-domain-ownership.md](C-domain-ownership.md) §4.3 (who owns a document) and
[G-ai-architecture.md](G-ai-architecture.md) (where OCR sits relative to the AI pipeline).

Last updated: 2026-08-24

---

## 1. Principles

1. **Original preservation.** The uploaded bytes are stored once, verbatim, and never mutated.
   Everything else (OCR text, extracted facts) is *derived* from those bytes and can be regenerated.
2. **Checksum identity.** A document is identified by its SHA-256 content hash, not by its filename.
   The checksum is what makes cross-system references safe (C §4.3).
3. **Derived data is disposable.** OCR text and extracted facts are caches over the original. They can
   be dropped and recomputed from the stored file and its evidence trail.
4. **Evidence-first.** A document does not create a fact by itself. It creates an `Evidence` record;
   facts are produced from evidence through `KnowledgeService` (and *every* fact requires ≥1 evidence).

---

## 2. Storage layout (current)

Documents are stored on the `local` filesystem disk:

```
PIP/backend/config/filesystems.php
└─ 'local' => root: storage_path('app/private'), serve: true
```

A PDF is written with Laravel's `store('documents', 'local')`, which lands at
`storage/app/private/documents/<random-name>` with a server-generated filename. The caller's filename is
preserved separately in `documents.original_filename`, and the MIME type in `documents.mime_type`.

The `documents` table is the system of record for the *metadata*; the file on disk is the system of
record for the *bytes*. Columns:

| Column | Meaning |
|--------|---------|
| `original_filename` | The name the uploader supplied (never used as the identity) |
| `storage_path` | Path on the `local` disk to the stored bytes |
| `mime_type` | Detected type (`application/pdf` fallback) |
| `checksum` | SHA-256 of the stored bytes (`hash_file('sha256', …)`) |
| `document_type` | `DocumentType` enum (defaults to `Other`) |
| `ocr_text` | JSON payload; today `{"text": "…"}` after OCR completes |
| `ingested_at` | When the bytes were accepted |

`original_filename` and `mime_type` exist so the original upload can be reconstructed for audit, but the
file is **always** referenced by `storage_path`/`checksum` internally.

---

## 3. Lifecycle

```
POST /api/v1/ingest  {type:"pdf", file}
  │
  ├─ store('documents','local')        → bytes at storage/app/private/documents/<name>
  ├─ checksum = hash_file('sha256')    → content identity
  ├─ Document row created              → original_filename, storage_path, checksum, ingested_at
  ├─ IngestDocumentJob::dispatch(id)   → async OCR (see §5)
  ├─ Evidence created                  → source_type = Document, document_id, checksum, confidence 0.8
  └─ Timeline: DocumentIngested        → entity_type / entity_id, document_id
```

The `PdfDocumentHandler` performs all of the above in `handle()`; it is one of several
`IngestionHandlerInterface` implementations selected by `IngestionPipeline` on the ingest `type`
(`pdf` / `document`).

Documents are **read-only** through the API today: `DocumentController` exposes `index` and `show`
only. There is no `destroy`, download, or signed-URL endpoint yet — documents enter via `/ingest`, and
deletion/retention is a later phase (see §7).

---

## 4. Evidence linkage

Every ingested document produces exactly one `Evidence` row (`EvidenceService::create`) with:

- `source_type = Document`
- `document_id = <new document>`
- `checksum = <sha256>` (the same checksum as the document)
- `entity_type` / `entity_id` — either the caller-supplied target or the document itself
- `confidence = 0.8` (a *document* is strong provenance; its *contents* still need extraction)

The evidence row is what downstream fact extraction anchors on. A document with no surviving evidence
links is inert — it contributes nothing to the knowledge base.

---

## 5. OCR as derived data

OCR runs **asynchronously** in `IngestDocumentJob`, and is checksum-keyed so the same bytes are never
OCR'd twice:

```
processOcr(document)
  ├─ OcrCache::where('checksum', document.checksum)   → hit? return cached text
  └─ miss:
       ├─ text = ocrProvider->extractText(storage_path)
       ├─ OcrCache::create(checksum, provider, text)  → cache by content hash
       └─ document.ocr_text = {"text": text}
```

- **Cache table** `ocr_cache` is keyed by `checksum` (content), not by `document_id`. Two uploads of the
  identical file share one OCR result even though they are two `documents` rows.
- **Provider** is bound via `OcrProviderInterface`: `TesseractOcrProvider` (default,
  `OCR_PROVIDER=tesseract`) or `NullOcrProvider`. Tesseract is local, deterministic and offline; it
  returns `''` cleanly when the binary is absent rather than failing the ingest.
- The OCR text is stored on the document as `ocr_text` and in the cache; both are disposable and
  regenerable from the stored bytes.

**Important accuracy note:** checksum de-duplication is implemented at the **OCR** layer. Document
*binary* de-duplication is **not** implemented — re-uploading the same file creates a new file and a new
`documents` row, only the OCR is shared. Document-level dedupe is a listed target (see §7), not current
behaviour.

---

## 6. Document types and provenance

`documents.document_type` is an `App\Domain\Knowledge\DocumentType` enum, defaulting to `Other` when
the ingest payload does not specify one. The type is descriptive metadata; it does **not** change
storage, checksum, or evidence handling, which are identical for every type.

Provenance is carried end-to-end by the checksum:

- The document row stores it (`documents.checksum`).
- The evidence row stores it (`evidence.checksum`).
- Cross-system references use `{system, entity, id, checksum}` (C §4.3), so a downstream system can
  detect that a document changed without ever re-reading it.

---

## 7. Current vs target

| Aspect | Current | Target |
|--------|---------|--------|
| Original preserved | ✅ verbatim bytes on `local`, `original_filename` kept | Move to an object-store-backed disk; keep the same "store-once" rule |
| Content checksum | ✅ SHA-256 on document + evidence | Same |
| OCR dedupe | ✅ `ocr_cache` keyed by checksum | Same |
| Binary dedupe | ❌ re-upload duplicates file + row | Dedupe on checksum; second upload references the first stored bytes |
| Signed download | ❌ no download/signed-URL endpoint | `GET /documents/{id}/download` streaming bytes via `Storage::disk('local')->response()` (the disk's `serve => true` flag exists for this); signed URLs are a cloud-disk feature, not local |
| Delete / retention | ❌ no `destroy` route | Retention policy + deletion that also cleans the file and re-indexes search |
| Cross-system reference | ✅ reference envelope defined (C §4.3) | Enforced by contract tests once PMD/TAX exist |

---

## 8. TAX slip OCR

TAX does not use PIP's `documents` / `ocr_cache` tables. Slip originals live on
`tax_documents` (SHA-256 + `storage_path`). Reading pixels is the shared
`packages/ocr` contract (`PropertySystem\Ocr`):

- JPEG / PNG / WebP → local Tesseract (`OCR_PROVIDER=tesseract`)
- Digital PDF → `pdftotext`
- Scanned PDF → `pdftoppm` first page, then Tesseract
- `OCR_PROVIDER=null` (PHPUnit) → empty string; filename + human review still work

Derived text is stored as `tax_documents.ocr_text` and can be regenerated.
Catalogue matching and a human confirm still decide claimability. PMD should
require the same package when it ingests statements and invoices.

---

## 9. Guardrails

1. **A document is never a fact.** It is evidence. Facts require evidence and default to `Unverified`
   (`KnowledgeService::createFact` throws if given zero evidence ids).
2. **The checksum is the identity, not the filename.** Any code keying off `original_filename` is a bug.
3. **OCR text is derived and disposable.** Nothing authoritative may read `ocr_text` as the source of
   truth for a field on `properties` or any other domain entity.
