<?php

namespace App\Services\Billing;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Exceptions\BillingException;
use App\Jobs\SendDocumentToSunat;
use App\Models\Company;
use App\Models\Document;
use App\Services\Sunat\SunatService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Emisión de facturas, boletas, notas de crédito y notas de débito.
 */
class DocumentService
{
    /** Tipos de operación de exportación / no domiciliados: el cliente puede no tener RUC. */
    private const EXPORT_OPERATIONS = ['0200', '0201', '0202', '0203', '0204', '0205', '0206', '0207', '0208', '0401'];

    public function __construct(
        private readonly SeriesResolver $series,
        private readonly SunatService $sunat,\n        private readonly PlanUsageService $planUsage,
    ) {}

    public function issue(Company $company, DocumentType $type, array $data): Document
    {
        $calculator = new TaxCalculator((float) config('sunat.igv'), (float) config('sunat.icbper'));

        try {
            $calc = $calculator->document($data['items']);
        } catch (InvalidArgumentException $e) {
            throw new BillingException($e->getMessage());
        }

        $totals = $calc['totals'];
        $issueDate = Carbon::parse($data['fecha_emision'] ?? now()->toDateString());
        $currency = $data['moneda'] ?? 'PEN';
        $client = $this->client($type, $data, $totals['total']);
        $affected = $type->isNote() ? $this->affectedDocument($company, $type, $data) : null;
        $detraction = $this->detraction($type, $data, $totals['total'], $currency);
        $payment = $this->payment($type, $data, $totals['total'], $detraction, $issueDate);

        $operationType = $data['tipo_operacion'] ?? ($detraction ? '1001' : '0101');

        if ($type === DocumentType::FACTURA && $client['tipo_doc'] !== '6' && ! in_array($operationType, self::EXPORT_OPERATIONS, true)) {
            throw new BillingException('Las facturas requieren un cliente con RUC (tipo_doc 6), salvo operaciones de exportación.');
        }

        $document = DB::transaction(function () use ($company, $type, $data, $calc, $totals, $issueDate, $currency, $client, $affected, $detraction, $payment, $operationType) {\n            $this->planUsage->consumeDocument($company);
            $series = $this->series->next(
                $company,
                $type,
                $data['serie'],
                $affected ? DocumentType::from($affected['tipo']) : null,
            );

            /** @var Document $document */
            $document = $company->documents()->create([
                'branch_id' => $series->branch_id,
                'document_type' => $type,
                'serie' => $series->serie,
                'correlativo' => $series->correlativo,
                'operation_type' => $type->isNote() ? '0101' : $operationType,
                'issue_date' => $issueDate->toDateString(),
                'issue_time' => $data['hora_emision'] ?? now()->format('H:i:s'),
                'due_date' => $data['fecha_vencimiento'] ?? null,
                'currency' => $currency,
                'external_id' => $data['external_id'] ?? null,
                'client_doc_type' => $client['tipo_doc'],
                'client_doc_number' => $client['num_doc'],
                'client_name' => $client['razon_social'],
                'client_address' => $client['direccion'] ?? null,
                'client_email' => $client['email'] ?? null,
                'payment_method' => $payment['tipo'],
                'installments' => $payment['cuotas'] ?: null,
                'detraction' => $detraction,
                'related_documents' => $data['guias'] ?? null,
                'observations' => $data['observaciones'] ?? null,
                'affected_document_id' => $affected['id'] ?? null,
                'affected_document_type' => $affected['tipo'] ?? null,
                'affected_document_number' => $affected['numero'] ?? null,
                'note_reason_code' => $data['motivo']['codigo'] ?? null,
                'note_reason_description' => $data['motivo']['descripcion'] ?? null,
                'legends' => $this->legends($totals, $currency, $detraction),
                'status' => DocumentStatus::REGISTERED,
            ] + $totals);

            $document->items()->createMany($calc['items']);

            // Firmar dentro de la transacción: si falla (p.ej. certificado inválido)
            // se revierte todo y el correlativo no se pierde.
            return $this->sunat->signDocument($document->load(['company', 'branch', 'items']));
        });

        return $this->dispatchSend($document, $data['envio'] ?? null);
    }

    /** Envía según el modo pedido (sync | async | none). */
    public function dispatchSend(Document $document, ?string $mode = null): Document
    {
        $mode ??= config('sunat.send_mode', 'sync');

        // Boletas y sus notas: si la empresa trabaja por resumen diario, se informan en el RC.
        if ($document->isBoletaGroup() && config('sunat.boletas_by_summary')) {
            return $document;
        }

        match ($mode) {
            'sync' => $this->sunat->sendDocument($document),
            'async' => $this->queue($document),
            default => null,
        };

        return $document->refresh();
    }

    public function resend(Document $document): Document
    {
        if (! $document->status->canBeSent() && $document->status !== DocumentStatus::REJECTED) {
            throw new BillingException("El comprobante ya está en estado '{$document->status->label()}' y no puede reenviarse.");
        }

        if ($document->status === DocumentStatus::REJECTED) {
            throw new BillingException('El comprobante fue rechazado por SUNAT ('.$document->sunat_code.'). Un rechazo no se reenvía: corrige los datos y emite un nuevo número.');
        }

        $this->sunat->sendDocument($document);

        return $document->refresh();
    }

    private function queue(Document $document): void
    {
        $document->forceFill(['status' => DocumentStatus::PENDING])->save();
        SendDocumentToSunat::dispatch($document->id);
    }

    private function client(DocumentType $type, array $data, float $total): array
    {
        $client = $data['cliente'] ?? null;

        if (! $client || empty($client['num_doc'])) {
            if ($type === DocumentType::BOLETA && $total < config('sunat.boleta_identify_amount', 700)) {
                return ['tipo_doc' => '0', 'num_doc' => '00000000', 'razon_social' => 'CLIENTES VARIOS'];
            }

            throw new BillingException('Debes indicar el cliente (tipo_doc, num_doc, razon_social).');
        }

        $client['tipo_doc'] = (string) $client['tipo_doc'];

        if ($type === DocumentType::BOLETA
            && $total >= config('sunat.boleta_identify_amount', 700)
            && in_array($client['tipo_doc'], ['0', '-'], true)) {
            throw new BillingException('Las boletas de S/ 700 a más deben identificar al cliente con DNI, CE, RUC o pasaporte.');
        }

        return $client;
    }

    /**
     * Ubica el comprobante que modifica la nota. Puede estar en esta API (se valida
     * su estado) o haberse emitido en otro sistema (se confía en tipo y número).
     */
    private function affectedDocument(Company $company, DocumentType $type, array $data): array
    {
        $ref = $data['documento_afectado'];
        [$serie, $number] = array_pad(explode('-', strtoupper($ref['numero'])), 2, null);

        $original = $company->documents()
            ->where('document_type', $ref['tipo'])
            ->where('serie', $serie)
            ->where('correlativo', (int) $number)
            ->first();

        if ($original) {
            if ($original->status === DocumentStatus::REJECTED || $original->status === DocumentStatus::VOIDED) {
                throw new BillingException("El comprobante {$ref['numero']} está {$original->status->label()} y no admite notas.");
            }

            if ($type === DocumentType::NOTA_CREDITO && in_array($data['motivo']['codigo'], ['01', '02', '06'], true)) {
                $creditedBefore = $original->notes()->where('document_type', '07')
                    ->whereNotIn('status', [DocumentStatus::REJECTED->value, DocumentStatus::VOIDED->value])->exists();
                if ($creditedBefore) {
                    throw new BillingException("El comprobante {$ref['numero']} ya tiene una nota de crédito vigente.");
                }
            }
        }

        return [
            'id' => $original?->id,
            'tipo' => $ref['tipo'],
            'numero' => $serie.'-'.(int) $number,
        ];
    }

    private function detraction(DocumentType $type, array $data, float $total, string $currency): ?array
    {
        if (empty($data['detraccion'])) {
            return null;
        }

        if ($type !== DocumentType::FACTURA) {
            throw new BillingException('La detracción solo aplica a facturas.');
        }
        if ($currency !== 'PEN') {
            throw new BillingException('Para operaciones con detracción emite la factura en soles (PEN).');
        }
        if ($total <= 700) {
            throw new BillingException('La detracción aplica a operaciones mayores a S/ 700.00.');
        }

        $d = $data['detraccion'];

        return [
            'codigo' => $d['codigo'],
            'porcentaje' => (float) $d['porcentaje'],
            'cuenta_banco' => $d['cuenta_banco'],
            'medio_pago' => $d['medio_pago'] ?? '001',
            'monto' => round($total * $d['porcentaje'] / 100, 2),
        ];
    }

    private function payment(DocumentType $type, array $data, float $total, ?array $detraction, Carbon $issueDate): array
    {
        $method = $data['forma_pago']['tipo'] ?? 'Contado';
        $installments = $data['forma_pago']['cuotas'] ?? [];

        if ($type !== DocumentType::FACTURA || $method === 'Contado') {
            return ['tipo' => 'Contado', 'cuotas' => []];
        }

        if (empty($installments)) {
            throw new BillingException('Las facturas al crédito deben detallar las cuotas (monto y fecha_pago).');
        }

        $pending = round($total - ($detraction['monto'] ?? 0), 2);
        $sum = round(array_sum(array_column($installments, 'monto')), 2);

        if (abs($sum - $pending) > 0.01) {
            throw new BillingException("La suma de cuotas ({$sum}) debe ser igual al monto neto pendiente de pago ({$pending}).");
        }

        foreach ($installments as $c) {
            if (Carbon::parse($c['fecha_pago'])->lte($issueDate)) {
                throw new BillingException('La fecha de pago de cada cuota debe ser posterior a la fecha de emisión.');
            }
        }

        return ['tipo' => 'Credito', 'cuotas' => array_values($installments)];
    }

    private function legends(array $totals, string $currency, ?array $detraction): array
    {
        $legends = [
            ['code' => '1000', 'value' => AmountInWords::convert($totals['total'], $currency)],
        ];

        if ($totals['op_gratuitas'] > 0) {
            $legends[] = ['code' => '1002', 'value' => 'TRANSFERENCIA GRATUITA DE UN BIEN Y/O SERVICIO PRESTADO GRATUITAMENTE'];
        }

        if ($detraction) {
            $legends[] = ['code' => '2006', 'value' => 'Operación sujeta a detracción'];
        }

        return $legends;
    }
}
