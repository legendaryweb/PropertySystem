<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Registry\RegistryResolver;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\CashFlowResource;
use App\Http\Resources\PropertyResource;
use App\Infrastructure\Pip\PipReadClient;
use App\Models\Property;
use App\Models\Purchase;
use App\Services\PropertyPerformanceService;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
        ]);
        $entity = $this->entityVisibleTo($request->user(), (string) $request->query('ownership_entity_id'));
        $query = Property::query()
            ->where('ownership_entity_id', $entity->id)
            ->with(['purchases.costs', 'valuations', 'bonds', 'improvements'])
            ->orderBy('label');

        return PropertyResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(Request $request, RegistryResolver $registry): PropertyResource
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'label' => ['required', 'string', 'max:255'],
            'erf_number' => ['nullable', 'string', 'max:64'],
            'scheme_name' => ['nullable', 'string', 'max:255'],
            'scheme_number' => ['nullable', 'string', 'max:64'],
            'unit_number' => ['nullable', 'string', 'max:64'],
            'title_deed_number' => ['nullable', 'string', 'max:64'],
            'ownership_share_bps' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'purchase_price_cents' => ['required', 'integer', 'min:1'],
            'deposit_cents' => ['nullable', 'integer', 'min:0'],
            'bond_funded_cents' => ['nullable', 'integer', 'min:0'],
            'purchased_on' => ['required', 'date'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $resolution = $registry->resolve([
            'erf_number' => $data['erf_number'] ?? null,
            'scheme_name' => $data['scheme_name'] ?? null,
            'scheme_number' => $data['scheme_number'] ?? null,
            'unit_number' => $data['unit_number'] ?? null,
            'title_deed_number' => $data['title_deed_number'] ?? null,
        ]);

        $property = Property::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_uid' => $resolution->propertyUid,
            'label' => $data['label'],
            'erf_number' => $data['erf_number'] ?? null,
            'scheme_name' => $data['scheme_name'] ?? null,
            'scheme_number' => $data['scheme_number'] ?? null,
            'unit_number' => $data['unit_number'] ?? null,
            'title_deed_number' => $data['title_deed_number'] ?? null,
            'ownership_share_bps' => $data['ownership_share_bps'] ?? 10_000,
        ]);
        Purchase::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $property->id,
            'purchase_price_cents' => $data['purchase_price_cents'],
            'deposit_cents' => $data['deposit_cents'] ?? 0,
            'bond_funded_cents' => $data['bond_funded_cents'] ?? 0,
            'purchased_on' => $data['purchased_on'],
        ]);

        return new PropertyResource($property->load(['purchases.costs', 'valuations', 'bonds', 'improvements']));
    }

    public function fromPip(Request $request, PipReadClient $pip, RegistryResolver $registry): PropertyResource
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'pip_property_id' => ['required'],
            'purchase_price_cents' => ['required', 'integer', 'min:1'],
            'deposit_cents' => ['nullable', 'integer', 'min:0'],
            'bond_funded_cents' => ['nullable', 'integer', 'min:0'],
            'purchased_on' => ['required', 'date'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $listing = $pip->property((string) $data['pip_property_id']);
        $resolution = $registry->resolve([
            'erf_number' => $listing['erf_number'] ?? null,
            'scheme_name' => $listing['scheme_name'] ?? null,
            'scheme_number' => $listing['scheme_number'] ?? null,
            'unit_number' => $listing['unit_number'] ?? null,
            'title_deed_number' => $listing['title_deed_number'] ?? null,
        ]);

        $property = Property::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_uid' => $resolution->propertyUid,
            'label' => $data['label'] ?? ($listing['unit_number'] ?? 'Adopted property'),
            'erf_number' => $listing['erf_number'] ?? null,
            'scheme_name' => $listing['scheme_name'] ?? null,
            'scheme_number' => $listing['scheme_number'] ?? null,
            'unit_number' => $listing['unit_number'] ?? null,
            'title_deed_number' => $listing['title_deed_number'] ?? null,
            'ownership_share_bps' => 10_000,
        ]);
        Purchase::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $property->id,
            'purchase_price_cents' => $data['purchase_price_cents'],
            'deposit_cents' => $data['deposit_cents'] ?? 0,
            'bond_funded_cents' => $data['bond_funded_cents'] ?? 0,
            'purchased_on' => $data['purchased_on'],
        ]);

        return new PropertyResource($property->load(['purchases.costs', 'valuations', 'bonds', 'improvements']));
    }

    public function show(Request $request, Property $property): PropertyResource
    {
        $this->entityVisibleTo($request->user(), $property->ownership_entity_id);

        return new PropertyResource($property->load(['purchases.costs', 'valuations', 'bonds', 'improvements']));
    }

    public function cashFlow(Request $request, Property $property, PropertyPerformanceService $performance): CashFlowResource
    {
        $this->entityVisibleTo($request->user(), $property->ownership_entity_id);
        $month = new DateTimeImmutable((string) $request->query('month', now()->format('Y-m-01')));

        return new CashFlowResource($performance->forMonth($property, $month, persist: true));
    }
}
