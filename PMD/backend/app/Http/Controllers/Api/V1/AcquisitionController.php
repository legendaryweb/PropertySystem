<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\AcquisitionCost;
use App\Models\Property;
use App\Models\Purchase;
use App\Models\Valuation;
use App\Services\TaxPublisher;
use App\Support\Dates;
use App\Support\MoneyFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcquisitionController extends Controller
{
    use AuthorizesEntities;

    public function storeCost(Request $request, Purchase $purchase): JsonResponse
    {
        $entity = $this->entityWritableBy($request->user(), $purchase->ownership_entity_id);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['transfer_duty', 'transfer', 'registration', 'legal', 'other'])],
            'amount_cents' => ['required', 'integer', 'min:0'],
            'occurred_on' => ['required', 'date'],
        ]);
        $row = AcquisitionCost::query()->create([
            'ownership_entity_id' => $entity->id,
            'purchase_id' => $purchase->id,
            ...$data,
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

    public function storeValuation(Request $request, Property $property, TaxPublisher $publisher): JsonResponse
    {
        $entity = $this->entityWritableBy($request->user(), $property->ownership_entity_id);
        $data = $request->validate([
            'amount_cents' => ['required', 'integer', 'min:0'],
            'basis' => ['required', Rule::in(['bank', 'municipal', 'sworn', 'owner_estimate'])],
            'valued_on' => ['required', 'date'],
        ]);
        $row = Valuation::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $property->id,
            ...$data,
        ]);
        $publisher->valuation($row, $property, $entity);

        return response()->json([
            'data' => [
                'id' => $row->id,
                'amount' => MoneyFormat::decimal($row->amount_cents),
                'basis' => $row->basis,
                'valued_on' => Dates::iso($row->valued_on),
                'currency' => 'ZAR',
                'checksum' => $row->materialChecksum(),
            ],
        ], 201);
    }
}
