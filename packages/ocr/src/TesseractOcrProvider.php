<?php

namespace PropertySystem\Ocr;

/**
 * Local Tesseract. Returns '' when the binary is missing or the file is
 * unreadable — ingest must not fail because OCR is absent (F, G).
 */
final class TesseractOcrProvider implements OcrProvider
{
    public function __construct(
        private readonly CommandRunner $commands,
        private readonly string $binary = 'tesseract',
        private readonly string $language = 'eng',
    ) {}

    public function extractText(string $filePath): string
    {
        if (! $this->isAvailable() || ! is_readable($filePath)) {
            return '';
        }

        $result = $this->commands->run([
            $this->binary,
            $filePath,
            'stdout',
            '-l',
            $this->language,
            '--psm',
            '6',
        ]);

        if (! $result->successful()) {
            return '';
        }

        return trim($result->stdout, " \n\r\t\v\0\x0c");
    }

    public function isAvailable(): bool
    {
        return $this->commands->run([$this->binary, '--version'])->successful();
    }

    public function name(): string
    {
        return 'tesseract';
    }
}
