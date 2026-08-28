<?php

namespace App\Domain\Monitoring;

use App\Domain\Finance\ValueLabel;

final readonly class Detection
{
    public function __construct(
        public string $code,
        public ValueLabel $label,
        public string $wording,
        public int $actualCents,
        public int $thresholdCents,
    ) {}
}
