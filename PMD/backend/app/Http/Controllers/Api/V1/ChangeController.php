<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OutboxEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChangeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $since = (int) $request->query('since', 0);
        $limit = min(200, max(1, $request->integer('limit', 100)));
        $rows = OutboxEvent::query()
            ->where('id', '>', $since)
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();
        $hasMore = $rows->count() > $limit;
        $data = $rows->take($limit)->values();
        $last = $data->last();
        $cursor = $last instanceof OutboxEvent ? $last->id : $since;

        return response()->json([
            'data' => $data,
            'meta' => [
                'cursor' => $cursor,
                'has_more' => $hasMore,
            ],
        ]);
    }
}
