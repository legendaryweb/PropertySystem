<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Bond\BondMovementType;
use App\Domain\Bond\BondReconciliationService;
use App\Domain\Bond\BondScheduleComposer;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\BondResource;
use App\Models\Bond;
use App\Models\BondMovement;
use App\Models\BondRateChange;
use App\Models\BondReconciliationItem;
use App\Models\BondStatement;
use App\Models\Property;
use App\Services\BondScheduleRecorder;
use App\Services\BondScheduleService;
use App\Services\TimelineRecorder;
use App\Support\MoneyFormat;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class BondController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): AnonymousResourceCollection
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $query = Bond::query()
            ->where('ownership_entity_id', $entity->id)
            ->with('rateChanges')
            ->orderBy('bank');

        return BondResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(Request $request, TimelineRecorder $timeline): BondResource
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'bank' => ['required', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:64'],
            'original_principal_cents' => ['required', 'integer', 'min:1'],
            'original_term_months' => ['required', 'integer', 'min:1'],
            'payment_day' => ['required', 'integer', 'min:1', 'max:28'],
            'scheduled_repayment_cents' => ['required', 'integer', 'min:1'],
            'first_payment_on' => ['required', 'date'],
            'rate_type' => ['nullable', Rule::in(['linked', 'fixed'])],
            'rate_bps' => ['required', 'integer', 'min:0'],
            'rate_effective_on' => ['required', 'date'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        Property::query()->where('ownership_entity_id', $entity->id)->findOrFail($data['property_id']);

        $bond = Bond::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $data['property_id'],
            'bank' => $data['bank'],
            'account_number' => $data['account_number'] ?? null,
            'original_principal_cents' => $data['original_principal_cents'],
            'original_term_months' => $data['original_term_months'],
            'payment_day' => $data['payment_day'],
            'scheduled_repayment_cents' => $data['scheduled_repayment_cents'],
            'first_payment_on' => $data['first_payment_on'],
            'rate_type' => $data['rate_type'] ?? 'linked',
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $entity->id,
            'bond_id' => $bond->id,
            'effective_on' => $data['rate_effective_on'],
            'rate_bps' => $data['rate_bps'],
        ]);
        $timeline->record($entity->id, 'bond', $bond->id, 'created', [
            'bank' => $bond->bank,
            'original_principal_cents' => $bond->original_principal_cents,
        ]);

        return new BondResource($bond->load('rateChanges'));
    }

    public function show(Request $request, Bond $bond): BondResource
    {
        $this->entityVisibleTo($request->user(), $bond->ownership_entity_id);

        return new BondResource($bond->load(['rateChanges', 'reconciliationItems']));
    }

    public function storeRateChange(Request $request, Bond $bond): BondResource
    {
        $this->entityWritableBy($request->user(), $bond->ownership_entity_id);
        $data = $request->validate([
            'effective_on' => ['required', 'date'],
            'rate_bps' => ['required', 'integer', 'min:0'],
        ]);
        BondRateChange::query()->create([
            'ownership_entity_id' => $bond->ownership_entity_id,
            'bond_id' => $bond->id,
            'effective_on' => $data['effective_on'],
            'rate_bps' => $data['rate_bps'],
        ]);

        return new BondResource($bond->fresh('rateChanges'));
    }

    public function storeMovement(Request $request, Bond $bond): JsonResponse
    {
        $this->entityWritableBy($request->user(), $bond->ownership_entity_id);
        $data = $request->validate([
            'type' => ['required', Rule::enum(BondMovementType::class)],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'occurred_on' => ['required', 'date'],
        ]);
        BondMovement::query()->create([
            'ownership_entity_id' => $bond->ownership_entity_id,
            'bond_id' => $bond->id,
            ...$data,
        ]);

        return response()->json(['message' => 'Movement recorded'], 201);
    }

    public function storeStatement(Request $request, Bond $bond, BondScheduleService $schedules, BondReconciliationService $reconciliation): JsonResponse
    {
        $this->entityWritableBy($request->user(), $bond->ownership_entity_id);
        $data = $request->validate([
            'statement_on' => ['required', 'date'],
            'closing_balance_cents' => ['required', 'integer'],
        ]);
        $statement = BondStatement::query()->create([
            'ownership_entity_id' => $bond->ownership_entity_id,
            'bond_id' => $bond->id,
            ...$data,
            'checksum' => null,
        ]);
        $statement->update(['checksum' => $statement->materialChecksum()]);

        $schedule = $schedules->forBond($bond, new DateTimeImmutable($data['statement_on']));
        $closing = $schedule === [] ? (int) $bond->original_principal_cents : $schedule[array_key_last($schedule)]->closingCents;
        $item = $reconciliation->compare($closing, (int) $data['closing_balance_cents']);
        if ($item !== null) {
            BondReconciliationItem::query()->create([
                'ownership_entity_id' => $bond->ownership_entity_id,
                'bond_id' => $bond->id,
                'bond_statement_id' => $statement->id,
                'schedule_closing_cents' => $item->scheduleClosingCents,
                'statement_closing_cents' => $item->statementClosingCents,
                'difference_cents' => $item->differenceCents,
                'message' => $item->message,
            ]);
        }

        return response()->json([
            'statement_id' => $statement->id,
            'schedule_closing' => MoneyFormat::decimal($closing),
            'reconciled' => $item === null,
        ], 201);
    }

    public function schedule(Request $request, Bond $bond, BondScheduleService $schedules, BondScheduleRecorder $recorder): JsonResponse
    {
        $this->entityVisibleTo($request->user(), $bond->ownership_entity_id);
        $through = new DateTimeImmutable((string) $request->query('through', now()->format('Y-m-d')));
        $periods = $schedules->forBond($bond, $through);
        foreach ($periods as $period) {
            $recorder->persist($bond, $period);
        }
        $remaining = $schedules->remainingMonths($bond, $through->modify('+1 day'));

        return response()->json([
            'data' => array_map(fn ($period) => [
                'period_start' => $period->periodStart->format('Y-m-d'),
                'period_end' => $period->periodEnd->format('Y-m-d'),
                'opening' => MoneyFormat::decimal($period->openingCents),
                'interest' => MoneyFormat::decimal($period->interestCents),
                'scheduled_repayment' => MoneyFormat::decimal($period->scheduledRepaymentCents),
                'capital' => MoneyFormat::decimal($period->capitalCents),
                'additional_capital' => MoneyFormat::decimal($period->additionalCapitalCents),
                'advances' => MoneyFormat::decimal($period->advancesCents),
                'total_payment' => MoneyFormat::decimal($period->totalPaymentCents),
                'closing' => MoneyFormat::decimal($period->closingCents),
                'value_label' => $period->label->value,
                'currency' => 'ZAR',
            ], $periods),
            'remaining_months' => $remaining,
            'engine_version' => BondScheduleComposer::VERSION,
        ]);
    }
}
