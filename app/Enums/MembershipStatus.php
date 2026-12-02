<?php

namespace App\Enums;

/** Status of one membership record. Derived from dates on read, never stored. */
enum MembershipStatus: string
{
    case Upcoming = 'upcoming';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Upcoming => 'bg-label-info',
            self::Active => 'bg-label-success',
            self::Expired => 'bg-label-danger',
            self::Cancelled => 'bg-label-secondary',
        };
    }
}
