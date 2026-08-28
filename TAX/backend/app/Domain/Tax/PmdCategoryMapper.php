<?php

namespace App\Domain\Tax;

use InvalidArgumentException;

/**
 * Maps a PMD published envelope (entity + operational category) onto a TAX
 * line code. PMD never sends a tax code (L §15.2); TAX decides meaning.
 */
final class PmdCategoryMapper
{
    public function codeFor(string $entity, ?string $category): string
    {
        $key = $entity.':'.($category ?? '');

        return match ($key) {
            'rental_receipt:rental', 'rental_receipt:' => 'RENTAL',
            'expense:levy' => 'RENTAL_LEVY',
            'expense:special_levy' => 'RENTAL_SPECIAL_LEVY',
            'expense:rates', 'expense:utilities' => 'RENTAL_RATES',
            'expense:repair', 'expense:maintenance' => 'RENTAL_REPAIR',
            'expense:insurance' => 'RENTAL_INSURANCE',
            'expense:management' => 'RENTAL_MANAGEMENT',
            'expense:legal' => 'RENTAL_LEGAL',
            'expense:other' => 'RENTAL_OTHER',
            'bond_interest:interest', 'bond_interest:' => 'RENTAL_INTEREST',
            'bond_capital:capital', 'bond_capital:' => 'RENTAL_CAPITAL',
            'improvement:solar' => 'RENTAL_SOLAR',
            default => throw new InvalidArgumentException(
                "No TAX line code for PMD entity '{$entity}' category '{$category}'.",
            ),
        };
    }
}
