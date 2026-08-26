<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\TimelineEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimelineController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $query = TimelineEvent::query()
            ->where('ownership_entity_id', $entity->id)
            ->when($request->query('entity'), fn ($q, $type) => $q->where('entity', $type))
            ->when($request->query('entity_id'), fn ($q, $id) => $q->where('entity_id', $id))
            ->orderByDesc('occurred_at');

        return response()->json(['data' => $this->paginateOrAll($query, $request)]);
    }
}
