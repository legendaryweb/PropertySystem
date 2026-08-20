<?php

namespace App\Domain\Tax;

use App\Domain\TaxRules\TaxRuleRepository;
use DateTimeImmutable;

/**
 * Section 7C deemed-donation engine (K §6).
 *
 * DEEMED_DONATION = OFFICIAL_RATE_INTEREST − ACTUAL_INTEREST, floored at zero,
 * summed over segments of constant balance and constant official rate. The
 * engine only reads the balance — it never mutates principal (K §19.2).
 *
 * Official rates come exclusively through TaxRuleRepository; a miss throws,
 * never defaults (K §4.3). The rule row ids resolved are recorded so a later
 * rule change can locate affected calculations (K §16.3).
 */
final class Section7cEngine
{
    public function __construct(private readonly TaxRuleRepository $rules)
    {
    }

    public function calculate(Section7cInput $input): Section7cResult
    {
        if ($input->excluded) {
            return new Section7cResult(
                officialInterestCents: 0,
                actualInterestCents: 0,
                deemedDonationCents: 0,
                segments: [],
                ruleRowIds: [],
                label: ValueLabel::Calculated,
                reviewReason: $input->exclusionReason,
            );
        }

        if ($input->connectedPerson === false) {
            return new Section7cResult(
                officialInterestCents: 0,
                actualInterestCents: 0,
                deemedDonationCents: 0,
                segments: [],
                ruleRowIds: [],
                label: ValueLabel::Calculated,
                reviewReason: 'Section 7C does not apply: not a connected person.',
            );
        }

        $officialTotal = 0;
        $actualTotal = 0;
        $deemedTotal = 0;
        $segments = [];
        $ruleRowIds = [];

        foreach ($input->segments as $segment) {
            $cursor = $segment->from;
            $to = $segment->to;

            while ($cursor < $to) {
                $resolution = $this->rules->getOfficialInterestRate('ZAR', $cursor);
                $officialRateBps = $resolution->basisPoints();
                $ruleRowIds[] = $resolution->rowId;

                $rateEnd = $resolution->effectiveTo !== null
                    ? (new DateTimeImmutable($resolution->effectiveTo))->modify('+1 day')
                    : null;
                $subEnd = ($rateEnd !== null && $rateEnd < $to) ? $rateEnd : $to;

                $days = DayCount::days($cursor, $subEnd);
                $official = Interest::accrued($segment->balanceCents, $officialRateBps, $days);
                $actual = Interest::accrued($segment->balanceCents, $input->contractualRateBps, $days);
                $deemed = max(0, $official - $actual);

                $officialTotal += $official;
                $actualTotal += $actual;
                $deemedTotal += $deemed;

                $segments[] = new Section7cSegment(
                    from: $cursor,
                    to: $subEnd,
                    balanceCents: $segment->balanceCents,
                    officialRateBps: $officialRateBps,
                    officialInterestCents: $official,
                    actualInterestCents: $actual,
                    deemedDonationCents: $deemed,
                    ruleRowId: $resolution->rowId,
                );

                $cursor = $subEnd;
            }
        }

        $label = $input->connectedPerson === null
            ? ValueLabel::RequiresReview
            : ValueLabel::Calculated;

        $reviewReason = $input->connectedPerson === null
            ? 'Connected-person status could not be established; the deemed donation is projected and requires review.'
            : null;

        return new Section7cResult(
            officialInterestCents: $officialTotal,
            actualInterestCents: $actualTotal,
            deemedDonationCents: $deemedTotal,
            segments: $segments,
            ruleRowIds: array_values(array_unique($ruleRowIds)),
            label: $label,
            reviewReason: $reviewReason,
        );
    }
}
