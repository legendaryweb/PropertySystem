<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OutboxEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Phase 3.4 — outbox polling endpoint (deliverable D §10.2).
 *
 * `GET /api/v1/changes?since=<cursor>&limit=100` returns the outbox events with
 * an opaque cursor (the event id, never a timestamp) and a `has_more` flag.
 * Events carry identity + checksum only; the consumer re-reads the source.
 */
class ChangeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'since' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $limit = (int) ($validated['limit'] ?? 100);
        $since = (int) ($validated['since'] ?? 0);

        $query = OutboxEvent::query()->orderBy('id');

        if ($since > 0) {
            $query->where('id', '>', $since);
        }

        // Fetch one extra row to detect whether another page exists.
        $events = $query->limit($limit + 1)->get();

        $hasMore = $events->count() > $limit;
        $page = $events->take($limit)->values();

        $data = $page->map(fn (OutboxEvent $event): array => [
            'id' => $event->id,
            'entity' => $event->entity,
            'entity_id' => $event->entity_id,
            'entity_uid' => $event->entity_uid,
            'change' => $event->change,
            'checksum' => $event->checksum,
            'occurred_at' => $event->occurred_at === null
                ? null
                : Carbon::parse($event->occurred_at)->utc()->format('Y-m-d\TH:i:s\Z'),
        ])->all();

        // The cursor is the last id returned, so a client can replay from an old
        // cursor or resume from exactly where it left off. When nothing was
        // returned the cursor stays put rather than moving backwards.
        $cursor = $page->isNotEmpty()
            ? (string) $page->last()->id
            : (string) $since;

        return response()->json([
            'data' => $data,
            'meta' => [
                'cursor' => $cursor,
                'has_more' => $hasMore,
            ],
        ]);
    }
}
