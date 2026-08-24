<?php

namespace Tests\Support\Ocr;

use PropertySystem\Ocr\CommandResult;
use PropertySystem\Ocr\CommandRunner;

final class RecordingCommandRunner implements CommandRunner
{
    /** @var list<list<string>> */
    public array $commands = [];

    /**
     * @param  callable(list<string>): CommandResult  $handler
     */
    public function __construct(private readonly mixed $handler) {}

    public function run(array $command, ?string $cwd = null): CommandResult
    {
        $this->commands[] = $command;

        return ($this->handler)($command);
    }
}
