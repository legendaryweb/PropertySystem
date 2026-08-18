# SARS Research Pack — Personal Income Tax Brackets & Rates (2024/25–2026/27)

**POPS-25 deliverable #2 · For K §4.4 seeder (POPS-17)**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## 2026/27 tax year (1 March 2026 – 28 February 2027) — "2027 tax year" per SARS

Source: SARS — Rates of Tax for Individuals: https://www.sars.gov.za/tax-rates/income-tax/rates-of-tax-for-individuals/ (updated 17/03/2026; retrieved 2026-08-18). Corroborated by SARS Budget 2026 FAQ (updated 12/08/2026): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/

| Taxable income (R) | Rate of tax |
|---|---|
| 1 – 245 100 | 18% of taxable income |
| 245 101 – 383 100 | 44 118 + 26% of amount above 245 100 |
| 383 101 – 530 200 | 79 998 + 31% of amount above 383 100 |
| 530 201 – 695 800 | 125 599 + 36% of amount above 530 200 |
| 695 801 – 887 000 | 185 215 + 39% of amount above 695 800 |
| 887 001 – 1 878 600 | 259 783 + 41% of amount above 887 000 |
| 1 878 601 and above | 666 339 + 45% of amount above 1 878 600 |

**Rebates (2026/27):** Primary **R17 820** · Secondary (65+) **R9 765** · Tertiary (75+) **R3 249**
**Tax thresholds (2026/27):** Under 65 **R99 000** · 65–74 **R153 250** · 75+ **R171 300**

Budget 2026 adjusted brackets/rebates/thresholds **3.4%** for inflation (first inflationary adjustment since 2023/24). Maximum marginal rate remains 45%.

## 2025/26 tax year (1 March 2025 – 28 February 2026) — "2026 tax year" per SARS

Source: SARS — Rates of Tax for Individuals (same URL; "12 March 2025 – No changes"). **No changes** from 2024/25. Confirmed by Schedule I of Act 3 of 2026 (GG 54446), which fixes rates for years of assessment commencing on or after 1 March 2025 at the 2024/25 bracket levels.

| Taxable income (R) | Rate of tax |
|---|---|
| 1 – 237 100 | 18% of taxable income |
| 237 101 – 370 500 | 42 678 + 26% of amount above 237 100 |
| 370 501 – 512 800 | 77 362 + 31% of amount above 370 500 |
| 512 801 – 673 000 | 121 475 + 36% of amount above 512 800 |
| 673 001 – 857 900 | 179 147 + 39% of amount above 673 000 |
| 857 901 – 1 817 000 | 251 258 + 41% of amount above 857 900 |
| 1 817 001 and above | 644 489 + 45% of amount above 1 817 000 |

**Rebates (2025/26):** Primary **R17 235** · Secondary (65+) **R9 444** · Tertiary (75+) **R3 145**
**Tax thresholds (2025/26):** Under 65 **R95 750** · 65–74 **R148 217** · 75+ **R165 689**

## 2024/25 tax year (1 March 2024 – 28 February 2025) — "2025 tax year" per SARS

Source: SARS — Rates of Tax for Individuals (same URL; "21 February 2024 – No changes from last year"). **No changes** from 2023/24 — i.e. the same table, rebates and thresholds as 2025/26 above (R237 100 brackets; R17 235 / R9 444 / R3 145; R95 750 / R148 217 / R165 689).

## Cross-check against primary legislation

- **2025/26 rates** are enacted in **Act 3 of 2026, Schedule I, para 1** (years commencing on/after 1 March 2025): table matches the R237 100 set above. URL: https://www.sars.gov.za/legal-lprim-aa-2026-01-rates-and-monetary-amounts-and-amendment-of-revenue-laws-act-3-of-2026-gg-54446-1-april-2026/ (retrieved 2026-08-18).
- **2024/25 rates** enacted by the Rates Act for that year; SARS page states no change from 2023/24.

## Legislation status (important)

- Act 3 of 2026 (GG 54446) enacts the **2025/26** (1 March 2025) rates — the tables match the unchanged 2024/25 brackets.
- The **2026/27** (2027 tax year) figures are SARS-published (rates page updated 17/03/2026 + Budget 2026 FAQ updated 12/08/2026) reflecting the 25 Feb 2026 Budget. The enabling 2026/27 Rates Act was not located in the Government Gazette as at 2026-08-18 — it is expected to be promulgated in the 2026 legislative cycle. **If the seeder must cite an Act number for 2026/27, re-confirm at implementation time.** The SARS figures are authoritative for the values.

## K §4.4 seeder mapping

| Row | Suggested seeder key |
|---|---|
| 2026/27 brackets | `PIT_2026_B1_BOUND` = 245_100 … `PIT_2026_B7_BOUND` = 1_878_600; `PIT_2026_RATES` = [0.18, 0.26, 0.31, 0.36, 0.39, 0.41, 0.45] |
| 2026/27 rebates | `PIT_2026_REBATE_PRIMARY` = 17_820, `PIT_2026_REBATE_SECONDARY` = 9_765, `PIT_2026_REBATE_TERTIARY` = 3_249 |
| 2026/27 thresholds | `PIT_2026_THRESHOLD_U65` = 99_000, `PIT_2026_THRESHOLD_65` = 153_250, `PIT_2026_THRESHOLD_75` = 171_300 |
| 2025/26 brackets/rebates/thresholds | `PIT_2025_*` (values above) |
| 2024/25 brackets/rebates/thresholds | `PIT_2024_*` (identical to 2025/26) |
| Tax year labels | Use SARS convention: "2027 tax year" = 1 Mar 2026–28 Feb 2027, etc. |

## Sources

1. SARS — Rates of Tax for Individuals: https://www.sars.gov.za/tax-rates/income-tax/rates-of-tax-for-individuals/ (retrieved 2026-08-18)
2. SARS — Budget 2026 FAQ (PIT section): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
3. Rates and Monetary Amounts and Amendment of Revenue Laws Act 3 of 2026, GG 54446 (Schedule I): https://www.sars.gov.za/legal-lprim-aa-2026-01-rates-and-monetary-amounts-and-amendment-of-revenue-laws-act-3-of-2026-gg-54446-1-april-2026/ (retrieved 2026-08-18)
4. SARS — Archive – Tax Rates (historical bracket/rebate/threshold tables): https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18)
