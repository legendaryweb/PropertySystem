#!/usr/bin/env php
<?php

/**
 * Per-namespace line-coverage gate (M §8).
 *
 * Reads a PHPUnit clover report and enforces a minimum line-coverage % for each
 * namespace prefix. Exits non-zero when any gated namespace falls below its
 * floor and prints a readable summary, so CI fails with the offending namespace
 * rather than a bare "coverage too low".
 *
 * Usage:
 *   php scripts/coverage-gate.php PIP/backend/build/coverage/clover.xml
 *
 * Namespaces not listed are ungated (app/Infrastructure, app/Providers, …).
 * The "repository floor" (M §8, 65%) is a lower bound that applies to any
 * future repository namespace; PIP's repositories live under app/Services and
 * are therefore already held to the 75% Services gate.
 */

declare(strict_types=1);

// Namespace prefix (as it appears under app/) => minimum line coverage %.
// First matching prefix wins; order matters (most specific first).
$gates = [
    'app/Domain' => 90.0,
    'app/Services' => 75.0,
    'app/Http/Controllers' => 60.0,
];

if ($argc < 2) {
    fwrite(STDERR, "usage: coverage-gate.php <clover.xml>\n");
    exit(2);
}

$cloverPath = $argv[1];

if (! is_file($cloverPath)) {
    fwrite(STDERR, "clover report not found: {$cloverPath}\n");
    exit(2);
}

$xml = @simplexml_load_file($cloverPath);
if ($xml === false) {
    fwrite(STDERR, "could not parse clover report: {$cloverPath}\n");
    exit(2);
}

$totals = [];
foreach (array_keys($gates) as $prefix) {
    $totals[$prefix] = ['statements' => 0, 'covered' => 0];
}

$ungated = ['statements' => 0, 'covered' => 0];

// php-code-coverage 11 nests namespaced files under <package>; older
// reports put <file> directly under <project>. //file covers both.
$files = $xml->xpath('//file') ?: [];

if ($files === []) {
    fwrite(STDERR, "clover report contains no <file> elements: {$cloverPath}\n");
    exit(2);
}

foreach ($files as $file) {
    $relative = appRelative((string) $file['name']);
    if ($relative === null) {
        continue;
    }

    $metrics = $file->metrics[0];
    $statements = (int) $metrics['statements'];
    $covered = (int) $metrics['coveredstatements'];

    $bucket = bucketFor($relative, array_keys($gates));

    if ($bucket === null) {
        $ungated['statements'] += $statements;
        $ungated['covered'] += $covered;

        continue;
    }

    $totals[$bucket]['statements'] += $statements;
    $totals[$bucket]['covered'] += $covered;
}

echo "Coverage gate (M §8)\n";
printf("%-26s %10s %10s %7s %7s %s\n", 'namespace', 'statements', 'covered', '%', 'gate', 'status');

$failed = false;

foreach ($gates as $prefix => $gate) {
    ['statements' => $statements, 'covered' => $covered] = $totals[$prefix];

    // A namespace with no executable statements has nothing to enforce, so it
    // passes rather than reading 0% as a failure. New backends (TAX, PMD, DS)
    // start with empty app/Domain and app/Services layers until their engines
    // land in later sub-phases.
    if ($statements === 0) {
        printf("%-26s %10d %10d %7s %7s %s\n", $prefix, 0, 0, 'N/A', $gate.'%', 'PASS');

        continue;
    }

    $percent = $covered / $statements * 100;
    $pass = $percent >= $gate;
    $failed = $failed || ! $pass;

    printf(
        "%-26s %10d %10d %6.1f%% %6.0f%% %s\n",
        $prefix,
        $statements,
        $covered,
        $percent,
        $gate,
        $pass ? 'PASS' : 'FAIL',
    );
}

$ungatedPercent = $ungated['statements'] > 0 ? $ungated['covered'] / $ungated['statements'] * 100 : 0.0;
printf(
    "%-26s %10d %10d %6.1f%% %7s %s\n",
    '(ungated: Infrastructure/Providers/etc.)',
    $ungated['statements'],
    $ungated['covered'],
    $ungatedPercent,
    '-',
    'INFO',
);

if ($failed) {
    fwrite(STDERR, "\nCoverage gate FAILED: one or more namespaces are below their floor.\n");
    exit(1);
}

echo "\nCoverage gate passed.\n";
exit(0);

function appRelative(string $path): ?string
{
    $pos = strrpos($path, '/app/');

    if ($pos === false) {
        $pos = strrpos($path, '\\app\\'); // defensive: Windows paths

        if ($pos === false) {
            return null;
        }

        return substr($path, $pos + 1);
    }

    return substr($path, $pos + 1);
}

/**
 * @param list<string> $prefixes
 */
function bucketFor(string $relative, array $prefixes): ?string
{
    foreach ($prefixes as $prefix) {
        if (str_starts_with($relative, $prefix.'/')) {
            return $prefix;
        }
    }

    return null;
}
