<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TaxYearSeeder::class);
        $this->call(SarsTaxRuleSeeder::class);

        User::query()->updateOrCreate(
            ['email' => 'admin@tax.local'],
            [
                'name' => 'TAX Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'is_active' => true,
            ],
        );

        // K §20 initial configuration: profiles, ownership and the two loans.
        $this->call(TaxProfileSeeder::class);
        $this->call(TaxLoanSeeder::class);
    }
}
