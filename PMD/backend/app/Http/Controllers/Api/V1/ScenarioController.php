<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\CashFlow\PropertyCashFlow;
use App\Domain\Scenario\ScenarioEngine;
use App\Domain\Scenario\ScenarioFamily;
use App\Domain\Scenario\ScenarioInput;
use App\Domain\Scenario\ScenarioModification;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Http\Resources\CashFlowResource;
use App\Models\Property;
use App\Models\Scenario;
use App\Models\ScenarioResult;
use App\Services\PropertyPerformanceService;
use App\Support\MoneyFormat;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScenarioController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $rows = Scenario::query()
            ->where('ownership_entity_id', $entity->id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $rows->map(fn (Scenario $row): array => [
                'id' => $row->id,
                'name' => $row->name,
                'property_id' => $row->property_id,
                'modifications' => $row->modifications,
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['nullable', 'uuid', 'exists:properties,id'],
            'name' => ['required', 'string', 'max:255'],
            'modifications' => ['required', 'array', 'min:1'],
            'modifications.*.family' => ['required', Rule::in(['bond', 'rental', 'interest', 'expense', 'acquisition'])],
            'modifications.*.field' => ['required', 'string'],
            'modifications.*.delta_cents' => ['required', 'integer'],
        ]);
        $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $scenario = Scenario::query()->create($data);

        return response()->json(['data' => $scenario], 201);
    }

    public function compute(
        Request $request,
        Scenario $scenario,
        PropertyPerformanceService $performance,
        ScenarioEngine $engine,
    ): JsonResponse {
        $month = new DateTimeImmutable((string) $request->query('month', now()->format('Y-m-01')));

        return response()->json(['data' => $this->run($request, $scenario, $month, $performance, $engine)]);
    }

    public function compare(
        Request $request,
        Scenario $left,
        Scenario $right,
        PropertyPerformanceService $performance,
        ScenarioEngine $engine,
    ): JsonResponse {
        $this->entityVisibleTo($request->user(), $left->ownership_entity_id);
        if (
            $left->ownership_entity_id !== $right->ownership_entity_id
            || $left->property_id === null
            || $left->property_id !== $right->property_id
        ) {
            return response()->json([
                'code' => 'validation_failed',
                'message' => 'Scenarios are comparable only over the same property, entity and period.',
            ], 422);
        }
        $month = new DateTimeImmutable((string) $request->query('month', now()->format('Y-m-01')));
        $a = $this->run($request, $left, $month, $performance, $engine);
        $b = $this->run($request, $right, $month, $performance, $engine);

        return response()->json([
            'data' => [
                'comparable' => true,
                'month' => $month->format('Y-m-d'),
                'base' => $a['base'],
                'left' => [
                    'id' => $left->id,
                    'name' => $left->name,
                    'modified' => $a['modified'],
                    'required_capital' => $a['required_capital'],
                ],
                'right' => [
                    'id' => $right->id,
                    'name' => $right->name,
                    'modified' => $b['modified'],
                    'required_capital' => $b['required_capital'],
                ],
                'currency' => 'ZAR',
            ],
        ]);
    }

    /**
     * @return array{base: array<string, mixed>, modified: array<string, mixed>, required_capital: string, currency: string}
     */
    private function run(
        Request $request,
        Scenario $scenario,
        DateTimeImmutable $month,
        PropertyPerformanceService $performance,
        ScenarioEngine $engine,
    ): array {
        $this->entityVisibleTo($request->user(), $scenario->ownership_entity_id);
        abort_if($scenario->property_id === null, 422, 'Scenario needs a property.');
        $property = Property::query()->findOrFail($scenario->property_id);
        $modifications = $scenario->modifications;
        if (! is_array($modifications)) {
            abort(422, 'Scenario has no modifications.');
        }

        $rateDeltaBps = 0;
        $mods = [];
        foreach ($modifications as $row) {
            $field = (string) $row['field'];
            $delta = (int) $row['delta_cents'];
            if ($field === 'rate_bps') {
                $rateDeltaBps += $delta;

                continue;
            }
            $mods[] = new ScenarioModification(
                ScenarioFamily::from($row['family']),
                $field,
                $delta,
            );
        }

        $baseFlow = $performance->forMonth($property, $month, persist: false);
        $shiftedFlow = $rateDeltaBps === 0
            ? $baseFlow
            : $performance->forMonth($property, $month, persist: false, rateDeltaBps: $rateDeltaBps);

        $result = $engine->run(
            $this->inputFrom($baseFlow),
            $mods,
            $rateDeltaBps === 0 ? null : $this->inputFrom($shiftedFlow),
        );
        $payload = [
            'base' => (new CashFlowResource($result->base))->toArray($request),
            'modified' => (new CashFlowResource($result->modified))->toArray($request),
            'required_capital' => MoneyFormat::decimal($result->requiredCapitalCents),
            'currency' => 'ZAR',
        ];
        ScenarioResult::query()->create([
            'ownership_entity_id' => $scenario->ownership_entity_id,
            'scenario_id' => $scenario->id,
            'base' => $payload['base'],
            'modified' => $payload['modified'],
            'value_label' => $result->modified->label->value,
        ]);

        return $payload;
    }

    private function inputFrom(PropertyCashFlow $flow): ScenarioInput
    {
        return new ScenarioInput(
            $flow->grossRentalCents - $flow->otherIncomeCents,
            $flow->otherIncomeCents,
            $flow->grossRentalCents - $flow->vacancyAdjustedRentalCents,
            0,
            $flow->operatingExpensesCents,
            $flow->financingCostCents,
            $flow->bondCapitalCents,
            $flow->debtReductionCents - $flow->bondCapitalCents,
            $flow->totalBondPaymentCents,
        );
    }
}
