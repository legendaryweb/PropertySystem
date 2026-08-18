# K — TAX Engine (SARS rules, section 7C, exposure monitoring)

Deliverable **K**, added 2026-08-16. Expands `docs/ROADMAP.md` Phase 6 from a document-classification
system into a **versioned SARS rules engine with forward-looking exposure monitoring**.

Companion to [C-domain-ownership.md](C-domain-ownership.md) §3/§7a (who owns what, who may see it),
[D-integration-contracts.md](D-integration-contracts.md) §4–§10 (auth, envelopes, money, outbox),
[E-shared-data-model.md](E-shared-data-model.md) §4 (reference envelope),
[G-ai-architecture.md](G-ai-architecture.md) (maths decides; AI explains) and
[H-security-model.md](H-security-model.md) §6 (separation).

Status: **proposed**. No TAX code exists — `TAX/` is a Vite shell and the `tax` database is empty. This
document is the specification an engineer implements in Phase 6; nothing in it describes existing code.

Last updated: 2026-08-18

---

## 1. Purpose and non-goals

### 1.1 Purpose

The tax engine actively **manages and monitors South African tax exposure** for personal, business and
trust tax profiles. Its objective is lawful tax planning, forecasting and early warning, so that a
decision can be evaluated **before** a threshold or a tax consequence is triggered.

The question the system must answer is not "what did we owe last year" but "what happens if I do this".

### 1.2 Non-goals

| Not a goal | Why |
|------------|-----|
| Filing returns with SARS | No eFiling integration. The system prepares and evidences; a human files |
| Giving a tax ruling | Output is a planning aid, never a legal or tax determination (§18) |
| Aggressive avoidance schemes | Lawful planning and disclosure only |
| Being the source of SARS law | SARS is the only authoritative source for SARS rules (§13.2) |
| Re-keying PMD money | TAX references PMD transactions; it never owns their amounts (C §6.2) |

### 1.3 The governing principle, restated for tax

[G](G-ai-architecture.md) §1 says *maths decides; AI explains*. In the tax domain that hardens into
three rules that the rest of this document elaborates:

1. **Every SARS value is data, resolved by tax year — never a literal in code** (§4, §19).
2. **Automation may propose a rule change; only a human activates it** (§13, §14).
3. **Every figure is labelled with how it was produced and which rule version produced it** (§16, §18).

---

## 2. Tax profile structure

### 2.1 Profile types

Three first-class types. **Trust is not a variant of business** — it has its own rate table, its own
donations position and its own connected-person relationships.

| Type | Example | Tax year default |
|------|---------|------------------|
| `personal` (natural person) | Darren Buckley | 1 March → last day of February |
| `business` (company / CC) | Buckley Dynasty Investments (Pty) Ltd | Financial year-end, **may differ** (§14.4) |
| `trust` | Buckley Heritage Trust | 1 March → last day of February |

A portfolio may hold **many** profiles of each type. Personal, business and trust profiles remain
separate tax and accounting entities; the engine calculates *relationships between them* (loans,
donations, shareholdings) without merging them.

### 2.2 What a profile contains

| Group | Contents |
|-------|----------|
| Identity | Entity or person, tax reference number where applicable, tax residency, entity type |
| Period | Tax year, tax-year start and end dates, whether the year is open or closed |
| Applicable rules | Which rule set applies to this entity type and residency (§4.4) |
| Inflows | Income sources — employment, rental (via PMD ref), interest, dividends, other |
| Outflows | Expenses, allowable deductions, financing costs |
| Related-party | Loans (as lender and as borrower), interest accrued/paid, donations made and received |
| Computed | Taxable income, thresholds, exemptions, liabilities, utilisation/remaining allowances |
| Posture | Risk status per §8, outstanding review items |

### 2.3 Relationships between profiles

Relationships are first-class records, because section 7C turns on them (§6.3):

- **Shareholding** — profile → profile, with share count and class. Example: Buckley Heritage Trust
  holds 998 shares in Buckley Dynasty Investments; Darren 1; Minette 1.
- **Loan** — lender profile → borrower profile (§11). TAX is SoR for shareholder/director loans.
- **Connected person** — derived from shareholding, trust beneficiary/founder status and family
  relationship; never silently assumed (§6.3).
- **Beneficiary / founder** — for trusts, since section 7C reaches loans to a trust by a connected
  person.

A relationship the engine cannot conclusively determine is surfaced as `REQUIRES REVIEW` (§18), not
guessed.

---

## 3. Access model — self-service profiles and grants

**This supersedes C §7a's "business tax is admin-assigned only" and C §7's "do not invent a second
entity list in TAX".** TAX is SoR for its own tax entities and for profile access grants
(C §3 matrix, revised 2026-08-16).

### 3.1 Rules

| Rule | Detail |
|------|--------|
| Self-service creation | Any authenticated user may create their own personal profile, and any number of business and trust profiles |
| Creator is owner | The creating user holds the `owner` grant on that profile |
| Sharing is explicit | Access by another user exists only through a grant the owner (or an `admin` grant holder) issued |
| Default is invisible | With no grant, a profile does not appear in another user's list — and its ids 404, not 403, on direct access (D §6) |
| Nothing is global | A platform admin is *not* implicitly granted every tax profile. Tax data is not shared intelligence the way PIP market data is |

### 3.2 Grant levels

| Grant | May |
|-------|-----|
| `owner` | Everything below, plus delete the profile and transfer ownership |
| `admin` | Read and write profile data, issue and revoke grants, activate SARS rule versions for that profile's calculations (§15.3) |
| `integrate` | Read, plus link this profile into another profile's calculations — e.g. an accountant profile pulling a client's loan into a group view |
| `view` | Read-only |

`integrate` exists because the engine's whole value is cross-entity: a section 7C calculation on Loan 1
needs Darren's personal profile *and* the company's. Granting `integrate` lets a user run those
cross-profile calculations without gaining write access to the other side.

### 3.3 Isolation is structural and tested

Per [H](H-security-model.md) §6, isolation is proven by feature tests, not by a `WHERE` clause a
refactor can drop. Required assertions:

1. User A cannot read, write or reference User B's profile without a grant.
2. A revoked grant takes effect immediately, including on cached calculations.
3. A cross-profile calculation fails closed when a grant is missing — it does not silently omit the
   other side, which would produce a plausible-looking wrong number.
4. Listing endpoints never return an ungranted profile, in any pagination page.

---

## 4. The SARS tax rules repository

### 4.1 Shape

One append-only table, `sars_tax_rules`. Every SARS value the system uses lives here — rates,
thresholds, exemptions, brackets, credits, official interest rates.

| Column | Purpose |
|--------|---------|
| `rule_id` | Stable machine key, e.g. `SECTION_7C_OFFICIAL_RATE` — *not* the row's primary key |
| `tax_type` | `personal`, `company`, `trust`, `donations`, `official_rate`, `medical`, … |
| `rule_name` | Human label as SARS words it |
| `effective_from` | Date the value takes effect |
| `effective_to` | Nullable; null means "still current" |
| `tax_year` | Applicable tax year where the rule is year-scoped (nullable for date-scoped rules like the official rate) |
| `value` | Decimal string, or a JSON structure for bracket tables (§4.3) |
| `unit` | `ZAR`, `percent`, `ratio`, `count`, `bracket_table`, `age_band_table`, `per_member_table` |
| `calculation_method` | How the value is applied: `flat_amount`, `percentage`, `progressive_brackets`, `per_period_rate`, `credit_per_month` |
| `source_url` | The SARS page or PDF |
| `source_document` | Document title, e.g. "Budget 2026 Tax Guide", an Interpretation Note number |
| `source_date` | SARS publication date |
| `retrieved_at` | When the system fetched it |
| `status` | `PENDING_REVIEW`, `ACTIVE`, `SUPERSEDED`, `REJECTED` |
| `confidence` | Extraction confidence, exposed as `presentation_level` across boundaries (D §5.4) |
| `notes` | Caveats, scope limits, exclusions |
| `supersedes_rule_id` | Row id of the version this one replaces |

### 4.2 Versioning rules

1. **Never overwrite.** A SARS change creates a **new row**. The old row's `effective_to` is set and
   its `status` becomes `SUPERSEDED`. Its `value` is never edited.
2. **Never delete.** There is no delete path for a rule row, in code or in the UI (§16).
3. **Resolution is by date, not by "latest".** A historical transaction resolves the rule that applied
   on the transaction or tax-year date — never today's value.
4. **One `ACTIVE` row per `(rule_id, scope)` per instant.** Overlapping effective ranges for the same
   rule are a data error the schema must prevent.
5. **Only a human moves a row to `ACTIVE`** (§13.4).

### 4.3 Resolution interface

The only way application code reads a SARS value:

```
taxRules.get("DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION", taxYear)
taxRules.getOfficialInterestRate(currency, date)
taxRules.getPersonalIncomeTaxBracket(taxYear, taxableIncome)
```

Every resolution returns the value **and the row id that produced it**, so the calculation can record
which rule version it used (§16.3). A resolution that finds no applicable rule **throws** — it must
never fall back to a default, because a silent default in a tax calculation is a wrong number
presented confidently.

Progressive brackets are one row whose `value` is an ordered JSON table
(`[{from, to, rate, base_amount}, …]`) with `unit = bracket_table`, versioned as a unit. A bracket
table is never split across rows, because a partially-updated table computes a plausible wrong tax.

`from` / `to` / `base_amount` are **whole rands** as SARS publishes them; `rate` is an integer percent.
Matching a cent-denominated taxable income floors to a whole rand before the inclusive band test.

Age-banded scalars (interest exemption) use `unit = age_band_table` with keys `under_65` /
`65_and_over`. Per-member monthly credits use `unit = per_member_table` with keys `main_member` /
`first_dependant` / `additional_dependant`. Those two units were added in Phase 6.2 so `bracket_table`
is not overloaded with non-bracket shapes.

Resolution reads `ACTIVE` and `SUPERSEDED` rows (historical dates must still resolve after a
supersession). When both statuses cover the same instant — a same-period correction — resolution
**prefers the single ACTIVE row** rather than picking arbitrarily. `PENDING_REVIEW` and `REJECTED`
never resolve. The schema overlap constraint is **ACTIVE-scoped**, so a proposal may occupy the
same dates as a live row (K §13.4).

### 4.4 Rule catalogue (initial)

| `rule_id` | `tax_type` | Notes |
|-----------|-----------|-------|
| `SECTION_7C_OFFICIAL_RATE` | `official_rate` | Date-scoped, not year-scoped; changes with the repo rate (§14.2) |
| `DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION` | `donations` | The R150,000 figure discussed in §7.1 |
| `DONATIONS_TAX_RATE` | `donations` | May itself be banded |
| `PERSONAL_INCOME_TAX_BRACKETS` | `personal` | `bracket_table` |
| `PERSONAL_REBATE_PRIMARY` / `_SECONDARY` / `_TERTIARY` | `personal` | Age-banded |
| `PERSONAL_INTEREST_EXEMPTION` | `personal` | Age-banded; **not** the donations exemption (§9.1) |
| `COMPANY_INCOME_TAX_RATE` | `company` | |
| `TRUST_INCOME_TAX_RATE` | `trust` | |
| `MEDICAL_TAX_CREDIT` | `medical` | Per-month, per-member |
| `DISABILITY_MEDICAL_RULES` | `medical` | Qualifying-expenditure treatment |
| `RENTAL_PROPERTY_DEDUCTION_RULES` | `personal` / `company` | Interacts with PMD expense data (§12) |

The catalogue is extended by adding rows, never by adding code branches.

---

## 5. Engine layout

Deterministic services, each with one responsibility, all reading SARS values only through §4.3:

| Service | Responsibility |
|---------|----------------|
| `TaxRuleRepository` | Version resolution (§4.3). The only reader of `sars_tax_rules` |
| `Section7cEngine` | Deemed donation per loan per tax year, with rate-period splitting (§6) |
| `DonationsAllowanceTracker` | Annual exemption utilisation per natural person (§7) |
| `InterestExposureEngine` | Personal interest exemption and marginal-bracket projection (§9) |
| `LoanForecastEngine` | Balances, accrual, capitalisation, advances, repayments (§11) |
| `ScenarioEngine` | Scenarios A–D and their combined tax effect (§10) |
| `ThresholdEngine` | Utilisation → GREEN/AMBER/ORANGE/RED/CRITICAL (§8) |
| `RuleChangeImpactEngine` | What an approved rule change affects, and what to recalculate (§15) |
| `WarningComposer` | Turns engine output into the warnings in §13.6 / §17 |

None of these calls an LLM. AI's only role in TAX is §13 (research and extraction, proposing) and
narrative explanation of a number it did not compute.

---

## 6. Section 7C engine

### 6.1 Why it is dedicated, not generic

Section 7C is **not** an interest calculation with a different label. A generic "interest shortfall"
routine gets it wrong in at least four ways: it ignores connected-person scope, ignores the statutory
exclusions, ignores that the official rate changes mid-year, and — most damagingly — tends to treat the
shortfall as a balance-sheet amount owed on the loan, which it is not (§6.5). It is therefore its own
service with its own tests.

### 6.2 Inputs

| Group | Inputs |
|-------|--------|
| Parties | Lender profile, borrower profile, connected-person determination, trust/company ownership relationships |
| Loan | Loan date, outstanding principal over time, contractual interest rate, actual interest accrued, interest paid, interest capitalised, repayments, additional advances |
| SARS | Official interest rate(s) applicable across the tax year, and every rate change within it |
| Scope | Applicable exclusions, tax year and its real start/end dates |
| Donations context | Annual donations exemption, other donations already consuming it (§7) |

### 6.3 Connected persons and exclusions

The engine must **determine, not assume**. Where the relationship or an exclusion cannot be
conclusively established from configured data, the loan is flagged `REQUIRES REVIEW` (§18) and its
deemed donation is reported as `PROJECTED` with the uncertainty stated. Entering a loan into the system
implies nothing about its compliance (§20.3).

### 6.4 Calculation

Core concept:

```
DEEMED_DONATION = OFFICIAL_RATE_INTEREST − ACTUAL_INTEREST     (where applicable, floored at zero)
```

computed on the **outstanding balance** for each period, at the official rate applicable to that period.

**Rate-period splitting is mandatory.** If the official rate changes during the tax year, the year is
split at each change date and the periods are summed. A single annual rate must never be used when SARS
specified different rates during the year:

| Period | Rate |
|--------|------|
| 1 March → 31 May | Rate A |
| 1 June → 31 August | Rate B |
| 1 September → last day of February | Rate C |

The balance is also period-aware: a repayment or an advance opens a new sub-period. The engine's unit of
work is therefore "a segment of constant balance and constant official rate", and the year's deemed
donation is the sum over segments. Partial-year loans (originated or settled mid-year) are pro-rated by
segment, not by a whole-year approximation.

### 6.5 A deemed donation never becomes loan principal

The single most important separation in this document. Two distinct concepts:

| Concept | What it is |
|---------|-----------|
| **Actual company liability** | Loan principal + contractual accrued interest. A real debt |
| **Tax calculation** | Section 7C deemed donation. A donations-tax measure attributed to the lender |

Worked example:

| Figure | Amount |
|--------|--------|
| Loan principal | R180,000 |
| Actual interest (contractual, 4%) | R7,200 |
| Official-rate interest | R13,950 |
| **Section 7C deemed donation** | **R6,750** |
| **Loan balance after the calculation** | **R180,000 — unchanged** |

The system must **not** move the balance from R180,000 to R186,750 because of the section 7C
calculation. The deemed donation is not owed to the company, is not owed by the company, and does not
accrue interest. A test asserts the balance is untouched by a 7C run.

---

## 7. Donations-tax threshold management

### 7.1 The correction that must be baked in

**R150,000 is the 2026/27 annual donations exemption for a natural person. It is not a permanent
section 7C threshold and must never be hard-coded.** It is one versioned value of
`DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION`, resolved for the relevant tax year:

```
// Wrong — a SARS value frozen into logic, and conceptually mislabelled as a 7C limit
if (donation > 150000) { … }

// Right — resolved per tax year, from the versioned repository
exemption = taxRules.get("DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION", taxYear)
```

Two distinctions the engine must keep clean:

1. The exemption is a **donations-tax** allowance. A section 7C deemed donation *consumes* it; it does
   not *define* it.
2. The donations exemption is **not** the personal interest exemption (§9.1).

### 7.2 The tracker

A donations allowance tracker per **natural person** per tax year:

| Tracked | Source |
|---------|--------|
| Annual exemption | §4 rules repository, for that tax year |
| Donations already made | Configured donations |
| Section 7C deemed donations | §6, all loans for that person |
| Other taxable donations | Configured |
| Remaining exemption | Derived |
| Estimated taxable donation | Derived |
| Estimated donations tax | `DONATIONS_TAX_RATE` applied to the taxable donation |

```
AVAILABLE_EXEMPTION = ANNUAL_EXEMPTION − DONATIONS_ALREADY_USING_EXEMPTION
TAXABLE_DONATION    = MAX(0, TOTAL_RELEVANT_DONATIONS − AVAILABLE_EXEMPTION)
```

The tracker is per natural person, not per loan and not per profile pair — multiple loans and multiple
donations in one tax year consume **one** shared annual exemption. The system warns before the exemption
is exhausted (§8), not after.

---

## 8. Tax buffer and warning levels

Never wait until a threshold is exceeded.

| Status | Utilisation | Meaning |
|--------|-------------|---------|
| `GREEN` | 0–70% | Comfortable |
| `AMBER` | 70–85% | Watch |
| `ORANGE` | 85–95% | Plan now |
| `RED` | 95–100% | Act before year-end |
| `CRITICAL` | > 100% | Threshold projected to be exceeded |

**The percentages are configurable** per profile, with these as defaults. Against a R150,000 exemption
the default bands fall at R105,000 / R127,500 / R142,500 / R150,000.

Worked outputs:

| Projected 7C deemed donation | Status |
|------------------------------|--------|
| R135,000 (90%) | `ORANGE` |
| R145,000 (96.7%) | `RED` |
| R155,000 (103%) | `CRITICAL` |

The `ORANGE` message shows the required shape — the amount, the percentage, and the fact that the
exemption is *current* and *configured*, not eternal:

> "Projected section 7C deemed donation is R135,000. 90% of the current annual natural-person donations
> exemption is projected to be utilised."

The same ladder applies to any monitored threshold, not only donations: interest exemption utilisation,
bracket headroom, and any future threshold added to §4.4.

---

## 9. Personal interest-income monitoring

### 9.1 Do not conflate two exemptions

| Rule | Applies to |
|------|-----------|
| `DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION` | Property donated during the tax year (§7) |
| `PERSONAL_INTEREST_EXEMPTION` | Interest income of a natural person, age-banded |

They are separate SARS rules with separate values, separate rows and separate trackers. A calculation
that draws one from the other is a bug, and a test asserts they are resolved independently.

### 9.2 Per personal profile

Calculate: interest received, interest accrued, applicable exemption, taxable interest, and the
estimated marginal tax effect.

### 9.3 Bracket projection

```
Current employment income + Projected taxable interest + Other taxable income = Projected taxable income
```

Then determine whether the additional interest moves any portion of taxable income into a higher
marginal bracket, using `getPersonalIncomeTaxBracket(taxYear, taxableIncome)`. Report the marginal rate
on the incremental amount, not an average rate — the whole point is the effect of the *next* rand.

### 9.4 Required wording

The system must **not** say:

> "Interest may not exceed R23,800."

That is wrong: it is not a prohibition, and the figure is a versioned value. It must say:

> "Current SARS interest exemption is R23,800 for an individual under 65. Interest above the applicable
> exemption may be taxable."

with the figure and the age band both resolved from §4 for the relevant tax year.

---

## 10. Loan optimisation analysis

Every shareholder/director loan gets a tax impact analysis comparing at minimum:

| Scenario | Rate |
|----------|------|
| A | 0% |
| B | Current contractual rate |
| C | Official SARS rate |
| D | User-defined rate |

Per scenario, compute: annual contractual interest; company interest expense; potential company tax
effect; personal interest income; personal interest exemption used; additional taxable personal income;
estimated personal income-tax effect; section 7C deemed donation; donations exemption used; potential
donations tax; net company cash impact; net personal cash impact; net estimated tax impact.

**The engine does not automatically prefer the highest or the lowest rate.** It presents the trade-off,
which is genuinely two-sided: raising the rate reduces section 7C exposure while increasing the lender's
taxable interest income and possibly their marginal bracket (§9.3). The goal is the most tax-efficient
**commercially legitimate** structure, and commercial legitimacy is not something the engine can assert
— a scenario that is optimal on tax alone is still labelled `REQUIRES REVIEW` (§18) where the structure
itself is the question.

---

## 11. Loan forecasting and mechanics

### 11.1 Loan attributes

Principal; interest rate; interest accrual frequency; payment frequency; interest paid; interest unpaid;
interest capitalisation setting; principal repayments; additional advances; outstanding balance;
maturity; tax treatment.

### 11.2 Accrued-but-unpaid is not capitalised

| Concept | Effect on balance |
|---------|-------------------|
| **Accrued but unpaid interest** | Tracked separately. Does **not** compound |
| **Capitalised interest** | Added to principal, and thereafter compounds |

Unpaid interest becomes principal **only** when the loan agreement says it is capitalised or otherwise
becomes principal. The capitalisation setting is per loan and comes from the agreement, never from a
system default. This matters directly to §6: the section 7C balance for a period is the actual
outstanding principal, and wrongly compounding unpaid interest inflates every later period's deemed
donation.

### 11.3 Forecasting

Given accrual and payment schedules, project balances forward through the tax year and beyond, producing
the period segments §6.4 consumes. Forecasts are labelled `PROJECTED` (§18) with their assumptions
listed.

---

## 12. Property and tax integration

Rental and property-side data comes from **PMD**, which is SoR for property, bank bonds, rental income
and expenses. TAX stores reference envelopes ([E](E-shared-data-model.md) §4), never copies of the
amounts, and detects change by checksum (C §6.2). The chain:

```mermaid
flowchart LR
  prop["Property (PMD)"] --> rent["Rental income"]
  prop --> exp["Expenses"]
  prop --> fin["Financing / bond"]
  loan["Shareholder loan (TAX)"] --> int["Interest"]
  rent --> profit["Taxable profit"]
  exp --> profit
  fin --> profit
  int --> profit
  profit --> ctax["Company tax"]
  ctax --> cash["Cash available"]
  cash --> debt["Debt repayment"]
  debt --> next["Future acquisition capacity"]
  loan --> sevenc["Section 7C exposure"]
```

The engine must answer forecasting questions of two kinds:

- **Capacity:** "If we retain all available company cash, how quickly can the business reduce the bond
  and acquire the next property?"
- **Consequence:** "If Darren advances another R500,000 to the company, what is the projected section 7C
  and personal-tax effect?"

The second needs no PMD data at all, which is why the loan/rules half of Phase 6 is not gated on PMD
(roadmap Phase 6 parallel-safety note).

**Boundary note, added 2026-08-16.** The first question is now answered by **PMD's** acquisition-capacity
engine ([L](L-pmd-financial-engine.md) §9), which owns the cash, the bond amortisation and the portfolio
assumptions behind it. TAX contributes the tax consequence of a strategy — what retaining cash or paying
more interest costs or saves — and consumes PMD's figures as references. It does not compute a second
capacity number. PMD likewise decides no tax question, and consumes nothing from TAX to produce its own
(L §15.2).

---

## 13. Hermes SARS research pipeline

### 13.1 Role

Hermes is the external research mechanism. It periodically checks authoritative SARS sources for changes
to: tax rates, thresholds, exemptions, official interest rates, section 7C guidance, donations tax,
personal income-tax brackets, interest exemptions, company tax rates, trust tax rates,
medical/disability rules, rental-property tax rules, Interpretation Notes, Binding General Rulings,
Public Notices, Budget announcements and official tax guides.

### 13.2 SARS is the only authoritative source

Only SARS may be the source for a SARS rule. Commentary, news, accounting-firm summaries and model
knowledge may **prompt a check**, but may never supply the value. A proposal whose `source_url` is not a
SARS source is rejected at validation, not at review.

### 13.3 The pipeline

```mermaid
flowchart TB
  cron["Cron scheduler"] --> scanner["Hermes SARS source scanner"]
  scanner --> verify["Source verification"]
  verify --> extract["Rule extraction"]
  extract --> compare["Rule comparison"]
  compare --> pending["Pending rule change (PENDING_REVIEW)"]
  pending --> approve["Administrator approval"]
  approve --> repo["Versioned tax rules repository"]
  repo --> engine["Tax calculation engine"]
  engine --> risk["Risk / threshold engine"]
  risk --> dash["Dashboard + notifications"]
```

1. Detect a potential change.
2. Retrieve the SARS source and record it.
3. Extract the proposed value.
4. Compare against the current rule.
5. Store the proposal as `PENDING_REVIEW`.
6. Show the administrator exactly what changed.
7. Allow approval.
8. On approval, activate the new version with its effective date.
9. Preserve the previous version as `SUPERSEDED`.

If Hermes cannot verify a change against an authoritative SARS source, **nothing is activated**. An
unverifiable proposal is recorded and surfaced as a research item, so a human can check manually.

### 13.4 The guardrail, stated twice

**Hermes must NOT modify production tax rules. Cron must NOT modify production tax rules.** Both may
only create `PENDING_REVIEW` rows. Only a verified, human-approved rule becomes `ACTIVE`.

Mechanically: Hermes's service token carries `tax:rules:propose` and nothing that can write an `ACTIVE`
rule (D §4.2). Activation is a session-authenticated human action by a holder of the `admin` grant
(§3.2), recorded per §16.

### 13.5 What AI may never do here

Per [G](G-ai-architecture.md) §6, extended for tax: AI may never activate a tax rule, confirm a tax
treatment, decide a deemed donation, or resolve a connected-person question. It reads sources, extracts
candidate values with a confidence, and explains numbers computed deterministically elsewhere.

### 13.6 Proactive warnings

The warnings the system must be able to raise, as shapes:

> "WARNING: This proposed shareholder loan is projected to create a section 7C deemed donation of
> R138,000 for the current tax year. This would use approximately 92% of the currently configured
> annual donations exemption."

> "WARNING: Increasing the loan by R250,000 is projected to push the section 7C deemed donation above
> the current annual exemption."

> "WARNING: Increasing the interest rate may reduce section 7C exposure but will increase Darren's
> taxable interest income."

> "WARNING: Projected interest income may move taxable income into a higher marginal tax bracket."

> "WARNING: SARS has published a new official interest rate. Recalculate all affected section 7C loans."

Note the hedging in every one: *projected*, *approximately*, *currently configured*, *may*. That is
required, not stylistic (§18).

---

## 14. Cron cadence

Scheduled jobs create proposals and recalculations; they never activate a rule (§13.4).

### 14.1 Daily

- Check SARS sources for newly published rate/threshold changes where practical.
- Check whether any SARS source currently relied upon has changed (checksum the retrieved source).

### 14.2 Monthly

- Check the SARS official interest rate. **Monthly is a requirement, not a convenience** — the official
  rate can change whenever the repo rate changes, and a missed change silently corrupts every section 7C
  calculation for the affected period.

### 14.3 Annually

Around and after the South African Budget announcement, a complete refresh: personal tax brackets,
company tax rates, trust tax rates, donations-tax rates, annual donations exemptions, interest
exemptions, medical/disability rules, and every other threshold in §4.4.

### 14.4 Tax-year dates are real dates

**Do not assume the tax year starts on 1 January.** South African individual and trust tax years run
1 March → last day of February. Company tax years may differ and are configured per profile (§2.1). All
scheduling, period splitting and year-boundary logic works from the profile's actual tax-year dates —
including the February leap-year boundary.

---

## 15. Rule-change impact engine

When an approved SARS rule change lands:

1. Create the new rule version; mark the previous one `SUPERSEDED`.
2. Identify affected calculations — which loans, profiles, tax years and projections read the old
   version (possible because §16.3 records the rule row per calculation).
3. Recalculate **future and open-year** projections.
4. **Do not rewrite historical completed tax years.**
5. Flag historical calculations **only** where the SARS change has retrospective effect, and flag them
   for review rather than silently restating them.
6. Display the change:

> **Tax Rule Change Detected**
> Rule: Section 7C official interest rate
> Previous: X% → New: Y%
> Effective: DATE
> Affected loans: Loan 1, Loan 2, …
> Projected tax impact: RXXXX

Material changes require explicit user acknowledgement, recorded with a timestamp. "Material" is
configurable — by default, any change that moves a monitored threshold's status band (§8) or changes a
projected liability by more than a configured amount.

---

## 16. Audit trail and reproducibility

### 16.1 Every rule change records

Source; SARS URL; publication date; effective date; previous value; new value; who or what imported it;
Hermes retrieval timestamp; approval timestamp; the administrator who approved it.

### 16.2 Nothing is deleted

Historical tax rules are never deleted. There is no delete endpoint and no admin UI path to remove one.
`REJECTED` proposals are also retained — "we considered this and declined it" is itself audit material.

### 16.3 Calculations are reproducible

Every stored calculation records the **rule row ids** it resolved, not just the values. If a figure was
produced using rule version `2026.03`, the system must be able to display exactly which values were
used, from which SARS source, retrieved when, approved by whom. Re-running a historical calculation must
reproduce the original figure to the cent, even after later rule versions exist — this is the property
the regression tests in §19.2 defend.

---

## 17. Tax Health dashboard

### 17.1 Personal

Estimated taxable income; current tax bracket; interest income; interest exemption used; donations
exemption used; section 7C exposure; estimated personal tax; tax-risk warnings.

### 17.2 Business

Rental income; allowable expenses; financing costs; estimated taxable profit; estimated company tax;
shareholder-loan balances; interest expense; available cash; debt reduction; investment capacity.

### 17.3 Trust

Relevant donations; section 7C exposure; trust-related tax warnings; connected-company relationships.

### 17.4 Presentation rules

Every figure carries its §18 label and its `as_of`. Threshold figures show the utilisation band (§8)
with the configured percentages visible, so a reader can see *why* something is `ORANGE`. PMD-sourced
figures show their provenance and flag a checksum mismatch rather than displaying a stale amount as
current (C §6.2).

---

## 18. Value labelling and the disclaimer

The system is a tax **planning and monitoring** tool. Every value it shows carries one of four labels:

| Label | Meaning |
|-------|---------|
| `CALCULATED` | Computed directly from configured SARS rules and captured data |
| `PROJECTED` | Forecast using stated assumptions |
| `WARNING` | Potential tax exposure requiring attention |
| `REQUIRES REVIEW` | A rule or relationship the system cannot conclusively determine |

**Added 2026-08-16.** These four are now a subset of the ecosystem-wide **value-provenance** vocabulary in
[E](E-shared-data-model.md) §6, which adds `ACTUAL` and `ASSUMED` for PMD's captured records and
assumptions ([L](L-pmd-financial-engine.md) §11). The addition is purely additive: nothing in TAX changes,
and DS renders one legend across all three systems.

**A tax optimisation calculation is never presented as a definitive legal or tax ruling.** The UI may
not render a bare number for anything in the last three categories, and the success-criteria output
(§21) always states whether the proposed transaction requires professional review.

---

## 19. Development principle: rules engine, not hard-coded numbers

### 19.1 The rule

The tax system is built as a rules engine. A SARS number appearing as a literal in application logic is
a defect, catchable in review and by a lint/test check over the tax namespace.

```
// Bad
if (donation > 150000) { … }
if (interest > 23800) { … }
officialRate = 0.0875

// Good
taxRules.get("DONATIONS_TAX_ANNUAL_NATURAL_PERSON_EXEMPTION", taxYear)
taxRules.get("PERSONAL_INTEREST_EXEMPTION", taxYear, ageBand)
taxRules.getOfficialInterestRate(currency, date)
taxRules.getPersonalIncomeTaxBracket(taxYear, taxableIncome)
```

This is what lets a SARS change ship as **data** — a reviewed, approved, versioned row — with no
application code rewritten and no historical figure disturbed.

### 19.2 Testing requirements

Automated tests across: historical tax years; the current tax year; a future tax year; official-rate
changes during a year; partial-year loans; new loans; loan repayments; interest paid; interest accrued;
interest capitalised; 0% loans; below-official-rate loans; official-rate loans; above-official-rate
loans; section 7C exemptions and exclusions; the donations exemption; multiple donations in one tax year;
multiple loans; multiple taxpayers; multiple entities; tax-rule version changes; rule effective dates.

Plus the specific guards this document creates:

| Guard | Asserts |
|-------|---------|
| **Regression across years** | Updating 2026/27 rules does not alter any 2024/25 calculation |
| **No principal inflation** | A section 7C run leaves the loan balance untouched (§6.5) |
| **Exemptions distinct** | Donations and interest exemptions resolve independently (§9.1) |
| **No silent activation** | A Hermes/cron proposal cannot reach `ACTIVE` without a human approval (§13.4) |
| **Resolution throws** | A missing rule raises rather than defaulting (§4.3) |
| **Rate-period splitting** | A mid-year rate change produces the sum of segments, not an annual approximation (§6.4) |
| **Grant isolation** | The four assertions in §3.3 |
| **Reproducibility** | A historical calculation re-runs to the same cent after later versions exist (§16.3) |

---

## 20. Initial configuration (test data)

### 20.1 Profiles

| Type | Entity |
|------|--------|
| Personal | Darren Buckley |
| Business | Buckley Dynasty Investments (Pty) Ltd |
| Trust | Buckley Heritage Trust |

### 20.2 Company ownership

| Holder | Shares |
|--------|--------|
| Buckley Heritage Trust | 998 |
| Darren | 1 |
| Minette | 1 |

### 20.3 Current loans

| # | Lender → Borrower | Principal | Date | Interest | Purpose |
|---|-------------------|-----------|------|----------|---------|
| 1 | Darren → Buckley Dynasty Investments | R1,320,000 | December 2024 | 0% | Property investment / La Raigne funding |
| 2 | Darren → Buckley Dynasty Investments | R180,000 | August 2026 | 4% | Villa Sole / property funding |

**Entry into the system implies nothing about compliance.** Neither loan is assumed section 7C-compliant
merely because it is captured. The engine must flag both for section 7C analysis, across every tax year
each of them spans.

---

## 21. Success criteria

A user enters:

> "I want to lend the company R500,000."

and immediately sees: proposed loan balance; actual interest under each scenario (§10); section 7C deemed
donation; remaining annual donations exemption; estimated donations tax; personal interest income;
personal income-tax impact; company tax impact; net tax impact; risk level (§8); recommended
warning/buffer; and whether the proposed transaction requires professional review (§18).

Monitoring then continues after the loan is created. If SARS changes the official interest rate or any
other relevant rule, cron and Hermes detect it (§14), create a versioned proposal (§13), a human
approves it, affected projections recalculate (§15), and the user is warned **before** the new threshold
produces an unexpected tax consequence.

---

## 22. Open questions

| # | Question | Needs deciding by |
|---|----------|-------------------|
| K-Q1 | Does TAX call the property registry directly for `property_uid`, or only ever receive uids inside PMD reference envelopes? | Phase 6.11 |
| K-Q2 | Is the donations allowance tracked per natural person **globally** across all their profiles, or per personal profile? Leaning global — the exemption belongs to the person, and one person should not hold two personal profiles | Phase 6.5 |
| K-Q3 | Who may approve a rule activation: any holder of an `admin` grant on an affected profile, or a platform-level tax administrator? Affects whether rule versions are global or per-tenant | Phase 6.8 (no activation API in 6.2) |
| K-Q4 | Are `sars_tax_rules` rows global to the installation (one SARS, one truth) or scoped per owner? **Decided in 6.2: global.** One SARS, one catalogue. The approval queue is therefore installation-wide; tenant-scoped rules would duplicate statute. | 6.2 — decided |
| K-Q5 | Which SARS sources are stable enough to checksum daily without false positives, and what is the fallback when a source is restructured? | Phase 6.8 |
| K-Q6 | Does a closed tax year become immutable by an explicit user action, or automatically by date? §15 item 4 ("never rewrite historical completed tax years") needs a definition of "completed" | Phase 6.10 |
| K-Q7 | How are trust distributions and the conduit principle modelled, given they affect which profile bears the tax? Out of scope for the first cut, but the schema should not preclude it | Phase 6 review |
| K-Q8 | Does the engine need multi-currency, or is `ZAR` sufficient? `getOfficialInterestRate(currency, date)` carries a currency parameter for foreign-currency loans; the first cut may reject non-ZAR | Phase 6.4 |
