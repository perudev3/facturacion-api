<?php

namespace App\Services\Billing;

use App\Enums\DocumentStatus;
use App\Exceptions\BillingException;
use App\Models\Company;
use App\Models\Document;
use App\Models\Voided;
use App\Services\Sunat\SunatService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Anulación de comprobantes aceptados:
 *  - Facturas y sus notas (serie F): Comunicación de Baja (RA).
 *  - Boletas y sus notas (serie B): Resumen Diario con estado 3.
 */
class VoidedService
{
    public function __construct(
        private readonly SunatService $sunat,
        private readonly SummaryService $summaries,
    ) {}

    /**
     * @param  array<int, array{document: Document, reason: string}>  $entries
     */
    public function void(Company $company, array $entries, bool $send = true): Voided|\App\Models\Summary
    {
        $documents = collect($entries)->pluck('document');

        foreach ($documents as $doc) {
            if (! $doc->status->isAccepted()) {
                $hint = $doc->status === DocumentStatus::REJECTED
                    ? ' Un comprobante rechazado no tiene validez, no necesita anularse.'
                    : '';
                throw new BillingException("Solo se anulan comprobantes aceptados por SUNAT. {$doc->number()} está: {$doc->status->label()}.{$hint}");
            }
        }

        $groups = $documents->map(fn (Document $d) => $d->isBoletaGroup() ? 'B' : 'F')->unique();
        if ($groups->count() > 1) {
            throw new BillingException('No mezcles facturas y boletas en una misma anulación.');
        }

        if ($groups->first() === 'B') {
            return $this->summaries->voidDocuments($company, $documents, $send);
        }

        $dates = $documents->map(fn (Document $d) => $d->issue_date->toDateString())->unique();
        if ($dates->count() > 1) {
            throw new BillingException('Todos los comprobantes de una comunicación de baja deben tener la misma fecha de emisión.');
        }

        $referenceDate = Carbon::parse($dates->first());
        if ($referenceDate->copy()->startOfDay()->diffInDays(now()->startOfDay()) > config('sunat.max_days_voided', 7)) {
            throw new BillingException('Venció el plazo para comunicar la baja. Emite una nota de crédito por anulación (motivo 01).');
        }

        $voided = DB::transaction(function () use ($company, $entries, $referenceDate) {
            $today = now()->toDateString();

            $last = Voided::query()
                ->where('company_id', $company->id)
                ->whereDate('generation_date', $today)
                ->lockForUpdate()
                ->max('correlativo');

            $voided = $company->voideds()->create([
                'generation_date' => $today,
                'reference_date' => $referenceDate->toDateString(),
                'correlativo' => ((int) $last) + 1,
                'status' => DocumentStatus::REGISTERED,
            ]);

            foreach ($entries as $entry) {
                $voided->items()->create([
                    'document_id' => $entry['document']->id,
                    'reason' => mb_strtoupper(mb_substr($entry['reason'], 0, 100)),
                ]);
                $entry['document']->forceFill(['status' => DocumentStatus::VOIDING])->save();
            }

            return $voided;
        });

        if ($send) {
            $this->sunat->sendVoided($voided);
        }

        return $voided->refresh()->load('items.document');
    }

    public function checkStatus(Voided $voided): Voided
    {
        if (! $voided->ticket) {
            throw new BillingException('La comunicación de baja aún no tiene ticket. Envíala primero.');
        }

        $this->sunat->voidedStatus($voided);

        return $voided->refresh()->load('items.document');
    }
}
