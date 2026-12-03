<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\FinanceType;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One other-income or expense entry (MVP 03). Soft-deleted with deleted_by.
 * Membership payments are not stored here; they stay in payment_records.
 */
class FinanceTransaction extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    protected $casts = [
        'type' => FinanceType::class,
        'occurred_on' => DateOnly::class,
        'amount' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'finance_category_id');
    }

    public function scopeOfType(Builder $query, FinanceType $type): Builder
    {
        return $query->where('type', $type->value);
    }

    public function methodLabel(): ?string
    {
        return $this->method ? (config('gym.payment_method_labels')[$this->method] ?? $this->method) : null;
    }
}
