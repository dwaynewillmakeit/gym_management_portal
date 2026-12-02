<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One entry in a client's notes log (decisions C28). The author is created_by. */
class ClientNote extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    public const MAX_LENGTH = 2000;

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function isWrittenBy(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }
}
