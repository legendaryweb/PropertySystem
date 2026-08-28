<?php

namespace App\Domain\Tax;

/**
 * Tax value-provenance labels (K §18). The TAX subset of the ecosystem-wide
 * vocabulary in E §6 — `ACTUAL` and `ASSUMED` belong to PMD's captured
 * records and assumptions and are not produced by TAX.
 *
 * A bare number is never permitted for the last three: every `PROJECTED`,
 * `WARNING` or `REQUIRES REVIEW` figure must state its assumptions or its
 * uncertainty alongside the value (K §18, §21).
 */
enum ValueLabel: string
{
    case Calculated = 'CALCULATED';
    case Projected = 'PROJECTED';
    case Warning = 'WARNING';
    case RequiresReview = 'REQUIRES REVIEW';
}
