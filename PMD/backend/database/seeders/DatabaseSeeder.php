<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@pmd.local'],
            [
                'name' => 'PMD Admin',
                'password' => 'password',
                'is_admin' => true,
                'is_active' => true,
            ],
        );
        $this->call(DemoPortfolioSeeder::class);
    }
}
