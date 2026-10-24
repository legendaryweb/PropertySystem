<?php

namespace App\Services;

use App\Domain\Tax\LineCatalogue;
use App\Domain\Tax\LineDirection;
use App\Domain\Tax\LineStatus;
use App\Domain\Tax\TaxpayerFacts;
use App\Domain\Tax\ValueLabel;
use App\Domain\Tax\YearEndEstimate;
use App\Domain\Tax\YearEndEstimateEngine;
use App\Domain\Tax\YearEndEstimateInput;
use App\Domain\Tax\YearEndLine;
use App\Models\TaxLineItem;
use App\Models\TaxProfile;
use DateTimeImmutable;

/**
 * Loads confirmed (and optionally proposed) lines for a profile and runs the
 * domain engine. Unconfirmed lines never enter the arithmetic; they only
 * change the value label.
 */
final class YearEndEstimateService
{
    public function __construct(
        private readonly YearEndEstimateEngine $engine,
        private readonly LineCatalogue $catalogue,
    ) {}

    public function forProfile(TaxProfile $profile, DateTimeImmutable $asOf): YearEndEstimate
    {
        $profile->loadMissing(['entity', 'taxYear']);

        $lines = TaxLineItem::query()
            ->where('tax_profile_id', $profile->id)
            ->where('status', LineStatus::Confirmed)
            ->get();

        $proposedCount = TaxLineItem::query()
            ->where('tax_profile_id', $profile->id)
            ->where('status', LineStatus::Proposed)
            ->count();

        $reviewCount = TaxLineItem::query()
            ->where('tax_profile_id', $profile->id)
            ->whereNotNull('review_reason')
            ->where('status', '!=', LineStatus::Rejected)
            ->count();

        $entity = $profile->entity;
        $dob = $entity?->date_of_birth;

        $estimate = $this->engine->estimate(new YearEndEstimateInput(
            profileType: $entity !== null ? $entity->type : 'personal',
            taxYear: $profile->taxYear !== null ? $profile->taxYear->label : '',
            asOf: $asOf,
            facts: new TaxpayerFacts(
                dateOfBirth: $dob !== null
                    ? DateTimeImmutable::createFromInterface($dob->toDateTime())
                    : null,
                hasDisability: (bool) ($entity !== null ? $entity->has_disability : false),
                medicalSchemeMemberMonths: (int) ($entity !== null ? $entity->medical_scheme_member_months : 0),
                medicalSchemeDependants: (int) ($entity !== null ? $entity->medical_scheme_dependants : 0),
            ),
            lines: $lines->map(function (TaxLineItem $item): YearEndLine {
                $code = $this->catalogue->get($item->code);

                return new YearEndLine(
                    code: $item->code,
                    direction: $item->direction instanceof LineDirection
                        ? $item->direction
                        : $code->direction,
                    amountCents: $item->amount_cents,
                    deductible: $code->deductible,
                );
            })->all(),
        ));

        if ($reviewCount > 0) {
            return $this->relabel(
                $estimate,
                ValueLabel::RequiresReview,
                'A source record changed or a line still needs review. Confirmed facts are shown; unconfirmed facts are not in the total.',
            );
        }

        if ($proposedCount > 0) {
            return $this->relabel(
                $estimate,
                ValueLabel::Projected,
                'Proposed slips have not been confirmed. The figure uses confirmed lines only.',
            );
        }

        return $estimate;
    }

    private function relabel(YearEndEstimate $estimate, ValueLabel $label, string $wording): YearEndEstimate
    {
        return new YearEndEstimate(
            incomeCents: $estimate->incomeCents,
            deductionCents: $estimate->deductionCents,
            taxableIncomeCents: $estimate->taxableIncomeCents,
            taxBeforeCreditsCents: $estimate->taxBeforeCreditsCents,
            rebateCents: $estimate->rebateCents,
            msftcCents: $estimate->msftcCents,
            amtcCents: $estimate->amtcCents,
            taxPayableCents: $estimate->taxPayableCents,
            label: $label,
            ruleRowIds: $estimate->ruleRowIds,
            wording: $wording,
        );
    }
}
