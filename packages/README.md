# Packages

Shared packages for PropertySystem applications.

## @property-system/ui

Shared React UI component library for PIP, TAX, PMD, and DS.

See [ui/README.md](ui/README.md) for usage documentation.

## property-system/ocr

Shared local Tesseract OCR (no Laravel, no Hermes) for TAX slip intake and
future PMD statement/invoice ingest. See [ocr/README.md](ocr/README.md).

### Key Features

- React 19 + Tailwind 4 components
- Dark-first design system
- Layout shell with navigation
- Form inputs (Button, Input)
- Typography components
- Consistent design tokens

### Consuming Applications

PIP already consumes this kit via Vite path aliases. Other apps (TAX, PMD, DS) can follow the same pattern:

1. Add Vite resolve alias pointing to `../../packages/ui/src`
2. Import CSS tokens with relative path from the app's main CSS
3. Import components via `@property-system/ui`
