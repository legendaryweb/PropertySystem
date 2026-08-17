# L — PMD Financial & Portfolio Engine (owned stock, financing, cash flow, portfolio)

Deliverable **L**, added 2026-08-16. Expands `docs/ROADMAP.md` Phase 5 from a property/tenant/expense
CRUD system into the **deterministic operational and financial model of the owned property portfolio**.

Companion to [C-domain-ownership.md](C-domain-ownership.md) §3/§7a (who owns what, who may see it),
[D-integration-contracts.md](D-integration-contracts.md) §4–§11 (auth, envelopes, money, outbox),
[E-shared-data-model.md](E-shared-data-model.md) §4/§6 (reference envelope, shared vocabulary),
[F-document-architecture.md](F-document-architecture.md) (evidence-first documents),
[G-ai-architecture.md](G-ai-architecture.md) (maths decides; AI explains),
[H-security-model.md](H-security-model.md) §6/§6b (separation, privileged assumption changes) and
[K-tax-engine.md](K-tax-engine.md) (the tax boundary, and the document this one is modelled on).

Status: **proposed**. No PMD code exists — `PMD/` is a Vite shell of three files and the `pmd` database
is empty. This document is the specification an engineer implements in Phase 5; nothing in it describes
existing code.

Last updated: 2026-08-16

---

## 1. Purpose and non-goals

### 1.1 Purpose

PMD is the system of record for **property we actually own**, and the deterministic engine that models
how that ownership behaves financially over time.

The question PMD answers is not "what is this property worth on the market" — that is PIP — but:

> What do we own, what does it cost us, what does it earn us, what do we owe on it, how fast is that
> debt reducing, is the portfolio healthy, and when can we buy the next one?

Recording property information is the input, not the objective. The objective is the model.

### 1.2 Non-goals

| Not a goal | Why |
|------------|-----|
| Market valuation, listings, comparables, deal scoring | PIP's system of record. PMD records *our* valuation, not the market's (§16) |
| Tax calculation, deductibility, section 7C | TAX's system of record. PMD supplies the money facts; TAX decides their tax meaning (§15) |
| A general ledger / double-entry accounting system | PMD models property economics, not the entity's full books. It has no trial balance and no journal |
| Banking, payment initiation, bank-feed reconciliation as authority | A bond statement is evidence PMD reconciles against; PMD never moves money |
| Cross-system portfolio presentation | DS combines PMD + PIP + TAX. PMD aggregates only what it owns (§7.1) |
| AI-decided financial outcomes | Every figure below is produced by deterministic code (§17, §20) |

### 1.3 The governing principle, restated for property finance

[G](G-ai-architecture.md) §1 says *maths decides; AI explains*. In this domain that hardens into four
rules the rest of the document elaborates:

1. **Actual and projected never mix.** Every value carries how it was produced, and a projection can
   never overwrite a recorded fact (§11).
2. **Assumptions are versioned data, never literals in code** (§5.1, §17.3) — the same rule K §4 applies
   to SARS values, applied here to interest rates, vacancy, reserves and strategy thresholds.
3. **Amortisation mechanics are computed properly or not at all.** No simplified interest approximation
   stands in for a schedule (§4).
4. **Every calculation is reproducible**: it records its version, its inputs and the assumption rows it
   resolved (§17.3).

### 1.4 Conflicts with the previously recorded architecture

Five decisions recorded elsewhere conflict with this document. None is resolved silently: each is listed
here with its recommended resolution, and each is written into the affected document as a dated revision
note.

| # | Recorded position | Conflict | Resolution |
|---|-------------------|----------|-----------|
| 1 | C §3: `Portfolio aggregate` is DS-derived; B §3.4: DS owns no calculations | §7 requires PMD to aggregate | **Split the concept.** PMD owns **single-entity** portfolio calculation — it needs the amortisation engine, the period model and the entity's assumptions, none of which DS can reconstruct over HTTP. DS owns **cross-system** combination and recomputes nothing (C §3.2) |
| 2 | C §7a, H §6, roadmap Phase 5: PMD ownership entities are **admin-assigned** (open question C-Q5) | One user must hold a personal *and* a business property profile without an administrator in the way | **Superseded.** Self-service entities with per-entity grants, invisible without one, aggregates fail closed (§2.3, C §7a revision, **C-Q5 resolved**) |
| 3 | K §18: four value labels (`CALCULATED` / `PROJECTED` / `WARNING` / `REQUIRES REVIEW`) | §11 needs `ACTUAL` and `ASSUMED` as well | **Additive.** One six-value vocabulary promoted into E §6 and shared by PMD, TAX and DS. K's four are a subset, so no TAX behaviour changes |
| 4 | PIP owns `SaFinancialCalculator` / `DealEngineService` — financial maths that already exists | The temptation to reuse it, or to make PMD depend on it | **Do neither.** Those services compute on *market assumptions* in unvalidated `property.metadata`, with recorded defects (roadmap G18, G19). PMD's engine is separate and computes on captured records; no refactor of PIP finance code is part of Phase 5 (§16) |
| 5 | Nothing recorded: assumptions had no home | §5, §8 and §9 depend on rates, vacancy, reserves and thresholds that would otherwise become literals | **Assumptions are data, not code** — append-only, effective-dated, entity-scoped, resolved per calculation, changed only by an authorised human (§5.1, §8.3, H §6b, roadmap §2.5) |

---

## 2. Ownership entities are the profiles

### 2.1 One user, several portfolios

A single human routinely holds a **personal** property portfolio and one or more **business** ones. In
PMD the **ownership entity is the profile**: Personal and Buckley's Dynasty Investments (Pty) Ltd are two
entities, each with its own properties, its own bonds, its own cash position and its own portfolio
figures.

```
Darren (one login)
├── Personal (ownership entity)
│     ├── Property A
│     └── Property B
└── Buckley's Dynasty Investments (ownership entity)
      ├── Property C
      └── Property D
```

There is deliberately **no separate portfolio layer** above the entity. A portfolio that spans entities
is a *view* (§7.3), computed at read time under an explicit grant, never a stored object — because the
moment "Portfolio X" owns properties belonging to two legal entities, the §14 personal/business
separation becomes a query concern instead of a structural one.

| Concept | What it is |
|---------|-----------|
| **User** | A person who can sign in |
| **Ownership entity** | Whose property, whose money, whose debt — the profile |
| **Aggregate view** | A read-time combination of entities the user is authorised to see (§7.3) |

### 2.2 What an ownership entity holds

| Group | Contents |
|-------|----------|
| Identity | Kind (`personal` / `company` / `trust` / `partnership`), legal name, registration number, tax number |
| References | Optional reference to the corresponding **TAX** tax entity (K §2), optional related persons |
| Properties | Every owned property, each resolved to a `property_uid` through the registry (E §3) |
| Financing | Bonds and other property-secured debt |
| Money | Purchases, income, expenses, cash position |
| Configuration | Strategy rules (§8) and assumption sets (§5.1), scoped to this entity |
| Computed | Portfolio figures (§7), warnings (§13), projections (§9, §10) |

### 2.3 Access model — self-service entities and grants

**This supersedes C §7a's "PMD entities are admin-assigned" and resolves C-Q5.** The earlier model
assumed an administrator creates every ownership entity and assigns users to it. That does not match how
the system is used: a person sets up their own personal portfolio and their own companies, and shares one
with a partner, a bookkeeper or an accountant when they choose to.

PMD therefore adopts **the same model as TAX** (K §3), for the same reasons and with the same mechanics.

| Rule | Detail |
|------|--------|
| Self-service creation | Any authenticated user may create their own personal entity and any number of business or trust entities |
| Creator is owner | The creating user holds the `owner` grant on that entity |
| Sharing is explicit | Another user gains access only through a grant issued by an `owner` or an `admin` grant holder |
| Default is invisible | With no grant, an entity does not list, and its ids **404 rather than 403** (D §6) |
| Nothing is global | A platform admin is **not** implicitly granted every entity. Owned-property money is not a shared pool the way PIP market data is |

Grant levels, identical in name and meaning to K §3.2 so a user does not have to learn two vocabularies:

| Grant | May |
|-------|-----|
| `owner` | Everything below, plus delete the entity and transfer ownership |
| `admin` | Read/write entity data, issue and revoke grants, change strategy rules and assumption sets (§8.3, H §6b) |
| `integrate` | Read, plus include this entity in a cross-entity aggregate view or scenario |
| `view` | Read-only |

`integrate` exists because the useful question is often cross-entity — "across everything I control, what
is my total debt and when can I buy again?" — and a user may legitimately be allowed to *include* an
entity in that answer without gaining write access to it.

### 2.4 Isolation is structural and tested

Mirroring K §3.3, and required by master plan §14:

1. User A cannot read, write or reference User B's entity without a grant.
2. A revoked grant takes effect immediately, including on cached portfolio calculations.
3. **A cross-entity aggregate or scenario fails closed** when a grant is missing. It does not silently
   omit one entity — a portfolio LTV computed over half the debt is a plausible-looking wrong number,
   which is worse than an error (D §6: 403 `entity_scope_violation`, never an empty 200).
4. Listing endpoints never return an ungranted entity, on any pagination page.
5. No query returns Personal and business rows together without an explicit, authorised aggregate
   request.

### 2.5 The relationship to TAX entities

A PMD ownership entity and a TAX tax entity are **different things that often correspond**. PMD owns the
operational entity — the one that owns property and money. TAX owns the taxpayer. Where they correspond,
each holds a reference to the other; neither is authoritative for the other's data, and the two lists may
legitimately diverge (a trust with no property still needs a tax profile; a dormant ownership entity may
have no separate tax profile). This is C-Q6 seen from the PMD side, and the answer is the same:
divergence is allowed.

Grants do **not** propagate between systems. A `view` grant on the PMD entity gives no access to the TAX
profile, and vice versa. Two systems, two grant tables, two decisions.

---

## 3. Property-level financial model

Every owned property carries a complete financial model, in three parts.

### 3.1 Acquisition

The true cost basis, captured once and never recomputed from assumptions:

| Field | Notes |
|-------|-------|
| Purchase price | The contract price. Not a PIP asking price, not a valuation |
| Deposit | Cash actually applied |
| Bond-funded amount | Links to the bond (§4) |
| Transfer duty / VAT | Whichever applies |
| Transfer costs | Conveyancing attorney's transfer account |
| Bond registration costs | Registration attorney's account |
| Legal / conveyancing fees | |
| Other acquisition costs | Occupational rent paid, initial levy contribution, compliance certificates, agent fees where borne by the buyer |
| **Total acquisition cost** | Derived: purchase price + all acquisition costs. `CALCULATED` |
| **Actual capital invested** | Derived: total acquisition cost − bond-funded amount. `CALCULATED` |

Two derived figures, never stored as if they were entered. Total acquisition cost is the denominator of
every yield figure in §6 and §7, which is exactly why PIP's habit of assuming a fixed opening outflow
(roadmap gap G19) must not follow PMD into existence.

### 3.2 Property income

| Field | Notes |
|-------|-------|
| Contractual rental | From the lease. Changes only when the lease or an escalation changes |
| Escalation | Rate and anniversary, from the lease |
| Actual rental received | Per period, from receipts — **not** assumed equal to contractual |
| Other property income | Parking, utilities recovery, signage, prepaid recoveries |
| Vacancy periods | Explicit dated ranges, not a percentage inferred from missing receipts |
| Arrears | Contractual less received, tracked per period and cumulatively |
| Bad debt | An explicit write-off decision, never an automatic consequence of arrears ageing |
| Tenant deposit | Held, not income. Tracked as a liability with its own interest treatment |

The distinction between contractual and actual rental is load-bearing. A portfolio yield computed on
contractual rental while the tenant is three months in arrears is the single most flattering wrong number
this system could produce.

### 3.3 Operating expenses

At minimum, as first-class categories: levies, **special levies**, rates, other municipal taxes,
insurance, maintenance, repairs, property-management fees, utilities where borne by the owner, legal
expenses, other.

Three rules:

1. **Special levies are not levies.** They are lumpy, resolution-backed and often capital in nature; they
   must be separable in every report, and they are a named warning (§13).
2. **Maintenance and repairs are separate categories** because their forecast behaviour differs — repairs
   are reactive events, maintenance is a planned reserve (§8).
3. Every expense links to its supporting document where one exists (§18), and carries the period it
   *relates to*, which is not always the period it was paid in.

### 3.4 Valuations (owned view)

PMD records our own valuation — a bank valuation, a municipal value, a sworn valuation, or a considered
owner estimate — with its basis, date and supporting document. It is never overwritten by a PIP market
valuation, and PIP's figure is never silently substituted when ours is stale (§16).

---

## 4. Bond / financing engine

A bond is **not** an outstanding balance with an interest rate attached. It is an amortising instrument
whose behaviour over time is the single largest determinant of portfolio cash flow, and it is modelled as
such.

### 4.1 What a bond holds

| Group | Fields |
|-------|--------|
| Identity | Bank, bond account / reference number, linked property, linked ownership entity |
| Principal | Original principal, current principal |
| Rate | Interest rate, rate type (`linked` / `fixed`), the margin over prime where linked, effective date of the current rate |
| Rate history | Every rate change with its effective date, append-only (§4.3) |
| Term | Original term, remaining term, first payment date, maturity date |
| Repayment | Frequency, scheduled repayment amount, payment day |
| Movements | Actual repayments, additional (lump-sum or recurring) repayments, additional advances, re-advances, capitalised costs |
| Evidence | Bond statements, the loan agreement, rate-change letters |

### 4.2 The amortisation engine

The engine must **reconstruct** history and **project** the future, producing for every period:

| Output | Meaning |
|--------|---------|
| Opening balance | Principal at period start |
| Interest | Interest charged for the period, at the rate applicable to that period |
| Scheduled repayment | Contractual instalment |
| Capital repayment component | Scheduled repayment − interest |
| Additional principal repayment | Voluntary payments above the instalment, applied to principal |
| Advances | New money drawn against the bond, increasing principal |
| Total payment | What actually left the bank account |
| Closing balance | Opening + interest + advances − payments applied |

Rules:

1. **Interest, capital and additional capital are always distinguished.** A single "repayment" figure is
   insufficient: TAX needs the interest component (§15), the portfolio needs the capital component (§7),
   and the strategy engine needs the additional component (§8).
2. **No simplified approximation** where the mechanics matter. Annualising a rate, or dividing a year's
   interest by twelve, is a defect — South African bonds accrue daily and are charged monthly, and rate
   changes land mid-period.
3. **Rate-period splitting is mandatory**, exactly as K §6.4 requires it for section 7C. A period spanning
   a rate change is split at the change date and summed.
4. **A statement is evidence, not the model.** Where a bond statement disagrees with the reconstructed
   schedule, the difference is surfaced as a reconciliation item (§13), never silently absorbed by
   adjusting the schedule and never silently ignored. See L-Q1.
5. **Projection is labelled.** Reconstructed history over periods with statements is `ACTUAL`; everything
   forward of the last statement is `PROJECTED`, with its rate assumption named (§5).

### 4.3 Rate changes are append-only

A rate change creates a new dated row; the previous row is closed off. The old value is never edited,
because every historical interest figure was computed with it and must remain reproducible (§17.3). This
is the K §4.2 versioning discipline applied to a rate the bank sets rather than one SARS sets.

---

## 5. Interest-rate scenario modelling

### 5.1 Rate assumptions are explicit, visible and versioned

Every projection states the rate it used and where that rate came from. Assumptions live in an
append-only, effective-dated `assumption_sets` table — resolved, recorded and reproducible exactly like
K §4's SARS rules:

```
// Wrong — an assumption frozen into logic, invisible to the reader of the output
$projectedRate = 0.1175;

// Right — resolved from the entity's versioned assumption set, and reported with the figure
$rate = $assumptions->get('BOND_PROJECTION_RATE', $entity, $asAt);
```

An assumption the engine cannot resolve **throws**. It never falls back to a default, because a silent
default produces a confident wrong projection — the same failure mode K §4.3 guards against.

### 5.2 The scenarios

At minimum: current rate, +0.5%, +1%, +2%, and a user-defined rate; each optionally effective from a
future date rather than immediately.

Each scenario reports its effect on:

| Level | Effects |
|-------|---------|
| Bond | Monthly repayment, interest expense, principal reduction, maturity date |
| Property | Monthly cash flow, annual cash flow |
| Portfolio | Total financing cost, total cash flow, debt-service burden, strategy status (§8) |
| Forward | Acquisition capacity (§9) |

A rate scenario is a **read-time computation over a stated assumption**, never a write to a bond. Nothing
in §5 changes a recorded rate.

---

## 6. Property cash-flow engine

For each property, per period:

```
GROSS_RENTAL              contractual rental + other property income
VACANCY_ADJUSTED_RENTAL   gross rental − vacancy − (arrears not expected to be recovered)
OPERATING_EXPENSES        sum of §3.3 categories for the period
NET_OPERATING_INCOME      vacancy-adjusted rental − operating expenses
FINANCING_COST            bond interest for the period (§4.2)
NET_CASH_FLOW             net operating income − total bond payment
DEBT_REDUCTION            capital + additional capital repaid in the period
EQUITY_MOVEMENT           debt reduction + (recorded valuation change, where a valuation exists)
```

### 6.1 Profitability is not cash flow

The distinction is stated explicitly because conflating them is the most common way a property portfolio
is misread.

| Concept | Formula | Question it answers |
|---------|---------|--------------------|
| **Profitability** | Net operating income − interest | Is this property economically productive? |
| **Cash flow** | Net operating income − *total* bond payment | Does this property put money in or take money out? |

Worked example — a property that is profitable and cash-flow negative at the same time:

| Figure | Monthly |
|--------|---------|
| Vacancy-adjusted rental | R9,500 |
| Operating expenses | R3,100 |
| **Net operating income** | **R6,400** |
| Bond interest | R5,900 |
| **Profit after interest** | **R500** |
| Bond capital repayment | R1,400 |
| Total bond payment | R7,300 |
| **Net cash flow** | **−R900** |

The property earns R500 a month and costs R900 a month. Both statements are true, and R1,400 of debt
disappears each month regardless. A dashboard that shows only one of these numbers is misleading, so §19
requires both.

Equity growth is reported only where it is **deterministically calculable** — debt reduction always is;
valuation-driven equity movement only where a PMD-recorded valuation exists for both ends of the period.
A PIP market valuation is never substituted (§16, L-Q2).

---

## 7. Portfolio engine

### 7.1 Per ownership entity

PMD aggregates the properties **it owns** into a portfolio position for **one ownership entity**:

| Group | Figures |
|-------|---------|
| Assets | Total property value (recorded valuations), total acquisition cost, total equity |
| Debt | Total outstanding bonds, total debt repayment for the period, principal reduction |
| Income | Total rental income (contractual and received), total other income |
| Costs | Total operating expenses, total financing costs |
| Result | Total net operating income, total monthly cash flow, total annual cash flow |
| Ratios | Portfolio LTV, gross rental yield, net yield, debt-service ratio |
| Cash | Available cash, retained cash, reserves committed by strategy rules (§8) |
| Forward | Acquisition capacity (§9) |

**Why PMD and not DS.** C §3 records the portfolio aggregate as DS-derived, and that stays true for
*cross-system* views. But an intra-entity portfolio position is not an aggregation of other systems'
numbers — it is a computation over PMD's own records that requires the amortisation engine, the period
model and the assumption set. DS cannot reconstruct that over HTTP, and if it tried it would become a
second financial engine. **PMD owns single-entity portfolio calculation; DS combines PMD, PIP and TAX
without recomputing any of them** (§16, C §3 revision of 2026-08-16).

### 7.2 Entity boundaries are preserved in the maths

Every aggregate is computed within one `ownership_entity_id`. There is no code path that sums across
entities implicitly. Personal debt never appears in the company's LTV, and a company property never
inflates a personal net worth figure.

### 7.3 Authorised aggregate views

A cross-entity view is computed at read time, over the entities the caller holds `integrate` (or higher)
on, and it:

- names every entity included, so the reader knows what the total covers;
- **fails closed** if any requested entity lacks a grant (§2.4);
- is never persisted, and never becomes a stored "group portfolio";
- shows per-entity subtotals alongside the combined figure, because the combined LTV of a personal and a
  company portfolio is an informational number, not a number any bank or SARS recognises.

---

## 8. Portfolio strategy engine

### 8.1 These are preferences, not truths

Strategy rules are **user-defined parameters**, not universal financial law. The engine evaluates the
portfolio against them and reports; it never asserts that a target LTV of 70% is correct.

| Rule | Typical shape |
|------|---------------|
| Minimum cash reserve | Amount, or months of expenses |
| Target LTV / maximum LTV | Percentage |
| Minimum rental yield | Percentage, gross or net |
| Minimum net cash flow | Amount, per property or per portfolio |
| Maximum debt-service ratio | Percentage of net operating income |
| Target deposit for next acquisition | Percentage or amount |
| Acquisition-cost reserve | Amount or percentage of purchase price |
| Minimum vacancy assumption | Percentage or weeks per year |
| Maintenance reserve | Percentage of rental, or amount per property |
| Target bond repayment rate | Additional amount per month |

### 8.2 Deterministic statuses

Evaluation produces one of four statuses, per rule and rolled up per portfolio:

| Status | Meaning |
|--------|---------|
| `HEALTHY` | Within the configured parameter |
| `WATCH` | Approaching the parameter on the configured band |
| `WARNING` | Outside the parameter |
| `REQUIRES REVIEW` | The rule cannot be evaluated — missing data, an unreconciled bond, a stale valuation |

Bands are **configurable, with defaults**, in the manner of K §8's GREEN/AMBER/ORANGE/RED ladder. The
output always shows the threshold and the actual value, so a reader can see *why* a status is what it is.
A status is never rendered as a bare word.

### 8.3 Thresholds are versioned data

Strategy rules live in an append-only, effective-dated table alongside the assumption sets (§5.1). A
threshold change creates a new row; the old one is retained, because a status computed last quarter was
computed against last quarter's target and must remain explicable. Changing a strategy rule is a
privileged, attributable action (H §6b) — it silently moves every status and every projection if it is
not.

---

## 9. Acquisition-capacity engine

The engine answers: *given the current portfolio, when can we realistically acquire another property?*

### 9.1 Inputs

Available cash; required deposit; acquisition costs (transfer, registration, legal, per §3.1); existing
debt; rental income; operating expenses; financing costs; required cash reserve (§8); additional monthly
contributions; existing bond repayments; additional bond repayments; target LTV; projected cash
accumulation rate. Every one of them is either a recorded PMD value (`ACTUAL`) or a resolved assumption
(`ASSUMED`) — never a literal.

### 9.2 Output shape

The result is a projection and is labelled as one. It names its assumptions:

```
PROJECTED

Current available acquisition capital:   R  xxx xxx
Required acquisition capital:            R  xxx xxx
Projected monthly accumulation:          R   xx xxx

Estimated acquisition capacity:          X months

Assumptions: deposit 10% of purchase price; acquisition costs R xx xxx;
             minimum cash reserve R xx xxx retained; projection rate 11.75%;
             vacancy 4%; no additional bond repayment.
```

### 9.3 What it must never do

- Present a month count as a commitment or a plan.
- Assume finance will be granted. Bank approval is not a function of these inputs and the engine does not
  pretend otherwise; the output is capacity, not approval.
- Silently consume the cash reserve a strategy rule protects (§8).
- Include an entity the caller lacks `integrate` on (§7.3).

---

## 10. Scenario engine

### 10.1 Supported scenarios

| Family | Scenarios |
|--------|-----------|
| Bond strategy | Normal repayment; additional monthly repayment; lump-sum repayment |
| Rental strategy | Rental increase; vacancy; increased vacancy; rental reduction |
| Interest strategy | Rate increase; rate decrease; rate change at a future date |
| Expense strategy | Levy increase; special levy; maintenance event; insurance increase; rates increase |
| Acquisition strategy | Acquire another property, with its own purchase price, deposit, rate, rental and financing structure |

Scenarios compose: "rates +1% **and** three months' vacancy **and** we buy another unit in March" is one
scenario with three modifications.

### 10.2 Rules

1. A scenario is a **named set of modifications over a base position**, evaluated deterministically. It
   is stored as its inputs, not as its outputs.
2. **A scenario never writes to actual records.** No scenario mutates a bond, a lease, an expense or a
   valuation. This is a test, not a convention (§21.5).
3. Results are always `PROJECTED`, always carry the assumption set they resolved, and always state the
   base position and the period they cover.
4. Two scenarios are comparable side by side only when computed over the same base position and the same
   periods; the comparison view asserts this rather than assuming it.
5. Strategy questions are answered by *comparing* scenarios ("accelerate the bond" vs "retain the cash"
   vs "buy another property"), and the engine presents the trade-off. It does not declare a winner — the
   same two-sidedness K §10 requires of loan-rate optimisation.

---

## 11. Actual versus projected

### 11.1 The vocabulary

Every financial value PMD exposes carries one label. The vocabulary is shared across the ecosystem
(E §6), so DS renders one legend rather than three:

| Label | Meaning |
|-------|---------|
| `ACTUAL` | A recorded fact, backed by a captured record and usually a document |
| `CALCULATED` | Computed deterministically from `ACTUAL` values only |
| `PROJECTED` | Forecast, using stated assumptions |
| `ASSUMED` | An input value that is an assumption rather than a record |
| `WARNING` | A condition requiring attention (§13) |
| `REQUIRES REVIEW` | The system cannot conclusively determine the value or status |

The first four are how a number was produced; the last two are what it means. K §18's four labels are a
subset — `ACTUAL` and `ASSUMED` are additive, so nothing in TAX changes.

### 11.2 The guarantee

**A projection never overwrites an actual.** Projected periods are separate rows with a distinct period
kind (§12); when an actual arrives for a period that was projected, the projection is superseded, not
edited, and the historical projection remains queryable for "what did we think would happen?".

Historical actual data is append-only in the same sense as PIP's price points: a correction supersedes,
it does not silently rewrite.

---

## 12. Time-series model

The engine is period-based, not snapshot-based. A snapshot cannot express a rate change in March, a
special levy in June and a vacancy in September, and every requirement in §4, §6, §9 and §10 depends on
being able to.

| Concept | Detail |
|---------|--------|
| Period grain | Monthly is the base grain; annual periods are aggregations of months, never independently computed |
| Period kind | `historical` / `current` / `projected` |
| Period boundaries | Real calendar months; annual roll-ups follow the **entity's** financial year, which is not necessarily the calendar year or the SARS tax year (K §14.4) |
| Period contents | Income, expenses, bond movements, cash movement, closing positions, each with its §11 label |
| Supersession | A projected period replaced by actuals is superseded, not deleted (§11.2) |

Required by: bond amortisation, rental escalations, interest-rate changes, expense changes, vacancy, cash
accumulation, debt reduction and acquisition forecasting — every one of which is a statement about time.

---

## 13. Performance monitoring

Deterministic detections, produced by the engines above and composed into warnings. AI does not observe
these; it may phrase them (§20).

| Detection | Trigger |
|-----------|---------|
| Rental income below expectation | Received < contractual for the period, beyond a configured tolerance |
| Increasing arrears | Cumulative arrears rising across consecutive periods |
| Expense increase | Category spend above its trailing baseline by a configured margin |
| Special levy raised | Any special-levy expense or resolution captured |
| Bond interest-rate change | A new rate row (§4.3) |
| Bond repayment anomaly | Payment differs from the schedule, or a statement does not reconcile (§4.2 rule 4) |
| Unexpected financing cost | Fees, penalties or capitalised costs on a bond statement |
| Cash-flow deterioration | Net cash flow declining across consecutive periods, or crossing zero |
| Increasing vacancy | Vacancy days rising year on year, or an open vacancy exceeding an assumption |
| Property underperformance | Net yield below the strategy rule (§8) |
| Portfolio debt increasing | Total outstanding debt up without a corresponding acquisition |
| Acquisition capacity decreasing | Projected months-to-capacity rising across runs |
| Stale inputs | A valuation, statement or lease older than its configured freshness window → `REQUIRES REVIEW` |

Every warning states the figures behind it and the threshold it crossed, in the manner of K §8. Hedged
wording is required for anything projected — "projected", "approximately", "on the current assumptions"
— because a warning about a forecast is itself a forecast.

---

## 14. Portfolio lifecycle

PMD is the operational engine of the loop, not a stage in it:

```mermaid
flowchart TB
  opportunity["Potential acquisition"] --> pipAnalysis["PIP market analysis"]
  pipAnalysis --> decision["Purchase decision"]
  decision --> acquired["Property acquired"]
  acquired --> pmdRecord["PMD ownership record (property_uid)"]
  pmdRecord --> financing["Financing established (bond)"]
  financing --> lease["Tenant / lease"]
  lease --> income["Rental income"]
  income --> opex["Operating expenses"]
  opex --> repay["Bond repayments"]
  repay --> cashflow["Property + portfolio cash flow"]
  cashflow --> accumulate["Cash accumulation"]
  accumulate --> debtdown["Debt reduction"]
  debtdown --> equity["Increased equity"]
  equity --> capacity["Acquisition capacity"]
  capacity --> opportunity
  cashflow --> taxrefs["Reference envelopes to TAX"]
  capacity --> dsview["DS decision surface"]
```

PIP hands over at the point of purchase and keeps tracking the market independently. TAX and DS consume
from the loop without entering it.

---

## 15. Integration with TAX

### 15.1 What PMD publishes

PMD is authoritative for the property money facts TAX needs, and publishes them as reference envelopes
(E §4) with checksums, discoverable through the outbox (D §10):

| Published | Notes |
|-----------|-------|
| Rental income per property per period | Contractual and received, separately |
| Operating expenses per category per period | With their supporting documents |
| **Bond interest for the period** | The interest component only, split out by §4.2 |
| Bond capital repayments | Separate from interest, because their tax treatment differs entirely |
| Acquisition costs | The §3.1 breakdown, since some items are capital and some are not |
| Owned valuations | With basis and date |

### 15.2 What PMD must never do

- Decide deductibility, capital-versus-revenue treatment, or any tax consequence.
- Store a tax figure as its own fact.
- Duplicate or recompute a shareholder/director loan calculation. Those loans are **TAX's** system of
  record (C §3.1). Where such a loan funded a property, PMD may hold a reference for reporting, and
  nothing more.
- Adjust a PMD figure because a tax treatment changed. The arrow points one way.

### 15.3 How the boundary behaves

PMD says:

> Rental income = X. Operating expenses = Y. Bond interest = Z. Here is the evidence for each.

TAX says what X, Y and Z mean for tax, using its own versioned rules. When PMD corrects Y, the checksum
changes, TAX detects the mismatch on its next poll and moves the affected treatment to review rather than
silently following the new figure (C §6.2, E §4.1). That mechanism is unchanged by this document; PMD's
obligation is to define material fields per entity so the checksum is meaningful (§21.3).

---

## 16. Integration with PIP

Two systems, two perspectives, one `property_uid`:

| PIP says | PMD says |
|----------|----------|
| "The market believes this property is worth R1.3m." | "We purchased it for R1.1m and our recorded valuation is R1.25m." |
| "Listings in this complex advertise levies around R1,850." | "Our levy for September was R1,910, per the statement." |
| "Estimated rental R9,800." | "Contractual rental R9,500; received R9,500; tenant in place since March." |

Neither overwrites the other. PMD never writes an asking price or a market valuation; PIP never stores a
purchase price, a bond, a tenant or an expense (C §4.1, B §3.1–3.2). PMD resolves every property through
the registry before creating it, so both systems hang from the same uid (E §3).

**PMD does not reuse PIP's financial code.** `SaFinancialCalculator` and `DealEngineService` compute on
*market assumptions* stored in unvalidated `property.metadata`, with known defects (roadmap G18, G19).
They are correct enough for market screening and unsuitable as the basis of an owned-portfolio model.
PMD's engine is separate, computes on captured records, and no refactor of PIP's finance services forms
part of Phase 5.

Where the two disagree — our valuation against the market's — DS shows both with provenance rather than
picking a winner (C §4.2).

---

## 17. Financial calculation architecture

### 17.1 Deterministic domain services

| Service | Responsibility |
|---------|----------------|
| `AssumptionRepository` | Resolves versioned assumptions by entity and date; the only reader of the assumption tables; **throws** when none applies (§5.1) |
| `BondAmortisationEngine` | Reconstructs and projects the schedule; splits interest, capital, additional capital, advances (§4.2) |
| `BondReconciliationService` | Compares statements to the schedule and raises reconciliation items (§4.2 rule 4) |
| `PeriodBuilder` | Materialises historical, current and projected periods (§12) |
| `PropertyCashFlowEngine` | Gross → vacancy-adjusted → NOI → financing → net cash flow (§6) |
| `PortfolioEngine` | Single-entity aggregation, ratios, equity, debt position (§7) |
| `StrategyRuleEngine` | Evaluates configured rules to `HEALTHY` / `WATCH` / `WARNING` / `REQUIRES REVIEW` (§8) |
| `AcquisitionCapacityEngine` | Capital required, capital available, accumulation, months to capacity (§9) |
| `ScenarioEngine` | Applies modification sets over a base position; comparison output (§10) |
| `PerformanceMonitor` | The §13 detections |
| `WarningComposer` | Turns detections and statuses into the warning shapes in §13 and §19 |

None of these calls an LLM.

### 17.2 Properties of the code

Pure where practical (inputs in, figures out, no repository calls inside the maths); independent of
controllers and UI; unit tested with worked examples; free of literals for anything an assumption or a
strategy rule should supply.

### 17.3 Versioning and reproducibility

Every stored calculation records:

- the **calculation version** of each engine that produced it;
- the **assumption row ids** and **strategy rule row ids** it resolved (not merely their values);
- the input record ids and their checksums;
- the periods covered and the `as_of`.

When an algorithm changes, the version increments and the previous version is retained, so a figure
produced last year can be explained with the logic and the assumptions that produced it. **The meaning of
a historical calculation is never silently changed** — the same discipline K §16.3 imposes on tax
calculations, for the same reason: a number that cannot be re-derived cannot be defended.

---

## 18. Documents and evidence

PMD follows the existing evidence-first architecture (F, C §4.3): originals preserved unmodified, stored
by checksum, OCR treated as derived data, and every material financial record linked to the document that
supports it.

The financial evidence that matters here: bond statements, bank statements, lease agreements, rental
statements, levy statements, special-levy resolutions, municipal bills, insurance schedules, maintenance
invoices, purchase agreements, transfer and registration accounts, rate-change letters, valuation reports.

Two rules:

1. **No financial fact is created from AI output without evidence.** An OCR'd statement produces a
   *proposed* record a human confirms; it does not post a bond movement (§20).
2. Where the same document is also TAX evidence, TAX references the PMD document by checksum rather than
   storing a second copy (C §4.3).

---

## 19. Dashboard requirements

Five panels, each figure carrying its §11 label and its `as_of`.

| Panel | Contents |
|-------|----------|
| **Portfolio** | Total property value, total debt, total equity, total rental, total expenses, net cash flow, portfolio LTV, acquisition capacity |
| **Property** | Current value, bond balance, rental, expenses, cash flow, yield, equity, bond progress — with profitability and cash flow shown **side by side** (§6.1) |
| **Financing** | Total debt, interest cost, principal reduction, rate changes, upcoming repayments, unreconciled statements |
| **Forecast** | Cash position, debt position, projected equity, acquisition capacity, scenario comparison |
| **Warnings** | Negative cash flow, rate increases, expense anomalies, vacancy, special levies, strategy-rule violations, stale inputs |

Presentation rules: a bare number is not permitted for anything labelled `PROJECTED`, `ASSUMED`,
`WARNING` or `REQUIRES REVIEW`; every projection lists its assumptions; every ratio shows its numerator
and denominator on demand; an aggregate view names the entities it covers (§7.3).

---

## 20. What AI may explain, and may never decide

Extends [G](G-ai-architecture.md) §6 into this domain.

| AI may | AI must never |
|--------|---------------|
| Explain a computed figure in prose | Compute or adjust an amortisation figure, a balance, a yield or a cash-flow number |
| Summarise portfolio performance from figures it did not produce | Decide a strategy status, a warning, or whether the portfolio is healthy |
| Read a bond statement, levy statement or invoice and **propose** a record for human confirmation | Post a financial record, or confirm one |
| Draft the narrative around a scenario comparison | Choose a scenario, recommend a repayment strategy, or set an acquisition date |
| Identify documents or inputs that look missing or stale | Fill a missing input with an estimate, or resolve an assumption |
| Suggest that a figure warrants review | Change an assumption, a strategy rule, or a recorded value |

The rule of thumb: if the output is a rand amount, a date, a percentage or a status, deterministic code
produced it.

---

## 21. What Phase 5 must build

### 21.1 Database entities

| Group | Entities |
|-------|----------|
| Identity and access | `ownership_entities`, `entity_grants`, `users`, `persons`, `organisations` |
| Property | `properties` (with `property_uid`), `complexes` (owned view), `body_corporates`, `agm_records`, `property_documents` |
| Acquisition | `purchases`, `acquisition_costs`, `valuations` |
| Tenancy | `tenants`, `leases`, `lease_escalations`, `rental_invoices`, `rental_receipts`, `vacancies`, `arrears`, `tenant_deposits` |
| Operating | `expenses`, `expense_categories`, `maintenance_events` |
| Financing | `bonds`, `bond_rate_changes`, `bond_movements`, `bond_statements`, `amortisation_periods`, `bond_reconciliation_items` |
| Time series | `financial_periods` (property and entity grain, with period kind) |
| Configuration | `assumption_sets`, `assumptions`, `strategy_rules` — append-only, effective-dated |
| Outputs | `calculations` (version, inputs, resolved assumption ids, `as_of`), `scenarios`, `scenario_modifications`, `scenario_results`, `acquisition_capacity_projections`, `warnings` |
| Ecosystem plumbing | `documents`, `evidence`, `timeline_events`, `outbox_events` |

Every money and owned-property table carries a non-null `ownership_entity_id` (C §7.1).

### 21.2 Domain services

The eleven services in §17.1, each unit tested independently of HTTP.

### 21.3 API contracts

Following D throughout: `/api/v1` prefix, Laravel resource envelopes, paginated collections, the error
envelope with codes, decimal-string money with explicit `ZAR`, idempotency keys on machine writes,
OpenAPI at `docs/api/openapi-pmd.yaml`.

| Surface | Notes |
|---------|-------|
| Entities and grants | Self-service create, grant issue/revoke; ungranted ids 404 |
| Properties, purchases, valuations | Registry resolution before create |
| Leases, tenants, rental, expenses | Standard CRUD with evidence requirements |
| Bonds, statements, rate changes, schedule | Schedule is a read-only computed resource |
| Cash flow, portfolio, strategy, capacity | Read-only computed resources, each returning labels and assumptions |
| Scenarios | Create/compute/compare; never mutate actuals |
| `GET /changes` | The D §10 outbox, covering rental income, expenses, bonds, bond interest and valuations |
| Abilities | `pmd:read`, `pmd:write`, `pmd:admin`; TAX's existing service token carries `pmd:read` (D §4.2) |

Per-entity **material field lists** must be declared for every entity TAX references, so the checksum is
meaningful (E-Q3 for PMD): bond, bond statement, expense, rental receipt, valuation, purchase.

### 21.4 Migration requirements

PMD is greenfield against an empty `pmd` database, so the expand-migrate-contract discipline of
[I](I-migration-strategy.md) applies to nothing on day one — but three rules still hold: UUID keys on
`ownership_entities` from the first migration (E §5); no cross-database foreign keys, including to the
registry (E §3.5); and every append-only table constrained so history cannot be edited in place.

### 21.5 Testing requirements

| Guard | Asserts |
|-------|---------|
| **Amortisation correctness** | A reconstructed schedule matches a real bond statement to the cent |
| **Rate-period splitting** | A mid-period rate change produces the sum of segments, not an annual approximation (§4.2) |
| **Additional repayment** | An extra payment reduces principal and shortens the term, and is reported separately from the scheduled capital component |
| **Advance handling** | A re-advance increases principal and is never netted against a repayment |
| **Profitability vs cash flow** | The §6.1 worked example reproduces exactly: +R500 profit, −R900 cash flow |
| **Entity isolation** | The five assertions in §2.4, including that a cross-entity aggregate **fails closed** |
| **Projections never overwrite actuals** | A scenario run and a projection leave every `ACTUAL` row untouched (§10.2, §11.2) |
| **Assumption resolution throws** | A missing assumption raises rather than defaulting (§5.1) |
| **Reproducibility** | A stored calculation re-runs to the same cent after later assumption versions exist (§17.3) |
| **No tax logic in PMD** | No deductibility, no SARS value, no section 7C anywhere in the PMD namespace |
| **Boundary** | PMD never writes an asking price or a market valuation (C §6.3) |
| **Exit gate** | One real property captured end to end — purchase, bond, lease, twelve months of expenses — with net cash flow correct to the cent against a manual spreadsheet |

---

## 22. Open questions

| # | Question | Needs deciding by |
|---|----------|-------------------|
| L-Q1 | When a bond statement disagrees with the reconstructed schedule, is the statement the authoritative balance (schedule adjusts) or is the difference always a reconciliation item a human resolves? Leaning: the statement is authoritative for the **balance**, the schedule remains authoritative for the **split**, and the difference is always surfaced | Phase 5.5 |
| L-Q2 | May equity growth ever use a PIP market valuation when no PMD valuation exists for the period, clearly labelled? Currently no — §6 restricts equity movement to recorded valuations | Phase 5.8 |
| L-Q3 | Is the cash position modelled per ownership entity as a single balance, or per bank account? Per-account is more accurate and more capture work; per-entity may be insufficient for reserve rules | Phase 5.9 |
| L-Q4 | Do assumption sets belong to an ownership entity, to a user, or to the installation? Per-entity is proposed, but a user with several entities will want a default set | Phase 5.6 |
| L-Q5 | Does PMD need a `GET /changes` consumer of its own — e.g. following PIP valuations or listing events for owned properties — or is it purely a publisher? | Phase 5.12 |
| L-Q6 | How are jointly owned properties modelled: a share percentage on the ownership link, or a dedicated joint-ownership entity? Affects every aggregate in §7 | Phase 5.3 |
| L-Q7 | Is a disposal (sale) in scope for the first cut? The lifecycle in §14 ends at re-acquisition; a sale closes bonds, realises equity and has capital-gains consequences TAX owns | Phase 5 review |
| L-Q8 | Should the acquisition-capacity engine model bank affordability at all — even as a stated assumption — or remain strictly a capital-accumulation projection (§9.3)? | Phase 5.10 |
