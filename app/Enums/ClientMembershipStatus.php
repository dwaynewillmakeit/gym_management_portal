<?php

namespace App\Enums;

/**
 * A client's overall membership position, resolved from all their memberships
 * (see App\Support\Memberships\MembershipStatusResolver::forClient()).
 */
enum ClientMembershipStatus: string
{
    case Active = 'active';
    case ExpiringSoon = 'expiring';
    case Upcoming = 'upcoming';
    case Expired = 'expired';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::ExpiringSoon => 'Expiring soon',
            self::Upcoming => 'Upcoming',
            self::Expired => 'Expired',
            self::None => 'No membership',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'bg-label-success',
            self::ExpiringSoon => 'bg-label-warning',
            self::Upcoming => 'bg-label-info',
            self::Expired => 'bg-label-danger',
            self::None => 'bg-label-secondary',
        };
    }
}
