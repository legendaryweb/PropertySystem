<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Operations\OtherIncomeKind;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\OtherIncome;
use App\Models\Property;
use App\Services\TaxPublisher;
use App\Support\Dates;
use App\Support\MoneyFormat;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OtherIncomeController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $query = OtherIncome::query()
            ->where('ownership_entity_id', $entity->id)
            ->orderByDesc('occurred_on');
        $rows = $this->paginateOrAll($query, $request);
        $mapped = collect(
            $rows instanceof LengthAwarePaginator
                ? $rows->items()
                : $rows->all(),
        )->map(fn (OtherIncome $row): array => $this->payload($row));

        if ($rows instanceof LengthAwarePaginator) {
            return response()->json([
                'data' => $mapped->values(),
                'meta' => [
                    'current_page' => $rows->currentPage(),
                    'last_page' => $rows->lastPage(),
                    'per_page' => $rows->perPage(),
                    'total' => $rows->total(),
                ],
                'links' => [
                    'first' => $rows->url(1),
                    'last' => $rows->url($rows->lastPage()),
                    'prev' => $rows->previousPageUrl(),
                    'next' => $rows->nextPageUrl(),
                ],
            ]);
        }

        return response()->json(['data' => $mapped->values()]);
    }

    public function store(Request $request, TaxPublisher $publisher): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'kind' => ['required', Rule::enum(OtherIncomeKind::class)],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'occurred_on' => ['required', 'date'],
            'relates_to_on' => ['nullable', 'date'],
            'note' => ['nullable', 'string'],
            'document_id' => ['nullable', 'uuid', 'exists:documents,id'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $property = Property::query()->where('ownership_entity_id', $entity->id)->findOrFail($data['property_id']);
        $row = OtherIncome::query()->create([
            ...$data,
            'relates_to_on' => $data['relates_to_on'] ?? $data['occurred_on'],
        ]);
        $publisher->otherIncome($row, $property, $entity);

        return response()->json(['data' => $this->payload($row->fresh())], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(OtherIncome $row): array
    {
        return [
            'id' => $row->id,
            'ownership_entity_id' => $row->ownership_entity_id,
            'property_id' => $row->property_id,
            'kind' => $row->kind->value,
            'amount' => MoneyFormat::decimal($row->amount_cents),
            'amount_cents' => $row->amount_cents,
            'currency' => 'ZAR',
            'occurred_on' => Dates::iso($row->occurred_on),
            'relates_to_on' => Dates::iso($row->relates_to_on),
            'document_id' => $row->document_id,
            'checksum' => $row->checksum,
        ];
    }
}
