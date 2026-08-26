<?php

namespace Tests\Unit\Documents;

use App\Domain\Documents\DocumentKind;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class DocumentKindTest extends UnitTestCase
{
    #[Test]
    public function the_catalogue_is_the_l18_evidence_list(): void
    {
        $this->assertSame([
            'bond_statement',
            'bank_statement',
            'lease',
            'rental_statement',
            'levy_statement',
            'special_levy_resolution',
            'municipal_bill',
            'insurance_schedule',
            'maintenance_invoice',
            'purchase_agreement',
            'transfer_account',
            'rate_change_letter',
            'valuation_report',
            'other',
        ], array_map(static fn (DocumentKind $kind) => $kind->value, DocumentKind::cases()));
    }
}
