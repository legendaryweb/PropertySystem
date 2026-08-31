<?php

namespace Tests\Unit\Documents;

use App\Domain\Documents\StatementProposalParser;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\Vectors\PmdVectors;
use Tests\Support\UnitTestCase;

final class StatementProposalParserTest extends UnitTestCase
{
    #[Test]
    public function a_levy_statement_extracts_the_pinned_amount_and_date(): void
    {
        $v = PmdVectors::LEVY_STATEMENT_JANUARY_2026;
        $parser = new StatementProposalParser;
        $proposal = $parser->parse((string) $v['text'], 'levy_statement');

        $this->assertNotNull($proposal);
        $this->assertSame('expense', $proposal->entity);
        $this->assertSame('levy', $proposal->payload['category']);
        $this->assertSame($v['amount_cents'], $proposal->payload['amount_cents']);
        $this->assertSame($v['occurred_on'], $proposal->payload['occurred_on']);
        $this->assertSame($v['relates_to_on'], $proposal->payload['relates_to_on']);
        $this->assertStringContainsString('A human must confirm', $proposal->wording);
    }

    #[Test]
    public function a_special_levy_resolution_maps_to_the_special_levy_category(): void
    {
        $v = PmdVectors::LEVY_STATEMENT_JANUARY_2026;
        $proposal = (new StatementProposalParser)->parse((string) $v['text'], 'special_levy_resolution');

        $this->assertNotNull($proposal);
        $this->assertSame('expense', $proposal->entity);
        $this->assertSame('special_levy', $proposal->payload['category']);
        $this->assertSame($v['amount_cents'], $proposal->payload['amount_cents']);
    }

    #[Test]
    public function a_rental_statement_proposes_a_receipt_and_does_not_post(): void
    {
        $v = PmdVectors::LEVY_STATEMENT_JANUARY_2026;
        $proposal = (new StatementProposalParser)->parse((string) $v['text'], 'rental_statement');

        $this->assertNotNull($proposal);
        $this->assertSame('rental_receipt', $proposal->entity);
        $this->assertSame($v['amount_cents'], $proposal->payload['amount_cents']);
        $this->assertSame($v['occurred_on'], $proposal->payload['received_on']);
    }

    #[Test]
    public function a_bond_statement_proposes_a_scheduled_repayment(): void
    {
        $v = PmdVectors::LEVY_STATEMENT_JANUARY_2026;
        $proposal = (new StatementProposalParser)->parse((string) $v['text'], 'bond_statement');

        $this->assertNotNull($proposal);
        $this->assertSame('bond_movement', $proposal->entity);
        $this->assertSame('scheduled_repayment', $proposal->payload['type']);
        $this->assertSame($v['amount_cents'], $proposal->payload['amount_cents']);
        $this->assertSame($v['occurred_on'], $proposal->payload['occurred_on']);
    }

    #[Test]
    public function text_without_an_amount_does_not_invent_a_proposal(): void
    {
        $parser = new StatementProposalParser;
        $this->assertNull($parser->parse("levy statement January 2026\n", 'levy_statement'));
    }

    #[Test]
    public function en_za_comma_decimals_are_not_stored_100x_too_high(): void
    {
        $parser = new StatementProposalParser;
        $this->assertSame(950_000, $parser->firstZarCents("Amount due: R9 500,00\nDate: 7 January 2026\n"));
        $this->assertSame(950_000, $parser->firstZarCents("Amount due: R9\u{00A0}500,00\n"));
        $this->assertSame(185_000, $parser->firstZarCents("Amount due: R1,850.00\nDate: 7 January 2026\n"));
    }
}
