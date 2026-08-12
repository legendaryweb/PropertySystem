<?php

namespace Database\Seeders;

use App\Domain\Knowledge\SourceType;
use App\Domain\Knowledge\VerificationStatus;
use App\Models\Complex;
use App\Models\Evidence;
use App\Models\ListingPricePoint;
use App\Models\Municipality;
use App\Models\Property;
use App\Models\Suburb;
use App\Models\User;
use App\Services\Deal\DealEngineService;
use App\Services\Knowledge\KnowledgeService;
use Illuminate\Database\Seeder;

class CenturionSeeder extends Seeder
{
    public function __construct(
        private KnowledgeService $knowledgeService,
        private DealEngineService $dealEngineService,
    ) {}

    public function run(): void
    {
        $user = User::query()->where('email', 'admin@pip.local')->first();

        if ($user === null) {
            $this->command->warn('Admin user not found. Skipping Centurion seed.');

            return;
        }

        $municipality = Municipality::query()->firstOrCreate(
            ['name' => 'City of Tshwane', 'user_id' => $user->id],
            [
                'province' => 'Gauteng',
                'metadata' => [
                    'country' => 'South Africa',
                    'region' => 'Pretoria / Centurion',
                ],
            ],
        );

        $this->command->info("Municipality: {$municipality->name}");

        $suburbs = [
            ['name' => 'Die Hoewes', 'postal_code' => '0157'],
            ['name' => 'Centurion Central', 'postal_code' => '0157'],
            ['name' => 'Highveld', 'postal_code' => '0169'],
        ];

        foreach ($suburbs as $suburbData) {
            $suburb = Suburb::query()->firstOrCreate(
                [
                    'name' => $suburbData['name'],
                    'municipality_id' => $municipality->id,
                    'user_id' => $user->id,
                ],
                [
                    'postal_code' => $suburbData['postal_code'],
                    'metadata' => [
                        'area' => 'Centurion',
                        'municipality' => 'City of Tshwane',
                    ],
                ],
            );

            $this->command->info("  Suburb: {$suburb->name}");

            $this->seedSuburb($suburb, $user);
        }

        $this->command->info('Centurion seed complete!');
    }

    private function seedSuburb(Suburb $suburb, User $user): void
    {
        $complexes = $this->getComplexesForSuburb($suburb->name);

        foreach ($complexes as $complexData) {
            $complex = Complex::query()->firstOrCreate(
                [
                    'name' => $complexData['name'],
                    'suburb_id' => $suburb->id,
                    'user_id' => $user->id,
                ],
                [
                    'construction_year' => $complexData['construction_year'],
                    'unit_count' => $complexData['unit_count'],
                    'metadata' => $complexData['metadata'] ?? [],
                ],
            );

            $this->command->info("    Complex: {$complex->name}");

            foreach ($complexData['properties'] as $propertyData) {
                $property = Property::query()->firstOrCreate(
                    [
                        'address' => $propertyData['address'],
                        'user_id' => $user->id,
                    ],
                    [
                        'complex_id' => $complex->id,
                        'suburb_id' => $suburb->id,
                        'bedrooms' => $propertyData['bedrooms'],
                        'bathrooms' => $propertyData['bathrooms'],
                        'listing_price' => $propertyData['listing_price'],
                        'monthly_levies' => $propertyData['monthly_levies'],
                        'monthly_rates' => $propertyData['monthly_rates'],
                        'description' => $propertyData['description'],
                        'latitude' => $propertyData['latitude'] ?? null,
                        'longitude' => $propertyData['longitude'] ?? null,
                        'metadata' => $propertyData['metadata'] ?? [],
                    ],
                );

                $this->command->info("      Property: {$property->address}");

                $this->createPriceHistory($property, $user, $propertyData);
                $this->createKnowledgeFacts($property, $user, $propertyData);

                $deal = $this->dealEngineService->runPipelineForProperty($property, $user->id);

                $this->command->info("        Deal: Investment={$deal->investment_score}, Risk={$deal->risk_score}, Rank={$deal->composite_rank}");
            }
        }
    }

    private function getComplexesForSuburb(string $suburbName): array
    {
        return match ($suburbName) {
            'Die Hoewes' => [
                [
                    'name' => 'Die Hoewes Park Estate',
                    'construction_year' => 2015,
                    'unit_count' => 48,
                    'metadata' => [
                        'amenities' => ['Security', 'Pool', 'Gym'],
                        'security_type' => 'Boomed estate',
                    ],
                    'properties' => [
                        [
                            'address' => 'Unit 12, Die Hoewes Park Estate',
                            'bedrooms' => 3,
                            'bathrooms' => 2,
                            'listing_price' => 1_850_000,
                            'monthly_levies' => 2_200,
                            'monthly_rates' => 1_100,
                            'description' => 'Modern townhouse in secure estate with pool and gym access',
                            'latitude' => -25.8475,
                            'longitude' => 28.1892,
                            'metadata' => [
                                'estimated_rent' => 12_500,
                                'deposit' => 185_000,
                                'bond_rate' => 11.75,
                                'bond_term_years' => 20,
                                'property_type' => 'Townhouse',
                                'floor_size' => 180,
                            ],
                        ],
                        [
                            'address' => 'Unit 24, Die Hoewes Park Estate',
                            'bedrooms' => 2,
                            'bathrooms' => 2,
                            'listing_price' => 1_450_000,
                            'monthly_levies' => 1_950,
                            'monthly_rates' => 900,
                            'description' => 'Well-maintained 2-bed unit with garden and parking',
                            'latitude' => -25.8478,
                            'longitude' => 28.1895,
                            'metadata' => [
                                'estimated_rent' => 9_800,
                                'deposit' => 145_000,
                                'bond_rate' => 11.75,
                                'bond_term_years' => 20,
                                'property_type' => 'Apartment',
                                'floor_size' => 110,
                            ],
                        ],
                    ],
                ],
            ],
            'Centurion Central' => [
                [
                    'name' => 'Central Park Towers',
                    'construction_year' => 2018,
                    'unit_count' => 120,
                    'metadata' => [
                        'amenities' => ['Security', '24h Access Control', 'Underground Parking'],
                        'security_type' => '24h manned security',
                    ],
                    'properties' => [
                        [
                            'address' => 'Unit 301, Central Park Towers',
                            'bedrooms' => 2,
                            'bathrooms' => 1,
                            'listing_price' => 1_250_000,
                            'monthly_levies' => 1_600,
                            'monthly_rates' => 750,
                            'description' => 'Compact apartment close to Centurion CBD and Gautrain',
                            'latitude' => -25.8607,
                            'longitude' => 28.1886,
                            'metadata' => [
                                'estimated_rent' => 8_500,
                                'deposit' => 125_000,
                                'bond_rate' => 11.75,
                                'bond_term_years' => 20,
                                'property_type' => 'Apartment',
                                'floor_size' => 85,
                            ],
                        ],
                    ],
                ],
            ],
            'Highveld' => [
                [
                    'name' => 'Highveld Gardens',
                    'construction_year' => 2012,
                    'unit_count' => 32,
                    'metadata' => [
                        'amenities' => ['Garden', 'Security', 'Visitor Parking'],
                        'security_type' => 'Access control',
                    ],
                    'properties' => [
                        [
                            'address' => 'Unit 8, Highveld Gardens',
                            'bedrooms' => 3,
                            'bathrooms' => 2,
                            'listing_price' => 1_600_000,
                            'monthly_levies' => 1_800,
                            'monthly_rates' => 950,
                            'description' => 'Spacious family unit with garden access and ample storage',
                            'latitude' => -25.8765,
                            'longitude' => 28.1654,
                            'metadata' => [
                                'estimated_rent' => 10_800,
                                'deposit' => 160_000,
                                'bond_rate' => 11.75,
                                'bond_term_years' => 20,
                                'property_type' => 'Townhouse',
                                'floor_size' => 150,
                            ],
                        ],
                        [
                            'address' => 'Unit 15, Highveld Gardens',
                            'bedrooms' => 2,
                            'bathrooms' => 1,
                            'listing_price' => 1_100_000,
                            'monthly_levies' => 1_400,
                            'monthly_rates' => 700,
                            'description' => 'Affordable starter unit, well-maintained with open-plan living',
                            'latitude' => -25.8768,
                            'longitude' => 28.1657,
                            'metadata' => [
                                'estimated_rent' => 7_500,
                                'deposit' => 110_000,
                                'bond_rate' => 11.75,
                                'bond_term_years' => 20,
                                'property_type' => 'Apartment',
                                'floor_size' => 75,
                            ],
                        ],
                    ],
                ],
            ],
            default => [],
        };
    }

    private function createPriceHistory(Property $property, User $user, array $propertyData): void
    {
        $currentPrice = $propertyData['listing_price'];
        $pricePoints = [];

        if (in_array($property->address, ['Unit 12, Die Hoewes Park Estate', 'Unit 301, Central Park Towers'])) {
            $pricePoints = [
                ['amount' => $currentPrice * 1.10, 'months_ago' => 6, 'previous' => null],
                ['amount' => $currentPrice * 1.05, 'months_ago' => 3, 'previous' => $currentPrice * 1.10],
                ['amount' => $currentPrice, 'months_ago' => 0, 'previous' => $currentPrice * 1.05],
            ];
        } else {
            $pricePoints = [
                ['amount' => $currentPrice, 'months_ago' => 0, 'previous' => null],
            ];
        }

        foreach ($pricePoints as $point) {
            $observedAt = now()->subMonths($point['months_ago']);

            $existing = ListingPricePoint::query()
                ->where('property_id', $property->id)
                ->where('amount', $point['amount'])
                ->whereDate('observed_at', $observedAt->toDateString())
                ->exists();

            if (! $existing) {
                ListingPricePoint::query()->create([
                    'property_id' => $property->id,
                    'user_id' => $user->id,
                    'amount' => $point['amount'],
                    'currency' => 'ZAR',
                    'observed_at' => $observedAt,
                    'source' => 'seed',
                    'previous_amount' => $point['previous'],
                ]);
            }
        }
    }

    private function createKnowledgeFacts(Property $property, User $user, array $propertyData): void
    {
        $evidenceData = [
            [
                'source' => 'Property24 Listing',
                'source_type' => SourceType::Listing,
                'url' => 'https://property24.co.za/centurion',
                'fact_key' => 'market_value',
                'fact_value' => ['amount' => $propertyData['listing_price'], 'currency' => 'ZAR', 'date' => now()->format('Y-m-d')],
                'confidence' => 0.85,
            ],
            [
                'source' => 'Manual Entry',
                'source_type' => SourceType::Manual,
                'url' => null,
                'fact_key' => 'rental_estimate',
                'fact_value' => ['monthly_rent' => $propertyData['metadata']['estimated_rent'], 'currency' => 'ZAR', 'date' => now()->format('Y-m-d')],
                'confidence' => 0.75,
            ],
            [
                'source' => 'Complex Records',
                'source_type' => SourceType::Document,
                'url' => null,
                'fact_key' => 'levies_and_rates',
                'fact_value' => [
                    'monthly_levies' => $propertyData['monthly_levies'],
                    'monthly_rates' => $propertyData['monthly_rates'],
                    'currency' => 'ZAR',
                ],
                'confidence' => 0.9,
            ],
        ];

        foreach ($evidenceData as $data) {
            $evidence = Evidence::query()->firstOrCreate(
                [
                    'source' => $data['source'],
                    'entity_type' => 'property',
                    'entity_id' => $property->id,
                    'user_id' => $user->id,
                ],
                [
                    'source_type' => $data['source_type'],
                    'url' => $data['url'],
                    'captured_date' => now(),
                    'verified' => true,
                    'verified_date' => now(),
                    'confidence' => $data['confidence'],
                    'checksum' => hash('sha256', json_encode($data['fact_value'])),
                ],
            );

            try {
                $this->knowledgeService->createFact(
                    userId: $user->id,
                    entityType: 'property',
                    entityId: $property->id,
                    factKey: $data['fact_key'],
                    factValue: $data['fact_value'],
                    evidenceIds: [$evidence->id],
                    confidence: $data['confidence'],
                    status: VerificationStatus::Verified,
                );
            } catch (\Exception $e) {
            }
        }
    }
}
