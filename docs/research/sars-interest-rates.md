# SARS Research Pack — Interest Rates (official rate for s7C + related SARS rates) 2024–2026

**POPS-25 deliverable #3 · For K §4.4 seeder (s7C) / PIP financial constants**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## The rate that matters for s7C — "official rate of interest"

Section 7C of the Income Tax Act 58 of 1962 taxes the donor (natural person) on the **difference between interest actually charged and interest at the "official rate of interest"** on interest-free/low-interest loans to a trust. The official rate is defined in s 1(1) ITA (loan denominated in rand) and is published by SARS as **Interest Rates Table 3** — "Rates at which interest-free or low interest loans are subject to income tax".

**Source (primary):** SARS — Interest Rates Table 3 (June 2026 edition): https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/ (PDF: https://www.sars.gov.za/wp-content/uploads/Legal/Rates/Legal-Pub-IRT-03-Interest-Rates-Table-3.pdf) — retrieved 2026-08-18. Also indexed at: https://www.sars.gov.za/legal-counsel/legal-counsel-publications/tables-of-interest-rates/

**Mechanism (SARS note in Table 3):** "The official rate of interest is linked to the Repo rate plus one per cent. The official rate is applied from the first day of the month following the date on which that new Repo rate comes into operation."

### Official rate of interest — every change 2023–2026 (s7C-relevant window)

| Date from | Date to | Rate |
|---|---|---|
| 01.06.2023 | 30.09.2024 | 9.25% |
| 01.10.2024 | 30.11.2024 | 9.00% |
| 01.12.2024 | 31.01.2025 | 8.75% |
| 01.02.2025 | 31.05.2025 | 8.50% |
| 01.06.2025 | 31.08.2025 | 8.25% |
| 01.09.2025 | 30.11.2025 | 8.00% |
| 01.12.2025 | 31.05.2026 | 7.75% |
| 01.06.2026 | until change in Repo rate | 8.00% |

**Every change in 2024–2026 (the deliverable window):**
- 01.10.2024 → **9.00%** (was 9.25%)
- 01.12.2024 → **8.75%**
- 01.02.2025 → **8.50%**
- 01.06.2025 → **8.25%**
- 01.09.2025 → **8.00%**
- 01.12.2025 → **7.75%**
- 01.06.2026 → **8.00%** (Repo rate changed by SARB on 29 May 2026, effective 1 June 2026)

**Cross-check:** SARS Budget 2026 FAQ states "Official rate for fringe benefit on interest-free or low-interest loans (from 1 December 2025): 7.75% per annum" — consistent with Table 3. Werksmans (secondary) confirms official rate = repo + 100bp. The 01.06.2026 → 8.00% change is the current rate as at retrieval date.

## Context: Table 1 — interest charged on outstanding taxes / payable on certain refunds

Source: https://www.sars.gov.za/legal-pub-irt-01-interest-rates-table-1/ (September 2026 edition; retrieved 2026-08-18)

| Date from | Date to | Rate |
|---|---|---|
| 01.09.2023 | 31.12.2024 | 11.75% |
| 01.01.2025 | 28.02.2025 | 11.50% |
| 01.03.2025 | 30.04.2025 | 11.25% |
| 01.05.2025 | 31.08.2025 | 11.00% |
| 01.09.2025 | 31.10.2025 | 10.75% |
| 01.11.2025 | 28.02.2026 | 10.50% |
| 01.03.2026 | 31.08.2026 | 10.25% |
| 01.09.2026 | until change in PFMA rate | 10.50% |

Note: linked to PFMA rate (s 80(1)(b) PFMA); effective first day of second month after PFMA rate change. (Budget 2026 FAQ: "From 2 March 2026, SARS interest rates are: late or underpayment of tax: 10.25% p.a." — consistent.)

## Context: Table 2 — interest payable on credit amounts (overpayment of provisional tax, s 89quat(4))

Source: https://www.sars.gov.za/legal-pub-irt-02-interest-rates-table-2/ (September 2026 edition; retrieved 2026-08-18)

| Date from | Date to | Rate |
|---|---|---|
| 01.09.2023 | 31.12.2024 | 7.75% |
| 01.01.2025 | 28.02.2025 | 7.50% |
| 01.03.2025 | 30.04.2025 | 7.25% |
| 01.05.2025 | 31.08.2025 | 7.00% |
| 01.09.2025 | 31.10.2025 | 6.75% |
| 01.11.2025 | 28.02.2026 | 6.50% |
| 01.03.2026 | 31.08.2026 | 6.25% |
| 01.09.2026 | until change in PFMA rate | 6.50% |

(Budget 2026 FAQ: "Refund of overpaid provisional tax: 6.25% per annum" from 2 March 2026 — consistent.)

## K §4.4 / PIP mapping

| Row | Suggested seeder key |
|---|---|
| s7C official rate history (array of {from,to,rate}) | `OFFICIAL_RATE_HISTORY` — entries above from Table 3 (esp. 2024–2026) |
| Current s7C official rate (as at retrieval) | `OFFICIAL_RATE_CURRENT` = 0.08 (from 01.06.2026) |
| Late-payment / underpayment interest (PIP cash-flow) | `SARS_INTEREST_LATE` = 0.1025 (01.03.2026–31.08.2026), 0.1050 from 01.09.2026 |
| Provisional-tax refund interest | `SARS_INTEREST_CREDIT` = 0.0625 (01.03.2026–31.08.2026), 0.0650 from 01.09.2026 |

## Sources

1. SARS — Interest Rates Table 3 (official rate; s7C): https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/ and PDF https://www.sars.gov.za/wp-content/uploads/Legal/Rates/Legal-Pub-IRT-03-Interest-Rates-Table-3.pdf (retrieved 2026-08-18)
2. SARS — Interest Rates Table 1: https://www.sars.gov.za/legal-pub-irt-01-interest-rates-table-1/ (retrieved 2026-08-18)
3. SARS — Interest Rates Table 2: https://www.sars.gov.za/legal-pub-irt-02-interest-rates-table-2/ (retrieved 2026-08-18)
4. SARS — Tables of Interest Rates index: https://www.sars.gov.za/legal-counsel/legal-counsel-publications/tables-of-interest-rates/ (retrieved 2026-08-18)
5. SARS — Budget 2026 FAQ (interest rates from 2 March 2026): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
