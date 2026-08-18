# SARS Research Pack — Company / Trust / SBC Tax Rates (2024/25–2026/27)

**POPS-25 deliverable #7 · For K §4.4 seeder (POPS-17)**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## Standard company (CIT) rate

| Tax year (year of assessment ending) | Rate |
|---|---|
| 2024/25 (ending 1 Apr 2024 – 31 Mar 2025) | **27%** |
| 2025/26 (ending 1 Apr 2025 – 31 Mar 2026) | **27%** |
| 2026/27 (ending 1 Apr 2026 – 31 Mar 2027) | **27%** |

Source: SARS — Companies, Trusts and Small Business Corporations (SBC): https://www.sars.gov.za/tax-rates/income-tax/companies-trusts-and-small-business-corporations-sbc/ (updated 26/02/2026; retrieved 2026-08-18). "25 February 2026 – No changes". Reduced from 28% to 27% with effect for years of assessment ending on/after 31 March 2023. Confirmed by SARS Budget 2026 FAQ ("The standard Corporate Income Tax (CIT) rate remains 27% for years of assessment ending 1 April 2026 to 31 March 2027").

## Trusts (other than special trusts)

| Tax year | Rate |
|---|---|
| 2024/25 | **45%** |
| 2025/26 | **45%** |
| 2026/27 | **45%** |

Source: SARS — Companies, Trusts and SBC page (Trusts table: 1 Mar 2024–28 Feb 2025 45%; 1 Mar 2025–28 Feb 2026 45%; 1 Mar 2026–28 Feb 2027 45%). Also SARS Budget 2026 FAQ: "Trusts (other than special trusts): flat 45%". Special trusts are taxed at individual rates (Schedule I para 1 — natural person table).

## Small Business Corporations (SBC, s 12E ITA)

| Taxable income (R) | 2024/25 (year ending 1 Apr 2024–31 Mar 2025) | 2025/26 (year ending 1 Apr 2025–31 Mar 2026) | 2026/27 (year ending 1 Apr 2026–31 Mar 2027) |
|---|---|---|---|
| 0 – 95 750 (2026/27: 0 – 99 000) | 0% | 0% | 0% |
| 95 751 – 365 000 (2026/27: 99 001 – 365 000) | 7% of amount above 95 750 | 7% of amount above 95 750 | 7% of amount above 99 000 |
| 365 001 – 550 000 | R18 848 + 21% of amount above 365 000 | R18 848 + 21% of amount above 365 000 | R18 620 + 21% of amount above 365 000 |
| 550 001 and above | R57 698 + 27% of amount above 550 000 | R57 698 + 27% of amount above 550 000 | R57 470 + 27% of amount above 550 000 |

**2026/27 source (primary):** SARS — Companies, Trusts and SBC page ("25 February 2026 – See changes: Years of assessment ending any date between 1 April 2026 and 31 March 2027: 1 – 99 000: 0% … R18 620 + 21% … R57 470 + 27%"). Corroborated by SARS Budget 2026 FAQ (identical figures).

**2025/26 source:** same page ("12 March 2025 – No changes: 1 – 95 750: 0% … R18 848 + 21% … R57 698 + 27%").

**2024/25 source:** same table applies — SARS page shows the R95 750 table applying for years ending 1 April 2023–31 March 2024 ("No changes from previous year") and again for 1 April 2025–31 March 2026; the 2024/25 year (1 April 2024–31 March 2025) falls between two "no change" announcements, so it is the same R95 750 table. (Archive page + QuickBooks corroborate R95 750 for 2024/25.)

**SBC qualification (Budget 2026 FAQ):** all shareholders/members are natural persons; gross income ≤ R20 million; not a personal-services company; not a holding company.

## Micro business / turnover tax (Sixth Schedule) — for completeness

| Taxable turnover (R) | 2024/25 & 2025/26 | 2026/27 |
|---|---|---|
| 0 – 335 000 | 0% | 0% (0 – 600 000) |
| 335 001 – 500 000 | 1% above 335 000 | 1% above 600 000 (600 001 – 950 000) |
| 500 001 – 750 000 | R1 650 + 2% above 500 000 | R3 500 + 2% above 950 000 (950 001 – 1 400 000) |
| 750 001 and above | R6 650 + 3% above 750 000 | R12 500 + 3% above 1 400 000 |
| Turnover cap | R1 million | R2.3 million (from 1 April 2026) |

Source: SARS Budget 2026 FAQ (2026/27: first update since 2009); SARS Archive (prior years). Relevant to PIP if a property-owning entity is a registered micro business.

## K §4.4 seeder mapping

| Row | Suggested seeder key |
|---|---|
| Company rate 2024/25–2026/27 | `CIT_RATE` = 0.27 (all three years) |
| Trust rate 2024/25–2026/27 | `TRUST_RATE` = 0.45 |
| SBC 2026/27 | `SBC_2026_B1_BOUND` = 99_000, `SBC_2026_B2_BOUND` = 365_000, `SBC_2026_B3_BOUND` = 550_000, `SBC_2026_RATES` = [0, 0.07, 0.21, 0.27], `SBC_2026_BASES` = [0, 0, 18_620, 57_470] |
| SBC 2025/26 | `SBC_2025_B1_BOUND` = 95_750, `SBC_2025_BASES` = [0, 0, 18_848, 57_698] |
| SBC 2024/25 | `SBC_2024_*` (same as 2025/26) |
| Turnover tax 2026/27 | `TURNOVER_2026_*` per table above |
| Special trust rate | `SPECIAL_TRUST_RATE` = "individual table (Schedule I para 1)" |

## Sources

1. SARS — Companies, Trusts and Small Business Corporations (SBC): https://www.sars.gov.za/tax-rates/income-tax/companies-trusts-and-small-business-corporations-sbc/ (retrieved 2026-08-18)
2. SARS — Budget 2026 FAQ (Corporate Tax, SBC & Turnover Tax): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
3. SARS — Archive – Tax Rates (companies, trusts, SBC history): https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18)
4. Rates and Monetary Amounts Act 3 of 2026, GG 54446 (Schedule I, paras 2–6): https://www.sars.gov.za/legal-lprim-aa-2026-01-rates-and-monetary-amounts-and-amendment-of-revenue-laws-act-3-of-2026-gg-54446-1-april-2026/ (retrieved 2026-08-18)
