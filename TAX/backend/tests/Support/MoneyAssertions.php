<?php

namespace Tests\Support;

/**
 * Integer-cent money assertions with input-revealing failure messages.
 *
 * Pure PHP — deliberately no `bcmath` — so the FAST profile runs on a bare
 * host PHP with no extensions. Every amount is normalised to integer cents
 * before comparison, and a failure prints the expected/actual values plus the
 * inputs and rule version that produced them (M §7.1).
 */
trait MoneyAssertions
{
    protected function toCents(float|int|string $amount): int
    {
        if (is_string($amount)) {
            // Decimal strings are scaled as integers — never through float — so
            // a stored `"150000.00"` cannot drift (M §7.1, K §4.3).
            $negative = str_starts_with($amount, '-');
            $value = ltrim($amount, '-');

            $parts = explode('.', $value, 2);
            $whole = $parts[0] !== '' ? $parts[0] : '0';
            $fraction = str_pad(substr($parts[1] ?? '', 0, 2), 2, '0');

            $cents = (int) $whole * 100 + (int) $fraction;

            return $negative ? -$cents : $cents;
        }

        return (int) round((float) $amount * 100);
    }

    /**
     * Assert an exact equality in integer cents.
     */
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

    /**
     * Assert equality within a cent tolerance — for float-computed values
     * (e.g. amortisation) where the exact cents can vary by a basis point.
     */
    protected function assertMoneyWithin(
        int $epsilonCents,
        string $expected,
        float|int|string $actual,
        string $description = '',
        string $input = '',
        string $rule = '',
    ): void {
        $expectedCents = $this->toCents($expected);
        $actualCents = $this->toCents($actual);

        $this->assertLessThanOrEqual(
            $epsilonCents,
            abs($expectedCents - $actualCents),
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
