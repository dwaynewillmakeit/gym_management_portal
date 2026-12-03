<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A dated training plan for one client or one training group (MVP 08,
 * C46–C48). Status comes from the dates (R37).
 */
class TrainingPlan extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    public const MAX_WORKOUTS = 14;
    public const NOTES_MAX = 2000;

    public const STATUS_UPCOMING = 'Upcoming';
    public const STATUS_CURRENT = 'Current';
    public const STATUS_FINISHED = 'Finished';

    protected function casts(): array
    {
        return [
            'starts_on' => DateOnly::class,
            'ends_on' => DateOnly::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(TrainingGroup::class, 'training_group_id');
    }

    /** Ordered workouts (soft-deleted ones excluded). */
    public function workouts(): HasMany
    {
        return $this->hasMany(TrainingPlanWorkout::class)->orderBy('position')->orderBy('id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    public function isGroupPlan(): bool
    {
        return $this->training_group_id !== null;
    }

    /** Client or group name. */
    public function targetName(): string
    {
        return $this->isGroupPlan() ? (string) $this->group?->name : (string) $this->client?->name;
    }

    public function status(?CarbonImmutable $today = null): string
    {
        $today ??= BusinessDate::today();

        if ($this->starts_on->gt($today)) {
            return self::STATUS_UPCOMING;
        }
        if ($this->ends_on && $this->ends_on->lt($today)) {
            return self::STATUS_FINISHED;
        }

        return self::STATUS_CURRENT;
    }

    /** Current and upcoming first, then finished; newest start first. */
    public function scopeInDisplayOrder(Builder $q, ?CarbonImmutable $today = null): Builder
    {
        $today = ($today ?? BusinessDate::today())->format('Y-m-d');

        return $q->orderByRaw('case when ends_on is not null and ends_on < ? then 1 else 0 end', [$today])
            ->orderByDesc('starts_on')
            ->orderByDesc('id');
    }
}
