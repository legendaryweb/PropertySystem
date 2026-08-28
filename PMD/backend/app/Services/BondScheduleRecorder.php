<?php

namespace App\Services;

use App\Domain\Bond\AmortisationPeriod;
use App\Models\Bond;
use App\Models\StoredAmortisationPeriod;

final class BondScheduleRecorder
{
    public function persist(Bond $bond, AmortisationPeriod $period): StoredAmortisationPeriod
    {
        return StoredAmortisationPeriod::query()->updateOrCreate(
            [
                'bond_id' => $bond->id,
                'period_start' => $period->periodStart->format('Y-m-d'),
                'period_end' => $period->periodEnd->format('Y-m-d'),
            ],
            [
                'ownership_entity_id' => $bond->ownership_entity_id,
                'opening_cents' => $period->openingCents,
                'interest_cents' => $period->interestCents,
                'scheduled_repayment_cents' => $period->scheduledRepaymentCents,
                'capital_cents' => $period->capitalCents,
                'additional_capital_cents' => $period->additionalCapitalCents,
                'advances_cents' => $period->advancesCents,
                'total_payment_cents' => $period->totalPaymentCents,
                'closing_cents' => $period->closingCents,
                'value_label' => $period->label->value,
                'rate_bps_closing' => $period->rateBpsClosing,
            ],
        );
    }
}
