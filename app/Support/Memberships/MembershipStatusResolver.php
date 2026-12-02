<?php

namespace App\Support\Memberships;

use App\Enums\ClientMembershipStatus;
use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Central membership status rules.
 *
 * Record status (cancellation wins over dates):
 *   Cancelled: cancelled_at set.
 *   Upcoming:  start_date after today.
 *   Expired:   end_date before today.
 *   Active:    start_date <= today <= end_date.
 *   "Expiring soon" is an Active membership on or after its warn_from_date.
 *
 * Client status, from all non-cancelled memberships, in this precedence:
 *   1. Active membership + an upcoming one already booked  -> Active
 *   2. Active membership in its warning window             -> Expiring soon
 *   3. Active membership                                   -> Active
 *   4. Only upcoming membership(s)                         -> Upcoming
 *   5. Only expired membership(s)                          -> Expired
 *   6. Nothing (or only cancelled)                         -> No membership
 * So an old expired membership never hides a current active one.
 */
class MembershipStatusResolver
{
    public static function forMembership(Membership $m, ?CarbonImmutable $today = null): MembershipStatus
    {
        $today ??= BusinessDate::today();

        if ($m->cancelled_at !== null) {
            return MembershipStatus::Cancelled;
        }
        if ($m->start_date->gt($today)) {
            return MembershipStatus::Upcoming;
        }
        if ($m->end_date->lt($today)) {
            return MembershipStatus::Expired;
        }

        return MembershipStatus::Active;
    }

    public static function isExpiringSoon(Membership $m, ?CarbonImmutable $today = null): bool
    {
        $today ??= BusinessDate::today();

        return self::forMembership($m, $today) === MembershipStatus::Active
            && $m->warn_from_date->lte($today);
    }

    /** @param Collection<int, Membership> $memberships */
    public static function forClient(Collection $memberships, ?CarbonImmutable $today = null): ClientMembershipStatus
    {
        $today ??= BusinessDate::today();
        $live = $memberships->filter(fn (Membership $m) => $m->cancelled_at === null);

        $active = $live->filter(fn ($m) => self::forMembership($m, $today) === MembershipStatus::Active);
        $upcoming = $live->filter(fn ($m) => self::forMembership($m, $today) === MembershipStatus::Upcoming);

        if ($active->isNotEmpty()) {
            if ($upcoming->isNotEmpty()) {
                return ClientMembershipStatus::Active;
            }

            return $active->contains(fn ($m) => self::isExpiringSoon($m, $today))
                ? ClientMembershipStatus::ExpiringSoon
                : ClientMembershipStatus::Active;
        }

        if ($upcoming->isNotEmpty()) {
            return ClientMembershipStatus::Upcoming;
        }

        return $live->isNotEmpty() ? ClientMembershipStatus::Expired : ClientMembershipStatus::None;
    }

    /**
     * The membership to show as the client's "current" one: the active one,
     * else the next upcoming, else the most recently ended.
     *
     * @param Collection<int, Membership> $memberships
     */
    public static function currentFor(Collection $memberships, ?CarbonImmutable $today = null): ?Membership
    {
        $today ??= BusinessDate::today();
        $live = $memberships->filter(fn (Membership $m) => $m->cancelled_at === null);

        return $live->filter(fn ($m) => self::forMembership($m, $today) === MembershipStatus::Active)->sortByDesc('end_date')->first()
            ?? $live->filter(fn ($m) => self::forMembership($m, $today) === MembershipStatus::Upcoming)->sortBy('start_date')->first()
            ?? $live->sortByDesc('end_date')->first();
    }
}
