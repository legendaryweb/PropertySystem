<?php

namespace Tests\Fixtures\Vectors;

/**
 * Independently computed L and amortisation vectors. Tests assert these
 * exact cents against the production engines — they must never recompute
 * the formula (M §7.2).
 */
final class PmdVectors
{
    /**
     * L §6.1 — profitable and cash-flow negative in the same month.
     *
     * Vacancy-adjusted rental R9,500; opex R3,100; interest R5,900;
     * capital R1,400; total bond payment R7,300.
     *
     * @var array<string, int>
     */
    public const CASH_FLOW_L61 = [
        'vacancy_adjusted_rental_cents' => 950_000,
        'operating_expenses_cents' => 310_000,
        'noi_cents' => 640_000,
        'bond_interest_cents' => 590_000,
        'profit_cents' => 50_000,
        'bond_capital_cents' => 140_000,
        'total_bond_payment_cents' => 730_000,
        'net_cash_flow_cents' => -90_000,
        'other_income_cents' => 0,
        'contractual_rental_cents' => 950_000,
        'vacancy_cents' => 0,
        'unrecoverable_arrears_cents' => 0,
        'additional_capital_cents' => 0,
    ];

    /**
     * January 2026, principal R1,200,000.00, 12.00% actual/365.
     *
     * Independent: round_half_up(1_200_000_00 * 1200 * 31 / (365 * 10000))
     * = 1,223,014 cents = R12,230.14.
     *
     * @var array<string, int>
     */
    public const JANUARY_2026_12PCT = [
        'principal_cents' => 120_000_000,
        'rate_bps' => 1_200,
        'days' => 31,
        'interest_cents' => 1_223_014,
        'scheduled_repayment_cents' => 1_321_301,
        'capital_cents' => 98_287,
        'closing_cents' => 119_901_713,
    ];

    /**
     * Same month, rate 12.00% through 14 Jan, 12.50% from 15 Jan.
     * Segment 1: round(120_000_000 * 1200 * 14 / 3_650_000) = 552,329
     * Segment 2: round(120_000_000 * 1250 * 17 / 3_650_000) = 698,630
     *
     * @var array<string, int>
     */
    public const JANUARY_2026_RATE_SPLIT = [
        'segment_1_interest_cents' => 552_329,
        'segment_2_interest_cents' => 698_630,
        'interest_cents' => 1_250_959,
    ];

    /**
     * January 2026, same principal, 12.50% actual/365 for the whole month.
     * Independent: round_half_up(120_000_000 * 1250 * 31 / 3_650_000)
     * = 1,273,973 cents. Capital = instalment − interest = 47,328.
     *
     * @var array<string, int>
     */
    public const JANUARY_2026_1250BPS = [
        'rate_bps' => 1_250,
        'interest_cents' => 1_273_973,
        'capital_cents' => 47_328,
        'closing_cents' => 119_952_672,
    ];

    /**
     * Extra R50,000 on 10 January, then the scheduled instalment on 31 January.
     * 10 days on R1,200,000 at 12%: 394,521
     * 21 days on R1,150,000 at 12%: 793,973
     *
     * @var array<string, int>
     */
    public const JANUARY_2026_ADDITIONAL = [
        'additional_cents' => 5_000_000,
        'interest_cents' => 1_188_494,
        'capital_cents' => 132_807,
        'closing_cents' => 114_867_193,
    ];

    /**
     * Re-advance R100,000 on 10 January (never netted against the repayment).
     * 10 days on R1,200,000: 394,521
     * 21 days on R1,300,000: 897,534
     *
     * @var array<string, int>
     */
    public const JANUARY_2026_ADVANCE = [
        'advance_cents' => 10_000_000,
        'interest_cents' => 1_292_055,
        'capital_cents' => 29_246,
        'closing_cents' => 129_970_754,
    ];

    /**
     * Captured acquisition — costs are facts, not a transfer-duty table (L §3.1).
     *
     * @var array<string, int>
     */
    public const ACQUISITION = [
        'purchase_price_cents' => 105_000_000,
        'deposit_cents' => 21_000_000,
        'bond_funded_cents' => 84_000_000,
        'transfer_cents' => 2_100_000,
        'legal_cents' => 1_500_000,
        'registration_cents' => 800_000,
        'total_acquisition_cost_cents' => 109_400_000,
        'actual_capital_invested_cents' => 25_400_000,
    ];

    /**
     * Capacity: R80,000 usable after a R20,000 reserve, need R140,000, accumulate R12,000/month.
     * Gap R60,000 → 5 months.
     *
     * @var array<string, int>
     */
    public const CAPACITY = [
        'available_cash_cents' => 10_000_000,
        'reserve_cents' => 2_000_000,
        'required_cents' => 14_000_000,
        'monthly_cents' => 1_200_000,
        'months' => 5,
        'usable_cents' => 8_000_000,
    ];

    /**
     * January 2026, 11 vacant days of contractual R9,500.
     * Independent: round_half_up(950_000 * 11 / 31) = 337,097.
     *
     * @var array<string, int>
     */
    public const JANUARY_VACANCY_11_DAYS = [
        'vacancy_days' => 11,
        'days_in_month' => 31,
        'contractual_cents' => 950_000,
        'vacancy_cents' => 337_097,
        'occupied_cents' => 612_903,
    ];

    /**
     * Twelve calendar months of 2026 on the January 12% bond, fixed instalment
     * R13,213.01, NOI R6,400. Cash flow is constant; profit follows interest.
     *
     * @var list<array<string, int>>
     */
    public const TWELVE_MONTH_2026 = [
        ['month' => 1, 'days' => 31, 'interest_cents' => 1_223_014, 'capital_cents' => 98_287, 'closing_cents' => 119_901_713, 'profit_cents' => -583_014],
        ['month' => 2, 'days' => 28, 'interest_cents' => 1_103_753, 'capital_cents' => 217_548, 'closing_cents' => 119_684_165, 'profit_cents' => -463_753],
        ['month' => 3, 'days' => 31, 'interest_cents' => 1_219_795, 'capital_cents' => 101_506, 'closing_cents' => 119_582_659, 'profit_cents' => -579_795],
        ['month' => 4, 'days' => 30, 'interest_cents' => 1_179_445, 'capital_cents' => 141_856, 'closing_cents' => 119_440_803, 'profit_cents' => -539_445],
        ['month' => 5, 'days' => 31, 'interest_cents' => 1_217_314, 'capital_cents' => 103_987, 'closing_cents' => 119_336_816, 'profit_cents' => -577_314],
        ['month' => 6, 'days' => 30, 'interest_cents' => 1_177_021, 'capital_cents' => 144_280, 'closing_cents' => 119_192_536, 'profit_cents' => -537_021],
        ['month' => 7, 'days' => 31, 'interest_cents' => 1_214_784, 'capital_cents' => 106_517, 'closing_cents' => 119_086_019, 'profit_cents' => -574_784],
        ['month' => 8, 'days' => 31, 'interest_cents' => 1_213_699, 'capital_cents' => 107_602, 'closing_cents' => 118_978_417, 'profit_cents' => -573_699],
        ['month' => 9, 'days' => 30, 'interest_cents' => 1_173_486, 'capital_cents' => 147_815, 'closing_cents' => 118_830_602, 'profit_cents' => -533_486],
        ['month' => 10, 'days' => 31, 'interest_cents' => 1_211_095, 'capital_cents' => 110_206, 'closing_cents' => 118_720_396, 'profit_cents' => -571_095],
        ['month' => 11, 'days' => 30, 'interest_cents' => 1_170_941, 'capital_cents' => 150_360, 'closing_cents' => 118_570_036, 'profit_cents' => -530_941],
        ['month' => 12, 'days' => 31, 'interest_cents' => 1_208_440, 'capital_cents' => 112_861, 'closing_cents' => 118_457_175, 'profit_cents' => -568_440],
    ];

    public const TWELVE_MONTH_2026_YEAR_PROFIT_CENTS = -6_632_787;

    public const TWELVE_MONTH_2026_YEAR_CASH_FLOW_CENTS = -8_175_612;

    public const MONTHLY_CASH_FLOW_CENTS = -681_301;

    /**
     * Remaining amortising months after 1 February 2026 on the January 12%
     * bond (actual/365, last-day instalment). Daily accrual vs a 240-month
     * contractual term leaves 240 months still to run; R50,000 extra on
     * 10 January shortens that to 205.
     */
    public const REMAINING_MONTHS_AFTER_JANUARY_2026 = 240;

    public const REMAINING_MONTHS_AFTER_JANUARY_2026_WITH_EXTRA = 205;

    /**
     * Occupied January, R5,000 received of R9,500 contractual, no write-off.
     * Vacancy-adjusted stays contractual (L §6: only unrecoverable arrears reduce it).
     *
     * @var array<string, int>
     */
    public const JANUARY_PARTIAL_RECEIPT = [
        'contractual_cents' => 950_000,
        'received_cents' => 500_000,
        'written_off_cents' => 0,
        'vacancy_adjusted_cents' => 950_000,
        'arrears_cents' => 450_000,
    ];

    /**
     * Same month after an explicit R4,500 write-off of the unpaid occupied rent.
     * Independent: 950_000 − 450_000 = 500_000.
     *
     * @var array<string, int>
     */
    public const JANUARY_WRITE_OFF = [
        'contractual_cents' => 950_000,
        'received_cents' => 500_000,
        'written_off_cents' => 450_000,
        'vacancy_adjusted_cents' => 500_000,
        'arrears_cents' => 450_000,
        'unrecoverable_cents' => 450_000,
    ];

    /**
     * Printable levy statement text. Independent: R1,850.00 on 7 January 2026
     * is 185,000 cents relating to 1 January 2026. The parser never posts.
     *
     * @var array<string, int|string>
     */
    public const LEVY_STATEMENT_JANUARY_2026 = [
        'text' => "Die Hoewes Park Estate\nLevy statement\nAmount due: R1,850.00\nDate: 7 January 2026\n",
        'amount_cents' => 185_000,
        'occurred_on' => '2026-01-07',
        'relates_to_on' => '2026-01-01',
    ];
}
