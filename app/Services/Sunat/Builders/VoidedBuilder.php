<?php

namespace App\Services\Sunat\Builders;

use App\Models\Voided;
use App\Models\VoidedItem;
use DateTime;
use Greenter\Model\Voided\Voided as GreenterVoided;
use Greenter\Model\Voided\VoidedDetail;

class VoidedBuilder
{
    public function build(Voided $voided): GreenterVoided
    {
        $voided->loadMissing(['company', 'items.document']);

        return (new GreenterVoided())
            ->setCorrelativo(str_pad((string) $voided->correlativo, 3, '0', STR_PAD_LEFT))
            // fecGeneracion = fecha de emisión de los comprobantes dados de baja
            ->setFecGeneracion(new DateTime($voided->reference_date->format('Y-m-d')))
            // fecComunicacion = fecha de la comunicación (va en el nombre RA-YYYYMMDD-N)
            ->setFecComunicacion(new DateTime($voided->generation_date->format('Y-m-d')))
            ->setCompany(CompanyBuilder::build($voided->company, $voided->company->mainBranch()))
            ->setDetails($voided->items->map(fn (VoidedItem $item) => (new VoidedDetail())
                ->setTipoDoc($item->document->document_type->value)
                ->setSerie($item->document->serie)
                ->setCorrelativo((string) $item->document->correlativo)
                ->setDesMotivoBaja($item->reason)
            )->all());
    }
}
