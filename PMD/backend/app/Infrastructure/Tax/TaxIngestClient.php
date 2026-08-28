<?php

namespace App\Infrastructure\Tax;

use App\Domain\Reference\Checksum;
use Illuminate\Support\Facades\Http;

/**
 * Pushes a confirmed PMD fact to TAX as a proposed line. TAX maps category → code.
 * PMD never sends a tax line code (L §15.2).
 */
final class TaxIngestClient
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function push(array $payload): void
    {
        $base = rtrim((string) config('services.tax.base_url'), '/');
        if ($base === '') {
            return;
        }

        Http::withToken((string) config('services.tax.ingest_token'))
            ->timeout(30)
            ->post($base.'/api/v1/ingest', $payload)
            ->throw();
    }

    /**
     * @param  array<string, mixed>  $material
     * @return array<string, mixed>
     */
    public function envelope(
        string $entity,
        string $id,
        array $material,
        string $taxProfileId,
        string $category,
        int $amountCents,
        string $occurredOn,
        ?string $propertyLabel,
    ): array {
        $checksum = Checksum::hex(Checksum::for($material));

        return [
            'system' => 'pmd',
            'entity' => $entity,
            'id' => $id,
            'checksum' => $checksum,
            'tax_profile_id' => $taxProfileId,
            'category' => $category,
            'amount_cents' => $amountCents,
            'occurred_on' => $occurredOn,
            'property_label' => $propertyLabel,
        ];
    }
}
