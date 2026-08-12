<?php

namespace App\Infrastructure\Ocr;

use App\Contracts\OcrProviderInterface;

class NullOcrProvider implements OcrProviderInterface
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
