<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Despatch;
use App\Models\Summary;
use App\Models\Voided;
use App\Services\Billing\DespatchService;
use App\Services\Billing\SummaryService;
use App\Services\Billing\VoidedService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Consulta el ticket de un resumen, baja o guía hasta que SUNAT lo procese. */
class CheckTicketStatus implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public function __construct(public string $type, public int $id) {}

    public function handle(SummaryService $summaries, VoidedService $voideds, DespatchService $despatches): void
    {
        $model = match ($this->type) {
            'summary' => Summary::find($this->id),
            'voided' => Voided::find($this->id),
            'despatch' => Despatch::find($this->id),
        };

        if (! $model || ! $model->ticket) {
            return;
        }

        $model = match ($this->type) {
            'summary' => $summaries->checkStatus($model),
            'voided' => $voideds->checkStatus($model),
            'despatch' => $despatches->checkStatus($model),
        };

        if ($model->status === DocumentStatus::PENDING) {
            $this->release(30);
        }
    }
}
