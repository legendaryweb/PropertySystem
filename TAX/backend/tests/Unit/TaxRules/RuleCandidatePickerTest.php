<?php

namespace Tests\Unit\TaxRules;

use App\Domain\TaxRules\RuleCandidatePicker;
use App\Domain\TaxRules\RuleStatus;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\UnitTestCase;

final class RuleCandidatePickerTest extends UnitTestCase
{
    #[Test]
    public function prefers_the_active_row_when_a_superseded_correction_overlaps(): void
    {
        $chosen = RuleCandidatePicker::pick(
            [
                ['status' => RuleStatus::Superseded->value, 'row' => 'old'],
                ['status' => RuleStatus::Active->value, 'row' => 'live'],
            ],
            $this->mustNotRun(...),
            $this->mustNotRun(...),
        );

        $this->assertSame('live', $chosen);
    }

    #[Test]
    public function falls_back_to_a_unique_superseded_row(): void
    {
        $chosen = RuleCandidatePicker::pick(
            [
                ['status' => RuleStatus::Superseded->value, 'row' => 'historical'],
            ],
            $this->mustNotRun(...),
            $this->mustNotRun(...),
        );

        $this->assertSame('historical', $chosen);
    }

    #[Test]
    public function throws_when_two_active_rows_match(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ambiguous:2');

        RuleCandidatePicker::pick(
            [
                ['status' => RuleStatus::Active->value, 'row' => 'a'],
                ['status' => RuleStatus::Active->value, 'row' => 'b'],
            ],
            static function (int $count): never {
                throw new RuntimeException("ambiguous:{$count}");
            },
            $this->mustNotRun(...),
        );
    }

    #[Test]
    public function throws_when_two_superseded_rows_match_and_none_are_active(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ambiguous:2');

        RuleCandidatePicker::pick(
            [
                ['status' => RuleStatus::Superseded->value, 'row' => 'a'],
                ['status' => RuleStatus::Superseded->value, 'row' => 'b'],
            ],
            static function (int $count): never {
                throw new RuntimeException("ambiguous:{$count}");
            },
            $this->mustNotRun(...),
        );
    }

    #[Test]
    public function throws_when_no_candidates_exist(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('missing');

        RuleCandidatePicker::pick(
            [],
            $this->mustNotRun(...),
            static function (): never {
                throw new RuntimeException('missing');
            },
        );
    }

    private function mustNotRun(int $count = 0): never
    {
        throw new RuntimeException("picker callback must not run (count={$count})");
    }
}
