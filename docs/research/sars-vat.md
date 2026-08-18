# SARS Research Pack — VAT (rate + registration thresholds, 2024/25–2026/27)

**POPS-25 deliverable #8 · For K §4.4 seeder (POPS-17) + PIP financial**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## VAT rate

| Period | Standard rate |
|---|---|
| Since 1 April 2018 (incl. 2024/25, 2025/26, 2026/27) | **15%** |

Sources (retrieved 2026-08-18):
- SARS — Other Taxes: "VAT is levied at the standard rate of 15% on the supply of goods and services by registered vendors." https://www.sars.gov.za/tax-rates/other-taxes/
- SARS — Value-Added Tax: https://www.sars.gov.za/types-of-tax/value-added-tax/ ("VAT is levied at the standard rate of 15%")

**Important history — the 2025 proposed increase did NOT happen:** the 2025 Budget announced a VAT increase to 15.5% (1 May 2025) and 16% (1 April 2026), but this was reversed by clause 13 of the Rates and Monetary Amounts Bill (introduced 24 April 2025) and Act 3 of 2026 (GG 54446) expressly provides "to prevent the increase of the rate in terms of section 7 of the Value-Added Tax Act, 1991, announced by the Minister of Finance in the national annual budget of 2025". VAT remains 15%.

## Registration thresholds (relevant to property businesses/PIP)

| Threshold | 2024/25 & 2025/26 (until 31 March 2026) | From 1 April 2026 (2026/27) |
|---|---|---|
| Compulsory registration (taxable supplies > X p.a.) | **R1 000 000** | **R2 300 000** |
| Voluntary registration (> X, ≤ compulsory threshold) | **R50 000** | **R120 000** |

Sources (retrieved 2026-08-18):
- SARS — Budget 2026 FAQ (VAT section): "From 1 April 2026: The compulsory registration threshold applies when the total value of taxable supplies exceeds R2.3 million per annum (increased from R1 million). The voluntary registration threshold applies when the total value of taxable supplies exceeds R120 000 per annum (increased from R50 000)." https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/
- SARS — Other Taxes (25 Feb 2026): "A vendor that makes taxable supplies of more than R2.3 million per annum must register for VAT. A vendor that makes taxable supplies of more than R120 000, but not more than R2.3 million per annum, can apply for voluntary registration." https://www.sars.gov.za/tax-rates/other-taxes/
- SARS — Value-Added Tax page (still shows the pre-2026 thresholds as at 12 March 2025 text; superseded by the Budget 2026 FAQ/Other Taxes page): https://www.sars.gov.za/types-of-tax/value-added-tax/

**Status caveat:** The Budget 2026 FAQ states the VAT threshold amendments were announced effective 1 April 2026 and SARS is administering them; legislation promulgation was still pending at the time of writing ("subject to Parliament's legislative process"). As at 2026-08-18, SARS administers the R2.3m / R120k thresholds (FAQ updated 12/08/2026).

## Other relevant VAT rules (for PIP property calculations)

- **Zero-rated vs exempt:** certain supplies are zero-rated; certain supplies (e.g., residential accommodation/letting, financial services) are exempt — no VAT on residential rentals (long-term letting of residential property is an exempt supply).
- **Property transfers:** where the sale of a property by a VAT vendor is a taxable supply (not a going concern / not residential resale), VAT at 15% applies and **no transfer duty** is payable (s 9(15) Transfer Duty Act); otherwise transfer duty applies (see `sars-transfer-duty.md`).
- **Deemed exit VAT** on deregistration applies to enterprise assets (including property) — Budget 2026 FAQ.
- Turnover Tax threshold aligns with VAT at R2.3m from 1 April 2026.

## K §4.4 / PIP mapping

| Row | Suggested seeder key |
|---|---|
| Standard VAT rate | `VAT_RATE` = 0.15 |
| Compulsory threshold 2026/27 | `VAT_COMPULSORY_2026` = 2_300_000 (effective 2026-04-01) |
| Compulsory threshold ≤ 2025/26 | `VAT_COMPULSORY_2025` = 1_000_000 |
| Voluntary threshold 2026/27 | `VAT_VOLUNTARY_2026` = 120_000 |
| Voluntary threshold ≤ 2025/26 | `VAT_VOLUNTARY_2025` = 50_000 |
| Residential letting | `VAT_RESIDENTIAL_LETTING` = "exempt supply" |

## Sources

1. SARS — Budget 2026 FAQ (VAT section): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
2. SARS — Other Taxes: https://www.sars.gov.za/tax-rates/other-taxes/ (retrieved 2026-08-18)
3. SARS — Value-Added Tax: https://www.sars.gov.za/types-of-tax/value-added-tax/ (retrieved 2026-08-18)
4. SARS — Media release (VAT rate court order): https://www.sars.gov.za/media-release/sars-welcomes-court-order-relating-to-the-vat-rate-originally-announced-to-come-into-effect-on-1-may-2025/ (retrieved 2026-08-18)
5. Rates and Monetary Amounts Act 3 of 2026, GG 54446 (long title re VAT rate prevention): https://www.sars.gov.za/legal-lprim-aa-2026-01-rates-and-monetary-amounts-and-amendment-of-revenue-laws-act-3-of-2026-gg-54446-1-april-2026/ (retrieved 2026-08-18)
