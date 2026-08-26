# Changelog — PMD (Property Management Domain)

The **property management** subsystem of the PropertySystem ecosystem
(owned stock, bank bonds, rent, expenses, and the deterministic financial
engine over them).

This file records **what has actually been done** — features, fixes and schema
changes that exist in code — not planned work. Companion to
[`docs/ROADMAP.md`](../docs/ROADMAP.md) Phase 5 and
[`docs/architecture/L-pmd-financial-engine.md`](../docs/architecture/L-pmd-financial-engine.md).

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

---

## [Unreleased]

### Added
- **Owned-stock SPA.** Amber shell on port 5176: entities, properties, complexes
  (body corporates and AGMs), bonds and amortisation, money, tenants (contractual
  vs received rental), people, documents, review queue, what-if scenarios, settings
  and admin users.
- **Acquisition costs on the property.** `purchase_id` and `acquisition_costs` on
  the property resource; yields use total acquisition cost, not purchase price.
- **Five scenario families.** Bond, rental, interest (`rate_bps` recomputes
  amortisation in memory), expense and acquisition (`required_capital` is a
  one-off and is not mixed into NOI). A scenario run never persists a rate change.
- **Month picker** on Home and property cash flow so a historical month can be
  inspected rather than only "today".
- **Occupancy vs arrears.** Vacancy is a dated empty-unit range, prorated;
  unpaid occupied rent is arrears. A fee on a bond does not change interest.
- **Live L §13 warnings.** Dashboard detections are assembled from captured
  records (special levies, rate changes, vacancy days, trailing expense
  baselines). Missing history skips the detection instead of inventing zeros.
- **Twelve-month cash flow and annual roll-up.** Pinned 2026 vectors; annual
  figures are the sum of months, never independently computed.
- **Other property income, municipal tax, bad-debt write-off, deposit interest.**
- **Received rental is a separate figure.** Vacancy-adjusted rental subtracts only
  explicit write-offs (L §6), not unpaid occupied rent. Contractual and received
  never substitute. Rental-below-expectation warnings compare received to
  contractual.
- **Scenario compare.** `GET /scenarios/{left}/compare/{right}` refuses unless both
  share property, entity and period.
- **Annual roll-up, PIP adopt, other-income list, expense documents** on the SPA.
- **Acquisition capacity** is resolved from versioned assumptions. GET `/capacity`
  returns 422 `missing_assumption` rather than accepting client-supplied cash.
- **Strategy statuses** on the dashboard name the actual and the threshold. Grants
  can be issued by email and revoked from the entity page.

- **Document kinds are a catalogue (L §18).** Uploads validate against bond/bank/lease/rental/levy/special-levy/municipal/insurance/maintenance/purchase/transfer/rate-change/valuation/other. Printable text with an amount and date proposes a record; it never posts.
- **Ownership transfer and empty-entity delete.** The previous owner is demoted to admin. Delete 422s while owned stock remains.
- **Assumption copy.** `POST /assumptions/copy` writes new rows onto the destination entity. Entities never share a set.
- **Bond remaining term.** `GET /bonds/{id}/schedule` returns `remaining_months` counted from the day after `through`. Months without a captured instalment are synthesised as `PROJECTED` and are not persisted as movements.
- **Lease rent in force.** Escalations are append-only. The original contractual rent on the lease row is never mutated.
- **OCR reject.** `POST /proposed-records/{id}/reject` does not create an actual. Already-decided proposals 409.
- **Dashboard DSR.** Portfolio panel exposes `debt_service_bps` with payment/NOI numerator and denominator.

### Changed
- **Local compose registry.** The PMD API container does not treat `127.0.0.1` as PIP; it mints a
  property uid unless `PMD_REGISTRY_URL` is set to a reachable registry.
- Money remains **bigint cents** in PostgreSQL and decimal strings plus `ZAR` on
  the wire. ROADMAP 5.0 no longer describes decimal columns.
