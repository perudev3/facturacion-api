<?php

namespace App\Http\Requests;

/** Nota de crédito (07) y nota de débito (08). */
class StoreNoteRequest extends SaleDocumentRequest
{
    public function rules(): array
    {
        $isCredit = $this->route()?->getName() === 'credit-notes.store';
        $reasons = $isCredit ? 'credit_note_reasons' : 'debit_note_reasons';

        $reasonCodes = array_keys(config("sunat.catalogs.{$reasons}"));
        // El motivo 13 (ajuste de cuotas) requiere forma de pago en la nota: no soportado en esta versión
        $reasonCodes = array_diff($reasonCodes, ['13']);

        return $this->baseRules() + [
            'documento_afectado' => ['required', 'array'],
            'documento_afectado.tipo' => ['required', 'in:01,03'],
            'documento_afectado.numero' => ['required', 'regex:/^[FB][A-Z0-9]{3}-\d{1,8}$/i'],
            'motivo' => ['required', 'array'],
            'motivo.codigo' => ['required', 'in:'.implode(',', $reasonCodes)],
            'motivo.descripcion' => ['required', 'string', 'max:250'],
        ];
    }
}
