<?php

namespace App\Console\Commands;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\Sunat\SunatService;
use Illuminate\Console\Command;

class SendPendingDocuments extends Command
{
    protected $signature = 'sunat:send-pending {--limit=100} {--max-attempts=10}';

    protected $description = 'Reenvía a SUNAT los comprobantes registrados o con error de comunicación';

    public function handle(SunatService $sunat): int
    {
        $query = Document::query()
            ->with(['company', 'branch', 'items'])
            ->whereIn('status', [DocumentStatus::REGISTERED->value, DocumentStatus::ERROR->value, DocumentStatus::PENDING->value])
            ->where('send_attempts', '<', (int) $this->option('max-attempts'))
            ->whereDate('issue_date', '>=', now()->subDays(3)->toDateString())
            ->orderBy('id')
            ->limit((int) $this->option('limit'));

        // Si las boletas van por resumen, no se envían una a una
        if (config('sunat.boletas_by_summary')) {
            $query->where('serie', 'like', 'F%');
        }

        $count = 0;
        foreach ($query->get() as $document) {
            $response = $sunat->sendDocument($document);
            $this->line("{$document->fileName()}: {$response->status->label()} {$response->code}");
            $count++;
        }

        $this->info("Procesados: {$count}");

        return self::SUCCESS;
    }
}
