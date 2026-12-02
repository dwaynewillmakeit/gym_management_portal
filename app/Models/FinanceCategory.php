<?php

namespace App\Models;

use App\Enums\FinanceType;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An income or expense category. Deactivated, never deleted, so old entries
 * keep their category.
 */
class FinanceCategory extends Model
{
    use HasFactory, HasAuditColumns;

    protected $attributes = ['is_active' => true];

    protected $casts = [
        'type' => FinanceType::class,
        'is_active' => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, FinanceType $type): Builder
    {
        return $query->where('type', $type->value);
    }
}
