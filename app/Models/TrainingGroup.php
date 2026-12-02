<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A training group (decisions C34–C37). Deactivated, never deleted. */
class TrainingGroup extends Model
{
    use HasFactory, HasAuditColumns;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(TrainingGroupMember::class);
    }

    public function currentMembers(): HasMany
    {
        return $this->members()->current();
    }

    public function trainers(): HasMany
    {
        return $this->hasMany(TrainingGroupTrainer::class);
    }

    public function currentTrainers(): HasMany
    {
        return $this->trainers()->current();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Active groups the user currently leads as a trainer (decisions C35). */
    public function scopeLedBy(Builder $q, User $user): Builder
    {
        return $q->active()->whereHas('trainers', fn ($t) => $t->current()
            ->whereHas('trainer', fn ($p) => $p->where('user_id', $user->id)));
    }

    public function isLedBy(User $user): bool
    {
        return static::whereKey($this->id)->ledBy($user)->exists();
    }

    public function isFull(?int $currentMembers = null): bool
    {
        return $this->capacity !== null && ($currentMembers ?? $this->currentMembers()->count()) >= $this->capacity;
    }
}
