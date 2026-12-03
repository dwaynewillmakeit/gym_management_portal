<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The only writer of audit_logs (MVP 16, R56). Model changes arrive from the
 * HasAuditColumns trait; logins, role and settings changes call record()
 * directly. Secrets are never stored and long strings are cut.
 */
class AuditTrail
{
    /** Never shown: changes appear as [hidden]. */
    public const HIDDEN = ['password'];

    /** Left out of diffs entirely (the remember-me token changes on every "remember me" login). */
    public const IGNORED = ['id', 'created_at','updated_at', 'deleted_at', 'created_by', 'updated_by', 'deleted_by', 'remember_token'];

    public const MAX_STRING = 1000;

    public static function modelCreated(Model $model): void
    {
        self::record('created', $model, null, self::clean($model->getAttributes()));
    }

    public static function modelUpdated(Model $model): void
    {
        $changes = self::clean($model->getChanges());
        if ($changes === []) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $field) {
            $old[$field] = self::value($field, $model->getRawOriginal($field));
        }

        self::record('updated', $model, $old, $changes);
    }

    public static function modelDeleted(Model $model): void
    {
        self::record('deleted', $model, self::clean($model->getAttributes()), null);
    }

    public static function modelRestored(Model $model): void
    {
        self::record('restored', $model, null, null);
    }

    /**
     * @param  Model|array{0: string, 1: int|null, 2?: string|null}|null  $subject  a model, or [type, id, label]
     */
    public static function record(string $event, Model|array|null $subject, ?array $old = null, ?array $new = null, ?int $userId = null): void
    {
        [$type, $id, $label] = $subject instanceof Model
            ? [class_basename($subject), $subject->getKey(), self::label($subject)]
            : [$subject[0] ?? null, $subject[1] ?? null, $subject[2] ?? null];

        $entry = new AuditLog();
        $entry->forceFill([
            'event' => $event,
            'auditable_type' => $type,
            'auditable_id' => $id,
            'auditable_label' => $label !== null ? Str::limit($label, 147) : null,
            'user_id' => $userId ?? auth()->id(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ])->save();
    }

    private static function label(Model $model): ?string
    {
        foreach (['name', 'title', 'plan_name', 'description', 'key'] as $attribute) {
            $value = $model->getAttribute($attribute);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    private static function clean(array $attributes): array
    {
        $clean = [];
        foreach ($attributes as $field => $value) {
            if (! in_array($field, self::IGNORED, true)) {
                $clean[$field] = self::value($field, $value);
            }
        }

        return $clean;
    }

    private static function value(string $field, mixed $value): mixed
    {
        if (in_array($field, self::HIDDEN, true)) {
            return $value === null ? null : '[hidden]';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if (is_string($value) && mb_strlen($value) > self::MAX_STRING) {
            return mb_substr($value, 0, self::MAX_STRING) . '…';
        }

        return is_scalar($value) || $value === null ? $value : json_encode($value);
    }
}
