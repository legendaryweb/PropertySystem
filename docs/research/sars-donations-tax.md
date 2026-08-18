# SARS Research Pack — Donations Tax (rates + annual exemptions, 2024/25–2026/27)

**POPS-25 deliverable #4 · For K §4.4 seeder (POPS-17)**
**Prepared by:** Sally · **Retrieval date:** 2026-08-18

## Rate of donations tax

Source: SARS — Donations Tax: https://www.sars.gov.za/types-of-tax/donations-tax/ (retrieved 2026-08-18); SARS — Other Taxes: https://www.sars.gov.za/tax-rates/other-taxes/ (updated 26/02/2026).

- **20%** on the aggregate value of property donated not exceeding **R30 million** (aggregation from 1 March 2018).
- **25%** on the value exceeding R30 million (s 64(1) ITA).
- Unchanged from 1 March 2018 through 2026/27.

## Annual exemption — natural person (s 56(2)(b))

| Tax year | Annual exemption (natural person) | Source |
|---|---|---|
| 2024/25 | **R100 000** | SARS Archive – Tax Rates (Donations Tax section): "The first R100 000 of property donated in each year by a natural person is exempt"; SARS Budget 2026 FAQ: "increased from R100 000 — first increase since 2007" |
| 2025/26 | **R100 000** | SARS Archive page (no change from 2024/25); Budget 2026 FAQ ("increased from R100 000") |
| 2026/27 | **R150 000** ✅ | SARS — Donations Tax (Category Three): "The first R150 000 of property donated in each year of assessment by a natural person is exempt (section 56(2)(b))"; SARS — Other Taxes (25 Feb 2026); SARS Budget 2026 FAQ |

**Effective date of increase:** donations made **on or after 1 March 2026** (2027 tax year / 2026/27). First increase since 2007.

## Annual exemption — non-natural persons (companies/trusts) (s 56(2)(a))

| Tax year | Casual-gift exemption (non-natural person) | Source |
|---|---|---|
| 2024/25 | **R10 000** | SARS Archive – Tax Rates ("casual gifts not exceeding R10 000 per annum") |
| 2025/26 | **R10 000** | SARS Archive (no change) |
| 2026/27 | **R20 000** | SARS — Donations Tax (Category Two): "casual gifts not exceeding R20 000 per year of assessment"; SARS — Other Taxes; Budget 2026 FAQ ("increased from R10 000 — first increase since 2002") |

## Other key exemptions (s 56(1)) — for completeness

- Donations to a spouse (resident recipient); donations between companies in the same SA group; donations to approved public benefit organisations; any sphere of government; donations cancelled within 6 months; bona fide maintenance contributions (s 56(2)(c), reasonable amount).

## K §4.4 seeder mapping

| Row | Suggested seeder key |
|---|---|
| Natural-person annual exemption 2026/27 | `DONATIONS_EXEMPT_NATURAL_2026` = 150_000 |
| Natural-person annual exemption 2025/26 | `DONATIONS_EXEMPT_NATURAL_2025` = 100_000 |
| Natural-person annual exemption 2024/25 | `DONATIONS_EXEMPT_NATURAL_2024` = 100_000 |
| Non-natural-person exemption 2026/27 | `DONATIONS_EXEMPT_ENTITY_2026` = 20_000 |
| Non-natural-person exemption 2025/26 & 2024/25 | `DONATIONS_EXEMPT_ENTITY_2025` = 10_000, `_2024` = 10_000 |
| Rate ≤ R30m / > R30m | `DONATIONS_RATE_LOW` = 0.20, `DONATIONS_RATE_HIGH` = 0.25, `DONATIONS_THRESHOLD` = 30_000_000 |
| Increase effective date | `DONATIONS_EXEMPT_2026_EFFECTIVE` = 2026-03-01 |

## Sources

1. SARS — Donations Tax: https://www.sars.gov.za/types-of-tax/donations-tax/ (retrieved 2026-08-18)
2. SARS — Other Taxes: https://www.sars.gov.za/tax-rates/other-taxes/ (retrieved 2026-08-18)
3. SARS — Budget 2026 FAQ (donations tax section): https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ (retrieved 2026-08-18)
4. SARS — Archive – Tax Rates (prior-year donations tax figures): https://www.sars.gov.za/tax-rates/archive-tax-rates/ (retrieved 2026-08-18)
