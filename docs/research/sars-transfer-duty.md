# SARS Research Pack — Transfer Duty (2025/26 → 2026/27+)

**POPS-25 deliverable #1 · Blocks: POPS-18 (PIP transfer duty fix), POPS-17 (TAX 6.2)**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## Status

✅ **CONFIRMED & ARCHIVED.** The 2026/27 transfer duty table was verified **verbatim** against the text of the **Rates and Monetary Amounts and Amendment of Revenue Laws Act 3 of 2026** as published in **Government Gazette No. 54446 of 1 April 2026** (SARS-hosted gazette). The cumulative "base" amounts quoted in the issue (R13,614 / R53,544 / R106,784 / R1,241,456) were independently re-derived from the band thresholds and **check out exactly**.

## The current table (property acquired on or after 1 April 2025)

Source: Act 3 of 2026, s 1, amending s 2(1)(b) of the Transfer Duty Act 40 of 1949 — GG 54446, 1 April 2026. URL: https://www.sars.gov.za/legal-lprim-aa-2026-01-rates-and-monetary-amounts-and-amendment-of-revenue-laws-act-3-of-2026-gg-54446-1-april-2026/ (retrieved 2026-08-18).

| Band (value of property, R) | Rate | Cumulative duty at top of band (R) |
|---|---|---|
| 0 – 1 210 000 | 0% | 0 |
| 1 210 001 – 1 663 800 | 3% of amount above R1 210 000 | 13 614 |
| 1 663 801 – 2 329 300 | 6% of amount above R1 663 800 | 53 544 |
| 2 329 301 – 2 994 800 | 8% of amount above R2 329 300 | 106 784 |
| 2 994 801 – 13 310 000 | 11% of amount above R2 994 800 | 1 241 456 |
| above 13 310 000 | 13% of amount above R13 310 000 | — |

**Act quote (English text):** `(i) 0 per cent ... does not exceed R1 210 000; (ii) 3 per cent ... exceeds R1 210 000 but does not exceed R1 663 800; (iii) 6 per cent ... exceeds R1 663 800 but does not exceed R2 329 300; (iv) 8 per cent ... exceeds R2 329 300 but does not exceed R2 994 800; (v) 11 per cent ... exceeds R2 994 800 but does not exceed R13 310 000; and (vi) 13 per cent ... exceeds R13 310 000.`

**Effective date:** s 1(2): "Subsection (1) is deemed to have come into operation on **1 April 2025** and applies in respect of property acquired or interest or restriction in any property renounced on or after that date." → the table applies to 2026/27 and continues to apply into 2027 (and until a future Rates Act amends it).

## Prior table for comparison (2024/25; also the [old] text struck out in Act 3 of 2026)

Source: SARS Archive – Tax Rates, Transfer Duty section (2024 tax year): https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18); the [square-bracketed] old amounts in the Act itself (S1) corroborate.

| Band (value of property, R) | Rate | Cumulative duty at top of band (R) |
|---|---|---|
| 0 – 1 100 000 | 0% | 0 |
| 1 100 001 – 1 512 500 | 3% of amount above R1 100 000 | 12 375 |
| 1 512 501 – 2 117 500 | 6% of amount above R1 512 500 | 48 675 |
| 2 117 501 – 2 722 500 | 8% of amount above R2 117 500 | 97 075 |
| 2 722 501 – 12 100 000 | 11% of amount above R2 722 500 | 1 128 600 |
| above 12 100 000 | 13% of amount above R12 100 000 | — |

## Derived verification (issue's base amounts)

- 3% base at R1 663 800: (1 663 800 − 1 210 000) × 3% = **R13 614** ✓
- 6% base at R2 329 300: 13 614 + (2 329 300 − 1 663 800) × 6% = 13 614 + 39 930 = **R53 544** ✓
- 8% base at R2 994 800: 53 544 + (2 994 800 − 2 329 300) × 8% = 53 544 + 53 240 = **R106 784** ✓
- 11% base at R13 310 000: 106 784 + (13 310 000 − 2 994 800) × 11% = 106 784 + 1 134 672 = **R1 241 456** ✓

## Interaction notes for PIP (property acquisition cost)

1. **VAT interaction:** Transfer duty is **not** payable where the acquisition is a taxable supply of goods for VAT purposes (s 9(15) TDA). For a property bought from a VAT vendor as a going concern / taxable supply, the acquisition is VAT-inclusive and transfer duty is zero. The SARS Budget 2026 FAQ confirms the transfer duty table applies to "property not subject to VAT" (source S4). PIP must therefore decide per-property whether the buyer pays VAT (vendor) or transfer duty (non-vendor/residential resale).
2. **Selling costs / base cost for CGT:** Transfer duty paid on acquisition forms part of the base cost of the property for CGT purposes (para 20(1)(a), Eighth Schedule, ITA).
3. **No change for 2027 yet:** As at retrieval date (2026-08-18), no 2027/28 Rates Act has been published; the Act 3 of 2026 table remains in force for acquisitions in 2027.

## K §4.4 / PIP mapping

| Row | Suggested seeder key / constant |
|---|---|
| 2026/27 band 1 (0–R1 210 000, 0%) | `TRANSFER_DUTY_2026_B1_THRESHOLD` = 1_210_000, `TRANSFER_DUTY_2026_B1_RATE` = 0.00 |
| 2026/27 band 2 (R1 210 001–R1 663 800, 3%) | `TRANSFER_DUTY_2026_B2_THRESHOLD` = 1_663_800, `TRANSFER_DUTY_2026_B2_RATE` = 0.03, `TRANSFER_DUTY_2026_B2_BASE` = 13_614 |
| 2026/27 band 3 (R1 663 801–R2 329 300, 6%) | `TRANSFER_DUTY_2026_B3_THRESHOLD` = 2_329_300, `RATE` = 0.06, `BASE` = 53_544 |
| 2026/27 band 4 (R2 329 301–R2 994 800, 8%) | `TRANSFER_DUTY_2026_B4_THRESHOLD` = 2_994_800, `RATE` = 0.08, `BASE` = 106_784 |
| 2026/27 band 5 (R2 994 801–R13 310 000, 11%) | `TRANSFER_DUTY_2026_B5_THRESHOLD` = 13_310_000, `RATE` = 0.11, `BASE` = 1_241_456 |
| 2026/27 band 6 (>R13 310 000, 13%) | `TRANSFER_DUTY_2026_B6_RATE` = 0.13 |
| Effective date | `TRANSFER_DUTY_2026_EFFECTIVE` = 2025-04-01 (deemed; applies to acquisitions on/after this date) |
| 2025/26 comparison table | keep as `TRANSFER_DUTY_2025_*` for reference / regression tests |

## Sources

1. **Rates and Monetary Amounts and Amendment of Revenue Laws Act 3 of 2026**, GG 54446, 1 April 2026 — https://www.sars.gov.za/legal-lprim-aa-2026-01-rates-and-monetary-amounts-and-amendment-of-revenue-laws-act-3-of-2026-gg-54446-1-april-2026/ (retrieved 2026-08-18)
2. LawLibrary mirror (Act 3 of 2026 PDF): https://lawlibrary.org.za/akn/za/act/2026/3/eng@2026-04-01 (retrieved 2026-08-18)
3. SARS Archive – Tax Rates (prior-year transfer duty tables): https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18)
4. SARS Budget 2026 FAQ (transfer duty/VAT interaction): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
5. Transfer Duty Act 40 of 1949 (consolidated, SAFLII): https://www.saflii.org/za/legis/consol_act/tda1949180/ (retrieved 2026-08-18)
