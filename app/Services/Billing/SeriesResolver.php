<?php

namespace App\Services\Billing;

use App\Enums\DocumentType;
use App\Exceptions\BillingException;
use App\Models\Company;
use App\Models\Series;

class SeriesResolver
{
    /**
     * Bloquea la serie (SELECT ... FOR UPDATE) y reserva el siguiente correlativo.
     * Debe llamarse dentro de una transacción: si algo falla, el número no se consume
     * y no quedan saltos en la numeración.
     */
    public function next(Company $company, DocumentType $type, string $serie, ?DocumentType $affected = null): Series
    {
        $serie = strtoupper($serie);

        /** @var Series|null $series */
        $series = Series::query()
            ->where('company_id', $company->id)
            ->where('document_type', $type->value)
            ->where(function ($query) use ($serie) {
                $query->where('serie', $serie)->orWhere('source_alias', $serie);
            })
            ->lockForUpdate()
            ->first();

        if (! $series) {
            throw new BillingException("La serie {$serie} no está registrada para {$type->label()} en esta empresa.");
        }

        if (! $series->active) {
            throw new BillingException("La serie {$serie} está desactivada.");
        }

        $prefix = $type->seriePrefix($affected);
        if (! str_starts_with(strtoupper($series->serie), $prefix)) {
            throw new BillingException("La serie de {$type->label()} debe empezar con '{$prefix}'.");
        }

        if ($series->correlativo >= 99999999) {
            throw new BillingException("La serie {$serie} llegó al correlativo máximo (99999999). Registra una nueva serie.");
        }

        $series->increment('correlativo');

        return $series->refresh();
    }
}
