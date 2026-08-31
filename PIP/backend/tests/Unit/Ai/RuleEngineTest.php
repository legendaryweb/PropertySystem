<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\RuleEngine;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class RuleEngineTest extends UnitTestCase
{
    #[Test]
    public function listing_price_parses_en_za_grouped_rands(): void
    {
        $engine = new RuleEngine;
        $result = $engine->extract('extract_listing_price', [
            'raw_text' => 'Beautiful apartment for sale at R 1 250 000',
        ]);

        $this->assertNotNull($result);
        $this->assertSame(1_250_000.0, $result['listing_price']);
    }

    #[Test]
    public function levies_parse_comma_decimals_without_the_100x_bug(): void
    {
        $engine = new RuleEngine;
        $result = $engine->extract('extract_levies', [
            'raw_text' => 'Levies of R 2 200,00 per month',
        ]);

        $this->assertNotNull($result);
        $this->assertSame(2_200.0, $result['monthly_levies']);
    }
}
