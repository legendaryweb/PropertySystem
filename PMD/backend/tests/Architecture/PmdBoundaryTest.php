<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

final class PmdBoundaryTest extends ArchitectureTestCase
{
    #[Test]
    public function pmd_contains_no_tax_logic(): void
    {
        $files = $this->filesWithSuffix($this->pmdBackendRoot().'/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/\b(section\s*7c|Section7c|sars|SARS|deductib)/i', $files),
            'PMD must not contain deductibility, SARS values, or section 7C (L §15.2)',
        );
    }

    #[Test]
    public function pmd_never_writes_an_asking_price_or_market_valuation(): void
    {
        $files = $this->filesWithSuffix($this->pmdBackendRoot().'/app', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/\b(asking_price|listing_price|market_valuation)\b/', $files),
            'PMD never writes an asking price or a market valuation (L §16, C §6.3)',
        );
    }

    #[Test]
    public function pmd_tax_envelope_never_includes_a_line_code(): void
    {
        $path = $this->pmdBackendRoot().'/app/Infrastructure/Tax/TaxIngestClient.php';
        $this->assertFileExists($path);
        $this->assertStringNotContainsString(
            "'code'",
            $this->contents($path),
            'PMD must not send a TAX line code (L §15.2)',
        );
    }

    #[Test]
    public function pmd_money_columns_are_bigint_cents_never_float(): void
    {
        $files = $this->filesWithSuffix($this->pmdBackendRoot().'/database/migrations', 'php');

        $this->assertNoViolations(
            $this->matchingFiles('/->(float|double|real|decimal|unsignedDecimal)\(/', $files),
            'Money must not be stored as float/double/real/decimal — use bigint cents',
        );
        $this->assertNoViolations(
            $this->matchingFiles("/->(integer|unsignedInteger|unsignedBigInteger)\\(\\s*'[^']*_cents'/", $files),
            'Money cents columns must be bigInteger (signed bigint), never a narrower integer type',
        );
    }
}
