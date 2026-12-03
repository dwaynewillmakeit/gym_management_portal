<?php

namespace App\Models;

use App\Enums\ClientMembershipStatus;
use App\Enums\ClientStatus;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory, HasAuditColumns;

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'status' => ClientStatus::class,
            'status_changed_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ClientStatus::Active;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', ClientStatus::Active->value);
    }

    public function statusChanger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    /** Legacy table, read only since MVP 02 (copied into body_assessments). */
    public function progressReports(): HasMany
    {
        return $this->hasMany(ProgressReport::class, 'client_id', 'id');
    }

    public function paymentRecords(): HasMany
    {
        return $this->hasMany(PaymentRecord::class, 'client_id', 'id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function bodyAssessments(): HasMany
    {
        return $this->hasMany(BodyAssessment::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClientNote::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ClientMessage::class);
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function trainerAssignments(): HasMany
    {
        return $this->hasMany(ClientTrainerAssignment::class);
    }

    public function groupMemberships(): HasMany
    {
        return $this->hasMany(TrainingGroupMember::class);
    }

    /**
     * Clients the user may see as a trainer (decisions C32, C35): currently
     * assigned to them individually, or current members of an active group
     * they currently lead.
     */
    public function scopeAssignedTo(Builder $q, User $user): Builder
    {
        return $q->where(fn ($w) => $w
            ->whereHas('trainerAssignments', fn ($a) => $a->current()
                ->whereHas('trainer', fn ($t) => $t->where('user_id', $user->id)))
            ->orWhereHas('groupMemberships', fn ($m) => $m->current()
                ->whereHas('group', fn ($g) => $g->ledBy($user))));
    }

    /** Clients with a current assignment to the given trainer profile. */
    public function scopeWithCurrentTrainer(Builder $q, int $trainerProfileId): Builder
    {
        return $q->whereHas('trainerAssignments', fn ($a) => $a->current()->where('trainer_profile_id', $trainerProfileId));
    }

    public function isAssignedTo(User $user): bool
    {
        return static::whereKey($this->id)->assignedTo($user)->exists();
    }

    /**
     * Filter clients by overall membership status. Mirrors the precedence in
     * MembershipStatusResolver::forClient() (tested together).
     */
    public function scopeWithMembershipStatus(Builder $q, ClientMembershipStatus|string $status, ?CarbonImmutable $day = null): Builder
    {
        $status = $status instanceof ClientMembershipStatus ? $status : ClientMembershipStatus::from($status);

        $active = fn ($m) => $m->activeOn($day);
        $expiring = fn ($m) => $m->expiringSoonOn($day);
        $upcoming = fn ($m) => $m->upcomingOn($day);
        $expired = fn ($m) => $m->expiredOn($day);

        return match ($status) {
            ClientMembershipStatus::ExpiringSoon => $q->whereHas('memberships', $expiring)
                ->whereDoesntHave('memberships', $upcoming),
            ClientMembershipStatus::Active => $q->whereHas('memberships', $active)
                ->where(fn ($q) => $q->whereDoesntHave('memberships', $expiring)
                    ->orWhereHas('memberships', $upcoming)),
            ClientMembershipStatus::Upcoming => $q->whereDoesntHave('memberships', $active)
                ->whereHas('memberships', $upcoming),
            ClientMembershipStatus::Expired => $q->whereDoesntHave('memberships', $active)
                ->whereDoesntHave('memberships', $upcoming)
                ->whereHas('memberships', $expired),
            ClientMembershipStatus::None => $q->whereDoesntHave('memberships', fn ($m) => $m->notCancelled()),
        };
    }
}
