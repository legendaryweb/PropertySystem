<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Operations\ExpenseCategory;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Models\Property;
use App\Services\TaxPublisher;
use App\Services\TimelineRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): AnonymousResourceCollection
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $query = Expense::query()
            ->where('ownership_entity_id', $entity->id)
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('occurred_on');

        return ExpenseResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(Request $request, TaxPublisher $publisher, TimelineRecorder $timeline): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'amount_cents' => ['required', 'integer'],
            'occurred_on' => ['required', 'date'],
            'relates_to_on' => ['nullable', 'date'],
            'note' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['proposed', 'confirmed'])],
            'document_id' => ['nullable', 'uuid', 'exists:documents,id'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $property = Property::query()->where('ownership_entity_id', $entity->id)->findOrFail($data['property_id']);

        $expense = Expense::query()->create([
            ...$data,
            'relates_to_on' => $data['relates_to_on'] ?? $data['occurred_on'],
            'status' => $data['status'] ?? 'confirmed',
        ]);

        if ($expense->status === 'confirmed') {
            $publisher->expense($expense, $property, $entity);
        }
        $timeline->record($entity->id, 'expense', $expense->id, 'created', [
            'category' => $expense->category,
            'amount_cents' => $expense->amount_cents,
        ]);

        return (new ExpenseResource($expense->fresh()))->response()->setStatusCode(201);
    }

    public function confirm(Request $request, Expense $expense, TaxPublisher $publisher): ExpenseResource
    {
        $entity = $this->entityWritableBy($request->user(), $expense->ownership_entity_id);
        $property = Property::query()->findOrFail($expense->property_id);
        $expense->update(['status' => 'confirmed']);
        $publisher->expense($expense->fresh(), $property, $entity);

        return new ExpenseResource($expense->fresh());
    }
}
