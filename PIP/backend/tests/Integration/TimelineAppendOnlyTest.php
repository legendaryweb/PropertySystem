<?php

namespace Tests\Feature;

use App\Domain\Knowledge\TimelineEventType;
use App\Models\CalculationSnapshot;
use App\Models\TimelineEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TimelineAppendOnlyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function timeline_events_cannot_be_updated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $event = TimelineEvent::query()->create([
            'entity_type' => 'property',
            'entity_id' => 1,
            'event_type' => TimelineEventType::PropertyListed,
            'payload' => ['price' => 1_000_000],
            'occurred_at' => now(),
            'created_by' => $user->id,
        ]);

        $this->expectException(\RuntimeException::class);
        $event->update(['payload' => ['price' => 900_000]]);
    }

    #[Test]
    public function timeline_events_cannot_be_deleted(): void
    {
        $event = TimelineEvent::query()->create([
            'entity_type' => 'property',
            'entity_id' => 1,
            'event_type' => TimelineEventType::PropertyListed,
            'payload' => [],
            'occurred_at' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $event->delete();
    }

    #[Test]
    public function calculation_snapshots_cannot_be_updated(): void
    {
        $user = User::factory()->create();

        $snapshot = CalculationSnapshot::query()->create([
            'user_id' => $user->id,
            'engine' => 'financial',
            'engine_version' => '1.0.0',
            'entity_type' => 'property',
            'entity_id' => 1,
            'inputs' => ['purchase_price' => 1_000_000],
            'outputs' => ['net_yield' => 7.5],
            'calculated_at' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $snapshot->update(['outputs' => ['net_yield' => 8.0]]);
    }
}
