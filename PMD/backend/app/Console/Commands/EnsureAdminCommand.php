<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Idempotent local/dev bootstrap: the PMD admin login exists even when
 * `db:seed` was never run against the interactive database.
 */
class EnsureAdminCommand extends Command
{
    protected $signature = 'pmd:ensure-admin
        {--email=admin@pmd.local : Admin email}
        {--password=password : Admin password}
        {--name=PMD Admin : Display name}';

    protected $description = 'Create or repair the PMD admin login without wiping other rows.';

    public function handle(): int
    {
        $email = (string) $this->option('email');

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => (string) $this->option('name'),
                'password' => (string) $this->option('password'),
                'is_admin' => true,
                'is_active' => true,
            ],
        );

        $this->info("Admin [{$user->email}] is present (id {$user->id}).");

        return self::SUCCESS;
    }
}
