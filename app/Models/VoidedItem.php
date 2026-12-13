<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoidedItem extends Model
{
    protected $guarded = ['id'];

    public function voided(): BelongsTo
    {
        return $this->belongsTo(Voided::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
