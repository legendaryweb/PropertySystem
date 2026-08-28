<?php

namespace Tests\Functional\Api;

use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CreatesGrantedEntity;
use Tests\Support\FunctionalTestCase;

class PropertyRegistryTest extends FunctionalTestCase
{
    use CreatesGrantedEntity;

    #[Test]
    public function creating_a_property_without_a_registry_url_mints_a_local_uid(): void
    {
        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $response = $this->postJson('/api/v1/properties', [
            'ownership_entity_id' => $world['entity']->id,
            'label' => 'Off-market unit',
            'erf_number' => '1234',
            'purchase_price_cents' => 105_000_000,
            'purchased_on' => '2025-03-01',
        ])->assertCreated();

        $this->assertNotEmpty($response->json('data.property_uid'));
        $this->assertSame('1050000.00', $response->json('data.purchase_price'));
        $this->assertArrayNotHasKey('asking_price', $response->json('data'));
        $this->assertArrayNotHasKey('listing_price', $response->json('data'));
    }

    #[Test]
    public function adopting_from_pip_uses_the_registry_uid_and_the_human_contract_price(): void
    {
        Http::fake([
            'http://pip.test/api/v1/properties/88' => Http::response([
                'data' => [
                    'id' => 88,
                    'erf_number' => '4321',
                    'scheme_name' => 'La Raigne',
                    'scheme_number' => 'SS 12/2018',
                    'unit_number' => '12',
                    'title_deed_number' => null,
                ],
            ], 200),
            'http://registry.test/registry/resolve' => Http::response([
                'property_uid' => '11111111-1111-1111-1111-111111111111',
                'minted' => false,
            ], 200),
        ]);

        config([
            'services.pip.base_url' => 'http://pip.test',
            'services.pip.token' => 'pip-token',
            'services.registry.base_url' => 'http://registry.test',
        ]);

        $world = $this->ownerWithEntity();
        Sanctum::actingAs($world['user']);

        $this->postJson('/api/v1/properties/from-pip', [
            'ownership_entity_id' => $world['entity']->id,
            'pip_property_id' => '88',
            'purchase_price_cents' => 1_050_000_00,
            'purchased_on' => '2025-03-01',
            'label' => 'La Raigne 12',
        ])
            ->assertCreated()
            ->assertJsonPath('data.property_uid', '11111111-1111-1111-1111-111111111111')
            ->assertJsonPath('data.purchase_price', '1050000.00')
            ->assertJsonPath('data.label', 'La Raigne 12');
    }
}
