<?php

namespace Tests\Unit\Financial;

use App\Domain\Financial\FinancialInputs;
use App\Domain\Financial\InvalidFinancialInput;
use App\Domain\Financial\SaFinancialCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\Support\MoneyAssertions;
use Tests\Support\UnitTestCase;

/**
 * RF-006: Class A throws, Class B is JSON null, Class C legitimate zeros stay.
 *
 * Independent expectations — not snapshots of the class. Duty figures from
 * POPS-25 / Act 3 of 2026 GG 54446. Sentinel tests assert throw vs not, or
 * null vs 0.0000, not a computed rand.
 */
final class SaFinancialCalculatorSentinelTest extends UnitTestCase
{
    use MoneyAssertions;

    private SaFinancialCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new SaFinancialCalculator;
    }

    #[Test]
    public function version_is_bumped_for_financial_engine_change(): void
    {
        $this->assertSame('1.2.0', SaFinancialCalculator::VERSION);
    }

    #[Test]
    #[DataProvider('invalidTransferPrices')]
    public function transfer_costs_reject_invalid_price(float $price, string $entityType): void
    {
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->transferCosts($price, $entityType);
    }

    /**
     * @return array<string, array{float, string}>
     */
    public static function invalidTransferPrices(): array
    {
        return [
            'negative consideration (Joe probe)' => [-100, 'natural_person'],
            'zero price fabricates min conveyancing' => [0, 'natural_person'],
            'NAN falls into 13% band without a guard' => [NAN, 'natural_person'],
            'INF falls into 13% band without a guard' => [INF, 'natural_person'],
            '-INF is not a Transfer Duty Act value' => [-INF, 'natural_person'],
            'company VAT must not run on invalid price' => [-100, 'company'],
        ];
    }

    #[Test]
    #[DataProvider('invalidBondInputs')]
    public function monthly_bond_rejects_invalid_input(float $principal, float $rate, int $years): void
    {
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->monthlyBondPayment($principal, $rate, $years);
    }

    /**
     * @return array<string, array{float, float, int}>
     */
    public static function invalidBondInputs(): array
    {
        return [
            'negative principal' => [-1, 10.5, 20],
            'zero term' => [1_000_000, 10.5, 0],
            'negative term' => [1_000_000, 10.5, -1],
            'NAN principal' => [NAN, 10.5, 20],
            'non-finite rate' => [1_000_000, NAN, 20],
            'infinite rate' => [1_000_000, INF, 20],
        ];
    }

    #[Test]
    public function calculate_rejects_negative_purchase_price(): void
    {
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->calculate($this->inputs(['purchasePrice' => -100]));
    }

    #[Test]
    public function calculate_rejects_zero_purchase_price(): void
    {
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->calculate($this->inputs(['purchasePrice' => 0]));
    }

    #[Test]
    public function calculate_rejects_over_deposit(): void
    {
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->calculate($this->inputs([
            'purchasePrice' => 1_000_000,
            'deposit' => 1_000_001,
        ]));
    }

    #[Test]
    #[DataProvider('negativeMonthlyAmounts')]
    public function calculate_rejects_negative_monthly_amounts(string $field): void
    {
        // Negative rent/levies/rates/insurance are nonsense in a cash-flow
        // model; the domain guard must reject them (previously only
        // purchasePrice and the percentage fields were range-checked).
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->calculate($this->inputs([$field => -1]));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function negativeMonthlyAmounts(): array
    {
        return [
            'negative monthly rent' => ['monthlyRent'],
            'negative monthly levies' => ['monthlyLevies'],
            'negative monthly rates' => ['monthlyRates'],
            'negative monthly insurance' => ['monthlyInsurance'],
        ];
    }

    #[Test]
    #[DataProvider('invalidEntityTypes')]
    public function calculate_rejects_unknown_entity_type(string $entityType): void
    {
        // A typo must throw, not silently drop company VAT.
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->calculate($this->inputs(['entityType' => $entityType]));
    }

    #[Test]
    #[DataProvider('invalidEntityTypes')]
    public function transfer_costs_reject_unknown_entity_type(string $entityType): void
    {
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->transferCosts(1_200_000, $entityType);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEntityTypes(): array
    {
        return [
            'typo compan' => ['compan'],
            'wrong case Company' => ['Company'],
            'empty string' => [''],
            'unsupported trust' => ['trust'],
        ];
    }

    #[Test]
    #[DataProvider('invalidPercents')]
    public function calculate_rejects_out_of_range_percents(string $field, float $value): void
    {
        $this->expectException(InvalidFinancialInput::class);
        $this->calculator->calculate($this->inputs([$field => $value]));
    }

    /**
     * @return array<string, array{string, float}>
     */
    public static function invalidPercents(): array
    {
        return [
            'vacancy 200' => ['vacancyPercent', 200],
            'vacancy -1' => ['vacancyPercent', -1],
            'maintenance 200' => ['maintenancePercent', 200],
            'maintenance -1' => ['maintenancePercent', -1],
            'management 200' => ['managementPercent', 200],
            'management -1' => ['managementPercent', -1],
        ];
    }

    #[Test]
    public function cash_purchase_bond_is_zero(): void
    {
        $this->assertSame(0.0, $this->calculator->monthlyBondPayment(0, 10.5, 20));
    }

    #[Test]
    public function zero_rate_bond_is_principal_over_months(): void
    {
        $this->assertMoneyEquals(
            '4166.67',
            $this->calculator->monthlyBondPayment(1_000_000, 0, 20),
            'zero-rate bond payment',
            'principal=1000000 rate=0% term=20yr',
            'principal / months',
        );
    }

    #[Test]
    public function amortisation_vector_is_unchanged(): void
    {
        $this->assertMoneyWithin(
            1,
            '9983.80',
            $this->calculator->monthlyBondPayment(1_000_000, 10.5, 20),
            'monthly bond payment',
            'principal=1000000 rate=10.5% term=20yr',
            'standard amortisation formula',
        );
    }

    #[Test]
    #[DataProvider('gg54446DutyTotals')]
    public function transfer_costs_match_gg_54446(string $expected, float $price, string $entityType): void
    {
        $this->assertMoneyEquals(
            $expected,
            $this->calculator->transferCosts($price, $entityType),
            "transfer costs for {$entityType}",
            "price={$price} entity={$entityType}",
            'SA transfer duty brackets 2026',
        );
    }

    /**
     * Hand arithmetic from POPS-25 / GG 54446 — not from the class.
     *
     * @return array<string, array{string, float, string}>
     */
    public static function gg54446DutyTotals(): array
    {
        return [
            'R1,000,000 natural person' => ['11500.00', 1_000_000, 'natural_person'],
            'R1,200,000 natural person (duty 0)' => ['13500.00', 1_200_000, 'natural_person'],
            'R1,400,000 natural person' => ['21200.00', 1_400_000, 'natural_person'],
            'R1,200,000 company (0 duty + 12000 conv + 1500 + 1800 VAT)' => ['15300.00', 1_200_000, 'company'],
        ];
    }

    #[Test]
    public function cash_purchase_calculate_keeps_zero_bond(): void
    {
        $result = $this->calculator->calculate($this->inputs([
            'purchasePrice' => 1_200_000,
            'deposit' => 1_200_000,
        ]));

        $this->assertSame(0.0, $result->monthlyBond);
    }

    #[Test]
    public function all_negative_cash_flows_yield_null_irr_not_zero(): void
    {
        $result = $this->calculator->calculate($this->inputs([
            'purchasePrice' => 1_200_000,
            'monthlyRent' => 1,
            'deposit' => 0,
            'monthlyLevies' => 5_000,
            'monthlyRates' => 2_000,
            'monthlyInsurance' => 1_000,
            'vacancyPercent' => 0,
            'maintenancePercent' => 0,
            'managementPercent' => 0,
        ]));

        $this->assertNull($result->irr);
        $this->assertNull($result->toArray()['irr']);
        $this->assertSame('null', json_encode($result->toArray()['irr']));
    }

    #[Test]
    public function genuine_zero_irr_stays_zero_not_null(): void
    {
        // Hand-built stream: a single negative outlay exactly offset by equal
        // positive inflows, so a 0% monthly rate is a genuine root. RF-006
        // class C — a legitimate 0% IRR is returned as a float, never confused
        // with the null sentinel for an unconverged/flat stream.
        $flows = [-240_000.0];
        for ($i = 0; $i < 240; $i++) {
            $flows[] = 1_000.0; // 240 × R1,000 = R240,000 → NPV(0%) = 0
        }

        $irr = $this->invokeIrr($flows);

        $this->assertNotNull($irr);
        $this->assertEqualsWithDelta(0.0, $irr, 0.5);
    }

    #[Test]
    public function irr_returns_null_when_derivative_is_near_zero(): void
    {
        $this->assertNull($this->invokeIrr([-100.0, 1e-20]));
    }

    #[Test]
    public function irr_returns_null_when_new_rate_is_out_of_range(): void
    {
        $this->assertNull($this->invokeIrr([-1.0, 1_000_000.0]));
    }

    /**
     * @param  array<string, float|int|string>  $overrides
     */
    private function inputs(array $overrides): FinancialInputs
    {
        $defaults = [
            'purchasePrice' => 1_200_000,
            'monthlyRent' => 9_000,
            'deposit' => 120_000,
            'bondRateAnnual' => 10.5,
            'bondTermYears' => 20,
            'monthlyLevies' => 2_200,
            'monthlyRates' => 850,
            'monthlyInsurance' => 350,
            'vacancyPercent' => 5,
            'maintenancePercent' => 5,
            'managementPercent' => 8,
            'entityType' => 'natural_person',
            'discountRate' => 10.0,
        ];

        $values = array_merge($defaults, $overrides);

        return new FinancialInputs(
            purchasePrice: (float) $values['purchasePrice'],
            monthlyRent: (float) $values['monthlyRent'],
            deposit: (float) $values['deposit'],
            bondRateAnnual: (float) $values['bondRateAnnual'],
            bondTermYears: (int) $values['bondTermYears'],
            monthlyLevies: (float) $values['monthlyLevies'],
            monthlyRates: (float) $values['monthlyRates'],
            monthlyInsurance: (float) $values['monthlyInsurance'],
            vacancyPercent: (float) $values['vacancyPercent'],
            maintenancePercent: (float) $values['maintenancePercent'],
            managementPercent: (float) $values['managementPercent'],
            entityType: (string) $values['entityType'],
            discountRate: (float) $values['discountRate'],
        );
    }

    /**
     * @param  array<int, float>  $cashFlows
     */
    private function invokeIrr(array $cashFlows): ?float
    {
        $method = new ReflectionMethod(SaFinancialCalculator::class, 'irr');
        $method->setAccessible(true);

        return $method->invoke($this->calculator, $cashFlows);
    }
}
