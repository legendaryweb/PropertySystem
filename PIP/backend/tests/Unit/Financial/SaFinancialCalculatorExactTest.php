<?php

namespace Tests\Unit\Financial;

use App\Domain\Financial\SaFinancialCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

/**
 * Exact-value regression tests for PIP's South African financial calculator.
 *
 * Every expected value below was computed once by executing the real class and
 * pinned to integer cents — the test never recomputes the formula (M §7.1).
 * Transfer duty is integer arithmetic (exact); bond amortisation is float
 * (`**` exponentiation) so it is held within a one-cent tolerance.
 */
final class SaFinancialCalculatorExactTest extends UnitTestCase
{
    use MoneyAssertions;

    private SaFinancialCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new SaFinancialCalculator;
    }

    #[Test]
    #[DataProvider('transferDutyBoundaries')]
    public function transfer_costs_are_exact(string $expected, float $price, string $entityType): void
    {
        $actual = $this->calculator->transferCosts($price, $entityType);

        $this->assertMoneyEquals(
            $expected,
            $actual,
            "transfer costs for {$entityType}",
            "price={$price} entity={$entityType}",
            'SA transfer duty brackets 2026',
        );
    }

    /**
     * @return array<string, array{string, float, string}>
     */
    public static function transferDutyBoundaries(): array
    {
        return [
            '3% mid (R1,000,000)' => ['41500.00', 1_000_000, 'natural_person'],
            '3% top (R1,100,000)' => ['45500.00', 1_100_000, 'natural_person'],
            '6% mid (R1,200,000)' => ['52500.00', 1_200_000, 'natural_person'],
            '6% top (R1,512,500)' => ['74375.00', 1_512_500, 'natural_person'],
            '8% top (R2,117,500)' => ['128825.00', 2_117_500, 'natural_person'],
            '11% (R2,500,000)' => ['174725.00', 2_500_000, 'natural_person'],
            'company pays VAT on conveyancing' => ['54300.00', 1_200_000, 'company'],
        ];
    }

    #[Test]
    public function bond_payment_matches_known_vector(): void
    {
        $payment = $this->calculator->monthlyBondPayment(1_000_000, 10.5, 20);

        $this->assertMoneyWithin(
            1,
            '9983.80',
            $payment,
            'monthly bond payment',
            'principal=1000000 rate=10.5% term=20yr',
            'standard amortisation formula',
        );
    }

    #[Test]
    public function zero_rate_bond_is_principal_over_months(): void
    {
        $payment = $this->calculator->monthlyBondPayment(1_000_000, 0, 20);

        $this->assertMoneyEquals(
            '4166.67',
            $payment,
            'zero-rate bond payment',
            'principal=1000000 rate=0% term=20yr',
            'principal / months',
        );
    }

    #[Test]
    public function zero_principal_has_no_bond(): void
    {
        $this->assertSame(0.0, $this->calculator->monthlyBondPayment(0, 10.5, 20));
    }

    #[Test]
    public function zero_term_has_no_bond(): void
    {
        $this->assertSame(0.0, $this->calculator->monthlyBondPayment(1_000_000, 10.5, 0));
    }
}
