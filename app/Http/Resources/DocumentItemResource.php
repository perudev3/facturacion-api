<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'linea' => $this->line,
            'codigo' => $this->code,
            'codigo_sunat' => $this->sunat_code,
            'descripcion' => $this->description,
            'unidad' => $this->unit,
            'cantidad' => $this->quantity,
            'tipo_afectacion' => $this->igv_affectation,
            'valor_unitario' => $this->unit_value,
            'precio_unitario' => $this->unit_price,
            'valor_gratuito' => $this->free_value,
            'descuento' => $this->discount,
            'porcentaje_igv' => $this->igv_percent,
            'igv' => $this->igv,
            'icbper' => $this->icbper,
            'valor_venta' => $this->sale_value,
            'total' => $this->total,
        ];
    }
}
