# SARS Research Pack — Medical Scheme Fees Tax Credit (2024/25–2026/27) + per-member rules

**POPS-25 deliverable #6 · For K §4.4 seeder (POPS-17)**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## Monthly medical scheme fees tax credit (MSFTC)

| Tax year | Member / taxpayer (R/month) | First dependant (R/month) | Each additional dependant (R/month) |
|---|---|---|---|
| 2024/25 | **R364** | **R364** | **R246** |
| 2025/26 | **R364** | **R364** | **R246** |
| 2026/27 | **R376** | **R376** | **R254** |

**2026/27 confirmation (primary):** SARS Budget 2026 FAQ — "Medical scheme fees tax credit (MSFTC): **R376/month** for each of the first two persons covered (up from R364) · **R254/month** for each additional dependent (up from R246)." URL: https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18).

**2024/25 & 2025/26 confirmation (primary):** SARS — Archive – Tax Rates, "Employers: Medical Tax Credit Rates" table (2024 tax year): taxpayer or dependant-member **R364**; taxpayer + one dependant **R728** (= 2 × R364); each additional dependant **R246**. No change for 2025/26 (SARS rates page "No changes"; Budget 2026 FAQ states 2026/27 is "up from R364"/"up from R246", confirming the prior-year values). URL: https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18).

## Per-member rules (how the credit works)

1. The credit is **per month** of membership, so annual credit = monthly rate × number of months the taxpayer/dependant was a member (amounts may vary with months of membership — SARS Archive note).
2. **First two persons covered:** the taxpayer (member) plus one dependant each qualify at the higher rate (R376 in 2026/27) — i.e., the taxpayer and the first dependant.
3. **Where the taxpayer is not a member:** a dependant who is a member of a medical scheme/fund qualifies at the higher rate, and two dependants qualify at the higher rate (mirroring the taxpayer+one-dependant structure).
4. **Each additional dependant** beyond the first two qualifies at the lower rate (R254 in 2026/27).
5. **Additional medical expenses tax credit (AMTC):** 33.3% of qualifying out-of-pocket medical expenses for persons **65+ or with disabilities**; **25%** for others; limited to expenses exceeding **7.5% of taxable income** (Budget 2026 FAQ). The AMTC is separate from the MSFTC.
6. The credit is applied against normal tax liability (s 6A ITA for MSFTC; s 6B for AMTC); it is non-refundable.

## K §4.4 seeder mapping

| Row | Suggested seeder key |
|---|---|
| 2026/27 member + first dependant | `MEDICAL_CREDIT_2026_MAIN` = 376, `MEDICAL_CREDIT_2026_FIRST_DEP` = 376 |
| 2026/27 additional dependants | `MEDICAL_CREDIT_2026_ADD_DEP` = 254 |
| 2025/26 member + first dependant | `MEDICAL_CREDIT_2025_MAIN` = 364, `MEDICAL_CREDIT_2025_FIRST_DEP` = 364 |
| 2025/26 additional dependants | `MEDICAL_CREDIT_2025_ADD_DEP` = 246 |
| 2024/25 member + first dependant | `MEDICAL_CREDIT_2024_MAIN` = 364, `MEDICAL_CREDIT_2024_FIRST_DEP` = 364 |
| 2024/25 additional dependants | `MEDICAL_CREDIT_2024_ADD_DEP` = 246 |
| AMTC rates | `MEDICAL_CREDIT_AMTC_65PLUS` = 0.333, `MEDICAL_CREDIT_AMTC_OTHER` = 0.25, `MEDICAL_CREDIT_AMTC_THRESHOLD` = 0.075 (of taxable income) |

## Sources

1. SARS — Budget 2026 FAQ (medical tax credits): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
2. SARS — Archive – Tax Rates (Employers: Medical Tax Credit Rates): https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18)
3. SARS — Medical Scheme Fees Tax Credits reference: https://www.sars.gov.za/types-of-tax/personal-income-tax/medical-credits/ (linked from archive page)
