<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentRecord extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id', 'id');
    }

    /** Set for payments made through a membership purchase or renewal (or linked by the legacy backfill). */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    /**
     * A payment that funds a membership can't be edited or deleted on its own:
     * that would leave the membership without its full payment. A correction or
     * refund workflow is deferred (open decision O11).
     */
    public function isLinkedToMembership(): bool
    {
        return $this->membership_id !== null;
    }

    public function methodLabel(): ?string
    {
        return $this->method ? (config('gym.payment_method_labels')[$this->method] ?? $this->method) : null;
    }
}
