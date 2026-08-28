<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeaseResource;
use App\Models\Arrear;
use App\Models\Lease;
use App\Models\LeaseEscalation;
use App\Models\Property;
use App\Models\RentalInvoice;
use App\Models\RentalReceipt;
use App\Models\Tenant;
use App\Models\TenantDeposit;
use App\Models\Vacancy;
use App\Services\ArrearRecorder;
use App\Services\PropertyPerformanceService;
use App\Services\TaxPublisher;
use App\Services\TimelineRecorder;
use App\Support\MoneyFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeaseController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): AnonymousResourceCollection
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $query = Lease::query()
            ->where('ownership_entity_id', $entity->id)
            ->with(['tenant', 'receipts', 'invoices', 'escalations'])
            ->orderByDesc('starts_on');

        return LeaseResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(Request $request, TimelineRecorder $timeline): LeaseResource
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'tenant_name' => ['required', 'string', 'max:255'],
            'tenant_email' => ['nullable', 'email'],
            'tenant_phone' => ['nullable', 'string', 'max:64'],
            'contractual_rent_cents' => ['required', 'integer', 'min:1'],
            'escalation_bps' => ['nullable', 'integer', 'min:0'],
            'escalation_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date'],
            'deposit_cents' => ['nullable', 'integer', 'min:0'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        Property::query()->where('ownership_entity_id', $entity->id)->findOrFail($data['property_id']);
        $tenant = Tenant::query()->create([
            'ownership_entity_id' => $entity->id,
            'name' => $data['tenant_name'],
            'email' => $data['tenant_email'] ?? null,
            'phone' => $data['tenant_phone'] ?? null,
        ]);
        $lease = Lease::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $data['property_id'],
            'tenant_id' => $tenant->id,
            'contractual_rent_cents' => $data['contractual_rent_cents'],
            'escalation_bps' => $data['escalation_bps'] ?? 0,
            'escalation_month' => $data['escalation_month'] ?? null,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'] ?? null,
            'deposit_cents' => $data['deposit_cents'] ?? 0,
        ]);
        if ((int) $lease->deposit_cents > 0) {
            TenantDeposit::query()->create([
                'ownership_entity_id' => $entity->id,
                'lease_id' => $lease->id,
                'amount_cents' => $lease->deposit_cents,
                'held_on' => $data['starts_on'],
            ]);
        }
        $timeline->record($entity->id, 'lease', $lease->id, 'created', [
            'contractual_rent_cents' => $lease->contractual_rent_cents,
        ]);

        return new LeaseResource($lease->load(['tenant', 'escalations']));
    }

    public function storeEscalation(Request $request, Lease $lease): JsonResponse
    {
        $this->entityWritableBy($request->user(), $lease->ownership_entity_id);
        $data = $request->validate([
            'effective_on' => ['required', 'date'],
            'new_rent_cents' => ['required', 'integer', 'min:1'],
        ]);
        LeaseEscalation::query()->create([
            'ownership_entity_id' => $lease->ownership_entity_id,
            'lease_id' => $lease->id,
            ...$data,
        ]);

        return response()->json(['message' => 'Escalation recorded'], 201);
    }

    public function storeReceipt(Request $request, Lease $lease, TaxPublisher $publisher, PropertyPerformanceService $performance, ArrearRecorder $arrears): JsonResponse
    {
        $entity = $this->entityWritableBy($request->user(), $lease->ownership_entity_id);
        $data = $request->validate([
            'received_on' => ['required', 'date'],
            'amount_cents' => ['required', 'integer', 'min:1'],
        ]);
        $receipt = RentalReceipt::query()->create([
            'ownership_entity_id' => $lease->ownership_entity_id,
            'lease_id' => $lease->id,
            'status' => 'confirmed',
            ...$data,
        ]);
        $property = $lease->property()->firstOrFail();
        $month = new \DateTimeImmutable($data['received_on']);
        $split = $performance->occupancyFor($property, $month, $lease);
        $arrears->record($lease, $month, $split, $performance->contractualRentOn($lease, $month->modify('first day of this month')));
        $publisher->receipt($receipt, $property, $entity);

        return response()->json(['id' => $receipt->id], 201);
    }

    public function storeInvoice(Request $request, Lease $lease): JsonResponse
    {
        $this->entityWritableBy($request->user(), $lease->ownership_entity_id);
        $data = $request->validate([
            'period_on' => ['required', 'date'],
            'amount_cents' => ['required', 'integer', 'min:1'],
        ]);
        $invoice = RentalInvoice::query()->create([
            'ownership_entity_id' => $lease->ownership_entity_id,
            'lease_id' => $lease->id,
            'status' => 'issued',
            ...$data,
        ]);

        return response()->json(['id' => $invoice->id], 201);
    }

    public function storeVacancy(Request $request, Lease $lease): JsonResponse
    {
        $this->entityWritableBy($request->user(), $lease->ownership_entity_id);
        $data = $request->validate([
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date'],
        ]);
        $vacancy = Vacancy::query()->create([
            'ownership_entity_id' => $lease->ownership_entity_id,
            'property_id' => $lease->property_id,
            ...$data,
        ]);

        return response()->json(['id' => $vacancy->id], 201);
    }

    public function storeWriteOff(Request $request, Lease $lease): JsonResponse
    {
        $this->entityWritableBy($request->user(), $lease->ownership_entity_id);
        $data = $request->validate([
            'period_on' => ['required', 'date'],
            'amount_cents' => ['required', 'integer', 'min:1'],
        ]);
        $period = (new \DateTimeImmutable($data['period_on']))->modify('first day of this month')->format('Y-m-d');
        $existing = Arrear::query()->where('lease_id', $lease->id)->whereDate('period_on', $period)->first();
        $arrear = Arrear::query()->updateOrCreate(
            ['lease_id' => $lease->id, 'period_on' => $period],
            [
                'ownership_entity_id' => $lease->ownership_entity_id,
                'contractual_cents' => (int) $lease->contractual_rent_cents,
                'received_cents' => $existing instanceof Arrear ? (int) $existing->received_cents : 0,
                'amount_cents' => $existing instanceof Arrear ? (int) $existing->amount_cents : (int) $lease->contractual_rent_cents,
                'written_off_cents' => $data['amount_cents'],
            ],
        );

        return response()->json([
            'id' => $arrear->id,
            'written_off' => MoneyFormat::decimal((int) $arrear->written_off_cents),
            'currency' => 'ZAR',
        ], 201);
    }

    public function storeDepositInterest(Request $request, Lease $lease): JsonResponse
    {
        $this->entityWritableBy($request->user(), $lease->ownership_entity_id);
        $data = $request->validate([
            'amount_cents' => ['required', 'integer'],
        ]);
        $deposit = TenantDeposit::query()->where('lease_id', $lease->id)->whereNull('released_on')->firstOrFail();
        $deposit->update([
            'accrued_interest_cents' => (int) $deposit->accrued_interest_cents + $data['amount_cents'],
        ]);

        return response()->json([
            'id' => $deposit->id,
            'accrued_interest' => MoneyFormat::decimal((int) $deposit->accrued_interest_cents),
            'amount' => MoneyFormat::decimal((int) $deposit->amount_cents),
            'currency' => 'ZAR',
        ]);
    }
}
