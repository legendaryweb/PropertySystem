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

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $entity->id,
            'A persisted tax entity must carry a UUID id.',
        );

        $found = TaxEntity::query()->find($entity->id);
        $this->assertSame($entity->id, $found?->id);
        $this->assertSame('Buckley Dynasty Investments (Pty) Ltd', $found?->name);
        $this->assertSame('business', $found?->type);
    }
}
