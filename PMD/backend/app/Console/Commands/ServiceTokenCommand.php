<?php

namespace App\Console\Commands;

use App\Domain\Auth\Ability;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Issue (or rotate) a scoped Sanctum token for a machine consumer (D §4.2).
 *
 * `hermes` holds `pmd:ingest` and cannot confirm records. `tax` holds `pmd:read`
 * so it can poll `/changes`. `ds` may only read computed portfolio figures.
 */
class ServiceTokenCommand extends Command
{
    protected $signature = 'service:token
        {consumer : The consumer to issue a token for (hermes|tax|ds)}';

    protected $description = 'Issue or rotate a scoped service token for a machine consumer.';

    /**
     * @var array<string, array{name: string, abilities: list<string>}>
     */
    private const CONSUMERS = [
        'hermes' => [
            'name' => 'Hermes',
            'abilities' => [Ability::PmdIngest->value],
        ],
        'tax' => [
            'name' => 'TAX',
            'abilities' => [Ability::PmdRead->value],
        ],
        'ds' => [
            'name' => 'DS',
            'abilities' => [Ability::PmdRead->value],
        ],
    ];

    public function handle(): int
    {
        $consumer = $this->argument('consumer');

        if (! isset(self::CONSUMERS[$consumer])) {
            $this->error("Unknown consumer [{$consumer}]. Valid: ".implode(', ', array_keys(self::CONSUMERS)).'.');

            return self::FAILURE;
        }

        $email = "{$consumer}@service.local";
        $definition = self::CONSUMERS[$consumer];

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => "{$definition['name']} (service)",
                'password' => Str::random(32),
                'is_admin' => false,
                'is_active' => false,
            ],
        );

        $revoked = $user->tokens()->where('name', $consumer)->delete();
        $token = $user->createToken($consumer, $definition['abilities']);

        $this->info("Service user [{$email}] (".($revoked > 0 ? "revoked {$revoked} previous token(s)" : 'new').').');
        $this->newLine();
        $this->warn('Store this token in the consumer\'s .env and never commit it:');
        $this->line($token->plainTextToken);
        $this->newLine();
        $this->line('Abilities: '.implode(', ', $definition['abilities']));

        return self::SUCCESS;
    }
}
