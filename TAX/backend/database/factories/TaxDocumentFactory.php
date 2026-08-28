<?php

namespace Database\Factories;

use App\Models\TaxDocument;
use App\Models\TaxProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaxDocument>
 */
class TaxDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $checksum = hash('sha256', Str::uuid()->toString());

        return [
            'tax_profile_id' => TaxProfile::factory(),
            'original_filename' => 'slip.pdf',
            'mime' => 'application/pdf',
            'byte_size' => 128,
            'checksum_sha256' => $checksum,
            'storage_path' => 'tax-documents/'.$checksum,
            'kind' => 'unknown',
            'review_status' => 'needs_review',
            'gaps' => [],
        ];
    }
}
