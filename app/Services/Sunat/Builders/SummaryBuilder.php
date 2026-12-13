<?php

namespace App\Services\Sunat\Builders;

use App\Models\Summary;
use App\Models\SummaryItem;
use DateTime;
use Greenter\Model\Sale\Document as RelatedDocument;
use Greenter\Model\Summary\Summary as GreenterSummary;
use Greenter\Model\Summary\SummaryDetail;

class SummaryBuilder
{
    public function build(Summary $summary): GreenterSummary
    {
        $summary->loadMissing(['company', 'items.document']);

        $details = $summary->items->map(fn (SummaryItem $item) => $this->detail($item))->all();

        $greenter = (new GreenterSummary())
            // Greenter: fecGeneracion = fecha de emisión de los comprobantes,
            // fecResumen = fecha en que se genera el resumen (va en el nombre RC-YYYYMMDD-N)
            ->setFecGeneracion(new DateTime($summary->reference_date->format('Y-m-d')))
            ->setFecResumen(new DateTime($summary->generation_date->format('Y-m-d')))
            ->setCorrelativo(str_pad((string) $summary->correlativo, 3, '0', STR_PAD_LEFT))
            ->setCompany(CompanyBuilder::build($summary->company, $summary->company->mainBranch()))
            ->setDetails($details);

        $currency = $summary->items->first()?->document?->currency ?? 'PEN';
        if (method_exists($greenter, 'setMoneda')) {
            $greenter->setMoneda($currency);
        }

        return $greenter;
    }

    private function detail(SummaryItem $item): SummaryDetail
    {
        $doc = $item->document;

        $detail = (new SummaryDetail())
            ->setTipoDoc($doc->document_type->value)
            ->setSerieNro($doc->number())
            ->setEstado($item->status_code)
            ->setClienteTipo($doc->client_doc_type)
            ->setClienteNro($doc->client_doc_number)
            ->setTotal($doc->total)
            ->setMtoOperGravadas($doc->op_gravadas)
            ->setMtoOperExoneradas($doc->op_exoneradas)
            ->setMtoOperInafectas($doc->op_inafectas)
            ->setMtoOperExportacion($doc->op_exportacion)
            ->setMtoOperGratuitas($doc->op_gratuitas)
            ->setMtoOtrosCargos(0)
            ->setMtoIGV($doc->igv);

        if ($doc->icbper > 0 && method_exists($detail, 'setMtoIcbper')) {
            $detail->setMtoIcbper($doc->icbper);
        }

        if ($doc->document_type->isNote()) {
            $detail->setDocReferencia((new RelatedDocument())
                ->setTipoDoc($doc->affected_document_type)
                ->setNroDoc($doc->affected_document_number));
        }

        return $detail;
    }
}
