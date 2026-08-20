<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tax\LabelledFigure;
use App\Domain\Tax\TaxHealthSummary;
use App\Domain\Tax\TaxWarning;
use App\Http\Controllers\Controller;
use App\Models\TaxProfile;
use App\Services\TaxHealthService;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Profile tax-health summary (K §17). Every figure carries a value label
 * (K §18); PROJECTED/WARNING/REQUIRES REVIEW figures include their wording so
 * a bare number is never rendered.
 */
class TaxHealthController extends Controller
{
    public function __construct(private readonly TaxHealthService $health)
    {
    }

    public function show(Request $request, string $taxProfile): JsonResponse
    {
        $profile = TaxProfile::query()
            ->visibleTo($request->user())
            ->with(['entity', 'taxYear'])
            ->findOrFail($taxProfile);

        $asOf = $request->date('as_of') ?? now();

        $summary = $this->health->summarise(
            $profile,
            DateTimeImmutable::createFromInterface($asOf->toDateTime()),
        );

        return response()->json(['data' => $this->serialize($summary)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(TaxHealthSummary $summary): array
    {
        return [
            'profile_type' => $summary->profileType,
            'tax_year' => $summary->taxYear,
            'as_of' => $summary->asOf,
            'figures' => array_map(
                static fn (LabelledFigure $figure): array => [
                    'key' => $figure->key,
                    'label' => $figure->label->value,
                    'cents' => $figure->cents,
                    'text' => $figure->text,
                    'wording' => $figure->wording,
                ],
                $summary->figures,
            ),
            'warnings' => array_map(
                static fn (TaxWarning $warning): array => [
                    'message' => $warning->message,
                    'label' => $warning->label->value,
                ],
                $summary->warnings,
            ),
        ];
    }
}
