<?php

namespace PropertySystem\Ocr;

/**
 * Turns a stored original into text. Digital PDFs use pdftotext; images and
 * scanned PDFs use the bound OcrProvider (Tesseract). Callers still own
 * catalogue matching and human confirm.
 */
final class DocumentOcr
{
    public function __construct(
        private readonly OcrProvider $ocr,
        private readonly CommandRunner $commands,
        private readonly bool $enableImageOcr = true,
        private readonly bool $enablePdfRaster = true,
        private readonly string $pdftotext = 'pdftotext',
        private readonly string $pdftoppm = 'pdftoppm',
    ) {}

    public function textFromFile(string $path): string
    {
        if (! is_readable($path)) {
            return '';
        }

        if ($this->isPdf($path)) {
            $digital = $this->pdfToText($path);
            if ($digital !== '') {
                return $digital;
            }
            if (! $this->enablePdfRaster) {
                return '';
            }
            $png = $this->rasterizeFirstPage($path);
            if ($png === null) {
                return '';
            }
            try {
                return $this->ocr->extractText($png);
            } finally {
                @unlink($png);
            }
        }

        if (! $this->enableImageOcr) {
            return '';
        }

        return $this->ocr->extractText($path);
    }

    private function pdfToText(string $path): string
    {
        $result = $this->commands->run([$this->pdftotext, '-layout', $path, '-']);
        if (! $result->successful()) {
            return '';
        }

        return trim($result->stdout, " \n\r\t\v\0\x0c");
    }

    private function rasterizeFirstPage(string $path): ?string
    {
        $prefix = sys_get_temp_dir().'/ps-ocr-'.bin2hex(random_bytes(8));
        $result = $this->commands->run([
            $this->pdftoppm,
            '-png',
            '-f',
            '1',
            '-l',
            '1',
            '-singlefile',
            $path,
            $prefix,
        ]);
        $png = $prefix.'.png';
        if (! $result->successful() || ! is_file($png)) {
            return null;
        }

        return $png;
    }

    private function isPdf(string $path): bool
    {
        if (str_ends_with(strtolower($path), '.pdf')) {
            return true;
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $magic = fread($handle, 5);
        fclose($handle);

        return is_string($magic) && str_starts_with($magic, '%PDF');
    }
}
