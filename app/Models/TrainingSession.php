<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A scheduled training session against a plan (MVP 09, C50–C52, R39–R41).
 * Times are the gym's local time as HH:MM. Cancelled, never deleted.
 */
class TrainingSession extends Model
{
    use HasFactory, HasAuditColumns;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_CANCELLED = 'cancelled';
    /** Set when a workout log is saved from the session (C55). */
    public const STATUS_COMPLETED = 'completed';

    public const DURATION_MIN = 15;
    public const DURATION_MAX = 240;
    public const NOTES_MAX = 500;
    public const REASON_MAX = 255;
    public const REPEAT_MAX_WEEKS = 26;

    protected $attributes = [
        'status' => self::STATUS_SCHEDULED,
    ];

    protected function casts(): array
    {
        return [
            'session_date' => DateOnly::class,
            'duration_minutes' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Sessions of a deleted plan disappear with it (null here, excluded by whereHas). */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(TrainingPlan::class, 'training_plan_id');
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(TrainingPlanWorkout::class, 'training_plan_workout_id')->withTrashed();
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(TrainerProfile::class, 'trainer_profile_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** The (not deleted) workout log saved from this session (C55). */
    public function log(): HasOne
    {
        return $this->hasOne(WorkoutLog::class);
    }

    /** The (not deleted) member logs saved from a group session (C58). */
    public function logs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /** Scheduled and not in the past: can still be rescheduled or cancelled (R40). */
    public function isChangeable(): bool
    {
        return $this->status === self::STATUS_SCHEDULED && $this->session_date->gte(BusinessDate::today());
    }

    /** Scheduled, not in the future, client plan: a workout log can be started from it (R43). */
    public function isLoggable(): bool
    {
        return $this->status === self::STATUS_SCHEDULED
            && $this->session_date->lte(BusinessDate::today())
            && $this->plan !== null
            && ! $this->plan->isGroupPlan();
    }

    /**
     * Not cancelled, not in the future, group plan: the group log screen can be
     * opened from it, also once completed to log missed members (C59, C60).
     */
    public function isGroupLoggable(): bool
    {
        return $this->status !== self::STATUS_CANCELLED
            && $this->session_date->lte(BusinessDate::today())
            && $this->plan !== null
            && $this->plan->isGroupPlan();
    }

    public function scopeScheduled(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_SCHEDULED);
    }

    /** Scheduled or completed (not cancelled): these occupy their slot. */
    public function scopeNotCancelled(Builder $q): Builder
    {
        return $q->where('status', '!=', self::STATUS_CANCELLED);
    }

    /** Sessions on $date overlapping [$start, $end). Times are HH:MM strings. */
    public function scopeOverlapping(Builder $q, string $date, string $start, string $end): Builder
    {
        return $q->whereDate('session_date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }

    /**
     * Sessions the user may see (R39): the plan's client or group must be
     * visible to them, mirroring ClientPolicy / TrainingGroupPolicy. Keep in
     * step with TrainingSessionPolicy::view.
     */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        $allClients = $user->can('view clients');
        $allGroups = $user->can('view training groups');
        $assigned = $user->can('view assigned clients');

        return $q->whereHas('plan', function ($plan) use ($user, $allClients, $allGroups, $assigned) {
            $plan->where(function ($p) use ($user, $allClients, $assigned) {
                $p->whereNotNull('client_id');
                if (! $allClients) {
                    $assigned
                        ? $p->whereHas('client', fn ($c) => $c->assignedTo($user))
                        : $p->whereRaw('1 = 0');
                }
            })->orWhere(function ($p) use ($user, $allGroups, $assigned) {
                $p->whereNotNull('training_group_id');
                if (! $allGroups) {
                    $assigned
                        ? $p->whereHas('group', fn ($g) => $g->ledBy($user))
                        : $p->whereRaw('1 = 0');
                }
            });
        });
    }

    public function timeRange(): string
    {
        return $this->start_time . '–' . $this->end_time;
    }

    /** "HH:MM" plus minutes, or null when it would pass midnight. */
    public static function endTime(string $start, int $minutes): ?string
    {
        [$h, $m] = array_map('intval', explode(':', $start));
        $total = $h * 60 + $m + $minutes;

        if ($total > 24 * 60) {
            return null;
        }

        return $total === 24 * 60 ? '24:00' : sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }
}
