<?php

namespace PropertySystem\Ocr;

/**
 * Reads printable text from a stored original. Implementations must not
 * call a network, an LLM, or mutate the file. Empty string means "no text".
 */
interface OcrProvider
{
    public function extractText(string $filePath): string;

    public function isAvailable(): bool;

    public function name(): string;
}
