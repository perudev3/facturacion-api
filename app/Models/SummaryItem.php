<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SummaryItem extends Model
{
    protected $guarded = ['id'];

    public function summary(): BelongsTo
    {
        return $this->belongsTo(Summary::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
