<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use App\Services\EntitySearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SearchIndexLifecycleTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_removes_a_property_from_the_search_index_on_delete(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '1 Search Street',
        ]);

        $this->mock(EntitySearchService::class, function ($mock) use ($property) {
            $mock->shouldReceive('delete')
                ->once()
                ->with('property', $property->id);
        });

        $this->deleteJson("/api/v1/properties/{$property->id}")
            ->assertOk();

        $this->assertSoftDeleted('properties', ['id' => $property->id]);
    }

    #[Test]
    public function it_removes_an_evidence_record_from_the_search_index_on_delete(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $evidence = \App\Models\Evidence::query()->create([
            'user_id' => $user->id,
            'source' => 'Test source',
            'source_type' => \App\Domain\Knowledge\SourceType::Manual,
            'entity_type' => 'property',
            'entity_id' => 1,
        ]);

        $this->mock(EntitySearchService::class, function ($mock) use ($evidence) {
            $mock->shouldReceive('delete')
                ->once()
                ->with('evidence', $evidence->id);
        });

        $this->deleteJson("/api/v1/evidence/{$evidence->id}")
            ->assertOk();
    }
}
