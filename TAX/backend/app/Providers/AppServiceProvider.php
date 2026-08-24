<?php

namespace App\Providers;

use App\Domain\Tax\LineCatalogue;
use App\Domain\Tax\SlipExtractionEngine;
use App\Domain\Tax\SlipItemCatalogue;
use App\Domain\Tax\SlipSupplierCatalogue;
use App\Domain\TaxRules\TaxRuleRepository;
use App\Infrastructure\TaxRules\EloquentTaxRuleRepository;
use Illuminate\Support\ServiceProvider;
use PropertySystem\Ocr\CommandRunner;
use PropertySystem\Ocr\DocumentOcr;
use PropertySystem\Ocr\NullOcrProvider;
use PropertySystem\Ocr\OcrProvider;
use PropertySystem\Ocr\ProcCommandRunner;
use PropertySystem\Ocr\TesseractOcrProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TaxRuleRepository::class, EloquentTaxRuleRepository::class);
        $this->app->singleton(LineCatalogue::class, static fn (): LineCatalogue => LineCatalogue::fromFile(
            database_path('data/tax_line_catalogue.json'),
        ));
        $this->app->singleton(SlipSupplierCatalogue::class, static fn (): SlipSupplierCatalogue => SlipSupplierCatalogue::fromFile(
            database_path('data/slip_suppliers.json'),
        ));
        $this->app->singleton(SlipItemCatalogue::class, static fn (): SlipItemCatalogue => SlipItemCatalogue::fromFile(
            database_path('data/slip_items.json'),
        ));
        $this->app->singleton(SlipExtractionEngine::class);
        $this->app->singleton(CommandRunner::class, ProcCommandRunner::class);
        $this->app->singleton(OcrProvider::class, function ($app): OcrProvider {
            if (config('services.ocr.default') === 'null') {
                return new NullOcrProvider();
            }

            return new TesseractOcrProvider(
                $app->make(CommandRunner::class),
                (string) config('services.tesseract.binary', 'tesseract'),
                (string) config('services.tesseract.language', 'eng'),
            );
        });
        $this->app->singleton(DocumentOcr::class, function ($app): DocumentOcr {
            $ocr = $app->make(OcrProvider::class);
            $enabled = $ocr->name() !== 'null';

            return new DocumentOcr(
                $ocr,
                $app->make(CommandRunner::class),
                enableImageOcr: $enabled,
                enablePdfRaster: $enabled,
            );
        });
    }

    public function boot(): void
    {
        //
    }
}
