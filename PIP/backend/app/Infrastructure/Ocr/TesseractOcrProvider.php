<?php

namespace App\Infrastructure\Ocr;

use App\Contracts\OcrProviderInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class TesseractOcrProvider implements OcrProviderInterface
{
    public function extractText(string $filePath): string
    {
        if (! $this->isAvailable()) {
            return '';
        }

        if (! is_readable($filePath)) {
            return '';
        }

        try {
            $binary = config('services.tesseract.binary', 'tesseract');
            $result = Process::run([
                $binary,
                $filePath,
                'stdout',
                '-l',
                config('services.tesseract.language', 'eng'),
            ]);

            if ($result->successful()) {
                return trim($result->output());
            }

            Log::warning('Tesseract OCR failed', ['error' => $result->errorOutput()]);
        } catch (\Throwable $e) {
            Log::warning('Tesseract OCR exception', ['error' => $e->getMessage()]);
        }

        return '';
    }

    public function isAvailable(): bool
    {
        $binary = config('services.tesseract.binary', 'tesseract');

        try {
            $result = Process::run([$binary, '--version']);

            return $result->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function name(): string
    {
        return 'tesseract';
    }
}
