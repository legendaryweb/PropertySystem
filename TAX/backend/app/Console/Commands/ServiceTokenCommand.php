<?php

namespace App\Console\Commands;

use App\Domain\Auth\Ability;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Issue (or rotate) a scoped Sanctum token for a machine consumer
 * (deliverable D §4.2).
 *
 * Each consumer maps to a dedicated service user (`*@service.local`) that is
 * token-only: `is_active` is false so it can never log in over a password
 * session, and its password is a random, unused string. Tokens are per
 * consumer, never `admin`, and re-running the command revokes the consumer's
 * previous token so rotation is one command.
 *
 * `hermes` holds `tax:rules:propose` and nothing that can write an ACTIVE rule
 * (K §13.4); `ds` may only read tax figures.
 */
class ServiceTokenCommand extends Command
{
    protected $signature = 'service:token
        {consumer : The consumer to issue a token for (hermes|ds|pmd)}';

    protected $description = 'Issue or rotate a scoped service token for a machine consumer.';

    /**
     * @var array<string, array{name: string, abilities: list<string>}>
     */
    private const CONSUMERS = [
        'hermes' => [
            'name' => 'Hermes',
            'abilities' => [Ability::TaxRead->value, Ability::TaxRulesPropose->value],
        ],
        'ds' => [
            'name' => 'DS',
            'abilities' => [Ability::TaxRead->value],
        ],
        'pmd' => [
            'name' => 'PMD',
            'abilities' => [Ability::TaxIngest->value],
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
                'password' => Str::random(32), // hashed by cast; unused — tokens are the credential
                'is_admin' => false,
                'is_active' => false,          // token-only: no password/session login
            ],
        );

        // Rotation: one live token per consumer, so re-issuing revokes the old one.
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
