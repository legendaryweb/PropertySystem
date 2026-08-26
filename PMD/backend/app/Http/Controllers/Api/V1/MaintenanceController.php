<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\MaintenanceEvent;
use App\Models\Property;
use App\Support\Dates;
use App\Support\MoneyFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $rows = MaintenanceEvent::query()
            ->where('ownership_entity_id', $entity->id)
            ->orderByDesc('occurred_on')
            ->get();

        return response()->json([
            'data' => $rows->map(function (MaintenanceEvent $row): array {
                return [
                    'id' => $row->id,
                    'property_id' => $row->property_id,
                    'kind' => $row->kind,
                    'occurred_on' => Dates::iso($row->occurred_on),
                    'amount' => MoneyFormat::decimal($row->amount_cents),
                    'currency' => 'ZAR',
                    'note' => $row->note,
                ];
            }),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'kind' => ['required', 'string', 'max:64'],
            'occurred_on' => ['required', 'date'],
            'amount_cents' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        Property::query()->where('ownership_entity_id', $entity->id)->findOrFail($data['property_id']);
        $row = MaintenanceEvent::query()->create([
            ...$data,
            'amount_cents' => $data['amount_cents'] ?? 0,
        ]);

        return response()->json([
            'data' => [
                'id' => $row->id,
                'kind' => $row->kind,
                'amount' => MoneyFormat::decimal($row->amount_cents),
                'currency' => 'ZAR',
            ],
        ], 201);
    }
}
