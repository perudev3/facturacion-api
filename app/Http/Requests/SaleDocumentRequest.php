<?php

namespace App\Http\Requests;

use App\Rules\IdentityDocument;

/**
 * Reglas comunes a facturas, boletas y notas.
 */
abstract class SaleDocumentRequest extends ApiRequest
{
    protected function baseRules(): array
    {
        $maxDays = now()->subDays(3)->toDateString();

        return [
            'serie' => ['required', 'string', 'size:4', 'alpha_num'],
            'fecha_emision' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', "after_or_equal:{$maxDays}"],
            'hora_emision' => ['nullable', 'date_format:H:i:s'],
            'moneda' => ['nullable', $this->catalog('currencies')],
            'external_id' => ['nullable', 'string', 'max:100'],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'envio' => ['nullable', 'in:sync,async,none'],

            'cliente.tipo_doc' => ['required_with:cliente', $this->catalog('identity_document_types')],
            'cliente.num_doc' => ['required_with:cliente', 'string', 'max:15', new IdentityDocument],
            'cliente.razon_social' => ['required_with:cliente', 'string', 'max:255'],
            'cliente.direccion' => ['nullable', 'string', 'max:255'],
            'cliente.email' => ['nullable', 'email'],

            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.codigo' => ['nullable', 'string', 'max:30'],
            'items.*.codigo_sunat' => ['nullable', 'string', 'max:20'],
            'items.*.descripcion' => ['required', 'string', 'max:500'],
            'items.*.unidad' => ['nullable', 'string', 'max:5'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'items.*.tipo_afectacion' => ['nullable', $this->catalog('igv_affectation_types')],
            'items.*.precio_unitario' => ['required_without:items.*.valor_unitario', 'numeric', 'gte:0'],
            'items.*.valor_unitario' => ['required_without:items.*.precio_unitario', 'numeric', 'gte:0'],
            'items.*.descuento' => ['nullable', 'numeric', 'gte:0'],
            'items.*.icbper' => ['nullable', 'boolean'],
            'items.*.porcentaje_igv' => ['nullable', 'numeric', 'in:18,10,8,4'],

            'guias' => ['nullable', 'array'],
            'guias.*.tipo' => ['required_with:guias', 'in:09,31'],
            'guias.*.numero' => ['required_with:guias', 'regex:/^[A-Z0-9]{4}-\d{1,8}$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'cliente.num_doc' => 'número de documento del cliente',
            'cliente.tipo_doc' => 'tipo de documento del cliente',
            'cliente.razon_social' => 'razón social del cliente',
            'items.*.descripcion' => 'descripción del ítem',
            'items.*.cantidad' => 'cantidad del ítem',
            'items.*.precio_unitario' => 'precio unitario',
            'items.*.valor_unitario' => 'valor unitario',
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_emision.after_or_equal' => 'SUNAT solo acepta comprobantes con hasta 3 días de antigüedad.',
            'fecha_emision.before_or_equal' => 'La fecha de emisión no puede ser futura.',
        ];
    }
}
