# property-system/ocr

Local, offline OCR for PropertySystem. **Tesseract** reads photos and scanned
pages. Catalogues and humans still decide what the numbers mean.

PIP already has its own `OcrProviderInterface` in `PIP/backend`. This package is
the shared contract for **TAX** (slip intake) and **PMD** (statements, invoices,
municipal bills — when that backend exists). Do not call Hermes or a cloud
vision API from this package.

## What it does

| Input | Path |
|---|---|
| JPEG / PNG / WebP / TIFF | `tesseract <file> stdout -l eng --psm 6` |
| Digital PDF | `pdftotext -layout` (no Tesseract) |
| Scanned PDF | first page via `pdftoppm`, then Tesseract |
| Missing binary / `NullOcrProvider` | empty string — callers fall back to filename |

OCR text is **derived**. Store the original bytes (F). Re-run OCR when needed.

## Install (Debian / the PHP image)

Tesseract is already in `PIP/docker/php/Dockerfile` (`tesseract-ocr`, English
trained data). Add Poppler so scanned PDFs rasterize:

```
apt-get install -y tesseract-ocr poppler-utils
```

## TAX

`tax-api` only bind-mounts `TAX/backend`, so TAX autoloads a copy at
`TAX/backend/lib/ocr`. After editing this package, copy `src/` there:

```
cp -a packages/ocr/src/. TAX/backend/lib/ocr/src/
```

Env:

```
OCR_PROVIDER=tesseract   # or `null` (PHPUnit)
TESSERACT_BINARY=tesseract
TESSERACT_LANGUAGE=eng
```

PHPUnit sets `OCR_PROVIDER=null` so functional tests never spawn Tesseract.

## PMD

When PMD grows a backend, require this path package and bind `OcrProvider`
the same way TAX does (`NullOcrProvider` when `OCR_PROVIDER=null`). Do not
copy PIP's Laravel `Process` facade — inject `CommandRunner` so unit tests
supply a fake and never call the binary (M §12).

## Tests

Unit tests live under `TAX/backend/tests/Unit/Ocr` and use
`RecordingCommandRunner`. They assert exact till text. They do not invoke
`/usr/bin/tesseract`.
