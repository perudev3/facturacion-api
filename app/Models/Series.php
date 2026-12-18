<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Series extends Model
{
    protected $table = 'series';

    protected $fillable = ['branch_id', 'document_type', 'serie', 'source_alias', 'correlativo', 'active'];

    protected function casts(): array
    {
        return [
            'correlativo' => 'integer',
            'active' => 'boolean',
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
}
