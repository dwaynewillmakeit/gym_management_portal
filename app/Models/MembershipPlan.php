<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A membership product (e.g. "Monthly"). Plans are never deleted once sold;
 * they are deactivated instead. Memberships keep a snapshot of the plan terms.
 */
class MembershipPlan extends Model
{
    use HasFactory, HasAuditColumns;

    public const UNITS = ['day', 'week', 'month'];

    /** Suggested expiry warning per unit for new plans. */
    public const DEFAULT_WARNING_DAYS = ['day' => 0, 'week' => 2, 'month' => 7];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'duration_value' => 'integer',
        'expiry_warning_days' => 'integer',
    ];

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function durationLabel(): string
    {
        return self::describeDuration($this->duration_unit, $this->duration_value);
    }

    public static function describeDuration(?string $unit, ?int $value): string
    {
        if (! $unit || ! $value) {
            return 'Unknown';
        }

        return $value . ' ' . Str::plural($unit, $value);
    }
}
