<?php

namespace Tests\Functional\Api;

use App\Jobs\IndexEntityJob;
use App\Models\User;
use App\Services\EntitySearchService;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FunctionalTestCase;

class MunicipalitySuburbTest extends FunctionalTestCase
{
    #[Test]
    public function municipalities_support_full_crud(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/v1/municipalities', [
            'name' => 'City of Tshwane',
            'province' => 'Gauteng',
        ])->assertCreated();

        $id = $created->json('data.id');
        $this->assertNotNull($id);
        Queue::assertPushed(IndexEntityJob::class);

        $this->getJson('/api/v1/municipalities')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'City of Tshwane');

        $this->getJson("/api/v1/municipalities/{$id}")
            ->assertOk()
            ->assertJsonPath('data.province', 'Gauteng');

        $this->patchJson("/api/v1/municipalities/{$id}", ['name' => 'Tshwane'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Tshwane');

        $this->mock(EntitySearchService::class, function ($mock) use ($id) {
            $mock->shouldReceive('delete')->once()->with('municipality', $id);
        });

        $this->deleteJson("/api/v1/municipalities/{$id}")
            ->assertOk()
            ->assertJsonPath('message', 'Deleted');

        $this->assertSoftDeleted('municipalities', ['id' => $id]);
    }

    #[Test]
    public function suburbs_support_full_crud(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $municipalityId = $this->postJson('/api/v1/municipalities', [
            'name' => 'City of Tshwane',
        ])->assertCreated()->json('data.id');

        $created = $this->postJson('/api/v1/suburbs', [
            'municipality_id' => $municipalityId,
            'name' => 'Centurion',
            'postal_code' => '0157',
        ])->assertCreated();

        $id = $created->json('data.id');
        $this->assertNotNull($id);

        $this->getJson('/api/v1/suburbs')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Centurion');

        $this->getJson("/api/v1/suburbs/{$id}")
            ->assertOk()
            ->assertJsonPath('data.postal_code', '0157');

        $this->patchJson("/api/v1/suburbs/{$id}", ['name' => 'Centurion East'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Centurion East');

        $this->mock(EntitySearchService::class, function ($mock) use ($id) {
            $mock->shouldReceive('delete')->once()->with('suburb', $id);
        });

        $this->deleteJson("/api/v1/suburbs/{$id}")
            ->assertOk()
            ->assertJsonPath('message', 'Deleted');

        $this->assertSoftDeleted('suburbs', ['id' => $id]);
    }
}
