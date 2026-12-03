<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\MembershipStatus;
use App\Models\Concerns\HasAuditColumns;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One purchased (or migrated) membership period for a client.
 * Never deleted; cancellation is recorded instead. Status is derived from the
 * stored dates and the business date, so it never goes stale.
 *
 * The query scopes below and MembershipStatusResolver implement the same
 * rules (tested together in MembershipStatusTest).
 */
class Membership extends Model
{
    use HasFactory, HasAuditColumns;

    public const SOURCE_PURCHASE = 'purchase';
    public const SOURCE_RENEWAL = 'renewal';
    public const SOURCE_LEGACY = 'legacy';

    protected $casts = [
        'start_date' => DateOnly::class,
        'end_date' => DateOnly::class,
        'warn_from_date' => DateOnly::class,
        'cancelled_at' => 'immutable_datetime',
        'standard_price' => 'decimal:2',
        'agreed_price' => 'decimal:2',
        'duration_value' => 'integer',
        'end_date_adjusted' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /** The full upfront payment (withTrashed so history always shows it). */
    public function payment(): HasOne
    {
        return $this->hasOne(PaymentRecord::class)->withTrashed();
    }

    /** Refund made when the membership was cancelled (C66), if any. */
    public function refund(): HasOne
    {
        return $this->hasOne(MembershipRefund::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    // ----- Status -----

    public function status(?CarbonImmutable $today = null): MembershipStatus
    {
        return MembershipStatusResolver::forMembership($this, $today);
    }

    public function isExpiringSoon(?CarbonImmutable $today = null): bool
    {
        return MembershipStatusResolver::isExpiringSoon($this, $today);
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** A receipt needs a payment that wasn't deleted (MVP 14). Checked outside the policy so it holds for admins too. */
    public function hasReceipt(): bool
    {
        return $this->payment !== null && ! $this->payment->trashed();
    }

    public function isLegacy(): bool
    {
        return $this->source === self::SOURCE_LEGACY;
    }

    /** Days left including today, for an active membership. */
    public function remainingDays(?CarbonImmutable $today = null): int
    {
        $today ??= BusinessDate::today();

        return max(0, (int) $today->diffInDays($this->end_date, false) + 1);
    }

    // ----- Query scopes (dates compared as Y-m-d strings: portable across MySQL and SQLite) -----

    public function scopeNotCancelled(Builder $q): Builder
    {
        return $q->whereNull('cancelled_at');
    }

    public function scopeCancelled(Builder $q): Builder
    {
        return $q->whereNotNull('cancelled_at');
    }

    public function scopeActiveOn(Builder $q, ?CarbonImmutable $day = null): Builder
    {
        $d = self::day($day);

        return $q->whereNull('cancelled_at')->where('start_date', '<=', $d)->where('end_date', '>=', $d);
    }

    public function scopeExpiringSoonOn(Builder $q, ?CarbonImmutable $day = null): Builder
    {
        return $q->activeOn($day)->where('warn_from_date', '<=', self::day($day));
    }

    public function scopeUpcomingOn(Builder $q, ?CarbonImmutable $day = null): Builder
    {
        return $q->whereNull('cancelled_at')->where('start_date', '>', self::day($day));
    }

    public function scopeExpiredOn(Builder $q, ?CarbonImmutable $day = null): Builder
    {
        return $q->whereNull('cancelled_at')->where('end_date', '<', self::day($day));
    }

    public function scopeWithStatus(Builder $q, MembershipStatus|string $status, ?CarbonImmutable $day = null): Builder
    {
        $status = $status instanceof MembershipStatus ? $status : MembershipStatus::from($status);

        return match ($status) {
            MembershipStatus::Active => $q->activeOn($day),
            MembershipStatus::Upcoming => $q->upcomingOn($day),
            MembershipStatus::Expired => $q->expiredOn($day),
            MembershipStatus::Cancelled => $q->cancelled(),
        };
    }

    /** Non-cancelled memberships whose inclusive period overlaps [start, end]. */
    public function scopeOverlapping(Builder $q, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $q->whereNull('cancelled_at')
            ->where('start_date', '<=', $end->format('Y-m-d'))
            ->where('end_date', '>=', $start->format('Y-m-d'));
    }

    private static function day(?CarbonImmutable $day): string
    {
        return ($day ?? BusinessDate::today())->format('Y-m-d');
    }
}
