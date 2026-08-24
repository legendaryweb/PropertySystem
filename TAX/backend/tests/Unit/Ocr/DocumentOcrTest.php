<?php

namespace Tests\Unit\Ocr;

use PropertySystem\Ocr\CommandResult;
use PropertySystem\Ocr\DocumentOcr;
use PropertySystem\Ocr\NullOcrProvider;
use PropertySystem\Ocr\TesseractOcrProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Ocr\FixedTextOcrProvider;
use Tests\Support\Ocr\RecordingCommandRunner;
use Tests\Support\UnitTestCase;

final class DocumentOcrTest extends UnitTestCase
{
    #[Test]
    public function a_digital_pdf_uses_pdftotext_and_skips_the_image_engine(): void
    {
        $path = $this->readableTemp('statement.pdf');
        $text = "Clicks\n12/08/2026\nPanado 45.99\nTOTAL 45.99";
        $runner = new RecordingCommandRunner(function (array $command) use ($text): CommandResult {
            if (($command[0] ?? '') === 'pdftotext') {
                return new CommandResult(0, $text, '');
            }

            return new CommandResult(1, '', 'unexpected '.$command[0]);
        });
        $ocr = new DocumentOcr(new FixedTextOcrProvider('SHOULD NOT RUN'), $runner);

        $this->assertSame($text, $ocr->textFromFile($path));
        $this->assertSame(['pdftotext', '-layout', $path, '-'], $runner->commands[0]);
        $this->assertCount(1, $runner->commands);
    }

    #[Test]
    public function a_scanned_pdf_rasterizes_the_first_page_then_reads_it(): void
    {
        $path = $this->readableTemp('scan.pdf');
        $till = "Chamberlains\nPlascon paint 399.00\nTOTAL 399.00";
        $runner = new RecordingCommandRunner(function (array $command) use ($till): CommandResult {
            if (($command[0] ?? '') === 'pdftotext') {
                return new CommandResult(0, " \n", '');
            }
            if (($command[0] ?? '') === 'pdftoppm') {
                $prefix = $command[8] ?? '';
                file_put_contents($prefix.'.png', 'x');

                return new CommandResult(0, '', '');
            }
            if (($command[2] ?? '') === 'stdout') {
                return new CommandResult(0, $till, '');
            }
            if (($command[1] ?? '') === '--version') {
                return new CommandResult(0, 'tesseract 5.5.0', '');
            }

            return new CommandResult(1, '', 'unexpected');
        });
        $engine = new TesseractOcrProvider($runner, 'tesseract', 'eng');
        $ocr = new DocumentOcr($engine, $runner);

        $this->assertSame($till, $ocr->textFromFile($path));
        $this->assertSame('pdftoppm', $runner->commands[1][0]);
        $this->assertSame('tesseract', $runner->commands[3][0]);
    }

    #[Test]
    public function a_jpeg_uses_the_image_engine(): void
    {
        $path = $this->readableTemp('till.jpg');
        $till = "Clicks\nPanado 45.99\nTOTAL 45.99";
        $ocr = new DocumentOcr(
            new FixedTextOcrProvider($till),
            new RecordingCommandRunner(
                static fn (): CommandResult => new CommandResult(1, '', 'no processes'),
            ),
        );

        $this->assertSame($till, $ocr->textFromFile($path));
    }

    #[Test]
    public function null_provider_skips_images(): void
    {
        $path = $this->readableTemp('till.jpg');
        $ocr = new DocumentOcr(
            new NullOcrProvider(),
            new RecordingCommandRunner(
                static fn (): CommandResult => new CommandResult(1, '', 'no processes'),
            ),
            enableImageOcr: false,
            enablePdfRaster: false,
        );

        $this->assertSame('', $ocr->textFromFile($path));
    }

    private function readableTemp(string $name): string
    {
        $path = sys_get_temp_dir().'/ocr-'.bin2hex(random_bytes(4)).'-'.$name;
        file_put_contents($path, 'x');

        return $path;
    }
}
