# SARS Research Pack — Interest Exemption (s 10(1)(i)) R23,800 / R34,500 + age-band history

**POPS-25 deliverable #5 · For K §4.4 seeder (POPS-17)**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## The amounts (all three tax years — unchanged)

| Tax year | Under 65 (and deceased estates) | 65 and older |
|---|---|---|
| 2024/25 | **R23 800** | **R34 500** |
| 2025/26 | **R23 800** | **R34 500** |
| 2026/27 | **R23 800** | **R34 500** |

**Status: confirmed.** The exemption has been unchanged at these levels since at least the 2015 tax year (SARS Archive table shows R23 800 / R34 500 for every year 2015–2024), and the SARS Budget 2026 FAQ confirms the same amounts for 2026/27 ("Interest from a South African source is exempt from income tax up to: R23 800/year for persons under 65 years (and deceased estates) · R34 500/year for persons 65 and older").

## Age-band history (SARS Archive — Income Tax: Interest Exemptions)

Source: https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18)

| Tax year | Person younger than 65 | Person 65 and older |
|---|---|---|
| 2024 | R23 800 | R34 500 |
| 2023 | R23 800 | R34 500 |
| 2022 | R23 800 | R34 500 |
| 2021 | R23 800 | R34 500 |
| 2020 | R23 800 | R34 500 |
| 2019 | R23 800 | R34 500 |
| 2018 | R23 800 | R34 500 |
| 2017 | R23 800 | R34 500 |
| 2016 | R23 800 | R34 500 |
| 2015 | R23 800 | R34 500 |

(No changes from last year per SARS at each update; the 2026/27 amounts are confirmed by the Budget 2026 FAQ.)

## Notes for seeding

- The exemption applies to **South African-source interest** of natural persons (s 10(1)(i) ITA). Deceased estates get the under-65 amount.
- Interest earned inside a **Tax-Free Savings Account** is fully exempt regardless of amount (excluded from these limits) — Budget 2026 FAQ.
- The exemption is per taxpayer per year of assessment, not per account.

## K §4.4 seeder mapping

| Row | Suggested seeder key |
|---|---|
| Under-65 exemption (all years) | `INTEREST_EXEMPT_U65` = 23_800 |
| 65+ exemption (all years) | `INTEREST_EXEMPT_65PLUS` = 34_500 |
| Applies to | `INTEREST_EXEMPT_APPLIES` = "natural persons, SA-source interest; deceased estates use U65 amount" |

## Sources

1. SARS — Budget 2026 FAQ (interest exemption section): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
2. SARS — Archive – Tax Rates (Income Tax: Interest Exemptions): https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18)
