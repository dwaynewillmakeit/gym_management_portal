<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message to a client (MVP 14, R53): an email (sent or failed) or a
 * WhatsApp link staff opened. Written only by Actions\Communication; never
 * edited or deleted.
 */
class ClientMessage extends Model
{
    use HasAuditColumns;

    public const TYPES = [
        'message' => 'Message',
        'reminder' => 'Expiry reminder',
        'receipt' => 'Receipt',
        'progress' => 'Progress report',
    ];

    /** Types that can go out through a WhatsApp link (no attachments). */
    public const WHATSAPP_TYPES = ['message', 'reminder'];

    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_OPENED = 'opened';

    public const SUBJECT_MAX = 150;
    public const BODY_MAX = 2000;

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            self::STATUS_SENT => ['Sent', 'bg-label-success'],
            self::STATUS_FAILED => ['Failed', 'bg-label-danger'],
            default => ['WhatsApp opened', 'bg-label-info'],
        };
    }
}
