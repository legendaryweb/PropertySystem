<?php

namespace Tests\Fixtures\Vectors;

/**
 * Deterministic TAX test vectors, seeded from deliverable K worked examples.
 *
 * Sources (K, the TAX engine architecture):
 *   - SECTION_7C_LOAN     -> K §6.5  (R180k loan, 4% actual vs 7.75% official)
 *   - DONATIONS_BANDS     -> K §8    (R105k / R127.5k / R142.5k / R150k thresholds)
 *   - INTEREST_EXEMPTION  -> K §9.4  (R23,800 per natural person)
 *   - SEED_LOANS          -> K §20   (worked loans for 7C exposure warnings)
 *
 * All monetary amounts are integer ZAR cents and rates are basis points, so the
 * fixtures never carry float drift (M §7.2). Consumed by the TAX engine tests
 * in roadmap Phase 6.0.
 */
final class TaxVectors
{
    /** K §6.5: a natural person lends their trust R180,000 at 4% while the official rate is 7.75%. */
    public const SECTION_7C_LOAN = [
        'principal_cents' => 18_000_000,
        'actual_rate_bps' => 400,
        'official_rate_bps' => 775,
        'tax_year' => '2026/27',
        'rule_version' => 'v2026-07',
        'interest_actual_cents' => 720_000,
        'interest_official_cents' => 1_395_000,
        'deemed_donation_cents' => 675_000,
    ];

    /** K §8: donations-tax exemption bands, configurable per profile with these defaults. */
    public const DONATIONS_BANDS = [
        'defaults' => [10_500_000, 12_750_000, 14_250_000, 15_000_000],
        'labels' => ['R105,000', 'R127,500', 'R142,500', 'R150,000'],
    ];

    /** K §9.4: annual interest exemption per natural person. */
    public const INTEREST_EXEMPTION = [
        'natural_person_cents' => 2_380_000,
        'tax_year' => '2026/27',
    ];

    /** K §20: seed loans exercising the exposure-warning boundary conditions. */
    public const SEED_LOANS = [
        [
            'id' => 'loan-001',
            'principal_cents' => 150_000_000,
            'actual_rate_bps' => 0,
            'exposure' => 'HIGH',
            'note' => 'Interest-free loan to a trust — full 7C exposure.',
        ],
        [
            'id' => 'loan-002',
            'principal_cents' => 150_000_000,
            'actual_rate_bps' => 500,
            'exposure' => 'PARTIAL',
            'note' => 'Below official rate — partial deemed donation.',
        ],
        [
            'id' => 'loan-003',
            'principal_cents' => 150_000_000,
            'actual_rate_bps' => 775,
            'exposure' => 'NONE',
            'note' => 'At official rate — no deemed donation.',
        ],
    ];

    /**
     * Section 7C boundary matrix (K §6.5): the deemed-donation decision flips
     * at the official rate. Data provider for the TAX engine tests.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function section7cBoundaries(): array
    {
        return [
            'zero actual rate' => [0, 775, 1_395_000],
            'below official rate' => [400, 775, 675_000],
            'at official rate' => [775, 775, 0],
            'above official rate' => [900, 775, 0],
        ];
    }

    /**
     * Donations-tax exemption boundary matrix (K §8): the annual exemption
     * grants are keyed to cumulative donations in the tax year.
     *
     * @return array<string, array{int, int}>
     */
    public static function donationsBoundaries(): array
    {
        $exempt = 15_000_000; // R150,000

        return [
            'just under exemption' => [$exempt - 1, $exempt - 1],
            'exactly at exemption' => [$exempt, $exempt],
            'one cent over exemption' => [$exempt + 1, $exempt + 1],
            'double the exemption' => [$exempt * 2, $exempt * 2],
        ];
    }

    /**
     * Year-end estimate vectors for 2026/27, using the production catalogue
     * (PIT first band 18%, primary rebate R17,820, MSFTC R376/month,
     * disability AMTC 33.30%). Expected cents are pinned; tests never
     * recompute the formula (M §7.2).
     */
    public const YEAR_END_BASIC = [
        'tax_year' => '2026/27',
        'as_of' => '2027-02-28',
        'date_of_birth' => '1986-06-15',
        'employment_cents' => 10_000_000,
        'tax_before_credits_cents' => 1_800_000,
        'rebate_cents' => 1_782_000,
        'tax_payable_cents' => 18_000,
    ];

    public const YEAR_END_MSFTC = [
        'tax_year' => '2026/27',
        'as_of' => '2027-02-28',
        'date_of_birth' => '1986-06-15',
        'employment_cents' => 10_000_000,
        'member_months' => 12,
        'dependants' => 0,
        'msftc_cents' => 451_200,
        'tax_payable_cents' => 0,
    ];

    public const YEAR_END_DISABILITY_AMTC = [
        'tax_year' => '2026/27',
        'as_of' => '2027-02-28',
        'date_of_birth' => '1986-06-15',
        'employment_cents' => 20_000_000,
        'qualifying_medical_cents' => 1_000_000,
        'tax_before_credits_cents' => 3_600_000,
        'rebate_cents' => 1_782_000,
        'amtc_cents' => 333_000,
        'tax_payable_cents' => 1_485_000,
    ];

    public const YEAR_END_STANDARD_AMTC = [
        'tax_year' => '2026/27',
        'as_of' => '2027-02-28',
        'date_of_birth' => '1986-06-15',
        'employment_cents' => 20_000_000,
        'qualifying_medical_cents' => 2_000_000,
        'amtc_cents' => 125_000,
        'tax_payable_cents' => 1_693_000,
    ];

    public const YEAR_END_COMPANY = [
        'as_of' => '2027-02-28',
        'income_cents' => 10_000_000,
        'tax_payable_cents' => 2_700_000,
    ];
}
