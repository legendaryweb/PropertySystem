<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@pip.local'],
            [
                'name' => 'PIP Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'is_active' => true,
            ],
        );

        $this->call(CenturionSeeder::class);
    }
}
