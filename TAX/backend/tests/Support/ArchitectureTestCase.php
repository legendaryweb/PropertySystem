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
        $backend = $this->taxBackendRoot();
        if (str_starts_with($path, $backend.'/')) {
            return 'TAX/backend/'.substr($path, strlen($backend) + 1);
        }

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
     * Token-scan PHP for SARS-looking literals, including decimal *strings*
     * such as `'150000.00'`. Comments are ignored; string contents are not
     * stripped (RF-002).
     *
     * @return list<string>
     */
    protected function sarsLiteralsIn(string $source): array
    {
        $found = [];

        foreach (token_get_all($source) as $token) {
            if (! is_array($token)) {
                continue;
            }

            [$id, $text] = $token;

            if (in_array($id, [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            if ($id === T_LNUMBER && strlen($text) >= 4) {
                $found[] = $text;
            }

            if ($id === T_DNUMBER) {
                $found[] = $text;
            }

            if ($id === T_CONSTANT_ENCAPSED_STRING) {
                $inner = substr($text, 1, -1);
                if (preg_match('/^-?\d+\.\d+$/', $inner) === 1 || preg_match('/^-?\d{4,}$/', $inner) === 1) {
                    $found[] = $text;
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    protected function filesWithSarsLiterals(array $files): array
    {
        $hits = [];

        foreach ($files as $file) {
            $literals = $this->sarsLiteralsIn($this->contents($file));
            if ($literals !== []) {
                $hits[] = $this->relative($file).' ('.implode(', ', $literals).')';
            }
        }

        return $hits;
    }
}
