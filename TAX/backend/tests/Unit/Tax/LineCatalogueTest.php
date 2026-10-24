<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\LineCatalogue;
use App\Domain\Tax\LineDirection;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class LineCatalogueTest extends UnitTestCase
{
    #[Test]
    public function the_production_catalogue_contains_medical_and_property_codes(): void
    {
        $catalogue = LineCatalogue::fromFile(
            dirname(__DIR__, 3).'/database/data/tax_line_catalogue.json',
        );

        $interest = $catalogue->get('RENTAL_INTEREST');
        $this->assertSame(LineDirection::Outflow, $interest->direction);
        $this->assertTrue($interest->deductible);

        $capital = $catalogue->get('RENTAL_CAPITAL');
        $this->assertFalse($capital->deductible);

        $medical = $catalogue->get('MEDICAL_QUALIFYING_EXPENSE');
        $this->assertTrue($medical->allowedFor('personal'));
        $this->assertFalse($medical->allowedFor('business'));

        $employment = $catalogue->get('EMPLOYMENT');
        $this->assertSame('irp5', $employment->itr12Section);
        $this->assertSame('rental', $catalogue->get('RENTAL')->itr12Section);
    }

    #[Test]
    public function an_unknown_code_throws_rather_than_defaulting(): void
    {
        $catalogue = LineCatalogue::fromFile(
            dirname(__DIR__, 3).'/database/data/tax_line_catalogue.json',
        );

        $this->expectException(InvalidArgumentException::class);
        $catalogue->get('NOT_A_CODE');
    }

    #[Test]
    public function production_profile_types_are_lists(): void
    {
        $catalogue = LineCatalogue::fromFile(
            dirname(__DIR__, 3).'/database/data/tax_line_catalogue.json',
        );

        foreach ($catalogue->all() as $code) {
            $this->assertTrue(array_is_list($code->profileTypes), $code->code);
            $this->assertSame(array_values($code->profileTypes), $code->profileTypes);
            $this->assertNotSame([], $code->profileTypes);
        }
    }

    #[Test]
    public function gapped_and_object_keys_are_reindexed_to_a_list(): void
    {
        $path = $this->writeCatalogue([
            'codes' => [[
                'code' => 'GAPPED',
                'direction' => 'inflow',
                'deductible' => false,
                'category' => 'income',
                'label' => 'Gapped types',
                'profile_types' => (object) ['0' => 'personal', '2' => 'trust'],
            ]],
        ]);

        $code = LineCatalogue::fromFile($path)->get('GAPPED');

        $this->assertTrue(array_is_list($code->profileTypes));
        $this->assertSame(['personal', 'trust'], $code->profileTypes);
        $this->assertTrue($code->allowedFor('personal'));
        $this->assertTrue($code->allowedFor('trust'));
        $this->assertFalse($code->allowedFor('business'));
    }

    #[Test]
    public function an_invalid_profile_type_is_refused(): void
    {
        $path = $this->writeCatalogue([
            'codes' => [[
                'code' => 'BAD',
                'direction' => 'inflow',
                'deductible' => false,
                'category' => 'income',
                'label' => 'Bad type',
                'profile_types' => ['personal', 'corp'],
            ]],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('invalid profile_type');
        LineCatalogue::fromFile($path);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeCatalogue(array $payload): string
    {
        $path = tempnam(sys_get_temp_dir(), 'line-catalogue-');
        $this->assertNotFalse($path);
        file_put_contents($path, json_encode($payload, JSON_THROW_ON_ERROR));

        return $path;
    }
}
