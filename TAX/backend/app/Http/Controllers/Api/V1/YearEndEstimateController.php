<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tax\YearEndEstimateSerializer;
use App\Http\Controllers\Concerns\AuthorizesTaxProfiles;
use App\Http\Controllers\Controller;
use App\Services\YearEndEstimateService;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class YearEndEstimateController extends Controller
{
    use AuthorizesTaxProfiles;

    public function __construct(private readonly YearEndEstimateService $estimates) {}

    public function show(Request $request, string $taxProfile): JsonResponse
    {
        $profile = $this->profileVisibleTo($request->user(), $taxProfile);
        $asOf = $request->date('as_of') ?? $profile->effectiveEndDate() ?? now();

        $estimate = $this->estimates->forProfile(
            $profile,
            DateTimeImmutable::createFromInterface($asOf->toDateTime()),
        );

        return response()->json(['data' => YearEndEstimateSerializer::toArray($estimate)]);
    }
}
