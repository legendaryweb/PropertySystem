<?php

namespace App\Providers;

use App\Contracts\AiProviderInterface;
use App\Contracts\FinancialCalculatorInterface;
use App\Contracts\GeocoderInterface;
use App\Contracts\OcrProviderInterface;
use App\Contracts\RegistryResolver;
use App\Contracts\SearchIndexerInterface;
use App\Domain\Financial\SaFinancialCalculator;
use App\Infrastructure\Ai\NullProvider;
use App\Infrastructure\Ai\OllamaProvider;
use App\Infrastructure\Ai\OpenAiProvider;
use App\Infrastructure\Geocoding\NullGeocoder;
use App\Infrastructure\Ocr\NullOcrProvider;
use App\Infrastructure\Ocr\TesseractOcrProvider;
use App\Infrastructure\Search\OpenSearchIndexer;
use App\Services\Registry\PropertyRegistry;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FinancialCalculatorInterface::class, SaFinancialCalculator::class);
        $this->app->bind(SearchIndexerInterface::class, OpenSearchIndexer::class);
        $this->app->bind(RegistryResolver::class, PropertyRegistry::class);

        $this->app->singleton(AiProviderInterface::class, function ($app) {
            return match (config('ai.default', 'ollama')) {
                'openai' => $app->make(OpenAiProvider::class),
                'null' => $app->make(NullProvider::class),
                default => $app->make(OllamaProvider::class),
            };
        });

        $this->app->bind(OcrProviderInterface::class, function ($app) {
            $provider = config('services.ocr.default', env('OCR_PROVIDER', 'tesseract'));

            return match ($provider) {
                'null' => $app->make(NullOcrProvider::class),
                default => $app->make(TesseractOcrProvider::class),
            };
        });

        $this->app->bind(GeocoderInterface::class, function ($app) {
            $driver = config('geocoding.driver', 'null');

            return match ($driver) {
                // A real driver (e.g. 'nominatim') registers here in a later phase.
                'null' => $app->make(NullGeocoder::class),
                default => $app->make(NullGeocoder::class),
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
