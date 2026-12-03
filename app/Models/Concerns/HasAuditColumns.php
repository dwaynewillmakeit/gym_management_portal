<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\Audit\AuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Fills created_by / updated_by (and deleted_by for soft-deleting models)
 * with the logged-in user. created_by is only set once, so editing a record
 * never changes who created it. Also writes the audit history (MVP 16) for
 * created / updated / deleted / restored events.
 */
trait HasAuditColumns
{
    public static function bootHasAuditColumns(): void
    {
        static::creating(function (Model $model) {
            if (auth()->check() && empty($model->created_by)) {
                $model->created_by = auth()->id();
            }
        });

        static::updating(function (Model $model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });

        static::deleting(function (Model $model) {
            $softDeletes = in_array(SoftDeletes::class, class_uses_recursive($model), true);

            if ($softDeletes && ! $model->isForceDeleting() && auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->saveQuietly();
            }
        });

        // Audit history (MVP 16, R56): every change to these models is recorded.
        static::created(fn (Model $model) => AuditTrail::modelCreated($model));
        static::updated(fn (Model $model) => AuditTrail::modelUpdated($model));
        static::deleted(fn (Model $model) => AuditTrail::modelDeleted($model));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (Model $model) => AuditTrail::modelRestored($model));
        }
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
