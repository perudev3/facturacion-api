<?php

namespace App\Http\Resources;

use App\Models\Summary;
use App\Models\Voided;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Resumen diario (RC) o comunicación de baja (RA). @mixin Summary|Voided */
class TicketDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isSummary = $this->resource instanceof Summary;

        return [
            'id' => $this->uuid,
            'tipo' => $isSummary ? 'RC' : 'RA',
            'identificador' => $this->identifier(),
            'fecha_generacion' => $this->generation_date->format('Y-m-d'),
            'fecha_comprobantes' => $this->reference_date->format('Y-m-d'),
            'ticket' => $this->ticket,
            'estado' => $this->status->value,
            'estado_nombre' => $this->status->label(),
            'sunat' => [
                'codigo' => $this->sunat_code,
                'descripcion' => $this->sunat_description,
            ],
            'documentos' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->document->uuid,
                'numero' => $item->document->number(),
                'tipo' => $item->document->document_type->value,
                'estado' => $item->document->status->value,
                $isSummary ? 'estado_resumen' : 'motivo' => $isSummary ? $item->status_code : $item->reason,
            ])),
            'creado_el' => $this->created_at?->toIso8601String(),
        ];
    }
}
