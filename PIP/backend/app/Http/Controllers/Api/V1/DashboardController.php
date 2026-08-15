<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Deal\DealStage;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\Evidence;
use App\Models\KnowledgeFact;
use App\Models\Property;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'properties' => Property::query()->count(),
            'knowledge_facts' => KnowledgeFact::query()->count(),
            'evidence' => Evidence::query()->count(),
            'active_deals' => Deal::query()
                ->whereNotIn('stage', [DealStage::Dismissed])
                ->count(),
            'top_deals' => Deal::query()
                ->whereNotIn('stage', [DealStage::Dismissed])
                ->orderByDesc('composite_rank')
                ->limit(5)
                ->with('property')
                ->get()
                ->map(fn (Deal $deal) => [
                    'id' => $deal->id,
                    'property_address' => $deal->property?->address,
                    'composite_rank' => $deal->composite_rank,
                    'investment_score' => $deal->investment_score,
                    'risk_score' => $deal->risk_score,
                    'stage' => $deal->stage?->value,
                ]),
        ]);
    }
}
