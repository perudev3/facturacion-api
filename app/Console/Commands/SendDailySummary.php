<?php

namespace App\Console\Commands;

use App\Exceptions\BillingException;
use App\Models\Company;
use App\Services\Billing\SummaryService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDailySummary extends Command
{
    protected $signature = 'sunat:daily-summary {--date= : Fecha de emisión de las boletas (Y-m-d), por defecto ayer} {--force : Ejecutar aunque SUNAT_BOLETAS_BY_SUMMARY=false}';

    protected $description = 'Genera y envía el resumen diario de boletas pendientes de cada empresa';

    public function handle(SummaryService $summaries): int
    {
        if (! config('sunat.boletas_by_summary') && ! $this->option('force')) {
            $this->info('Las boletas se envían individualmente (SUNAT_BOLETAS_BY_SUMMARY=false). Nada que hacer.');

            return self::SUCCESS;
        }

        $date = Carbon::parse($this->option('date') ?: now()->subDay()->toDateString());

        Company::query()->where('active', true)->each(function (Company $company) use ($summaries, $date) {
            // Un resumen admite hasta 500 líneas: repetir mientras haya pendientes
            while (true) {
                try {
                    $summary = $summaries->createForDate($company, $date);
                    $this->line("{$company->ruc} {$summary->identifier()}: {$summary->status->label()} ({$summary->items->count()} doc.)");
                    if ($summary->items->count() < SummaryService::MAX_ITEMS) {
                        break;
                    }
                } catch (BillingException $e) {
                    $this->line("{$company->ruc}: {$e->getMessage()}");
                    break;
                }
            }
        });

        return self::SUCCESS;
    }
}
