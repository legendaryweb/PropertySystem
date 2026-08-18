<?php

namespace App\Providers;

use App\Domain\TaxRules\TaxRuleRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The single reader of `sars_tax_rules` (K §4.3). Stateless, but shared
        // so every engine resolves through the same instance.
        $this->app->singleton(TaxRuleRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
