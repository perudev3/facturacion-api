<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DespatchItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity' => 'float'];
    }

    public function despatch(): BelongsTo
    {
        return $this->belongsTo(Despatch::class);
    }
}
