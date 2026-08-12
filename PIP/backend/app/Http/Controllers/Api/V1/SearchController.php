<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\EntitySearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private EntitySearchService $entitySearchService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $results = $this->entitySearchService->search(
            query: $request->string('q')->toString(),
            filters: array_filter([
                'entity_type' => $request->query('entity_type'),
            ]),
            limit: min((int) $request->query('limit', 20), 100),
        );

        return response()->json(['data' => $results]);
    }
}
