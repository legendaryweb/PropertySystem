<?php

namespace Tests\Unit\Ocr;

use PropertySystem\Ocr\CommandResult;
use PropertySystem\Ocr\TesseractOcrProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\Ocr\RecordingCommandRunner;
use Tests\Support\UnitTestCase;

final class TesseractOcrProviderTest extends UnitTestCase
{
    #[Test]
    public function extract_text_returns_the_exact_till_stdout(): void
    {
        $path = $this->readableTemp('slip.jpg');
        $till = "Clicks\n12/08/2026\nPanado 45.99\nStill water 18.00\nTOTAL 63.99";
        $runner = new RecordingCommandRunner(function (array $command) use ($till): CommandResult {
            if (($command[1] ?? '') === '--version') {
                return new CommandResult(0, 'tesseract 5.5.0', '');
            }

            return new CommandResult(0, $till."\n", '');
        });
        $ocr = new TesseractOcrProvider($runner, 'tesseract', 'eng');

        $this->assertSame($till, $ocr->extractText($path));
        $this->assertSame(
            ['tesseract', $path, 'stdout', '-l', 'eng', '--psm', '6'],
            $runner->commands[1],
        );
    }

    #[Test]
    public function extract_text_is_empty_when_the_binary_is_missing(): void
    {
        $path = $this->readableTemp('slip.jpg');
        $runner = new RecordingCommandRunner(
            static fn (array $command): CommandResult => new CommandResult(127, '', 'not found'),
        );
        $ocr = new TesseractOcrProvider($runner, '/not/a/binary', 'eng');

        $this->assertSame('', $ocr->extractText($path));
        $this->assertCount(1, $runner->commands);
        $this->assertSame(['/not/a/binary', '--version'], $runner->commands[0]);
    }

    private function readableTemp(string $name): string
    {
        $path = sys_get_temp_dir().'/ocr-'.bin2hex(random_bytes(4)).'-'.$name;
        file_put_contents($path, 'x');

        return $path;
    }
}
