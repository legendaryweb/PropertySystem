<?php

namespace PropertySystem\Ocr;

/**
 * argv-only process runner. Never builds a shell string.
 */
final class ProcCommandRunner implements CommandRunner
{
    public function run(array $command, ?string $cwd = null): CommandResult
    {
        if ($command === []) {
            return new CommandResult(1, '', 'empty command');
        }

        $pipes = [];
        $proc = @proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $cwd,
        );

        if (! is_resource($proc)) {
            return new CommandResult(127, '', 'failed to start '.$command[0]);
        }

        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return new CommandResult(proc_close($proc), $stdout, $stderr);
    }
}
