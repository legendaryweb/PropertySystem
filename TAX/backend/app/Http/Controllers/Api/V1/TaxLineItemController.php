<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tax\LineCatalogue;
use App\Domain\Tax\LineCode;
use App\Domain\Tax\LineProvenance;
use App\Domain\Tax\LineStatus;
use App\Http\Controllers\Concerns\AuthorizesTaxProfiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaxLineItem\StoreTaxLineItemRequest;
use App\Http\Requests\TaxLineItem\UpdateTaxLineItemRequest;
use App\Http\Resources\TaxLineItemResource;
use App\Models\TaxLineItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

class TaxLineItemController extends Controller
{
    use AuthorizesTaxProfiles;

    public function __construct(private readonly LineCatalogue $catalogue) {}

    public function catalogue(): JsonResponse
    {
        return response()->json([
            'data' => array_map(
                static fn ($code): array => [
                    'code' => $code->code,
                    'direction' => $code->direction->value,
                    'deductible' => $code->deductible,
                    'category' => $code->category,
                    'itr12_section' => $code->itr12Section,
                    'label' => $code->label,
                    'profile_types' => $code->profileTypes,
                ],
                $this->catalogue->all(),
            ),
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $profileId = $request->query('tax_profile_id');
        $query = TaxLineItem::query()->visibleTo($request->user())->latest();

        if (is_string($profileId) && $profileId !== '') {
            $this->profileVisibleTo($request->user(), $profileId);
            $query->where('tax_profile_id', $profileId);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return TaxLineItemResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(StoreTaxLineItemRequest $request): TaxLineItemResource
    {
        $user = $request->user();
        $profile = $this->profileWritableBy($user, $request->validated('tax_profile_id'));
        $code = $this->requireCode($request->validated('code'), $profile->entity !== null ? $profile->entity->type : 'personal');

        $item = TaxLineItem::query()->create([
            'tax_profile_id' => $profile->id,
            'tax_document_id' => $request->validated('tax_document_id'),
            'code' => $code->code,
            'direction' => $code->direction,
            'amount_cents' => $request->validated('amount_cents'),
            'occurred_on' => $request->validated('occurred_on'),
            'supplier' => $request->validated('supplier'),
            'property_label' => $request->validated('property_label'),
            'status' => LineStatus::Proposed,
            'provenance' => LineProvenance::Human,
            'created_by' => $user->id,
        ]);

        return new TaxLineItemResource($item);
    }

    public function show(Request $request, string $taxLineItem): TaxLineItemResource
    {
        $item = TaxLineItem::query()->visibleTo($request->user())->findOrFail($taxLineItem);

        return new TaxLineItemResource($item);
    }

    public function update(UpdateTaxLineItemRequest $request, string $taxLineItem): TaxLineItemResource
    {
        $user = $request->user();
        $item = TaxLineItem::query()->visibleTo($user)->findOrFail($taxLineItem);
        $profile = $this->profileWritableBy($user, $item->tax_profile_id);

        $payload = $request->validated();
        if (isset($payload['code'])) {
            $code = $this->requireCode($payload['code'], $profile->entity !== null ? $profile->entity->type : 'personal');
            $payload['code'] = $code->code;
            $payload['direction'] = $code->direction;
        }

        $item->update($payload);

        return new TaxLineItemResource($item->fresh());
    }

    public function confirm(Request $request, string $taxLineItem): TaxLineItemResource
    {
        $user = $request->user();
        $item = TaxLineItem::query()->visibleTo($user)->findOrFail($taxLineItem);
        $this->profileWritableBy($user, $item->tax_profile_id);

        $item->update([
            'status' => LineStatus::Confirmed,
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
            'review_reason' => null,
        ]);

        return new TaxLineItemResource($item->fresh());
    }

    public function reject(Request $request, string $taxLineItem): TaxLineItemResource
    {
        $user = $request->user();
        $item = TaxLineItem::query()->visibleTo($user)->findOrFail($taxLineItem);
        $this->profileWritableBy($user, $item->tax_profile_id);

        $item->update(['status' => LineStatus::Rejected]);

        return new TaxLineItemResource($item->fresh());
    }

    public function destroy(Request $request, string $taxLineItem): JsonResponse
    {
        $user = $request->user();
        $item = TaxLineItem::query()->visibleTo($user)->findOrFail($taxLineItem);
        $this->profileWritableBy($user, $item->tax_profile_id);
        $item->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function requireCode(string $code, string $profileType): LineCode
    {
        try {
            $definition = $this->catalogue->get($code);
        } catch (InvalidArgumentException) {
            abort(422, "Unknown line code '{$code}'.");
        }

        if (! $definition->allowedFor($profileType)) {
            abort(422, "Line code '{$code}' is not valid for a {$profileType} profile.");
        }

        return $definition;
    }
}
