<?php

namespace Tests\Integration;

use App\Domain\Auth\GrantLevel;
use App\Models\TaxProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

final class TaxProfileGrantLevelForTest extends IntegrationTestCase
{
    #[Test]
    public function grant_level_column_is_non_null_text(): void
    {
        $column = DB::selectOne(
            "SELECT is_nullable, data_type
             FROM information_schema.columns
             WHERE table_schema = 'public'
               AND table_name = 'profile_grants'
               AND column_name = 'grant_level'",
        );

        $this->assertNotNull($column);
        $this->assertSame('NO', $column->is_nullable);
        $this->assertSame('character varying', $column->data_type);
    }

    #[Test]
    public function a_missing_grant_returns_null_instead_of_type_erroring(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $profile = TaxProfile::factory()->create();
        $profile->grants()->create([
            'user_id' => $owner->id,
            'grant_level' => GrantLevel::Owner,
        ]);

        $this->assertSame(GrantLevel::Owner, $profile->grantLevelFor($owner));
        $this->assertNull($profile->grantLevelFor($stranger));
        $this->assertNull($profile->grantLevelFor(null));
    }

    #[Test]
    public function an_integer_looking_stored_level_returns_null(): void
    {
        $user = User::factory()->create();
        $profile = TaxProfile::factory()->create();
        $profile->grants()->create([
            'user_id' => $user->id,
            'grant_level' => GrantLevel::View,
        ]);

        DB::table('profile_grants')
            ->where('user_id', $user->id)
            ->update(['grant_level' => '1']);

        $this->assertNull($profile->fresh()->grantLevelFor($user));
    }
}
