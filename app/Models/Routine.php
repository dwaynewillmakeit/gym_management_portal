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

    /**
     * Active routines the user may copy from (own, or all with "manage all routines"; R33),
     * with owner and exercise count, by name. Empty without access to routines.
     */
    public static function choicesFor(User $user)
    {
        if (! $user->can('viewAny', self::class)) {
            return collect();
        }

        return self::active()
            ->with('owner:id,name')
            ->withCount('exercises')
            ->when(! $user->can('viewAll', self::class), fn ($q) => $q->ownedBy($user))
            ->orderBy('name')
            ->get(['id', 'name', 'owner_id']);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->id;
    }
}
