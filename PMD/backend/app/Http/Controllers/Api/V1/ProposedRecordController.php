<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\OwnershipEntity;
use App\Models\Property;
use App\Models\ProposedRecord;
use App\Models\RentalReceipt;
use App\Services\TaxPublisher;
use App\Services\TimelineRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProposedRecordController extends Controller
{
    use AuthorizesEntities;

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['nullable', 'uuid', 'exists:properties,id'],
            'entity' => ['required', Rule::in(['expense', 'rental_receipt', 'bond_movement'])],
            'payload' => ['required', 'array'],
        ]);
        $this->entityVisibleTo($request->user(), $data['ownership_entity_id']);
        $record = ProposedRecord::query()->create([
            ...$data,
            'status' => 'proposed',
            'source' => $request->bearerToken() ? 'hermes' : 'human',
        ]);

        return response()->json(['data' => $record], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $rows = ProposedRecord::query()
            ->where('ownership_entity_id', $entity->id)
            ->where('status', 'proposed')
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function confirm(Request $request, ProposedRecord $proposed_record, TaxPublisher $publisher, TimelineRecorder $timeline): JsonResponse
    {
        $entity = $this->entityWritableBy($request->user(), $proposed_record->ownership_entity_id);
        abort_if($proposed_record->status !== 'proposed', 409, 'Already decided.');

        DB::transaction(function () use ($proposed_record, $entity, $publisher, $timeline): void {
            $payload = $proposed_record->payload;
            if (! is_array($payload)) {
                throw ValidationException::withMessages([
                    'payload' => 'The proposed record has no payload.',
                ]);
            }
            match ($proposed_record->entity) {
                'expense' => $this->confirmExpense($proposed_record, $entity, $payload, $publisher),
                'rental_receipt' => $this->confirmReceipt($proposed_record, $entity, $payload, $publisher),
                'bond_movement' => $this->confirmMovement($proposed_record, $entity, $payload),
                default => throw ValidationException::withMessages([
                    'entity' => "Unsupported proposed entity {$proposed_record->entity}.",
                ]),
            };
            $proposed_record->update(['status' => 'confirmed']);
            $timeline->record($entity->id, 'proposed_record', $proposed_record->id, 'confirmed', [
                'entity' => $proposed_record->entity,
            ]);
        });

        return response()->json(['message' => 'Confirmed']);
    }

    public function reject(Request $request, ProposedRecord $proposed_record, TimelineRecorder $timeline): JsonResponse
    {
        $entity = $this->entityWritableBy($request->user(), $proposed_record->ownership_entity_id);
        abort_if($proposed_record->status !== 'proposed', 409, 'Already decided.');
        $proposed_record->update(['status' => 'rejected']);
        $timeline->record($entity->id, 'proposed_record', $proposed_record->id, 'rejected', [
            'entity' => $proposed_record->entity,
        ]);

        return response()->json(['message' => 'Rejected']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function confirmExpense(ProposedRecord $proposed, OwnershipEntity $entity, array $payload, TaxPublisher $publisher): void
    {
        $this->requirePayload($payload, ['category', 'amount_cents', 'occurred_on']);
        $expense = Expense::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $proposed->property_id,
            'category' => $payload['category'],
            'amount_cents' => $payload['amount_cents'],
            'occurred_on' => $payload['occurred_on'],
            'relates_to_on' => $payload['relates_to_on'] ?? $payload['occurred_on'],
            'status' => 'confirmed',
            'note' => $payload['note'] ?? 'Confirmed from proposed record',
        ]);
        $property = Property::query()
            ->where('ownership_entity_id', $entity->id)
            ->find($proposed->property_id);
        if (! $property instanceof Property) {
            throw ValidationException::withMessages([
                'property_id' => 'The proposed expense is not linked to a property.',
            ]);
        }
        $publisher->expense($expense, $property, $entity);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function confirmReceipt(ProposedRecord $proposed, OwnershipEntity $entity, array $payload, TaxPublisher $publisher): void
    {
        $this->requirePayload($payload, ['lease_id', 'amount_cents', 'received_on']);
        $lease = Lease::query()
            ->where('ownership_entity_id', $entity->id)
            ->findOrFail($payload['lease_id']);
        $receipt = RentalReceipt::query()->create([
            'ownership_entity_id' => $entity->id,
            'lease_id' => $lease->id,
            'received_on' => $payload['received_on'],
            'amount_cents' => $payload['amount_cents'],
            'status' => 'confirmed',
        ]);
        $publisher->receipt($receipt, $this->propertyOf($lease, $entity), $entity);
        unset($proposed);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function confirmMovement(ProposedRecord $proposed, OwnershipEntity $entity, array $payload): void
    {
        $this->requirePayload($payload, ['bond_id', 'type', 'amount_cents', 'occurred_on']);
        $bond = Bond::query()
            ->where('ownership_entity_id', $entity->id)
            ->findOrFail($payload['bond_id']);
        BondMovement::query()->create([
            'ownership_entity_id' => $entity->id,
            'bond_id' => $bond->id,
            'type' => $payload['type'],
            'amount_cents' => $payload['amount_cents'],
            'occurred_on' => $payload['occurred_on'],
        ]);
        unset($proposed);
    }

    private function propertyOf(Lease $lease, OwnershipEntity $entity): Property
    {
        $property = Property::query()
            ->where('ownership_entity_id', $entity->id)
            ->find($lease->property_id);
        if (! $property instanceof Property) {
            throw ValidationException::withMessages([
                'property_id' => 'The proposed receipt is not linked to a property.',
            ]);
        }

        return $property;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $keys
     */
    private function requirePayload(array $payload, array $keys): void
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $payload)) {
                throw ValidationException::withMessages([
                    "payload.{$key}" => "The payload is missing {$key}.",
                ]);
            }
        }
    }
}
