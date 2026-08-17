<?php

namespace Tests\Integration;

use App\Models\TaxEntity;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

class TaxEntityPersistenceTest extends IntegrationTestCase
{
    #[Test]
    public function a_tax_entity_round_trips_through_eloquent(): void
    {
        $entity = TaxEntity::factory()->create([
            'name' => 'Buckley Dynasty Investments (Pty) Ltd',
            'type' => 'business',
        ]);

        $this->assertDatabaseHas('tax_entities', [
            'name' => 'Buckley Dynasty Investments (Pty) Ltd',
            'type' => 'business',
        ]);

        $this->assertNotEmpty($entity->id);
        $this->assertNotNull(TaxEntity::query()->find($entity->id));
    }
}
