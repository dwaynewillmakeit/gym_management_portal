<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A client assigned to a trainer (decisions C33, R28). Current while
 * ended_on is null; ended, never deleted.
 */
class ClientTrainerAssignment extends Model
{
    use HasFactory, HasAuditColumns;

    public const END_REASON_MAX = 255;

    protected function casts(): array
    {
        return [
            'started_on' => DateOnly::class,
            'ended_on' => DateOnly::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(TrainerProfile::class, 'trainer_profile_id');
    }

    public function ender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    public function isCurrent(): bool
    {
        return $this->ended_on === null;
    }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->whereNull('ended_on');
    }

    public function scopeEnded(Builder $q): Builder
    {
        return $q->whereNotNull('ended_on');
    }
}
