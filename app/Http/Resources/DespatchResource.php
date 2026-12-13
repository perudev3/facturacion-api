<?php

namespace App\Http\Resources;

use App\Models\Despatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Despatch */
class DespatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'external_id' => $this->external_id,
            'numero' => $this->number(),
            'serie' => $this->serie,
            'correlativo' => $this->correlativo,
            'fecha_emision' => $this->issue_date->format('Y-m-d'),
            'destinatario' => [
                'tipo_doc' => $this->recipient_doc_type,
                'num_doc' => $this->recipient_doc_number,
                'razon_social' => $this->recipient_name,
            ],
            'traslado' => [
                'motivo' => $this->transfer_reason,
                'descripcion' => $this->transfer_description,
                'modalidad' => $this->transport_mode,
                'fecha' => $this->transfer_date->format('Y-m-d'),
                'peso_total' => $this->gross_weight,
                'unidad_peso' => $this->weight_unit,
                'bultos' => $this->packages,
            ],
            'partida' => $this->origin,
            'llegada' => $this->destination,
            'transportista' => $this->carrier,
            'vehiculo' => $this->vehicle,
            'conductores' => $this->drivers,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'linea' => $i->line,
                'codigo' => $i->code,
                'descripcion' => $i->description,
                'unidad' => $i->unit,
                'cantidad' => $i->quantity,
            ])),
            'estado' => $this->status->value,
            'estado_nombre' => $this->status->label(),
            'ticket' => $this->ticket,
            'sunat' => [
                'codigo' => $this->sunat_code,
                'descripcion' => $this->sunat_description,
                'observaciones' => $this->sunat_notes ?? [],
            ],
            'hash' => $this->hash,
            'enlaces' => [
                'xml' => $this->xml_path ? route('despatches.xml', $this->uuid) : null,
                'cdr' => $this->cdr_path ? route('despatches.cdr', $this->uuid) : null,
                'pdf' => route('despatches.pdf', $this->uuid),
            ],
        ];
    }
}
