<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\Sunat\SunatService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Envío asíncrono. Reintenta con espera creciente solo ante errores de
 * comunicación (SUNAT caído / timeout); un rechazo no se reintenta.
 */
class SendDocumentToSunat implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $documentId) {}

    public function uniqueId(): string
    {
        return (string) $this->documentId;
    }

    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(SunatService $sunat): void
    {
        $document = Document::with(['company', 'branch', 'items'])->find($this->documentId);

        if (! $document || ! $document->status->canBeSent()) {
            return;
        }

        $response = $sunat->sendDocument($document);

        if ($response->status === DocumentStatus::ERROR && $this->attempts() < $this->tries) {
            $this->release($this->backoff()[$this->attempts() - 1] ?? 3600);
        }
    }
}
