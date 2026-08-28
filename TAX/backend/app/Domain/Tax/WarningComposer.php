<?php

namespace App\Domain\Tax;

/**
 * Composes the K §13.6 / §17 warning shapes. Pure string assembly over engine
 * outputs — no SARS value is computed or stored here, and every sentence is
 * hedged ("projected", "approximately", "currently configured", "may").
 */
final class WarningComposer
{
    /**
     * K §13.6 shape 1 — a shareholder loan's projected section 7C deemed
     * donation and the share of the annual donations exemption it would use.
     */
    public function section7cExposure(
        int $deemedDonationCents,
        int $annualExemptionCents,
        string $taxYearLabel,
    ): TaxWarning {
        return new TaxWarning(sprintf(
            'WARNING: This proposed shareholder loan is projected to create a section 7C deemed donation of R%s for the %s tax year. This would use approximately %s of the currently configured annual donations exemption.',
            Money::formatted($deemedDonationCents),
            $taxYearLabel,
            $this->percentage($deemedDonationCents, $annualExemptionCents),
        ));
    }

    /**
     * K §13.6 shape 2 — an increase is projected to push the deemed donation
     * above the current annual exemption.
     */
    public function increaseExceedsExemption(int $increaseCents): TaxWarning
    {
        return new TaxWarning(sprintf(
            'WARNING: Increasing the loan by R%s is projected to push the section 7C deemed donation above the current annual exemption.',
            Money::formatted($increaseCents),
        ));
    }

    /**
     * K §13.6 shape 3 — the two-sided rate trade-off.
     */
    public function rateTradeOff(string $lenderName): TaxWarning
    {
        return new TaxWarning(sprintf(
            "WARNING: Increasing the interest rate may reduce section 7C exposure but will increase %s's taxable interest income.",
            $lenderName,
        ));
    }

    /**
     * K §13.6 shape 4 — projected interest may move taxable income into a
     * higher marginal bracket.
     */
    public function higherMarginalBracket(): TaxWarning
    {
        return new TaxWarning(
            'WARNING: Projected interest income may move taxable income into a higher marginal tax bracket.',
        );
    }

    /**
     * K §13.6 shape 5 — a newly published official rate requires recalculation.
     */
    public function newOfficialRate(): TaxWarning
    {
        return new TaxWarning(
            'WARNING: SARS has published a new official interest rate. Recalculate all affected section 7C loans.',
        );
    }

    /**
     * A figure the system cannot conclusively determine is surfaced as a
     * REQUIRES REVIEW warning, never guessed (K §6.3, §18).
     */
    public function requiresReview(string $reason): TaxWarning
    {
        return new TaxWarning($reason, ValueLabel::RequiresReview);
    }

    /**
     * Rounded whole-percent for hedging only ("approximately 92%"). Display
     * only — arithmetic elsewhere is exact integer cents.
     */
    private function percentage(int $amountCents, int $thresholdCents): string
    {
        if ($thresholdCents <= 0) {
            return '0%';
        }

        return (string) ((int) round($amountCents / $thresholdCents * 100)).'%';
    }
}
