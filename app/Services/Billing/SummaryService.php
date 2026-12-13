<?php

namespace App\Services\Billing;

use App\Enums\DocumentStatus;
use App\Exceptions\BillingException;
use App\Models\Company;
use App\Models\Document;
use App\Models\Summary;
use App\Services\Sunat\SunatService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Resumen diario de boletas (RC): informa boletas y sus notas (serie B) y
 * también sirve para anularlas (estado 3).
 */
class SummaryService
{
    public const MAX_ITEMS = 500;

    public function __construct(private readonly SunatService $sunat) {}

    /** Arma un resumen con todas las boletas/notas pendientes de una fecha de emisión. */
    public function createForDate(Company $company, Carbon $date, bool $send = true): Summary
    {
        $documents = $company->documents()
            ->where('serie', 'like', 'B%')
            ->whereDate('issue_date', $date->toDateString())
            ->whereIn('status', [DocumentStatus::REGISTERED->value, DocumentStatus::ERROR->value])
            ->orderBy('id')
            ->limit(self::MAX_ITEMS)
            ->get();

        if ($documents->isEmpty()) {
            throw new BillingException('No hay boletas pendientes de informar para el '.$date->format('d/m/Y').'.');
        }

        return $this->create($company, $date, $documents->map(fn (Document $d) => [$d, '1']), $send);
    }

    /** Anula boletas (o sus notas) aceptadas mediante resumen con estado 3. */
    public function voidDocuments(Company $company, Collection $documents, bool $send = true): Summary
    {
        $dates = $documents->map(fn (Document $d) => $d->issue_date->toDateString())->unique();

        if ($dates->count() > 1) {
            throw new BillingException('Todos los comprobantes del resumen deben tener la misma fecha de emisión.');
        }

        return $this->create($company, Carbon::parse($dates->first()), $documents->map(fn (Document $d) => [$d, '3']), $send);
    }

    /** @param Collection<int, array{0: Document, 1: string}> $entries */
    private function create(Company $company, Carbon $referenceDate, Collection $entries, bool $send): Summary
    {
        $days = $referenceDate->copy()->startOfDay()->diffInDays(now()->startOfDay());
        if ($days > config('sunat.max_days_summary', 7)) {
            throw new BillingException('El plazo para informar comprobantes del '.$referenceDate->format('d/m/Y').' en un resumen diario ya venció.');
        }

        $summary = DB::transaction(function () use ($company, $referenceDate, $entries) {
            $today = now()->toDateString();

            $last = Summary::query()
                ->where('company_id', $company->id)
                ->whereDate('generation_date', $today)
                ->lockForUpdate()
                ->max('correlativo');

            $summary = $company->summaries()->create([
                'generation_date' => $today,
                'reference_date' => $referenceDate->toDateString(),
                'correlativo' => ((int) $last) + 1,
                'status' => DocumentStatus::REGISTERED,
            ]);

            foreach ($entries as [$document, $statusCode]) {
                $summary->items()->create(['document_id' => $document->id, 'status_code' => $statusCode]);
                $document->forceFill([
                    'status' => $statusCode === '3' ? DocumentStatus::VOIDING : DocumentStatus::IN_SUMMARY,
                ])->save();
            }

            return $summary;
        });

        if ($send) {
            $this->sunat->sendSummary($summary);
        }

        return $summary->refresh()->load('items.document');
    }

    public function checkStatus(Summary $summary): Summary
    {
        if (! $summary->ticket) {
            throw new BillingException('El resumen aún no tiene ticket. Envíalo primero.');
        }

        $this->sunat->summaryStatus($summary);

        return $summary->refresh()->load('items.document');
    }
}
