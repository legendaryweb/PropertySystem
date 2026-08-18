<?php

namespace Database\Seeders;

use App\Models\SarsTaxRule;
use Illuminate\Database\Seeder;

/**
 * Seeds the versioned SARS rule catalogue (K §4.4) with the values in effect
 * for tax years 2024/25, 2025/26 and 2026/27, each row carrying its SARS source.
 *
 * Money is stored as integer-safe decimal strings; rates as percent decimal
 * strings (converted to basis points at read time). Bracket tables, age bands
 * and per-member tables are JSON. All rows are `ACTIVE` — this seeder is the
 * human-verified bootstrap; automation may only write `PENDING_REVIEW`.
 */
class SarsTaxRuleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->rows() as $row) {
            if (is_array($row['value'])) {
                $row['value'] = json_encode($row['value']);
            }

            $row['retrieved_at'] ??= now();
            $row['status'] = \App\Domain\TaxRules\RuleStatus::Active->value;

            SarsTaxRule::query()->updateOrCreate(
                [
                    'rule_id' => $row['rule_id'],
                    'effective_from' => $row['effective_from'],
                    'effective_to' => $row['effective_to'],
                ],
                $row,
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rows(): array
    {
        $sarsOfficialRate = 'https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/';
        $sarsIndividualRates = 'https://www.sars.gov.za/tax-rates/income-tax/rates-of-tax-for-individuals/';
        $sarsCompanyTrusts = 'https://www.sars.gov.za/tax-rates/income-tax/companies-trusts-and-small-businesses/';
        $sarsMedicalCredits = 'https://www.sars.gov.za/types-of-tax/personal-income-tax/medical-credits/';
        $sarsDonations = 'https://www.sars.gov.za/types-of-tax/other-types-of-tax/donations-tax/';

        // Personal income tax brackets (2024/25 and 2025/26 unchanged — Budget 2025
        // announced no inflation adjustment).
        $brackets2425 = [
            ['from' => 0, 'to' => 237100, 'rate' => 18, 'base_amount' => 0],
            ['from' => 237101, 'to' => 370500, 'rate' => 26, 'base_amount' => 42678],
            ['from' => 370501, 'to' => 512800, 'rate' => 31, 'base_amount' => 77362],
            ['from' => 512801, 'to' => 673000, 'rate' => 36, 'base_amount' => 121475],
            ['from' => 673001, 'to' => 857900, 'rate' => 39, 'base_amount' => 179147],
            ['from' => 857901, 'to' => 1817000, 'rate' => 41, 'base_amount' => 251258],
            ['from' => 1817001, 'to' => null, 'rate' => 45, 'base_amount' => 644489],
        ];

        $brackets2627 = [
            ['from' => 0, 'to' => 245100, 'rate' => 18, 'base_amount' => 0],
            ['from' => 245101, 'to' => 383100, 'rate' => 26, 'base_amount' => 44118],
            ['from' => 383101, 'to' => 530200, 'rate' => 31, 'base_amount' => 79998],
            ['from' => 530201, 'to' => 695800, 'rate' => 36, 'base_amount' => 125599],
            ['from' => 695801, 'to' => 887000, 'rate' => 39, 'base_amount' => 185215],
            ['from' => 887001, 'to' => 1878600, 'rate' => 41, 'base_amount' => 259783],
            ['from' => 1878601, 'to' => null, 'rate' => 45, 'base_amount' => 666339],
        ];

        // Year-scoped helpers.
        $year = fn (string $label, string $from, string $to, string $sourceDate) => [
            'tax_year' => $label,
            'effective_from' => $from,
            'effective_to' => $to,
            'source_date' => $sourceDate,
        ];

        $rows = [];

        // ── Official rate of interest (section 7C / 1(1)) — date-scoped. ──
        // Repo rate + 100 bps. Periods mirror the repo rate changes below.
        $officialRatePeriods = [
            ['2024-03-01', '2024-09-30', '9.25'],
            ['2024-10-01', '2024-11-30', '9.00'],
            ['2024-12-01', '2025-01-31', '8.75'],
            ['2025-02-01', '2025-05-31', '8.50'],
            ['2025-06-01', '2025-08-31', '8.25'],
            ['2025-09-01', '2025-11-30', '8.00'],
            ['2025-12-01', '2026-05-31', '7.75'],
            ['2026-06-01', null, '8.00'],
        ];
        foreach ($officialRatePeriods as [$from, $to, $rate]) {
            $rows[] = [
                'rule_id' => 'SECTION_7C_OFFICIAL_RATE',
                'tax_type' => 'official_rate',
                'rule_name' => 'Official rate of interest',
                'effective_from' => $from,
                'effective_to' => $to,
                'tax_year' => null,
                'value' => $rate,
                'unit' => 'percent',
                'calculation_method' => 'per_period_rate',
                'source_url' => $sarsOfficialRate,
                'source_document' => 'Interest Rates Table 3',
                'source_date' => $from,
                'notes' => 'Official rate of interest = repo rate + 100 basis points, per SARS Table 3.',
            ];
        }

        // ── Donations tax: annual exemption (year-scoped). ──
        foreach ([
            ['2024/25', '2024-03-01', '2025-02-28', '100000.00', '2024-02-21'],
            ['2025/26', '2025-03-01', '2026-02-28', '100000.00', '2025-03-12'],
            ['2026/27', '2026-03-01', '2027-02-28', '150000.00', '2026-02-25'],
        ] as [$label, $from, $to, $value, $sourceDate]) {
            $rows[] = array_merge(
                $year($label, $from, $to, $sourceDate),
                [
                    'rule_id' => 'DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION',
                    'tax_type' => 'donations',
                    'rule_name' => 'Annual donations tax exemption',
                    'value' => $value,
                    'unit' => 'ZAR',
                    'calculation_method' => 'flat_amount',
                    'source_url' => $sarsDonations,
                    'source_document' => 'Donations tax rates and exemption',
                    'notes' => 'Annual exemption per donor. Increased from R100,000 to R150,000 effective 1 March 2026 (Budget 2026).',
                ],
            );
        }

        // ── Donations tax: rate on cumulative donations (date-scoped). ──
        $rows[] = [
            'rule_id' => 'DONATIONS_TAX_RATE',
            'tax_type' => 'donations',
            'rule_name' => 'Donations tax rate',
            'effective_from' => '2024-03-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => [
                ['from' => 0, 'to' => 30000000, 'rate' => 20],
                ['from' => 30000000, 'to' => null, 'rate' => 25],
            ],
            'unit' => 'bracket_table',
            'calculation_method' => 'progressive_brackets',
            'source_url' => $sarsDonations,
            'source_document' => 'Donations tax rates and exemption',
            'source_date' => '2024-02-21',
            'notes' => '20% on cumulative donations up to R30m (since 1 Mar 2018); 25% on the excess.',
        ];

        // ── Personal income tax brackets (year-scoped). ──
        $rows[] = array_merge(
            $year('2024/25', '2024-03-01', '2025-02-28', '2024-02-21'),
            [
                'rule_id' => 'PERSONAL_INCOME_TAX_BRACKETS',
                'tax_type' => 'personal',
                'rule_name' => 'Personal income tax brackets',
                'value' => $brackets2425,
                'unit' => 'bracket_table',
                'calculation_method' => 'progressive_brackets',
                'source_url' => $sarsIndividualRates,
                'source_document' => 'Rates of Tax for Individuals',
                'notes' => 'from/to in whole rands, rate in percent, base_amount in whole rands.',
            ],
        );
        $rows[] = array_merge(
            $year('2025/26', '2025-03-01', '2026-02-28', '2025-03-12'),
            [
                'rule_id' => 'PERSONAL_INCOME_TAX_BRACKETS',
                'tax_type' => 'personal',
                'rule_name' => 'Personal income tax brackets',
                'value' => $brackets2425,
                'unit' => 'bracket_table',
                'calculation_method' => 'progressive_brackets',
                'source_url' => $sarsIndividualRates,
                'source_document' => 'Rates of Tax for Individuals',
                'notes' => 'Unchanged from 2024/25 (Budget 2025, no inflation adjustment).',
            ],
        );
        $rows[] = array_merge(
            $year('2026/27', '2026-03-01', '2027-02-28', '2026-02-25'),
            [
                'rule_id' => 'PERSONAL_INCOME_TAX_BRACKETS',
                'tax_type' => 'personal',
                'rule_name' => 'Personal income tax brackets',
                'value' => $brackets2627,
                'unit' => 'bracket_table',
                'calculation_method' => 'progressive_brackets',
                'source_url' => $sarsIndividualRates,
                'source_document' => 'Rates of Tax for Individuals',
                'notes' => 'from/to in whole rands, rate in percent, base_amount in whole rands.',
            ],
        );

        // ── Rebates (year-scoped, primary/secondary/tertiary). ──
        foreach ([
            ['PERSONAL_REBATE_PRIMARY', 'Primary rebate', ['2024/25' => '17235.00', '2025/26' => '17235.00', '2026/27' => '17820.00']],
            ['PERSONAL_REBATE_SECONDARY', 'Secondary rebate (65+)', ['2024/25' => '9444.00', '2025/26' => '9444.00', '2026/27' => '9765.00']],
            ['PERSONAL_REBATE_TERTIARY', 'Tertiary rebate (75+)', ['2024/25' => '3145.00', '2025/26' => '3145.00', '2026/27' => '3249.00']],
        ] as [$ruleId, $ruleName, $values]) {
            foreach ([
                '2024/25' => ['2024-03-01', '2025-02-28', '2024-02-21'],
                '2025/26' => ['2025-03-01', '2026-02-28', '2025-03-12'],
                '2026/27' => ['2026-03-01', '2027-02-28', '2026-02-25'],
            ] as $label => [$from, $to, $sourceDate]) {
                $rows[] = array_merge(
                    $year($label, $from, $to, $sourceDate),
                    [
                        'rule_id' => $ruleId,
                        'tax_type' => 'personal',
                        'rule_name' => $ruleName,
                        'value' => $values[$label],
                        'unit' => 'ZAR',
                        'calculation_method' => 'flat_amount',
                        'source_url' => $sarsIndividualRates,
                        'source_document' => 'Rates of Tax for Individuals',
                    ],
                );
            }
        }

        // ── Annual interest exemption (age-banded, year-scoped). ──
        foreach ([
            ['2024/25', '2024-03-01', '2025-02-28', '2024-02-21'],
            ['2025/26', '2025-03-01', '2026-02-28', '2025-03-12'],
            ['2026/27', '2026-03-01', '2027-02-28', '2026-02-25'],
        ] as [$label, $from, $to, $sourceDate]) {
            $rows[] = array_merge(
                $year($label, $from, $to, $sourceDate),
                [
                    'rule_id' => 'PERSONAL_INTEREST_EXEMPTION',
                    'tax_type' => 'personal',
                    'rule_name' => 'Annual interest exemption',
                    'value' => ['under_65' => '23800.00', '65_and_over' => '34500.00'],
                    'unit' => 'bracket_table',
                    'calculation_method' => 'flat_amount',
                    'source_url' => $sarsIndividualRates,
                    'source_document' => 'Rates of Tax for Individuals',
                    'notes' => 'Age-banded annual exemption on local and foreign interest. Under 65 vs 65 and over.',
                ],
            );
        }

        // ── Medical tax credits (per member, per month; year-scoped). ──
        foreach ([
            ['2024/25', '2024-03-01', '2025-02-28', '2024-02-21', ['main_member' => '364.00', 'first_dependant' => '364.00', 'additional_dependant' => '246.00']],
            ['2025/26', '2025-03-01', '2026-02-28', '2025-03-12', ['main_member' => '364.00', 'first_dependant' => '364.00', 'additional_dependant' => '246.00']],
            ['2026/27', '2026-03-01', '2027-02-28', '2026-02-25', ['main_member' => '376.00', 'first_dependant' => '376.00', 'additional_dependant' => '254.00']],
        ] as [$label, $from, $to, $sourceDate, $credits]) {
            $rows[] = array_merge(
                $year($label, $from, $to, $sourceDate),
                [
                    'rule_id' => 'MEDICAL_TAX_CREDIT',
                    'tax_type' => 'medical',
                    'rule_name' => 'Medical scheme fees tax credit',
                    'value' => $credits,
                    'unit' => 'bracket_table',
                    'calculation_method' => 'credit_per_month',
                    'source_url' => $sarsMedicalCredits,
                    'source_document' => 'Medical credits',
                    'notes' => 'Per month. Main member / first dependant / each additional dependant.',
                ],
            );
        }

        // ── Company and trust flat rates (date-scoped). ──
        $rows[] = [
            'rule_id' => 'COMPANY_INCOME_TAX_RATE',
            'tax_type' => 'company',
            'rule_name' => 'Corporate income tax rate',
            'effective_from' => '2024-03-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => '27.00',
            'unit' => 'percent',
            'calculation_method' => 'percentage',
            'source_url' => $sarsCompanyTrusts,
            'source_document' => 'Companies, trusts and small business corporations',
            'source_date' => '2024-02-21',
            'notes' => 'Standard corporate rate for years of assessment ending on or after 31 March 2023.',
        ];
        $rows[] = [
            'rule_id' => 'TRUST_INCOME_TAX_RATE',
            'tax_type' => 'trust',
            'rule_name' => 'Trust income tax rate',
            'effective_from' => '2024-03-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => '45.00',
            'unit' => 'percent',
            'calculation_method' => 'percentage',
            'source_url' => $sarsCompanyTrusts,
            'source_document' => 'Companies, trusts and small business corporations',
            'source_date' => '2024-02-21',
            'notes' => 'Special trusts other than those taxed as natural persons are taxed at 45%.',
        ];

        // ── Descriptive catalogue entries (substantive modelling in 6.11/6.12). ──
        $rows[] = [
            'rule_id' => 'DISABILITY_MEDICAL_RULES',
            'tax_type' => 'medical',
            'rule_name' => 'Additional medical expenses tax credit (disability)',
            'effective_from' => '2024-03-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => '33.30',
            'unit' => 'percent',
            'calculation_method' => null,
            'source_url' => $sarsMedicalCredits,
            'source_document' => 'Additional medical expenses tax credit',
            'source_date' => '2024-02-21',
            'notes' => 'AMTC for taxpayers 65+ or with a disability: 33.3% of qualifying contributions above 3× the annual MTC plus qualifying out-of-pocket expenses (no income floor).',
        ];
        $rows[] = [
            'rule_id' => 'RENTAL_PROPERTY_DEDUCTION_RULES',
            'tax_type' => 'personal',
            'rule_name' => 'Rental property deductions',
            'effective_from' => '2024-03-01',
            'effective_to' => null,
            'tax_year' => null,
            'value' => null,
            'unit' => 'ratio',
            'calculation_method' => null,
            'source_url' => null,
            'source_document' => 'Income Tax Act ss 11(a), 23, 23H; SARS Guide on Rental Income',
            'source_date' => '2024-02-21',
            'notes' => 'Placeholder catalogue entry. Deductibility of rental expenses (rates, interest, repairs, wear-and-tear) is modelled substantively in the rental engine (6.11/6.12).',
        ];

        return $rows;
    }
}
