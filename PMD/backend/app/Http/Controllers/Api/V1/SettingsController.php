<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Assumptions\AssumptionKey;
use App\Domain\Operations\ImprovementKind;
use App\Domain\Strategy\StrategyRuleKey;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\Assumption;
use App\Models\AssumptionSet;
use App\Models\Property;
use App\Models\PropertyImprovement;
use App\Models\StrategyRule;
use App\Services\TaxPublisher;
use App\Services\TimelineRecorder;
use App\Support\MoneyFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    use AuthorizesEntities;

    public function indexAssumptions(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $rows = Assumption::query()
            ->where('ownership_entity_id', $entity->id)
            ->orderBy('key')
            ->orderBy('effective_from')
            ->get();

        return response()->json([
            'data' => $rows,
            'keys' => array_map(fn (AssumptionKey $key) => $key->value, AssumptionKey::cases()),
        ]);
    }

    public function indexStrategyRules(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $rows = StrategyRule::query()
            ->where('ownership_entity_id', $entity->id)
            ->orderBy('key')
            ->orderBy('effective_from')
            ->get();

        return response()->json([
            'data' => $rows,
            'keys' => array_map(fn (StrategyRuleKey $key) => $key->value, StrategyRuleKey::cases()),
        ]);
    }

    public function storeAssumption(Request $request, TimelineRecorder $timeline): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'set_name' => ['required', 'string', 'max:255'],
            'key' => ['required', Rule::enum(AssumptionKey::class)],
            'value' => ['required', 'integer'],
            'effective_from' => ['required', 'date'],
        ]);
        $entity = $this->entityAdministrableBy($request->user(), $data['ownership_entity_id']);
        $set = AssumptionSet::query()->firstOrCreate([
            'ownership_entity_id' => $entity->id,
            'name' => $data['set_name'],
        ]);
        $row = Assumption::query()->create([
            'ownership_entity_id' => $entity->id,
            'assumption_set_id' => $set->id,
            'key' => $data['key'],
            'value' => $data['value'],
            'effective_from' => $data['effective_from'],
        ]);
        $timeline->record($entity->id, 'assumption', $row->id, 'created', ['key' => $row->key, 'value' => $row->value]);

        return response()->json(['data' => $row], 201);
    }

    public function storeStrategyRule(Request $request, TimelineRecorder $timeline): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'key' => ['required', Rule::enum(StrategyRuleKey::class)],
            'threshold' => ['required', 'integer'],
            'watch_band' => ['nullable', 'integer', 'min:0'],
            'effective_from' => ['required', 'date'],
        ]);
        $entity = $this->entityAdministrableBy($request->user(), $data['ownership_entity_id']);
        $row = StrategyRule::query()->create([
            ...$data,
            'watch_band' => $data['watch_band'] ?? 0,
        ]);
        $timeline->record($entity->id, 'strategy_rule', $row->id, 'created', ['key' => $row->key, 'threshold' => $row->threshold]);

        return response()->json(['data' => $row], 201);
    }

    public function copyAssumptions(Request $request, TimelineRecorder $timeline): JsonResponse
    {
        $data = $request->validate([
            'from_ownership_entity_id' => ['required', 'uuid'],
            'ownership_entity_id' => ['required', 'uuid'],
            'effective_from' => ['required', 'date'],
        ]);
        $source = $this->entityVisibleTo($request->user(), $data['from_ownership_entity_id']);
        $destination = $this->entityAdministrableBy($request->user(), $data['ownership_entity_id']);
        if ($source->id === $destination->id) {
            throw ValidationException::withMessages([
                'from_ownership_entity_id' => 'Copy is a write onto another entity, not a shared set.',
            ]);
        }
        $set = AssumptionSet::query()->firstOrCreate([
            'ownership_entity_id' => $destination->id,
            'name' => 'Copied',
        ]);
        $copied = 0;
        foreach (AssumptionKey::cases() as $key) {
            $row = Assumption::query()
                ->where('ownership_entity_id', $source->id)
                ->where('key', $key->value)
                ->whereDate('effective_from', '<=', $data['effective_from'])
                ->orderByDesc('effective_from')
                ->first();
            if ($row === null) {
                continue;
            }
            $created = Assumption::query()->create([
                'ownership_entity_id' => $destination->id,
                'assumption_set_id' => $set->id,
                'key' => $key->value,
                'value' => $row->value,
                'effective_from' => $data['effective_from'],
            ]);
            $timeline->record($destination->id, 'assumption', $created->id, 'copied', [
                'key' => $key->value,
                'from_ownership_entity_id' => $source->id,
                'value' => $row->value,
            ]);
            $copied++;
        }

        return response()->json(['copied' => $copied], 201);
    }

    public function storeImprovement(Request $request, TaxPublisher $publisher, TimelineRecorder $timeline): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'kind' => ['required', Rule::enum(ImprovementKind::class)],
            'capital_cost_cents' => ['required', 'integer', 'min:0'],
            'monthly_income_cents' => ['nullable', 'integer'],
            'monthly_expense_cents' => ['nullable', 'integer'],
            'commissioned_on' => ['required', 'date'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $property = Property::query()->where('ownership_entity_id', $entity->id)->findOrFail($data['property_id']);
        $row = PropertyImprovement::query()->create([
            ...$data,
            'monthly_income_cents' => $data['monthly_income_cents'] ?? 0,
            'monthly_expense_cents' => $data['monthly_expense_cents'] ?? 0,
        ]);
        $publisher->improvement($row, $property, $entity);
        $timeline->record($entity->id, 'improvement', $row->id, 'created', ['kind' => $row->kind]);

        return response()->json([
            'data' => [
                'id' => $row->id,
                'kind' => $row->kind,
                'capital_cost' => MoneyFormat::decimal($row->capital_cost_cents),
                'monthly_income' => MoneyFormat::decimal($row->monthly_income_cents),
                'monthly_expense' => MoneyFormat::decimal($row->monthly_expense_cents),
                'currency' => 'ZAR',
            ],
        ], 201);
    }
}
