<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'unit_value' => 'float',
            'unit_price' => 'float',
            'free_value' => 'float',
            'discount' => 'float',
            'igv_percent' => 'float',
            'base_igv' => 'float',
            'igv' => 'float',
            'icbper' => 'float',
            'icbper_factor' => 'float',
            'total_taxes' => 'float',
            'sale_value' => 'float',
            'total' => 'float',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function isFree(): bool
    {
        return in_array($this->igv_affectation, ['11', '12', '13', '14', '15', '16', '21', '31', '32', '33', '34', '35', '36', '37'], true);
    }
}
