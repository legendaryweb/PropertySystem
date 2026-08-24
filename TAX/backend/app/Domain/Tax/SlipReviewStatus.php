<?php

namespace App\Domain\Tax;

enum SlipReviewStatus: string
{
    case NeedsReview = 'needs_review';
    case Confirmed = 'confirmed';
}
