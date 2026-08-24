<?php

namespace PropertySystem\Ocr;

/**
 * Always available, never reads pixels. The system must work with this
 * provider (G): filename + human review still identify a slip.
 */
final class NullOcrProvider implements OcrProvider
{
    public function extractText(string $filePath): string
    {
        return '';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'null';
    }
}
