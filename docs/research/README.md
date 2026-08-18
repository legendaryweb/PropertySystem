# SARS Authoritative Data Pack — Index

**POPS-25 · TAX 6.2 + PIP financial rebuild**
**Prepared by:** Sally (tax & property research)
**Retrieval date (all sources):** 2026-08-18 (unless a row states otherwise)
**Rule:** Every figure below is sourced from an authoritative source (sars.gov.za, Government Gazette, or an Act). No fabricated constants. Where a figure could not be verified from a primary source it is flagged `[UNVERIFIED]` and must not be seeded.

## Files

| # | Topic | File | Blocks |
|---|-------|------|--------|
| 1 | Transfer duty 2025/26 → 2026/27+ (Act 3 of 2026, GG 54446) | `sars-transfer-duty.md` | POPS-18 (PIP transfer duty fix) |
| 2 | Personal income tax brackets + rates 2024/25–2026/27 | `sars-pit-brackets.md` | POPS-17 (K §4.4 seeder) |
| 3 | SARS official rate of interest history (s7C) 2024–2026 | `sars-interest-rates.md` | POPS-17 (s7C seeder) |
| 4 | Donations tax exemption per natural person + history | `sars-donations-tax.md` | POPS-17 |
| 5 | Interest exemption R23,800 / R34,500 + age-band history | `sars-interest-exemption.md` | POPS-17 |
| 6 | Medical tax credits monthly + per-member rules | `sars-medical-credits.md` | POPS-17 |
| 7 | Company / trust / SBC tax rates 2024/25–2026/27 | `sars-company-trust-rates.md` | POPS-17 |
| 8 | VAT rate + registration thresholds | `sars-vat.md` | POPS-17 + PIP financial |

## Source register (primary)

| # | Source | URL | Type |
|---|--------|-----|------|
| S1 | Rates and Monetary Amounts and Amendment of Revenue Laws Act 3 of 2026, GG 54446, 1 April 2026 (SARS-hosted gazette PDF) | https://www.sars.gov.za/legal-lprim-aa-2026-01-rates-and-monetary-amounts-and-amendment-of-revenue-laws-act-3-of-2026-gg-54446-1-april-2026/ | Act / GG (primary) |
| S2 | LawLibrary mirror of Act 3 of 2026 (PDF download available) | https://lawlibrary.org.za/akn/za/act/2026/3/eng@2026-04-01 | Act (secondary mirror of S1) |
| S3 | SARS — Rates of Tax for Individuals | https://www.sars.gov.za/tax-rates/income-tax/rates-of-tax-for-individuals/ | SARS official |
| S4 | SARS — Budget 2026 Frequently Asked Questions (updated 12/08/2026) | https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ | SARS official |
| S5 | SARS — Tables of Interest Rates (index) | https://www.sars.gov.za/legal-counsel/legal-counsel-publications/tables-of-interest-rates/ | SARS official |
| S6 | SARS — Interest Rates Table 1 (outstanding taxes / refunds) | https://www.sars.gov.za/legal-pub-irt-01-interest-rates-table-1/ (PDF: https://www.sars.gov.za/wp-content/uploads/Legal/Rates/Legal-Pub-IRT-01-Interest-Rates-Table-1.pdf) | SARS official |
| S7 | SARS — Interest Rates Table 2 (credit amounts, s89quat(4)) | https://www.sars.gov.za/legal-pub-irt-02-interest-rates-table-2/ (PDF: https://www.sars.gov.za/wp-content/uploads/Legal/Rates/Legal-Pub-IRT-02-Interest-Rates-Table-2.pdf) | SARS official |
| S8 | SARS — Interest Rates Table 3 (official rate for interest-free/low-interest loans; s7C) | https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/ (PDF: https://www.sars.gov.za/wp-content/uploads/Legal/Rates/Legal-Pub-IRT-03-Interest-Rates-Table-3.pdf) | SARS official |
| S9 | SARS — Donations Tax | https://www.sars.gov.za/types-of-tax/donations-tax/ | SARS official |
| S10 | SARS — Other Taxes (VAT, donations tax, estate duty) | https://www.sars.gov.za/tax-rates/other-taxes/ | SARS official |
| S11 | SARS — Archive – Tax Rates (historical tables) | https://www.sars.gov.za/tax-rates/archive-tax-rates/ | SARS official |
| S12 | SARS — Companies, Trusts and Small Business Corporations (SBC) | https://www.sars.gov.za/tax-rates/income-tax/companies-trusts-and-small-business-corporations-sbc/ | SARS official |
| S13 | SARS — Value-Added Tax (types of tax) | https://www.sars.gov.za/types-of-tax/value-added-tax/ | SARS official |
| S14 | SARS — Media release: court order / VAT rate | https://www.sars.gov.za/media-release/sars-welcomes-court-order-relating-to-the-vat-rate-originally-announced-to-come-into-effect-on-1-may-2025/ | SARS official |

## Status note on the 2026/27 Rates Act

- **Act 3 of 2026 (GG 54446)** fixes normal tax rates for years of assessment commencing on or after **1 March 2025** (i.e. the 2025/26 tax year) — the tables it enacts match the 2024/25 brackets unchanged (2025 Budget froze PIT brackets).
- The **2026/27 (2027 tax year)** figures below are as published by SARS on the Rates of Tax for Individuals page (updated 17/03/2026) and the Budget 2026 FAQ (updated 12/08/2026), reflecting the 25 Feb 2026 Budget announcements. The enabling Rates Act for 2026/27 had not been located in the GG as at the retrieval date; if the seeder requires the Act citation for 2026/27, re-confirm the 2026/27 Rates Act number/GG at implementation time (see `sars-pit-brackets.md` §Legislation status).
- **Transfer duty** in Act 3 of 2026 is **deemed to have come into operation on 1 April 2025** (s 1(2)) — so the same table governs acquisitions on/after 1 April 2025, covering 2026/27 and into 2027 until further amended.

## Mapping convention

Each row in the topic files includes a **K §4.4 mapping** suggestion (seeder key name) and/or **PIP constant** name. The exact seeder key names must be reconciled against the K document §4.4 by Dave (PropertySystem) at implementation; the names below are descriptive proposals.
