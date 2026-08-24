<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\GrantLevel;
use App\Domain\Tax\LoanForecast;
use App\Domain\Tax\LoanForecastSegment;
use App\Domain\Tax\ValueLabel;
use App\Exceptions\ScopeViolationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaxLoan\StoreTaxLoanMovementRequest;
use App\Http\Requests\TaxLoan\StoreTaxLoanRequest;
use App\Http\Requests\TaxLoan\UpdateTaxLoanRequest;
use App\Http\Resources\TaxLoanMovementResource;
use App\Http\Resources\TaxLoanResource;
use App\Models\TaxEntity;
use App\Models\TaxLoan;
use App\Models\User;
use App\Services\LoanForecastService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaxLoanController extends Controller
{
    public function __construct(private readonly LoanForecastService $forecastService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return TaxLoanResource::collection(
            $this->paginateOrAll(
                TaxLoan::query()->visibleTo($request->user())->latest(),
                $request,
            )
        );
    }

    public function store(StoreTaxLoanRequest $request): TaxLoanResource
    {
        $user = $request->user();

        $lender = TaxEntity::query()->findOrFail($request->validated('lender_entity_id'));
        $borrower = TaxEntity::query()->findOrFail($request->validated('borrower_entity_id'));

        // Cross-entity recording fails closed (K §3.3): both sides must be
        // referenceable, never a silently-omitted party.
        if (! $this->canReference($lender, $user) || ! $this->canReference($borrower, $user)) {
            throw new ScopeViolationException('A grant on both entities is required to record a loan.');
        }

        $loan = TaxLoan::query()->create([
            ...$request->validated(),
            'created_by' => $user->id,
        ]);

        return new TaxLoanResource($loan->load(['lender', 'borrower']));
    }

    public function show(Request $request, string $taxLoan): TaxLoanResource
    {
        $loan = TaxLoan::query()->visibleTo($request->user())->findOrFail($taxLoan);

        return new TaxLoanResource($loan->load(['lender', 'borrower', 'movements']));
    }

    public function update(UpdateTaxLoanRequest $request, string $taxLoan): TaxLoanResource
    {
        $user = $request->user();

        $loan = TaxLoan::query()->visibleTo($user)->findOrFail($taxLoan);

        if ($loan->created_by !== $user->id) {
            abort(403, 'Only the creator may update a loan.');
        }

        $loan->update($request->validated());

        return new TaxLoanResource($loan->fresh()->load(['lender', 'borrower']));
    }

    public function destroy(Request $request, string $taxLoan): JsonResponse
    {
        $user = $request->user();

        $loan = TaxLoan::query()->visibleTo($user)->findOrFail($taxLoan);

        if ($loan->created_by !== $user->id) {
            abort(403, 'Only the creator may delete a loan.');
        }

        $loan->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function storeMovement(StoreTaxLoanMovementRequest $request, string $taxLoan): JsonResponse
    {
        $user = $request->user();
        $loan = TaxLoan::query()->visibleTo($user)->findOrFail($taxLoan);

        $movement = $loan->movements()->create($request->validated());

        return response()->json(
            ['data' => (new TaxLoanMovementResource($movement))->resolve()],
            201,
        );
    }

    public function forecast(Request $request, string $taxLoan): JsonResponse
    {
        $validated = $request->validate(['end_date' => ['nullable', 'date']]);

        $loan = TaxLoan::query()
            ->visibleTo($request->user())
            ->with('movements')
            ->findOrFail($taxLoan);

        $endDate = isset($validated['end_date'])
            ? new DateTimeImmutable($validated['end_date'])
            : $this->defaultEndDate($loan);

        $startDate = DateTimeImmutable::createFromInterface($loan->start_date->toDateTime());

        if ($endDate <= $startDate) {
            abort(422, 'end_date must be after the loan start date.');
        }

        $forecast = $this->forecastService->forecast($loan, $endDate);

        return response()->json(['data' => $this->serializeForecast($forecast)]);
    }

    private function defaultEndDate(TaxLoan $loan): DateTimeImmutable
    {
        if ($loan->maturity !== null) {
            return DateTimeImmutable::createFromInterface($loan->maturity->toDateTime());
        }

        return DateTimeImmutable::createFromInterface(
            $loan->start_date->copy()->addYear()->subDay()->toDateTime()
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeForecast(LoanForecast $forecast): array
    {
        return [
            'segments' => array_map(
                static fn (LoanForecastSegment $s): array => [
                    'from' => $s->from->format('Y-m-d'),
                    'to' => $s->to->format('Y-m-d'),
                    'balance_cents' => $s->balanceCents,
                    'interest_cents' => $s->interestCents,
                ],
                $forecast->segments,
            ),
            'final_balance_cents' => $forecast->finalBalanceCents,
            'total_interest_cents' => $forecast->totalInterestCents,
            'total_capitalised_cents' => $forecast->totalCapitalisedCents,
            'value_label' => ValueLabel::Projected->value,
        ];
    }

    /**
     * A user may reference (integrate) an entity when they created it or hold
     * an integrate-level-or-higher grant on one of its profiles (K §3.2).
     */
    private function canReference(TaxEntity $entity, User $user): bool
    {
        if ($entity->isCreator($user)) {
            return true;
        }

        return $entity->profiles()
            ->whereHas('grants', fn (Builder $g) => $g
                ->where('user_id', $user->id)
                ->whereIn('grant_level', [
                    GrantLevel::Integrate->value,
                    GrantLevel::Admin->value,
                    GrantLevel::Owner->value,
                ]))
            ->exists();
    }
}
