<?php

namespace App\Contracts;

interface OcrProviderInterface
{
    public function extractText(string $filePath): string;

    public function isAvailable(): bool;

    public function name(): string;
}
