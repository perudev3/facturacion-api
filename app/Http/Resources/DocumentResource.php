<?php

namespace App\Http\Resources;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Document */
class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'external_id' => $this->external_id,
            'tipo_documento' => $this->document_type->value,
            'tipo_documento_nombre' => $this->document_type->label(),
            'serie' => $this->serie,
            'correlativo' => $this->correlativo,
            'numero' => $this->number(),
            'fecha_emision' => $this->issue_date->format('Y-m-d'),
            'hora_emision' => $this->issue_time,
            'fecha_vencimiento' => $this->due_date?->format('Y-m-d'),
            'moneda' => $this->currency,
            'tipo_operacion' => $this->operation_type,
            'cliente' => [
                'tipo_doc' => $this->client_doc_type,
                'num_doc' => $this->client_doc_number,
                'razon_social' => $this->client_name,
                'direccion' => $this->client_address,
                'email' => $this->client_email,
            ],
            'forma_pago' => [
                'tipo' => $this->payment_method,
                'cuotas' => $this->installments ?? [],
            ],
            'totales' => [
                'op_gravadas' => $this->op_gravadas,
                'op_exoneradas' => $this->op_exoneradas,
                'op_inafectas' => $this->op_inafectas,
                'op_exportacion' => $this->op_exportacion,
                'op_gratuitas' => $this->op_gratuitas,
                'igv' => $this->igv,
                'icbper' => $this->icbper,
                'total_impuestos' => $this->total_taxes,
                'valor_venta' => $this->sale_value,
                'total' => $this->total,
            ],
            'detraccion' => $this->detraction,
            'leyendas' => $this->legends,
            'documento_afectado' => $this->when($this->document_type->isNote(), fn () => [
                'tipo' => $this->affected_document_type,
                'numero' => $this->affected_document_number,
                'id' => $this->affectedDocument?->uuid,
            ]),
            'motivo' => $this->when($this->document_type->isNote(), fn () => [
                'codigo' => $this->note_reason_code,
                'descripcion' => $this->note_reason_description,
            ]),
            'items' => DocumentItemResource::collection($this->whenLoaded('items')),
            'estado' => $this->status->value,
            'estado_nombre' => $this->status->label(),
            'sunat' => [
                'codigo' => $this->sunat_code,
                'descripcion' => $this->sunat_description,
                'observaciones' => $this->sunat_notes ?? [],
                'enviado_el' => $this->sent_at?->toIso8601String(),
                'intentos' => $this->send_attempts,
            ],
            'hash' => $this->hash,
            'qr' => $this->qrText(),
            'enlaces' => [
                'xml' => $this->xml_path ? route('documents.xml', $this->uuid) : null,
                'cdr' => $this->cdr_path ? route('documents.cdr', $this->uuid) : null,
                'pdf_a4' => route('documents.pdf', [$this->uuid, 'formato' => 'a4']),
                'pdf_ticket' => route('documents.pdf', [$this->uuid, 'formato' => 'ticket']),
            ],
            'creado_el' => $this->created_at?->toIso8601String(),
        ];
    }

    /** Contenido del QR exigido en la representación impresa. */
    private function qrText(): string
    {
        return implode('|', [
            $this->company->ruc,
            $this->document_type->value,
            $this->serie,
            $this->correlativo,
            number_format($this->igv, 2, '.', ''),
            number_format($this->total, 2, '.', ''),
            $this->issue_date->format('Y-m-d'),
            $this->client_doc_type,
            $this->client_doc_number,
            $this->hash,
        ]).'|';
    }
}
