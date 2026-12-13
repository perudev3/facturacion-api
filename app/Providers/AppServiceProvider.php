<?php

namespace App\Providers;

use App\Services\Billing\TaxCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TaxCalculator::class, fn () => new TaxCalculator(
            (float) config('sunat.igv', 18),
            (float) config('sunat.icbper', 0.50),
        ));
    }

    public function boot(): void
    {
        // Detecta consultas N+1 mientras desarrollas
        Model::preventLazyLoading(! $this->app->isProduction());

        JsonResource::withoutWrapping();
    }
}
