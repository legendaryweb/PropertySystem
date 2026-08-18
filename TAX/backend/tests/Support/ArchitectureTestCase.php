<?php

namespace Tests\Support;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * Base class for the architecture suite (M §10).
 *
 * Bare PHPUnit with plain filesystem scanning — no framework, no database.
 * Every rule is a negative assertion over source files: it collects the files
 * that violate a regex and fails with a readable list, so a boundary breach
 * names the offending file and token instead of a bare "something is wrong".
 */
abstract class ArchitectureTestCase extends TestCase
{
    /** @var list<string> */
    private const EXCLUDE = ['vendor', 'node_modules', 'build', 'storage', '.git', 'dist', 'coverage'];

    protected function projectRoot(): string
    {
        return dirname(__DIR__, 4);
    }

    protected function taxBackendRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * @return list<string>
     */
    protected function filesWithSuffix(string $dir, string $suffix): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $files = [];
        $finder = Finder::create()
            ->files()
            ->in($dir)
            ->name('*.'.$suffix)
            ->exclude(self::EXCLUDE);

        foreach ($finder as $file) {
            $files[] = $file->getRealPath();
        }

        sort($files);

        return $files;
    }

    protected function contents(string $path): string
    {
        return (string) file_get_contents($path);
    }

    protected function relative(string $path): string
    {
        return str_replace($this->projectRoot().'/', '', $path);
    }

    /**
     * Fail with a readable list unless $files is empty.
     *
     * @param  list<string>  $files  offending files (relative paths)
     */
    protected function assertNoViolations(array $files, string $rule): void
    {
        $this->assertSame(
            [],
            $files,
            $rule."\nThe following files violate this boundary:\n- ".implode("\n- ", $files),
        );
    }

    /**
     * Return the relative paths of files matching $regex (1 match per file).
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    protected function matchingFiles(string $regex, array $files): array
    {
        $matches = [];

        foreach ($files as $file) {
            if (preg_match($regex, $this->contents($file)) === 1) {
                $matches[] = $this->relative($file);
            }
        }

        return $matches;
    }

    /**
     * Return the relative paths of files whose *code* (comments and string
     * literals stripped) matches $regex. Used by rules that must target real
     * literals without false-positiving on docblock examples such as `150000`
     * or `9.25` (K §19.1, M §10 rule 4).
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    protected function matchingCodeFiles(string $regex, array $files): array
    {
        $matches = [];

        foreach ($files as $file) {
            if (preg_match($regex, $this->codeWithoutCommentsAndStrings($this->contents($file))) === 1) {
                $matches[] = $this->relative($file);
            }
        }

        return $matches;
    }

    private function codeWithoutCommentsAndStrings(string $contents): string
    {
        $code = $contents;

        // Comments first: a docblock may contain apostrophes or quotes that
        // would otherwise be misread as string delimiters and mangle the
        // content before the block comment is removed.
        $code = (string) preg_replace('!/\*.*?\*/!s', '', $code);
        // The lookbehind keeps `https://` inside a (now removed) line or
        // remaining string from being read as a comment.
        $code = (string) preg_replace('~(?<![:\\w])//[^\n]*~', '', $code);
        // PHP 8 `#[...]` attribute lines carry no numeric literals this scan
        // needs.
        $code = (string) preg_replace('!#[^\n]*!', '', $code);

        // String literals now — safe, because comments are already gone.
        $code = (string) preg_replace('!"(?:\\\\.|[^"\\\\])*"!s', '', $code);
        $code = (string) preg_replace("!'[^']*'!s", '', $code);

        return $code;
    }
}
