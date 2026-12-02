<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A client in a training group. Current while left_on is null; never deleted. */
class TrainingGroupMember extends Model
{
    use HasFactory, HasAuditColumns;

    public const REASON_MAX = 255;

    protected function casts(): array
    {
        return [
            'joined_on' => DateOnly::class,
            'left_on' => DateOnly::class,
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(TrainingGroup::class, 'training_group_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function leaver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'left_by');
    }

    public function isCurrent(): bool
    {
        return $this->left_on === null;
    }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->whereNull('left_on');
    }

    public function scopeEnded(Builder $q): Builder
    {
        return $q->whereNotNull('left_on');
    }
}
