<?php

namespace App\Services\Sunat;

use App\Enums\DocumentStatus;
use App\Models\Despatch;
use App\Models\Document;
use App\Models\Summary;
use App\Models\Voided;
use App\Services\Sunat\Builders\DespatchBuilder;
use App\Services\Sunat\Builders\SaleDocumentBuilder;
use App\Services\Sunat\Builders\SummaryBuilder;
use App\Services\Sunat\Builders\VoidedBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Punto único de integración con SUNAT vía Greenter: genera/firma XML, envía,
 * consulta tickets y persiste el resultado (XML, CDR, estado, hash).
 */
class SunatService
{
    public function __construct(
        private readonly GreenterFactory $factory,
        private readonly FileRepository $files,
        private readonly ResponseParser $parser,
        private readonly SaleDocumentBuilder $saleBuilder,
        private readonly DespatchBuilder $despatchBuilder,
        private readonly SummaryBuilder $summaryBuilder,
        private readonly VoidedBuilder $voidedBuilder,
    ) {}

    // ------------------------------------------------------------------
    // Facturas, boletas y notas
    // ------------------------------------------------------------------

    /** Genera y firma el XML sin enviarlo. */
    public function signDocument(Document $document): Document
    {
        $see = $this->factory->see($document->company);
        $xml = $see->getXmlSigned($this->saleBuilder->build($document));

        $document->forceFill([
            'xml_path' => $this->files->putXml($document->company, $document->fileName(), $xml),
            'hash' => XmlHelper::digestValue($xml),
        ])->save();

        return $document;
    }

    /** Envía el comprobante (sendBill) y guarda el CDR. */
    public function sendDocument(Document $document): SunatResponse
    {
        $company = $document->company;
        $see = $this->factory->see($company);

        try {
            $result = $see->send($this->saleBuilder->build($document));
            $response = $this->parser->bill($result);
        } catch (Throwable $e) {
            Log::error('SUNAT sendBill', ['document' => $document->uuid, 'error' => $e->getMessage()]);
            $response = new SunatResponse(DocumentStatus::ERROR, 'EXCEPTION', $e->getMessage());
        }

        $xml = $see->getFactory()->getLastXml();

        $document->forceFill(array_filter([
            'xml_path' => $xml ? $this->files->putXml($company, $document->fileName(), $xml) : null,
            'hash' => $xml ? XmlHelper::digestValue($xml) : null,
            'cdr_path' => $response->cdrZip ? $this->files->putCdr($company, $document->fileName(), $response->cdrZip) : null,
        ]) + [
            'status' => $response->status,
            'sunat_code' => $response->code,
            'sunat_description' => $response->description,
            'sunat_notes' => $response->notes ?: null,
            'send_attempts' => $document->send_attempts + 1,
            'sent_at' => now(),
        ])->save();

        return $response;
    }

    /** Consulta el CDR de un comprobante ya informado (solo producción). */
    public function consultCdr(Document $document): SunatResponse
    {
        $service = $this->factory->consultService($document->company);

        $result = $service->getStatusCdr(
            $document->company->ruc,
            $document->document_type->value,
            $document->serie,
            (int) $document->correlativo,
        );

        $response = $this->parser->bill($result);

        if ($response->cdrZip) {
            $document->forceFill([
                'cdr_path' => $this->files->putCdr($document->company, $document->fileName(), $response->cdrZip),
                'status' => $response->status,
                'sunat_code' => $response->code,
                'sunat_description' => $response->description,
                'sunat_notes' => $response->notes ?: null,
            ])->save();
        }

        return $response;
    }

    // ------------------------------------------------------------------
    // Guías de remisión (API REST GRE)
    // ------------------------------------------------------------------

    public function signDespatch(Despatch $despatch): Despatch
    {
        $greenter = $this->despatchBuilder->build($despatch);
        $xml = method_exists(\Greenter\Api::class, 'getXmlSigned')
            ? $this->factory->api($despatch->company)->getXmlSigned($greenter)
            : $this->factory->see($despatch->company)->getXmlSigned($greenter);

        $despatch->forceFill([
            'xml_path' => $this->files->putXml($despatch->company, $despatch->fileName(), $xml),
            'hash' => XmlHelper::digestValue($xml),
        ])->save();

        return $despatch;
    }

    public function sendDespatch(Despatch $despatch): SunatResponse
    {
        $company = $despatch->company;
        $api = $this->factory->api($company);

        try {
            $response = $this->parser->ticket($api->send($this->despatchBuilder->build($despatch)));
        } catch (Throwable $e) {
            Log::error('SUNAT GRE send', ['despatch' => $despatch->uuid, 'error' => $e->getMessage()]);
            $response = new SunatResponse(DocumentStatus::ERROR, 'EXCEPTION', $e->getMessage());
        }

        $xml = $api->getLastXml();

        $despatch->forceFill(array_filter([
            'xml_path' => $xml ? $this->files->putXml($company, $despatch->fileName(), $xml) : null,
            'hash' => $xml ? XmlHelper::digestValue($xml) : null,
        ]) + [
            'ticket' => $response->ticket,
            'status' => $response->status,
            'sunat_code' => $response->code,
            'sunat_description' => $response->description,
            'sent_at' => now(),
        ])->save();

        return $response;
    }

    public function despatchStatus(Despatch $despatch): SunatResponse
    {
        $api = $this->factory->api($despatch->company);
        $response = $this->parser->status($api->getStatus($despatch->ticket), $despatch->ticket);

        $despatch->forceFill(array_filter([
            'cdr_path' => $response->cdrZip ? $this->files->putCdr($despatch->company, $despatch->fileName(), $response->cdrZip) : null,
        ]) + [
            'status' => $response->status,
            'sunat_code' => $response->code,
            'sunat_description' => $response->description,
            'sunat_notes' => $response->notes ?: null,
        ])->save();

        return $response;
    }

    // ------------------------------------------------------------------
    // Resumen diario (RC) y comunicación de baja (RA)
    // ------------------------------------------------------------------

    public function sendSummary(Summary $summary): SunatResponse
    {
        return $this->sendTicketDocument($summary, $this->summaryBuilder->build($summary));
    }

    public function sendVoided(Voided $voided): SunatResponse
    {
        return $this->sendTicketDocument($voided, $this->voidedBuilder->build($voided));
    }

    public function summaryStatus(Summary $summary): SunatResponse
    {
        $response = $this->ticketStatus($summary);

        DB::transaction(function () use ($summary, $response) {
            $summary->loadMissing('items.document');

            foreach ($summary->items as $item) {
                $doc = $item->document;

                $newStatus = match (true) {
                    // Ticket en proceso o fallo de comunicación: el resumen sigue vivo en SUNAT, no tocar
                    in_array($response->status, [DocumentStatus::PENDING, DocumentStatus::ERROR], true) => null,
                    $response->status->isAccepted() => $item->status_code === '3' ? DocumentStatus::VOIDED : DocumentStatus::ACCEPTED,
                    // Si el resumen fue rechazado o falló, la boleta vuelve a estar disponible para otro resumen
                    default => $item->status_code === '3' ? DocumentStatus::ACCEPTED : DocumentStatus::REGISTERED,
                };

                if ($newStatus) {
                    $doc->forceFill([
                        'status' => $newStatus,
                        'sunat_code' => $response->code,
                        'sunat_description' => $response->description.' ('.$summary->identifier().')',
                    ])->save();
                }
            }
        });

        return $response;
    }

    public function voidedStatus(Voided $voided): SunatResponse
    {
        $response = $this->ticketStatus($voided);

        if ($response->status->isAccepted() || $response->status === DocumentStatus::REJECTED) {
            $voided->loadMissing('items.document');

            foreach ($voided->items as $item) {
                $item->document->forceFill([
                    'status' => $response->status->isAccepted() ? DocumentStatus::VOIDED : DocumentStatus::ACCEPTED,
                ])->save();
            }
        }

        return $response;
    }

    private function sendTicketDocument(Summary|Voided $model, $greenterDoc): SunatResponse
    {
        $company = $model->company;
        $see = $this->factory->see($company);

        try {
            $response = $this->parser->ticket($see->send($greenterDoc));
        } catch (Throwable $e) {
            Log::error('SUNAT sendSummary', ['id' => $model->uuid, 'error' => $e->getMessage()]);
            $response = new SunatResponse(DocumentStatus::ERROR, 'EXCEPTION', $e->getMessage());
        }

        $xml = $see->getFactory()->getLastXml();

        $model->forceFill(array_filter([
            'xml_path' => $xml ? $this->files->putXml($company, $model->fileName(), $xml) : null,
        ]) + [
            'ticket' => $response->ticket,
            'status' => $response->status,
            'sunat_code' => $response->code,
            'sunat_description' => $response->description,
        ])->save();

        return $response;
    }

    private function ticketStatus(Summary|Voided $model): SunatResponse
    {
        $see = $this->factory->see($model->company);
        $response = $this->parser->status($see->getStatus($model->ticket), $model->ticket);

        $model->forceFill(array_filter([
            'cdr_path' => $response->cdrZip ? $this->files->putCdr($model->company, $model->fileName(), $response->cdrZip) : null,
        ]) + [
            'status' => $response->status,
            'sunat_code' => $response->code,
            'sunat_description' => $response->description,
        ])->save();

        return $response;
    }
}
