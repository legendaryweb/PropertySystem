<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tax\LineStatus;
use App\Domain\Tax\YearEndEstimateSerializer;
use App\Http\Controllers\Concerns\AuthorizesTaxProfiles;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaxDocumentResource;
use App\Http\Resources\TaxLineItemResource;
use App\Http\Resources\TaxLoanResource;
use App\Models\TaxDocument;
use App\Models\TaxLineItem;
use App\Models\TaxLoan;
use App\Services\YearEndEstimateService;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SARS-shaped year-end pack for a human to file. TAX prepares and evidences;
 * it does not eFile (K §1.2).
 */
class YearEndPackController extends Controller
{
    use AuthorizesTaxProfiles;

    public function __construct(private readonly YearEndEstimateService $estimates) {}

    public function show(Request $request, string $taxProfile): JsonResponse
    {
        $profile = $this->profileVisibleTo($request->user(), $taxProfile);
        $asOf = $profile->effectiveEndDate() ?? now();
        $estimate = $this->estimates->forProfile(
            $profile,
            DateTimeImmutable::createFromInterface($asOf->toDateTime()),
        );

        $entity = $profile->entity;
        $lines = TaxLineItem::query()
            ->where('tax_profile_id', $profile->id)
            ->where('status', LineStatus::Confirmed)
            ->orderBy('occurred_on')
            ->get();
        $documents = TaxDocument::query()
            ->where('tax_profile_id', $profile->id)
            ->latest()
            ->get();
        $loans = TaxLoan::query()
            ->visibleTo($request->user())
            ->where(function ($q) use ($entity): void {
                $q->where('lender_entity_id', $entity?->id)
                    ->orWhere('borrower_entity_id', $entity?->id);
            })
            ->with(['lender', 'borrower', 'movements'])
            ->get();

        return response()->json([
            'data' => [
                'who' => [
                    'id' => $entity?->id,
                    'name' => $entity?->name,
                    'type' => $entity?->type,
                    'tax_reference_number' => $entity?->tax_reference_number,
                    'identity_number' => $entity?->identity_number,
                    'tax_residency' => $entity?->tax_residency,
                    'date_of_birth' => $entity?->date_of_birth?->toDateString(),
                    'marital_status' => $entity?->marital_status,
                    'marriage_type' => $entity?->marriage_type,
                    'has_disability' => (bool) $entity?->has_disability,
                    'medical_scheme_member_months' => (int) $entity?->medical_scheme_member_months,
                    'medical_scheme_dependants' => (int) $entity?->medical_scheme_dependants,
                ],
                'year' => [
                    'id' => $profile->taxYear?->id,
                    'label' => $profile->taxYear?->label,
                    'start_date' => $profile->effectiveStartDate()?->toDateString(),
                    'end_date' => $profile->effectiveEndDate()?->toDateString(),
                ],
                'estimate' => YearEndEstimateSerializer::toArray($estimate),
                'lines' => TaxLineItemResource::collection($lines)->resolve(),
                'documents' => TaxDocumentResource::collection($documents)->resolve(),
                'loans' => TaxLoanResource::collection($loans)->resolve(),
                'filing_note' => 'TAX prepares this pack. A human files with SARS. There is no eFiling from this system.',
            ],
        ]);
    }
}
