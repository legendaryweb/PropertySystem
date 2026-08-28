<?php

namespace PropertySystem\Ocr;

interface CommandRunner
{
    /**
     * @param  list<string>  $command
     */
    public function run(array $command, ?string $cwd = null): CommandResult;
}
