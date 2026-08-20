<?php

namespace App\Services;

use App\Domain\Tax\DonationsAllowanceTracker;
use App\Domain\Tax\LabelledFigure;
use App\Domain\Tax\LoanForecastSegment;
use App\Domain\Tax\Money;
use App\Domain\Tax\Section7cEngine;
use App\Domain\Tax\Section7cInput;
use App\Domain\Tax\TaxHealthSummary;
use App\Domain\Tax\TaxWarning;
use App\Domain\Tax\ThresholdEngine;
use App\Domain\Tax\ValueLabel;
use App\Domain\Tax\WarningComposer;
use App\Models\TaxLoan;
use App\Models\TaxProfile;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Assembles a profile's tax-health summary (K §17) from persisted loans and
 * the deterministic engines. Every figure carries a value label (K §18) and
 * every warning is hedged (K §13.6).
 *
 * Connected-person status is not yet programmatically determinable from the
 * captured data, so section 7C figures are surfaced as REQUIRES REVIEW rather
 * than assumed (K §6.3). Income/expense-driven panels (interest, company tax,
 * investment capacity) require captured money facts and stay deferred with
 * the plan (K §12, PMD integration).
 */
final class TaxHealthService
{
    public function __construct(
        private readonly LoanForecastService $forecast,
        private readonly Section7cEngine $section7c,
        private readonly DonationsAllowanceTracker $donations,
        private readonly ThresholdEngine $threshold,
        private readonly WarningComposer $warnings,
    ) {}

    public function summarise(TaxProfile $profile, DateTimeImmutable $asOf): TaxHealthSummary
    {
        $entity = $profile->entity;
        $type = $entity->type;
        $taxYearLabel = $profile->taxYear->label ?? 'current';

        $yearStart = $profile->effectiveStartDate();
        $yearEnd = $profile->effectiveEndDate();

        $figures = [];
        $warnings = [];

        if ($yearStart !== null && $yearEnd !== null) {
            $this->composeSection7c(
                $entity->id,
                $type,
                $taxYearLabel,
                $asOf,
                DateTimeImmutable::createFromInterface($yearStart),
                DateTimeImmutable::createFromInterface($yearEnd),
                $figures,
                $warnings,
            );
        }

        if ($type === 'business') {
            $this->composeBusinessPanel($entity->id, $figures);
        }

        return new TaxHealthSummary($type, $taxYearLabel, $asOf->format('Y-m-d'), $figures, $warnings);
    }

    /**
     * @param  list<LabelledFigure>  $figures
     * @param  list<TaxWarning>  $warnings
     */
    private function composeSection7c(
        string $entityId,
        string $type,
        string $taxYearLabel,
        DateTimeImmutable $asOf,
        DateTimeImmutable $yearStart,
        DateTimeImmutable $yearEnd,
        array &$figures,
        array &$warnings,
    ): void {
        $deemedTotal = 0;
        $reviewReason = null;

        foreach ($this->lenderLoans($entityId) as $loan) {
            $segments = $this->yearSegments($loan, $yearStart, $yearEnd);

            if ($segments === []) {
                continue;
            }

            $result = $this->section7c->calculate(new Section7cInput(
                segments: $segments,
                contractualRateBps: $loan->rate_bps,
                connectedPerson: null, // never assumed (K §6.3)
            ));

            $deemedTotal += $result->deemedDonationCents;
            $reviewReason ??= $result->reviewReason;
        }

        $figures[] = new LabelledFigure(
            key: 'section_7c_deemed_donation',
            label: $reviewReason !== null ? ValueLabel::RequiresReview : ValueLabel::Calculated,
            cents: $deemedTotal,
            wording: $reviewReason,
        );

        if ($reviewReason !== null) {
            $warnings[] = $this->warnings->requiresReview($reviewReason);
        }

        // The donations allowance is a natural-person allowance (K §7.2).
        if ($type === 'personal') {
            $donation = $this->donations->assess($taxYearLabel, $asOf, $deemedTotal);

            $figures[] = new LabelledFigure('annual_donations_exemption', ValueLabel::Calculated, $donation->annualExemptionCents);
            $figures[] = new LabelledFigure('donations_exemption_available', ValueLabel::Calculated, $donation->availableExemptionCents);
            $figures[] = new LabelledFigure('taxable_donation', ValueLabel::Calculated, $donation->taxableDonationCents);

            $band = $this->threshold->assess($deemedTotal, $donation->annualExemptionCents);
            $figures[] = new LabelledFigure(
                key: 'donations_exemption_utilisation',
                label: ValueLabel::Calculated,
                text: $band->status->value,
                wording: $band->wording('section 7C deemed donation', 'annual donations exemption'),
            );

            if ($deemedTotal > 0) {
                $warnings[] = $this->warnings->section7cExposure($deemedTotal, $donation->annualExemptionCents, $taxYearLabel);
            }
        }
    }

    /**
     * @param  list<LabelledFigure>  $figures
     */
    private function composeBusinessPanel(string $entityId, array &$figures): void
    {
        $balance = TaxLoan::query()->where('borrower_entity_id', $entityId)->sum('principal');

        $figures[] = new LabelledFigure(
            key: 'shareholder_loan_balance',
            label: ValueLabel::Calculated,
            cents: Money::toCents((string) $balance),
        );
    }

    /**
     * @return list<LoanForecastSegment>
     */
    private function yearSegments(TaxLoan $loan, DateTimeImmutable $yearStart, DateTimeImmutable $yearEnd): array
    {
        $loanStart = DateTimeImmutable::createFromInterface($loan->start_date->toDateTime());

        if ($loanStart >= $yearEnd) {
            return [];
        }

        if ($loan->maturity !== null) {
            $maturity = DateTimeImmutable::createFromInterface($loan->maturity->toDateTime());
            if ($maturity <= $yearStart) {
                return [];
            }
        }

        $forecast = $this->forecast->forecast($loan, $yearEnd);

        $segments = [];
        foreach ($forecast->segments as $segment) {
            $from = max($segment->from, $yearStart);
            $to = min($segment->to, $yearEnd);

            if ($to <= $from) {
                continue;
            }

            // The balance is constant across the clipped sub-interval; the
            // interest figure is recomputed by the 7C engine, so zero here.
            $segments[] = new LoanForecastSegment($from, $to, $segment->balanceCents, 0);
        }

        return $segments;
    }

    /**
     * @return Collection<int, TaxLoan>
     */
    private function lenderLoans(string $entityId)
    {
        return TaxLoan::query()
            ->where('lender_entity_id', $entityId)
            ->with('movements')
            ->get();
    }
}
