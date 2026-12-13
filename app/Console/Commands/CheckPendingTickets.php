<?php

namespace App\Console\Commands;

use App\Enums\DocumentStatus;
use App\Models\Despatch;
use App\Models\Summary;
use App\Models\Voided;
use App\Services\Billing\DespatchService;
use App\Services\Billing\SummaryService;
use App\Services\Billing\VoidedService;
use Illuminate\Console\Command;
use Throwable;

class CheckPendingTickets extends Command
{
    protected $signature = 'sunat:check-tickets';

    protected $description = 'Consulta en SUNAT los tickets pendientes de resúmenes, bajas y guías';

    public function handle(SummaryService $summaries, VoidedService $voideds, DespatchService $despatches): int
    {
        $pending = fn ($model) => $model::query()
            ->whereNotNull('ticket')
            ->whereIn('status', [DocumentStatus::PENDING->value, DocumentStatus::ERROR->value])
            ->where('created_at', '>=', now()->subDays(7))
            ->get();

        foreach ($pending(Summary::class) as $s) {
            $this->try(fn () => $summaries->checkStatus($s), $s->identifier());
        }
        foreach ($pending(Voided::class) as $v) {
            $this->try(fn () => $voideds->checkStatus($v), $v->identifier());
        }
        foreach ($pending(Despatch::class) as $d) {
            $this->try(fn () => $despatches->checkStatus($d), $d->number());
        }

        return self::SUCCESS;
    }

    private function try(callable $fn, string $label): void
    {
        try {
            $model = $fn();
            $this->line("{$label}: {$model->status->label()}");
        } catch (Throwable $e) {
            $this->error("{$label}: {$e->getMessage()}");
        }
    }
}
