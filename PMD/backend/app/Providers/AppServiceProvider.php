<?php

namespace App\Providers;

use App\Domain\Assumptions\AssumptionRepository;
use App\Domain\Registry\RegistryResolver;
use App\Infrastructure\Assumptions\EloquentAssumptionRepository;
use App\Infrastructure\Registry\HttpRegistryResolver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AssumptionRepository::class, EloquentAssumptionRepository::class);
        $this->app->singleton(RegistryResolver::class, HttpRegistryResolver::class);
    }

    public function boot(): void
    {
        //
    }
}
