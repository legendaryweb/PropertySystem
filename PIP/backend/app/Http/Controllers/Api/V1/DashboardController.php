<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Deal\DealStage;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\Evidence;
use App\Models\KnowledgeFact;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        return response()->json([
            'properties' => Property::query()->where('user_id', $userId)->count(),
            'knowledge_facts' => KnowledgeFact::query()->where('user_id', $userId)->count(),
            'evidence' => Evidence::query()->where('user_id', $userId)->count(),
            'active_deals' => Deal::query()
                ->where('user_id', $userId)
                ->whereNotIn('stage', [DealStage::Dismissed])
                ->count(),
            'top_deals' => Deal::query()
                ->where('user_id', $userId)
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
