<?php

namespace Database\Factories;

use App\Domain\Auth\GrantLevel;
use App\Models\ProfileGrant;
use App\Models\TaxProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfileGrant>
 */
class ProfileGrantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tax_profile_id' => TaxProfile::factory(),
            'user_id' => User::factory(),
            'grant_level' => GrantLevel::Owner->value,
        ];
    }
}
