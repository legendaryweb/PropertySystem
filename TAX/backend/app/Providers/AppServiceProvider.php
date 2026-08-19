<?php

namespace App\Providers;

use App\Domain\TaxRules\TaxRuleRepository;
use App\Infrastructure\TaxRules\EloquentTaxRuleRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TaxRuleRepository::class, EloquentTaxRuleRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
