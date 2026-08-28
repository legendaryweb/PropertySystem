<?php

namespace Tests\Support;

trait MoneyAssertions
{
    protected function toCents(float|int|string $amount): int
    {
        if (is_string($amount)) {
            $amount = (float) $amount;
        }

        return (int) round($amount * 100);
    }

    protected function assertMoneyEquals(
        string $expected,
        float|int|string $actual,
        string $description = '',
        string $input = '',
        string $rule = '',
    ): void {
        $expectedCents = $this->toCents($expected);
        $actualCents = $this->toCents($actual);

        $this->assertSame(
            $expectedCents,
            $actualCents,
            $this->moneyFailure($expectedCents, $actualCents, $description, $input, $rule),
        );
    }

    protected function assertCents(
        int $expectedCents,
        int $actualCents,
        string $description,
        string $input,
        string $rule,
    ): void {
        $this->assertSame(
            $expectedCents,
            $actualCents,
            $this->moneyFailure($expectedCents, $actualCents, $description, $input, $rule),
        );
    }

    private function moneyFailure(
        int $expectedCents,
        int $actualCents,
        string $description,
        string $input,
        string $rule,
    ): string {
        return sprintf(
            "Failed asserting %s.\nEXPECTED: R%s\nACTUAL:   R%s\nINPUT:    %s\nRULE:     %s",
            $description !== '' ? $description : 'money amount',
            number_format($expectedCents / 100, 2, '.', ','),
            number_format($actualCents / 100, 2, '.', ','),
            $input !== '' ? $input : '(not provided)',
            $rule !== '' ? $rule : '(not provided)',
        );
    }
}
