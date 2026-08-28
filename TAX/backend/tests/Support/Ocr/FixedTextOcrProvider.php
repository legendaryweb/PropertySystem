<?php

namespace Tests\Support\Ocr;

use PropertySystem\Ocr\OcrProvider;

final class FixedTextOcrProvider implements OcrProvider
{
    public function __construct(private readonly string $text) {}

    public function extractText(string $filePath): string
    {
        return $this->text;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'fixed';
    }
}
