<?php

namespace App\Http\Requests;

/** Factura (01) y boleta (03). */
class StoreInvoiceRequest extends SaleDocumentRequest
{
    public function rules(): array
    {
        return $this->baseRules() + [
            'tipo_operacion' => ['nullable', $this->catalog('operation_types')],
            'fecha_vencimiento' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_emision'],

            'forma_pago.tipo' => ['nullable', 'in:Contado,Credito'],
            'forma_pago.cuotas' => ['required_if:forma_pago.tipo,Credito', 'array', 'max:60'],
            'forma_pago.cuotas.*.monto' => ['required', 'numeric', 'gt:0'],
            'forma_pago.cuotas.*.fecha_pago' => ['required', 'date_format:Y-m-d'],

            'detraccion' => ['nullable', 'array'],
            'detraccion.codigo' => ['required_with:detraccion', $this->catalog('detraction_codes')],
            'detraccion.porcentaje' => ['required_with:detraccion', 'numeric', 'gt:0', 'lte:100'],
            'detraccion.cuenta_banco' => ['required_with:detraccion', 'string', 'max:30'],
            'detraccion.medio_pago' => ['nullable', $this->catalog('payment_methods')],
        ];
    }
}
