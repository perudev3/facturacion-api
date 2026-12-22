<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'monthly_documents_limit',
        'price', 'currency', 'active',
    ];

    protected function casts(): array
    {
        return [
            'monthly_documents_limit' => 'integer',
            'price' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
