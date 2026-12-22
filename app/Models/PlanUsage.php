<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanUsage extends Model
{
    protected $fillable = ['user_id', 'period_start', 'documents_count', 'despatches_count'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'documents_count' => 'integer', 'despatches_count' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
