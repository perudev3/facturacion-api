<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Establecimiento anexo registrado en SUNAT (código 0000 = domicilio fiscal). */
class Branch extends Model
{
    protected $fillable = [
        'code', 'name', 'ubigeo', 'departamento', 'provincia', 'distrito', 'urbanizacion', 'direccion',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function series(): HasMany
    {
        return $this->hasMany(Series::class);
    }
}
