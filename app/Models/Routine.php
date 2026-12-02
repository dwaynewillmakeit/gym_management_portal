<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A reusable workout routine owned by one user (MVP 07, C42). Deactivated, never deleted. */
class Routine extends Model
{
    use HasFactory, HasAuditColumns;

    public const MAX_EXERCISES = 50;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Ordered exercises (soft-deleted ones excluded). */
    public function exercises(): HasMany
    {
        return $this->hasMany(RoutineExercise::class)->orderBy('position')->orderBy('id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOwnedBy(Builder $q, User $user): Builder
    {
        return $q->where('owner_id', $user->id);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->id;
    }
}
