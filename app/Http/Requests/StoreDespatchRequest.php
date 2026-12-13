<?php

namespace App\Http\Requests;

use App\Rules\IdentityDocument;
use App\Rules\Ruc;

class StoreDespatchRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'serie' => ['required', 'string', 'size:4', 'starts_with:T'],
            'fecha_emision' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'hora_emision' => ['nullable', 'date_format:H:i:s'],
            'external_id' => ['nullable', 'string', 'max:100'],
            'observaciones' => ['nullable', 'string', 'max:250'],
            'envio' => ['nullable', 'in:sync,none'],

            'destinatario.tipo_doc' => ['required', $this->catalog('identity_document_types')],
            'destinatario.num_doc' => ['required', 'string', 'max:15', new IdentityDocument],
            'destinatario.razon_social' => ['required', 'string', 'max:255'],

            'traslado.motivo' => ['required', $this->catalog('transfer_reasons')],
            'traslado.descripcion' => ['nullable', 'required_if:traslado.motivo,13', 'string', 'max:100'],
            'traslado.modalidad' => ['required', $this->catalog('transport_modes')],
            'traslado.fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'traslado.peso_total' => ['required', 'numeric', 'gt:0'],
            'traslado.unidad_peso' => ['nullable', 'in:KGM,TNE'],
            'traslado.bultos' => ['nullable', 'integer', 'min:1'],

            'partida.ubigeo' => ['required', 'digits:6'],
            'partida.direccion' => ['required', 'string', 'max:200'],
            'partida.cod_local' => ['nullable', 'string', 'size:4'],
            'partida.ruc' => ['nullable', new Ruc],
            'llegada.ubigeo' => ['required', 'digits:6'],
            'llegada.direccion' => ['required', 'string', 'max:200'],
            'llegada.cod_local' => ['nullable', 'string', 'size:4'],
            'llegada.ruc' => ['nullable', new Ruc],

            'transportista' => ['nullable', 'array'],
            'transportista.tipo_doc' => ['nullable', 'in:6'],
            'transportista.num_doc' => ['required_with:transportista', new Ruc],
            'transportista.razon_social' => ['required_with:transportista', 'string', 'max:255'],
            'transportista.registro_mtc' => ['nullable', 'string', 'max:20'],

            'vehiculo' => ['nullable', 'array'],
            'vehiculo.placa' => ['required_with:vehiculo', 'string', 'regex:/^[A-Z0-9]{6,8}$/'],
            'vehiculo.secundarios' => ['nullable', 'array', 'max:2'],
            'vehiculo.secundarios.*' => ['string', 'regex:/^[A-Z0-9]{6,8}$/'],

            'conductores' => ['nullable', 'array', 'max:3'],
            'conductores.*.tipo_doc' => ['required', 'in:1,4,7'],
            'conductores.*.num_doc' => ['required', 'string', 'max:15'],
            'conductores.*.licencia' => ['required', 'string', 'max:10'],
            'conductores.*.nombres' => ['required', 'string', 'max:100'],
            'conductores.*.apellidos' => ['required', 'string', 'max:100'],

            'documento_relacionado.tipo' => ['nullable', 'in:01,03'],
            'documento_relacionado.numero' => ['nullable', 'string', 'max:13'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.codigo' => ['nullable', 'string', 'max:30'],
            'items.*.codigo_sunat' => ['nullable', 'string', 'max:20'],
            'items.*.descripcion' => ['required', 'string', 'max:500'],
            'items.*.unidad' => ['nullable', 'string', 'max:5'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
