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
}
