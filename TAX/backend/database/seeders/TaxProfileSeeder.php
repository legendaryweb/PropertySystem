<?php

namespace Database\Seeders;

use App\Domain\Auth\GrantLevel;
use App\Models\ProfileGrant;
use App\Models\TaxEntity;
use App\Models\TaxEntityRelationship;
use App\Models\TaxProfile;
use App\Models\TaxYear;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds the K §20 initial configuration: the three first-class profiles
 * (Darren Buckley, Buckley Dynasty Investments, Buckley Heritage Trust), the
 * Minette shareholder entity, the company ownership split (998 / 1 / 1) and a
 * tax profile per entity per tax year, each `owner`-granted to the seeded
 * administrator so the SPA renders them.
 *
 * Idempotent: entities are matched by name, profiles by (entity, tax year),
 * grants by (profile, user), shareholdings by (source, target, type).
 */
class TaxProfileSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@tax.local')->first();
        if ($admin === null) {
            return;
        }

        $darren = $this->entity('personal', 'Darren Buckley', $admin);
        $minette = $this->entity('personal', 'Minette Buckley', $admin);
        $bdi = $this->entity('business', 'Buckley Dynasty Investments (Pty) Ltd', $admin);
        $trust = $this->entity('trust', 'Buckley Heritage Trust', $admin);

        // K §20.2 — company ownership: Trust 998, Darren 1, Minette 1.
        $this->shareholding($trust, $bdi, 998);
        $this->shareholding($darren, $bdi, 1);
        $this->shareholding($minette, $bdi, 1);

        foreach ([$darren, $bdi, $trust] as $entity) {
            foreach (TaxYear::query()->orderBy('start_date')->get() as $year) {
                $profile = TaxProfile::query()->firstOrCreate(
                    [
                        'tax_entity_id' => $entity->id,
                        'tax_year_id' => $year->id,
                    ],
                    [
                        'is_open' => $year->label === '2026/27',
                    ],
                );

                ProfileGrant::query()->firstOrCreate(
                    [
                        'tax_profile_id' => $profile->id,
                        'user_id' => $admin->id,
                    ],
                    [
                        'grant_level' => GrantLevel::Owner->value,
                    ],
                );
            }
        }
    }

    private function entity(string $type, string $name, User $admin): TaxEntity
    {
        return TaxEntity::query()->firstOrCreate(
            ['name' => $name],
            [
                'type' => $type,
                'created_by' => $admin->id,
            ],
        );
    }

    private function shareholding(TaxEntity $source, TaxEntity $target, int $count): void
    {
        TaxEntityRelationship::query()->firstOrCreate(
            [
                'source_entity_id' => $source->id,
                'target_entity_id' => $target->id,
                'type' => 'shareholding',
            ],
            [
                'share_count' => $count,
                'share_class' => 'ordinary',
            ],
        );
    }
}
