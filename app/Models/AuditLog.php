<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One audit history entry (MVP 16, C80, R56). Written only by
 * Support\Audit\AuditTrail; never edited or deleted.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'restored' => 'Restored',
        'login' => 'Logged in',
        'logout' => 'Logged out',
        'login_failed' => 'Failed login',
        'role_created' => 'Role created',
        'role_renamed' => 'Role renamed',
        'permissions_changed' => 'Permissions changed',
        'roles_changed' => 'Roles changed',
        'settings_changed' => 'Settings changed',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // History is append-only.
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    public function eventBadge(): string
    {
        return match ($this->event) {
            'created', 'restored', 'login' => 'bg-label-success',
            'updated', 'role_renamed', 'permissions_changed', 'roles_changed', 'settings_changed', 'role_created' => 'bg-label-primary',
            'deleted', 'login_failed' => 'bg-label-danger',
            default => 'bg-label-secondary',
        };
    }

    /** Field names from both sides, in a stable order. */
    public function changedFields(): array
    {
        return array_values(array_unique(array_merge(array_keys($this->old_values ?? []), array_keys($this->new_values ?? []))));
    }
}
