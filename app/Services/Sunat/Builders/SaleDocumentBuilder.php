<?php

namespace App\Services\Sunat\Builders;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\DocumentItem;
use DateTime;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Sale\BaseSale;
use Greenter\Model\Sale\Charge;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\Document as RelatedDocument;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;

/**
 * Transforma un Document (Eloquent) en el modelo Greenter equivalente:
 * Invoice para facturas/boletas y Note para notas de crédito/débito.
 */
class SaleDocumentBuilder
{
    public function build(Document $doc): Invoice|Note
    {
        $doc->loadMissing(['company', 'branch', 'items']);

        $sale = $doc->document_type->isNote() ? $this->note($doc) : $this->invoice($doc);

        $sale->setUblVersion('2.1')
            ->setTipoDoc($doc->document_type->value)
            ->setSerie($doc->serie)
            ->setCorrelativo((string) $doc->correlativo)
            ->setFechaEmision(new DateTime($doc->issue_date->format('Y-m-d').' '.$doc->issue_time))
            ->setTipoMoneda($doc->currency)
            ->setCompany(CompanyBuilder::build($doc->company, $doc->branch))
            ->setClient($this->client($doc))
            ->setMtoOperGravadas($doc->op_gravadas)
            ->setMtoOperExoneradas($doc->op_exoneradas)
            ->setMtoOperInafectas($doc->op_inafectas)
            ->setMtoOperExportacion($doc->op_exportacion)
            ->setMtoOperGratuitas($doc->op_gratuitas)
            ->setMtoIGVGratuitas($doc->igv_gratuitas)
            ->setMtoIGV($doc->igv)
            ->setIcbper($doc->icbper)
            ->setTotalImpuestos($doc->total_taxes)
            ->setMtoImpVenta($doc->total)
            ->setDetails($doc->items->map(fn (DocumentItem $i) => $this->detail($i))->all())
            ->setLegends($this->legends($doc));

        if ($guias = $this->relatedDespatches($doc)) {
            $sale->setGuias($guias);
        }

        return $sale;
    }

    private function invoice(Document $doc): Invoice
    {
        $invoice = (new Invoice())
            ->setTipoOperacion($doc->operation_type)
            ->setValorVenta($doc->sale_value)
            ->setSubTotal($doc->subtotal);

        if ($doc->due_date) {
            $invoice->setFecVencimiento(new DateTime($doc->due_date->format('Y-m-d')));
        }

        if ($doc->observations) {
            $invoice->setObservacion($doc->observations);
        }

        // Forma de pago: obligatoria en facturas desde la R.S. 193-2020/SUNAT
        if ($doc->payment_method === 'Credito') {
            $pending = $this->pendingAmount($doc);
            $invoice->setFormaPago(new FormaPagoCredito($pending, $doc->currency));
            $invoice->setCuotas(collect($doc->installments ?? [])->map(fn (array $c) => (new Cuota())
                ->setMoneda($doc->currency)
                ->setMonto((float) $c['monto'])
                ->setFechaPago(new DateTime($c['fecha_pago']))
            )->all());
        } else {
            $invoice->setFormaPago(new FormaPagoContado());
        }

        if ($d = $doc->detraction) {
            $invoice->setDetraccion((new Detraction())
                ->setCodBienDetraccion($d['codigo'])
                ->setCodMedioPago($d['medio_pago'] ?? '001')
                ->setCtaBanco($d['cuenta_banco'])
                ->setPercent((float) $d['porcentaje'])
                ->setMount((float) $d['monto']));
        }

        return $invoice;
    }

    private function note(Document $doc): Note
    {
        return (new Note())
            ->setTipDocAfectado($doc->affected_document_type)
            ->setNumDocfectado($doc->affected_document_number)
            ->setCodMotivo($doc->note_reason_code)
            ->setDesMotivo($doc->note_reason_description);
    }

    private function client(Document $doc): Client
    {
        $client = (new Client())
            ->setTipoDoc($doc->client_doc_type)
            ->setNumDoc($doc->client_doc_number)
            ->setRznSocial($doc->client_name);

        if ($doc->client_address) {
            $client->setAddress((new Address())->setDireccion($doc->client_address));
        }

        return $client;
    }

    private function detail(DocumentItem $item): SaleDetail
    {
        $detail = (new SaleDetail())
            ->setCodProducto($item->code)
            ->setUnidad($item->unit)
            ->setCantidad($item->quantity)
            ->setDescripcion($item->description)
            ->setMtoValorUnitario($item->unit_value)
            ->setMtoBaseIgv($item->base_igv)
            ->setPorcentajeIgv($item->igv_percent)
            ->setIgv($item->igv)
            ->setTipAfeIgv($item->igv_affectation)
            ->setTotalImpuestos($item->total_taxes)
            ->setMtoValorVenta($item->sale_value)
            ->setMtoPrecioUnitario($item->unit_price);

        if ($item->sunat_code) {
            $detail->setCodProdSunat($item->sunat_code);
        }

        if ($item->isFree()) {
            $detail->setMtoValorGratuito($item->free_value);
        }

        if ($item->icbper > 0) {
            $detail->setIcbper($item->icbper)->setFactorIcbper($item->icbper_factor);
        }

        if ($item->discount > 0) {
            $base = round($item->sale_value + $item->discount, 2);
            $detail->setDescuentos([
                (new Charge())
                    ->setCodTipo('00') // Catálogo 53: descuento que afecta la base imponible
                    ->setMontoBase($base)
                    ->setFactor(round($item->discount / $base, 5))
                    ->setMonto($item->discount),
            ]);
        }

        return $detail;
    }

    /** @return Legend[] */
    private function legends(Document $doc): array
    {
        return collect($doc->legends ?? [])
            ->map(fn (array $l) => (new Legend())->setCode($l['code'])->setValue($l['value']))
            ->all();
    }

    /** @return RelatedDocument[] */
    private function relatedDespatches(Document $doc): array
    {
        return collect($doc->related_documents ?? [])
            ->filter(fn (array $r) => in_array($r['tipo'] ?? null, ['09', '31'], true))
            ->map(fn (array $r) => (new RelatedDocument())->setTipoDoc($r['tipo'])->setNroDoc($r['numero']))
            ->values()
            ->all();
    }

    /** Monto neto pendiente de pago = total - detracción. */
    private function pendingAmount(Document $doc): float
    {
        $detraction = (float) ($doc->detraction['monto'] ?? 0);

        return round($doc->total - $detraction, 2);
    }
}
