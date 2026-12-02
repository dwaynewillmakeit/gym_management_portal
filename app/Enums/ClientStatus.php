<?php

namespace App\Enums;

/**
 * Staff-set client status (decisions C27). Separate from the derived
 * ClientMembershipStatus: an Active client may have no membership, and an
 * Inactive client keeps all history.
 */
enum ClientStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'bg-label-primary',
            self::Inactive => 'bg-label-dark',
        };
    }
}
