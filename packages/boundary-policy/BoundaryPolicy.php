<?php

/**
 * Canonical cross-system boundary policies (M §10; C §6.3; K §19.1; L §17.3).
 *
 * Single source of truth for the architecture-suite boundary rules shared by
 * PIP and TAX, so the two apps cannot drift (RF-015). Both backends'
 * ArchitectureTestCase load this file and call these helpers.
 *
 * This file is framework-free on purpose: the architecture suite runs on bare
 * PHPUnit without a Laravel boot, a database or `bcmath` (M §2.1).
 */
final class BoundaryPolicy
{
    /**
     * PMD-owned tables that TAX must never write (C §3.2).
     */
    public const PMD_OWNED_TABLES = '/\b(ownership_entit|bond_rate_change|bond_amortisation)\b/i';

    /**
     * Tax-decision tokens that PMD must never contain (L §15.2).
     */
    public const PMD_TAX_DECISIONS = '/\b(deduct|section.?7c|sars|donation)\b/i';

    /**
     * Financial columns DS must never persist (C §3.2).
     */
    public const DS_FINANCIAL_COLUMNS = '/->(decimal|float|double)\(\s*[\'\"](amount|price|balance|interest|rental|cash_flow|value)/';

    /**
     * Token-scan PHP for hard-coded numeric literals, including decimal
     * *strings* such as `'150000.00'` that a comment/string-stripping scanner
     * would miss (RF-002). Comments are ignored; string contents are not.
     *
     * Flags: integer literals with >= 4 digits, all float literals, and
     * constant-encoded strings that are decimal or >= 4-digit integers.
     *
     * @return list<string>
     */
    public static function numericLiteralsIn(string $source): array
    {
        return self::literalsIn($source, true);
    }

    /**
     * Money-shaped subset of {@see numericLiteralsIn()}: integer literals with
     * >= 4 digits (rand-denominated amounts) and decimal *string* money
     * literals such as `'150000.00'`. Deliberately excludes bare float
     * literals, because PIP's financial engine legitimately uses decimal
     * *algorithm* constants (e.g. an IRR tolerance) that are not data.
     *
     * @return list<string>
     */
    public static function moneyLiteralsIn(string $source): array
    {
        return self::literalsIn($source, false);
    }

    /**
     * @return list<string>
     */
    private static function literalsIn(string $source, bool $includeFloatLiterals): array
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

            if ($includeFloatLiterals && $id === T_DNUMBER) {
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
}
