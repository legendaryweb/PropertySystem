<?php

namespace App\Domain\Risk;

enum RiskCategory: string
{
    case Financial = 'financial';
    case Legal = 'legal';
    case Structural = 'structural';
    case Municipal = 'municipal';
    case Rental = 'rental';
    case BodyCorporate = 'body_corporate';
    case Environmental = 'environmental';
    case Market = 'market';

    public function defaultWeight(): float
    {
        return match ($this) {
            self::Financial => 0.20,
            self::Legal => 0.10,
            self::Structural => 0.15,
            self::Municipal => 0.10,
            self::Rental => 0.15,
            self::BodyCorporate => 0.10,
            self::Environmental => 0.05,
            self::Market => 0.15,
        };
    }
}
