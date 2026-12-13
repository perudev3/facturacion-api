<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Guía de remisión remitente electrónica (GRE 2022). */
class Despatch extends Model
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
            'status' => DocumentStatus::class,
            'issue_date' => 'date',
            'transfer_date' => 'date',
            'origin' => 'array',
            'destination' => 'array',
            'carrier' => 'array',
            'vehicle' => 'array',
            'drivers' => 'array',
            'related_document' => 'array',
            'sunat_notes' => 'array',
            'sent_at' => 'datetime',
            'gross_weight' => 'float',
            'correlativo' => 'integer',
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
        return $this->hasMany(DespatchItem::class)->orderBy('line');
    }

    public function number(): string
    {
        return $this->serie.'-'.$this->correlativo;
    }

    public function fileName(): string
    {
        return $this->company->ruc.'-09-'.$this->number();
    }
}
