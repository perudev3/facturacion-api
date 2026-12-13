<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Comunicación de baja (RA) de facturas y notas asociadas. */
class Voided extends Model
{
    use HasUuids;

    protected $table = 'voideds';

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
            'generation_date' => 'date',
            'reference_date' => 'date',
            'correlativo' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(VoidedItem::class);
    }

    /** RA-20261209-1 */
    public function identifier(): string
    {
        return 'RA-'.$this->generation_date->format('Ymd').'-'.$this->correlativo;
    }

    public function fileName(): string
    {
        return $this->company->ruc.'-'.$this->identifier();
    }
}
