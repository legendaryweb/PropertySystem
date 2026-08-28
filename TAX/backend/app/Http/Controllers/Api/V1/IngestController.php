<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tax\LineCatalogue;
use App\Domain\Tax\LineProvenance;
use App\Domain\Tax\LineStatus;
use App\Domain\Tax\PmdCategoryMapper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ingest\StorePmdIngestRequest;
use App\Http\Resources\TaxLineItemResource;
use App\Models\TaxLineItem;
use App\Models\TaxProfile;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * PMD push endpoint (K §12 stub). TAX stores a reference envelope
 * `{system, entity, id, checksum}` plus a proposed line. A checksum
 * mismatch does not silently restated the amount.
 */
class IngestController extends Controller
{
    public function __construct(
        private readonly LineCatalogue $catalogue,
        private readonly PmdCategoryMapper $mapper = new PmdCategoryMapper,
    ) {}

    public function store(StorePmdIngestRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $profile = TaxProfile::query()->with('entity')->findOrFail($payload['tax_profile_id']);

        try {
            $codeValue = $payload['code'] ?? $this->mapper->codeFor($payload['entity'], $payload['category'] ?? null);
            $code = $this->catalogue->get($codeValue);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $existing = TaxLineItem::query()
            ->where('source_system', $payload['system'])
            ->where('source_entity', $payload['entity'])
            ->where('source_id', $payload['id'])
            ->first();

        if ($existing !== null && $existing->source_checksum === $payload['checksum']) {
            return (new TaxLineItemResource($existing))
                ->response()
                ->setStatusCode(200);
        }

        if ($existing !== null) {
            $existing->update([
                'status' => LineStatus::Proposed,
                'review_reason' => 'Source checksum changed. Confirm the new PMD figure before it enters the estimate.',
            ]);

            throw new HttpException(
                409,
                'The source record changed; this line requires review.',
            );
        }

        $item = TaxLineItem::query()->create([
            'tax_profile_id' => $profile->id,
            'code' => $code->code,
            'direction' => $code->direction,
            'amount_cents' => $payload['amount_cents'],
            'occurred_on' => $payload['occurred_on'],
            'property_label' => $payload['property_label'] ?? null,
            'status' => LineStatus::Proposed,
            'provenance' => LineProvenance::PmdReference,
            'source_system' => $payload['system'],
            'source_entity' => $payload['entity'],
            'source_id' => $payload['id'],
            'source_checksum' => $payload['checksum'],
            'created_by' => $request->user()?->id,
        ]);

        return (new TaxLineItemResource($item))
            ->response()
            ->setStatusCode(201);
    }
}
