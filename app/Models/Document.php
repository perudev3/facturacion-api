<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Comprobante de pago electrónico: factura, boleta, nota de crédito o nota de débito.
 */
class Document extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'status' => DocumentStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'installments' => 'array',
            'detraction' => 'array',
            'legends' => 'array',
            'related_documents' => 'array',
            'sunat_notes' => 'array',
            'sent_at' => 'datetime',
            'correlativo' => 'integer',
            'op_gravadas' => 'float',
            'op_exoneradas' => 'float',
            'op_inafectas' => 'float',
            'op_exportacion' => 'float',
            'op_gratuitas' => 'float',
            'igv_gratuitas' => 'float',
            'igv' => 'float',
            'icbper' => 'float',
            'total_taxes' => 'float',
            'sale_value' => 'float',
            'subtotal' => 'float',
            'total' => 'float',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DocumentItem::class)->orderBy('line');
    }

    public function affectedDocument(): BelongsTo
    {
        return $this->belongsTo(self::class, 'affected_document_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(self::class, 'affected_document_id');
    }

    /** Número completo: F001-123 */
    public function number(): string
    {
        return $this->serie.'-'.$this->correlativo;
    }

    /** Nombre oficial del archivo: RUC-TIPO-SERIE-CORRELATIVO */
    public function fileName(): string
    {
        return $this->company->ruc.'-'.$this->document_type->value.'-'.$this->number();
    }

    /** Boletas y sus notas (serie B) pueden informarse por resumen diario. */
    public function isBoletaGroup(): bool
    {
        return str_starts_with($this->serie, 'B');
    }

    public function scopeOfType(Builder $query, DocumentType|string $type): Builder
    {
        return $query->where('document_type', $type instanceof DocumentType ? $type->value : $type);
    }
}
