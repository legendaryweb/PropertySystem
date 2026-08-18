# Data Pipeline & Cron Sources — Live SARS / Property Data

**Issue:** POPS-26 — RESEARCH: data pipeline + cron sources for live SARS/property data (K §14, Phase 8)
**Author:** Sally (tax & property research)
**Prepared:** 2026-08-18
**Status:** Research only — no code changes.

---

## Purpose

Design research for the live-data pipeline that feeds PropertySystem/PIP (K §14 daily source-change check, Phase 8 property-listing discovery). This document identifies:

1. SARS web sources that can be checksummed/scraped for the daily change check
2. Official interest-rate sources (SARB repo rate + SARS official rate for s7C)
3. Where annual Budget bracket/rate changes get gazetted and how to detect them
4. Property-listing sources for Centurion and their legal posture
5. A recommendation for how Hermes cron + PIP outbox should feed data **without fabricating anything**

**Ground rule (from POPS-25/26):** every value entering the system must come from an authoritative source (sars.gov.za, Government Gazette, SARB, Treasury, the Act) and every row must carry source URL + retrieval date + evidence. No fabricated data.

---

## 1. SARS web sources for the daily source-change check (K §14)

### 1.1 Candidate URLs (all verified reachable on 2026-08-18)

| # | URL | What it contains | Change signal |
|---|-----|------------------|---------------|
| S1 | https://www.sars.gov.za/tax-rates/ | Tax Rates hub; "Last Updated" footer (26/02/2026 at verification) | Footer timestamp + body hash |
| S2 | https://www.sars.gov.za/tax-rates/income-tax/rates-of-tax-for-individuals/ | PIT brackets (2027, 2026, ...), rebates, thresholds | Table content hash |
| S3 | https://www.sars.gov.za/tax-rates/income-tax/companies-trusts-and-small-business-corporations-sbc/ | Company 27%, trust 45%, SBC tables | Table content hash |
| S4 | https://www.sars.gov.za/tax-rates/transfer-duty/ | Transfer duty tables 2022–2027 (0% → 13%) | Table content hash |
| S5 | https://www.sars.gov.za/tax-rates/employers/tax-deduction-tables/ | PAYE deduction tables | Page content hash |
| S6 | https://www.sars.gov.za/tax-rates/other-taxes/ | VAT, donations tax, estate duty, STT, SDL, UIF, etc. | Page content hash |
| S7 | https://www.sars.gov.za/legal-counsel/legal-counsel-publications/tables-of-interest-rates/ | Tables 1–3 index; per-table "updated on <date>" | Footer + per-table date |
| S8 | https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/ | Official rate of interest full history; current rate + repo linkage note | Table rows (DATE FROM / DATE TO / RATE) |
| S9 | https://www.sars.gov.za/legal-pub-irt-01-interest-rates-table-1/ | Interest on outstanding taxes / refunds (10.25% p.a. from 1 Mar 2026 at verification) | Table rows |
| S10 | https://www.sars.gov.za/legal-pub-irt-02-interest-rates-table-2/ | Interest on credit amounts (s89quat(4)) | Table rows |
| S11 | https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/ | Budget hub; links to Budget Speech, tax guides, Budget FAQ | "Last Updated" + link list |
| S12 | https://www.sars.gov.za/about/sars-tax-and-customs-system/budget/budget-2026-frequently-asked-questions/ | Budget 2026 FAQ (all headline figures) | Content hash |
| S13 | https://www.sars.gov.za/media/media-releases/ | Media release list (2026) | New release titles/dates |
| S14 | https://www.sars.gov.za/sitemap_index.xml | WordPress sitemap with per-sitemap `lastmod` timestamps (updated daily ~07:00–16:00 SAST) | `lastmod` values |
| S15 | https://www.sars.gov.za/legal-counsel/secondary-legislation/ | Secondary legislation hub (all GG-published notices/regulations) | Content hash |
| S16 | https://www.sars.gov.za/legal-counsel/primary-legislation/ | Primary legislation hub (Act-level) | Content hash |

**Notes on stability / behaviour (observed 2026-08-18):**
- sars.gov.za is a WordPress + Elementor site behind nginx. **robots.txt returns 404** — i.e. no robots restrictions are declared, but this is *not* a licence; be polite and low-volume.
- Sitemap (S14) is the cheapest "did anything change" probe: each sub-sitemap carries a `lastmod`; a daily fetch of `sitemap_index.xml` plus the sub-sitemaps' `lastmod` timestamps detects content publishes without hashing every page.
- Pages carry an explicit `Last Updated` footer timestamp (e.g. S1: 26/02/2026; S7: 20/07/2026; S8: 1 June 2026). Checksumming the visible text + footer gives a precise change signal.
- S8 (Table 3) is the highest-value single page for tax-rate integrity: it is SARS's own machine-readable-ish history of the official rate, including the repo-rate linkage note.
- Archive pages (e.g. https://www.sars.gov.za/tax-rates/archive-tax-rates/) exist for history; no need to poll them.

### 1.2 Practical polling approach (Hermes cron)

- **Schedule:** one daily job (e.g. `0 6 * * *` SAST / `0 4 * * *` UTC), well inside Hermes cron's 3-minute hard interrupt per run (see §5).
- **Probe order (cheap → expensive):**
  1. Fetch S14 sitemap index; read `lastmod` of `page-sitemap*.xml`, `latest_news-sitemap*.xml`, `media_release-sitemap*.xml`, `faq-sitemap*.xml`. If unchanged vs stored, skip hashing (no-change path is one request).
  2. If any sitemap `lastmod` changed, fetch the affected pages and compute SHA-256 of the normalised text (strip whitespace/HTML tags).
  3. Always hash the high-value pages (S1, S7, S8, S12) regardless — their `lastmod` timestamps have occasionally lagged.
  4. On hash change: store the diff, extract the changed table rows, and write an event to the outbox (see §5).
- **State:** a small JSON/SQLite state file (`last_checksum` per URL, `lastmod` per sitemap, `last_retrieved_at`). The job is idempotent — re-running is safe.
- **Failure handling:** fetch failure → record `status: fetch_failed` with timestamp; **never** carry forward an old value as if fresh. A single transient failure should not raise an alert; two consecutive failures on the same source should.
- **Rate limiting / etiquette:** max ~25 requests/day to sars.gov.za total, one User-Agent header identifying the tool, respect any 429/503 backoff. This volume is trivial for SARS's nginx front end.

---

## 2. Official interest rate: SARB repo rate + SARS official rate (s7C)

### 2.1 SARS official rate of interest (used by s7C, fringe benefits, etc.)

- **Definition:** "official rate of interest" in s1(1) Income Tax Act 58 of 1962 is the rate determined by the Minister of Finance **by notice in the Government Gazette** (SARS glossary confirms this).
- **In practice SARS maintains a single canonical table:** https://www.sars.gov.za/legal-pub-irt-03-interest-rates-table-3/ (S8).
  - **Current value (verified 2026-08-18):** **8.00%** from 1 June 2026 "until change in Repo rate" (was 7.75% for 1 Dec 2025 – 31 May 2026).
  - **Linkage rule (stated on the page):** official rate = **repo rate + 1%**, applied from the **first day of the month following** the date the new repo rate comes into operation.
- The index page S7 shows "updated on 1 June 2026" for Table 3 — a clean change signal.
- The legal instrument is the Ministerial GG determination; the **practical, pollable source is S8** (SARS maintains it and it carries the full history back to 1985, which is invaluable for retrospective calcs).

### 2.2 SARB repo rate (policy rate)

- **Official page:** https://www.resbank.co.za/en/home/what-we-do/statistics/key-statistics/current-market-rates (verified; the older URL without `key-statistics/` now 404s — use the `key-statistics` path).
- **MPC statements (authoritative announcement):** https://www.resbank.co.za/en/home/publications/publication-detail-pages/statements/monetary-policy-statements/ — URL pattern `.../2026/july`, `.../2026/march`, etc. The July 2026 statement (verified) shows "Current SARB Policy Rate (SPR) 7% … Next due: 23 September 2026".
- **Cadence:** MPC meets **8 times a year** (roughly every 6–7 weeks; 2026 dates observed: Jan, Mar, May, Jul, next 23 Sep 2026). The repo rate is announced on the meeting day and generally takes effect on the **first day of the following month** (e.g. repo change 29 May 2026, effective 1 June 2026).
- **IMF SDDS page** (https://dsbb.imf.org/sdds/dqaf-base/country/ZAF/category/INR00) confirms the dissemination standard: repo rate published same-day on the SARB site; monthly data via SARB "Monthly Release of Selected Data".

### 2.3 Poll cadence recommendation

- SARS official rate (S8): **daily** (covered by the K §14 daily check). It only changes when the repo changes, but SARS may update the page a few days after the MPC date, so daily hashing is the robust choice.
- Repo rate / SPR: **daily** read of the SARB Current Market Rates page, plus a **targeted check after each MPC date** (8 scheduled dates/year — maintain a calendar list) against the MPC statement page. Practical: the daily job fetches both SARB pages; MPC-statement URL pattern means a new statement URL appears ~8×/year and is picked up by hashing the statement index.
- Note for the PIP engine: because the official rate is month-granular ("first day of the month following repo change"), any computation must store the **effective date range** of the rate, not just today's value.

---

## 3. Budget refresh: where annual bracket/rate changes get gazetted

### 3.1 The legal path

1. **Budget Speech** tabled in Parliament — 2026: **25 February 2026** (Minister Godongwana). Usually mid/late February; the 2025 speech was unusually delayed to May (21 May 2025).
2. Tax proposals become law via:
   - **Annual "Rates and Monetary Amounts" Act** (e.g. Rates and Monetary Amounts Act 3 of 2026 — per POPS-25 research, GG 54446) — sets brackets, rebates, thresholds, transfer duty, interest/donations amounts.
   - **Taxation Laws Amendment Acts** and **Tax Administration Laws Amendment Acts** (two per year, generally).
3. **Promulgation in the Government Gazette** (GG), typically **January–March** of the year, with most rate changes **effective 1 March** (income tax year start) or **1 April** (transfer duty, per SARS transfer-duty page: "2027 (With effect from 1 April 2026)").

### 3.2 Where gazettes are published (verified 2026-08-18)

| Source | URL | Notes |
|--------|-----|-------|
| **Government Printing Works (GPW)** — official publisher | https://gpw.gov.za/government-gazettes/ (+ `https://gpw.gov.za/egazettes/`, year-range pages e.g. `https://gpw.gov.za/government-gazettes-4/` for 2025–2028) | Official; gov.za FAQ states **registration is required** to download gazettes. Machine-friendliness: moderate; PDF-per-gazette. |
| **gov.za documents mirror** | https://www.gov.za/documents (e.g. https://www.gov.za/documents/notices) | Drupal listing of gazette documents with GG numbers (e.g. "G. 55022 … 17 July 2026" observed). Searchable; good for detecting new gazette items. robots.txt: Drupal standard, documents paths allowed. |
| **National Treasury budget page** | https://www.treasury.gov.za/budget/ and https://www.treasury.gov.za/documents/national%20budget/2026/default.aspx | Budget docs, Budget Review, speech PDF (`.../2026/speech/speech.pdf`). |
| **SARS Budget hub + FAQ** | S11, S12 | SARS's own digest; S11 links the speech + tax guides; S12 carries the FAQ figures. |
| **SARS Secondary Legislation hub** | S15 | Confirms "secondary legislation … published in the Government Gazette"; lists Income Tax Notices etc. |
| **PMG weekly roundup** | https://pmg.org.za (blog posts "From the Government Gazette and Media Statements") | Secondary/contextual; useful cross-check, not authoritative. |

### 3.3 Detection approach (no GG RSS exists)

- **There is no official RSS feed for the Government Gazette** (none published by GPW or gov.za as of verification). greengazette.co.za — the popular private mirror — **is no longer usable: it has been repurposed into a lottery/spam site (verified 2026-08-18). Do not build on it.**
- Practical detection = **cascade of cheap signals**:
  1. **SARS Tax Rates hub (S1) "Last Updated" + hash** — SARS updates it on/just after Budget day (observed 26/02/2026 for the 2026 Budget).
  2. **SARS Budget hub (S11) hash** — new links appear (tax guide PDFs, FAQ).
  3. **gov.za documents search** (weekly): query `site:gov.za "Rates and Monetary Amounts"` or search documents by "Taxation Laws Amendment" / gazette numbers — new GG notices appear there.
  4. **GPW gazette page** (weekly): new gazette numbers on https://gpw.gov.za/government-gazettes-4/; registration may be needed for PDF download, but the *listing* is public.
  5. **National Treasury budget page** (daily in Feb, weekly otherwise).
- Cadence: **daily in January–March** (rates-act season), **weekly** the rest of the year. The SARS hashes (S1/S11) cover this automatically if the daily K §14 job always runs.

---

## 4. Property-listing discovery (Phase 8 / G9): Centurion candidates & legal posture

### 4.1 Candidate sources (all verified reachable 2026-08-18)

| Source | Centurion URL(s) | robots.txt posture | Terms / API | Legal posture |
|--------|------------------|--------------------|-------------|---------------|
| **Property24** | https://www.property24.com/for-sale/centurion/gauteng/3 ; https://www.property24.com/houses-for-sale/centurion/gauteng/3 | Listing/search pages allowed; `advanced-search` paths, agent zones, handlers **disallowed**; sitemap: https://www.property24.com/sitemap/Index | T&C **prohibit** "any robot, spider, other automatic device or manual process to monitor or copy any part of the website" and copying content without written permission. **No public API.** Commercial data product exists (see 4.3). | Bulk scraping = **contract breach**. Site is bot-protected in practice. |
| **Private Property** | https://www.privateproperty.co.za/houses-for-sale/centurion/32 ; https://www.privateproperty.co.za/for-sale/gauteng/centurion/32 | Listing pages allowed; portal internals disallowed; sitemap index: https://www.privateproperty.co.za/SiteMap/sitemap-index.xml | T&C clause 8.6 **explicitly prohibits** "data mining, data harvesting, data extracting or any other similar activity"; also restricts republication (cl 8.1) and deep-linking (cl 6.3, written consent). **No public API.** | Bulk scraping = **contract breach**. |
| **Agency sites (secondary)** | e.g. https://www.seeff.com/results/all/all/centurion/ (verified, ~593 props); also Remax, Jawitz, Pam Golding, Rawson, Chas Everitt, Harcourts, Just Property, eXp, Leadhome | Varies; mostly permissive for normal browsing | Each has own T&C; most prohibit automated extraction too. | Low-volume manual-style lookups are the practical norm; bulk automation still a breach risk. |
| **Property24 Property Data (paid)** | https://www.property24.com/products/property-data | n/a (product) | **Official licensed data route**: 9M+ properties; transfers, sectional scheme, area reports. Bronze R375/mo, Silver R674/mo, Gold R946/mo (2026-08-18). | **Licensed** — the compliant way to get transfer/value data. |
| **DeedsWeb (deeds.gov.za)** | https://www.deeds.gov.za | — | Public transfer/property records portal; registration required; search quotas. | Official; fine for occasional lookups; not designed for bulk. |
| **Commercial data providers** | Lightstone, Hometrack (Property24's data arm), PayProp (rental), TPN (tenant data) | — | Paid APIs/data feeds. | The sanctioned route for structured property/rental data at scale. |

### 4.2 Legal scraping posture (informative; not legal advice)

- **South African law does not have a specific "web scraping" statute.** The relevant risk areas:
  - **Contract:** Property24 and Private Property T&Cs expressly prohibit automated monitoring/copying and data mining. Breach exposes the operator to civil claims (and in extreme cases access-blocking/legal letters).
  - **ECTA 25 of 2002, s86:** unauthorised access to a computer system (aggravated where security measures are bypassed). **Bypassing bot-protection (Cloudflare-style) or rate-limit evasions materially raises risk** from a T&C matter to a potential ECTA offence.
  - **Copyright Act 98 of 1978:** databases/compilations attract copyright; wholesale copying of listing content infringes.
  - **POPIA:** mostly relevant if personal information (e.g. names/contact details of individuals) is processed; aggregated listing attributes (price, beds, baths, levy) are generally not personal information of identifiable persons.
- **Recommended posture:**
  - **Do not bulk-scrape the two portals.** Use the `property-research` skill workflow: `web_search`-driven discovery with site operators, char-limited extraction of a handful of promising listing pages per day, manual-style volume. This stays in normal-browser territory and keeps the evidence trail (URL + retrieval date) without wholesale copying.
  - For **transfers/values** (long-run), use the **Property24 Property Data subscription** or a commercial provider — this is the licensed alternative and the price point (R375/mo bronze) is negligible for the portfolio.
  - For **rental evidence**, use public "to rent" search results via the same low-volume search workflow; do not harvest agent contact details at scale.
  - Keep a **robots.txt policy check** in the crawler config: each domain's fetched robots.txt is stored with the retrieval date, and the pipeline refuses paths disallowed at the time of retrieval (records `status: robots_disallowed` instead of fetching).
  - If the project later wants structured bulk data, engage the portal's commercial/licensing team rather than circumventing controls.

### 4.3 Centurion-specific notes

- Property24 area ID for Centurion: `/3` (Gauteng); Private Property suburb ID: `/32`.
- Darren's criteria (R1m–R1.6m; 2–3 bed / 2 bath; standing house in a security estate; single estate levy only) map to filtered searches on both portals — filter parameters are visible in the search URLs, but use them via normal page loads, not the disallowed `advanced-search` endpoints.
- Estate-specific listings (e.g. Amberfield Glen etc.) often appear on agency sites with lower bot protection; the daily discovery pass should include 2–3 agency-site search URLs for Centurion as well as the portals.

---

## 5. Recommendation: Hermes cron + PIP outbox (no fabricated data)

### 5.1 Hermes cron mechanics (verified against hermes-agent skill, 2026-08-18)

- Cron is durable via the `cronjob` tool / `hermes cron` CLI (`list`, `add`, `edit`, `pause`, `resume`, `run`, `remove`).
- Schedules: "every" phrases (`every monday 9am`), 5-field cron (`0 4 * * *`), durations, or ISO timestamps.
- **`script` pre-run with `no_agent=True`** makes a cron job run a plain script — ideal for the deterministic daily fetch/checksum pass (no LLM tokens burned, no fabrication risk).
- **`context_from`** chains job output into a follow-up job — e.g. "only when the watcher reports a change, run the review job".
- **Hard interrupt: 3 minutes per cron run.** The daily pass in §1.2 (≈25 small HTTP fetches + SHA-256) fits comfortably; bulk listing crawls do **not** fit and should never be cron-driven.

### 5.2 Recommended job design

**Job A — `sars-source-watch` (daily, `no_agent=True` script)**
- Fetches: SARS watchlist (§1.1), SARB current-market-rates + MPC statement index, Treasury budget page, gov.za documents notices page, GPW gazette listing page.
- For each source: normalise → SHA-256 → compare to stored hash; store `{source_url, retrieved_at_utc, sha256, http_status, lastmod_or_footer}` in state file/DB.
- On change (or new sitemap `lastmod`): write a **change event row** to the outbox (schema below) including a bounded raw snippet (evidence) and the source URL.
- On fetch failure: write `status: fetch_failed` row; no value columns populated.
- Output: one-line summary per source (OK / CHANGED / FAILED). Cron delivery lands in the configured channel; quiet on no-change days (only summary, no noise).

**Job B — `pipeline-review` (agent job, triggered by change events via `context_from`, or manual)**
- Reads new outbox rows, fetches the changed page, extracts the authoritative values (bracket tables, rates, thresholds), and writes **verified** rows only after cross-checking the source (e.g. Table 3 vs SARB repo page; SARS Tax Rates page vs Budget FAQ).
- Marks each row `status: verified` with `verified_by` + `verified_at`.
- **No fabrication rule:** if the changed content cannot be parsed or cross-checked, the row stays `pending_review` and a human is pinged — never an inferred value.

**Job C — `listing-watch` (daily or every 6h, low volume)**
- Runs the `property-research` workflow against Centurion search URLs (portals + 2–3 agency sites): web_search snippets → char-limited extracts of top candidates → append candidate rows to the outbox with `{source_url, retrieved_at_utc, title, price, beds, baths, levy, rates, listing_status}` and a hash for dedupe.
- Respects robots.txt policy (refuses disallowed paths, records status) and keeps volume human-scale (≤20 pages/day).
- Listing data is **evidence-tagged, not asserted**: every row carries source + retrieval date; the PIP UI shows staleness.

### 5.3 Outbox row contract (every row, no exceptions)

```text
source_name        e.g. sars.gov.za / resbank.co.za / property24.com
source_url         exact URL fetched
retrieved_at_utc   ISO-8601 UTC timestamp of the fetch
sha256             checksum of normalised content (evidence)
http_status        e.g. 200 / 404 / 503
effective_date     date range the value applies from (where the source states it)
value              parsed value (NULL on failure)
unit               e.g. %, R, R/year, R/month
evidence           bounded raw snippet / table excerpt
status             fetch_failed | pending_review | verified | rejected | stale
verified_by        agent/human id (only when status=verified)
verified_at        timestamp (only when status=verified)
```

**Invariants:**
1. **Every row must carry source + retrieval date.** No row is ever written with a value but no provenance.
2. **Fetch failure ≠ stale value.** If today's fetch fails, the row says so; PIP must not reuse yesterday's value and label it fresh. A value is only "current" for the window between its own `retrieved_at` and the next successful fetch.
3. **Checksums are the anti-fabrication backstop:** a value is only accepted if it appears in the source snapshot whose SHA-256 is stored.
4. **Review gate:** automated extraction can populate `pending_review`; only the review step (agent or human) sets `verified`.
5. **Audit trail:** keep raw snapshots (e.g. `data/raw/<source>/<date>.html`) — cheap, and it lets anyone re-verify any historical figure (e.g. "what did SARS say the official rate was on 15 Jan 2026?").

### 5.4 What NOT to do (learned during this research)

- ❌ Do not build on greengazette.co.za — domain repurposed as lottery spam (verified 2026-08-18).
- ❌ Do not bulk-scrape Property24/Private Property or bypass their bot protection — contract breach + potential ECTA s86 exposure.
- ❌ Do not infer tax values from memory or secondary blogs; SARS pages + GG + SARB + Treasury only.
- ❌ Do not run heavy crawls inside cron (3-minute interrupt) — split into script jobs and bounded manual review passes.

---

## Appendix A — Verification log (retrieval date 2026-08-18)

All URLs above were fetched and checked on 2026-08-18 (UTC) by the author. Key confirmations:

- SARS `robots.txt` → 404 (none declared); gov.za robots.txt = standard Drupal; Property24 & Private Property robots.txt fetched and parsed (see §4.1).
- SARS Tables of Interest Rates (S7) footer: "updated on 20 July 2026" for Tables 1 & 2, "updated on 1 June 2026" for Table 3; Table 3 current rate **8.00% from 1 June 2026**, rule = repo + 1%, effective first day of month after repo change.
- SARB July 2026 MPC statement: SPR **7%**, next MPC **23 September 2026**; Current Market Rates page lives at `.../statistics/key-statistics/current-market-rates` (the shorter path 404s).
- Budget 2026: Speech 25 Feb 2026 (treasury.gov.za `documents/national budget/2026/speech/speech.pdf`); SARS Budget hub links tax guides + FAQ; transfer duty unchanged for 2027 (effective 1 Apr 2026) per SARS S4.
- Rates and Monetary Amounts Act 3 of 2026 (GG 54446) — cross-referenced from sibling POPS-25 research pack; confirm GG number when archiving.
- Property24 Property Data pricing: Bronze R375 / Silver R674 / Gold R946 per month (product page, 2026-08-18).
- greengazette.co.za root now serves UK49s lottery content — **do not use**.

## Appendix B — Suggested initial watchlist (cron config sketch)

```text
daily 04:00 UTC (no_agent script):
  sars:      S1, S2, S3, S4, S7, S8, S11, S12, S14
  sarb:      current-market-rates, mpc-statement-index (2026/july etc.)
  treasury:  budget page
  gov.za:    documents/notices
  gpw:       government-gazettes listing
weekly 06:00 UTC (no_agent script):
  property:  property24 centurion for-sale + houses-for-sale (low volume),
             privateproperty centurion houses-for-sale,
             seeff centurion results
on-change (agent job):
  review outbox → extract + cross-check → verified rows; ping human on ambiguity
```
