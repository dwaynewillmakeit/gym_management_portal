<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A staff user's trainer profile (decisions R6, R26). The trainer's name and
 * email come from the user account. Deactivated, never deleted.
 */
class TrainerProfile extends Model
{
    use HasFactory, HasAuditColumns;

    public const ROLE = 'Trainer';

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'started_on' => DateOnly::class,
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ClientTrainerAssignment::class);
    }

    public function currentAssignments(): HasMany
    {
        return $this->assignments()->current();
    }

    public function groupAssignments(): HasMany
    {
        return $this->hasMany(TrainingGroupTrainer::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Can take new clients: profile active and the login not disabled. */
    public function isAssignable(): bool
    {
        return $this->is_active && (bool) $this->user?->is_active;
    }

    /** Active profiles whose user account is also active. */
    public function scopeAssignable(Builder $q): Builder
    {
        return $q->active()->whereHas('user', fn ($u) => $u->where('is_active', true));
    }
}
