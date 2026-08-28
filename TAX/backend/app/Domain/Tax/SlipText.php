<?php

namespace App\Domain\Tax;

/**
 * Turns an uploaded original into the text the extractor can read.
 * Printable bytes (including test fixtures) are used as-is. Image and PDF
 * pixels are read in SlipIntakeService and merged here. Never calls Hermes.
 */
final class SlipText
{
    public static function fromUpload(string $filename, string $bytes): string
    {
        $stem = pathinfo($filename, PATHINFO_FILENAME);
        $body = self::printableBody($bytes);
        if ($stem === '') {
            return $body;
        }
        if ($body === '') {
            return $stem;
        }

        return $stem."\n".$body;
    }

    public static function merge(string $fromUpload, string $ocr): string
    {
        $ocr = trim($ocr);
        if ($ocr === '') {
            return $fromUpload;
        }
        if (trim($fromUpload) === '') {
            return $ocr;
        }

        return $fromUpload."\n".$ocr;
    }

    private static function printableBody(string $bytes): string
    {
        if ($bytes === '' || self::looksBinary($bytes)) {
            return '';
        }

        $clean = preg_replace('/[^\P{C}\n\t]/u', '', $bytes);
        if (! is_string($clean)) {
            return '';
        }

        return trim($clean);
    }

    private static function looksBinary(string $bytes): bool
    {
        return str_starts_with($bytes, "\xFF\xD8")
            || str_starts_with($bytes, "\x89PNG")
            || str_starts_with($bytes, '%PDF')
            || str_starts_with($bytes, 'RIFF');
    }
}
