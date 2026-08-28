<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

/**
 * M §10 rules 8–9: the deterministic calculation layer must not call AI, and
 * every money column must be `decimal`, never `float`/`double`.
 */
final class FinancialBoundaryTest extends ArchitectureTestCase
{
    #[Test]
    public function ai_is_never_reachable_from_a_calculation_path(): void
    {
        // "Maths decides; AI explains" (G §1). app/Domain is the calculation
        // layer; if it imports an AI/LLM class the maths no longer stands alone.
        $files = $this->filesWithSuffix($this->pipBackendRoot().'/app/Domain', 'php');

        $this->assertNoViolations(
            $this->matchingFiles(
                '/(Infrastructure\\\\Ai|Services\\\\Ai|Infrastructure\\\\Hermes|OpenAI|OpenAi|Anthropic|ChatGPT|\\bLLM\\b)/',
                $files,
            ),
            'app/Domain must not reference any AI/LLM class',
        );
    }

    #[Test]
    public function money_columns_are_decimal_not_float(): void
    {
        // Float money accumulates error; money is `decimal` (E §5.3). A float or
        // double column anywhere in a migration is a violation.
        $files = $this->filesWithSuffix($this->pipBackendRoot().'/database/migrations', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/->(float|double)\(/', $files),
            'migrations must use ->decimal(), never ->float()/->double()',
        );
    }

    #[Test]
    public function pip_backend_never_hardcodes_a_financial_value(): void
    {
        // RF-007: financial rates, thresholds and fees are data, not code
        // (M §10; the same policy TAX enforces for SARS values under K §19.1).
        // PIP's deterministic financial engine is app/Domain/Financial, so that
        // is where a hard-coded money amount is a defect.
        $files = $this->filesWithSuffix($this->pipBackendRoot().'/app/Domain/Financial', 'php');

        // Known violation, tracked as RF-003: the transfer-duty table is still
        // hard-coded in SaFinancialCalculator (thresholds, base amounts and
        // fees). Remove this exclusion when RF-003 moves the table to
        // versioned, source-backed data.
        $files = array_values(array_filter(
            $files,
            fn (string $f): bool => ! str_ends_with($f, '/Domain/Financial/SaFinancialCalculator.php'),
        ));

        $this->assertNoViolations(
            $this->filesWithMoneyLiterals($files),
            'app/Domain/Financial must not hardcode rand-denominated money amounts (RF-007)',
        );
    }

    #[Test]
    public function the_financial_literal_scan_catches_hardcoded_money(): void
    {
        // RF-007 probe: the scanner must flag a realistic hard-coded money
        // amount, including a decimal *string* that a comment/string-stripping
        // scanner would miss (the RF-002 lesson applied to PIP).
        $probe = $this->pipBackendRoot().'/tests/Fixtures/Architecture/hardcoded-financial-value.probe.php';
        $literals = $this->moneyLiteralsIn($this->contents($probe));

        $this->assertContains('1210000', $literals, 'rand-denominated integer literal must be flagged');
        $this->assertContains("'8500.00'", $literals, 'decimal-string money literal must be flagged');
    }
}
