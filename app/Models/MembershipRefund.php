<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A refund made when a membership was cancelled (C66–C67). One per
 * membership, at most the amount paid. Reduces membership revenue on
 * refunded_on. Never edited or deleted; written only by CancelMembership.
 */
class MembershipRefund extends Model
{
    use HasAuditColumns;

    public const REFERENCE_MAX = 100;

    protected function casts(): array
    {
        return [
            'refunded_on' => DateOnly::class,
            'amount' => 'decimal:2',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PaymentRecord::class, 'payment_record_id')->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function methodLabel(): ?string
    {
        return $this->method ? (config('gym.payment_method_labels')[$this->method] ?? $this->method) : null;
    }
}
