<?php

namespace App\Support\Settings;

use App\Models\Setting;
use App\Support\Audit\AuditTrail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gym settings edited on the Settings page (MVP 16, C82, R57): gym details and
 * payment methods. Saved values are applied over config('gym.*') on every
 * request, so the rest of the app keeps reading config(). Without a saved
 * value the config / .env default applies.
 */
class GymSettings
{
    public const CACHE_KEY = 'gym.settings';

    public const DETAIL_FIELDS = ['name', 'address', 'phone', 'email'];

    public const LABEL_MAX = 50;

    /** Called from AppServiceProvider::boot(). Silently does nothing before the table exists. */
    public static function apply(): void
    {
        try {
            $saved = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (\Throwable) {
            return;
        }

        $details = self::decode($saved[Setting::GYM_DETAILS] ?? null);
        if (is_array($details)) {
            foreach (self::DETAIL_FIELDS as $field) {
                if (array_key_exists($field, $details)) {
                    config(["gym.$field" => $details[$field]]);
                }
            }
        }

        $methods = self::decode($saved[Setting::PAYMENT_METHODS] ?? null);
        if (is_array($methods) && $methods !== []) {
            config([
                'gym.payment_methods' => collect($methods)->where('active', true)->pluck('label', 'key')->all(),
                'gym.payment_method_labels' => collect($methods)->pluck('label', 'key')->all(),
            ]);
        }
    }

    /** @return array{name: ?string, address: ?string, phone: ?string, email: ?string} */
    public static function details(): array
    {
        return collect(self::DETAIL_FIELDS)->mapWithKeys(fn ($f) => [$f => config("gym.$f")])->all();
    }

    /** Every configured method, active ones first as configured. @return list<array{key: string, label: string, active: bool}> */
    public static function methods(): array
    {
        $active = config('gym.payment_methods');

        return collect(config('gym.payment_method_labels'))
            ->map(fn ($label, $key) => ['key' => (string) $key, 'label' => $label, 'active' => array_key_exists($key, $active)])
            ->values()->all();
    }

    public static function saveDetails(array $details): void
    {
        self::store(Setting::GYM_DETAILS, collect(self::DETAIL_FIELDS)
            ->mapWithKeys(fn ($f) => [$f => ($v = trim((string) ($details[$f] ?? ''))) === '' ? null : $v])->all());
    }

    /** @param list<array{key: ?string, label: string, active: bool}> $methods existing keys kept, new ones (key null) get one from the label */
    public static function saveMethods(array $methods): void
    {
        $used = collect($methods)->pluck('key')->filter()->all();
        $rows = [];
        foreach ($methods as $method) {
            $key = $method['key'] ?: self::newKey($method['label'], $used);
            $used[] = $key;
            $rows[] = ['key' => $key, 'label' => trim($method['label']), 'active' => (bool) $method['active']];
        }

        self::store(Setting::PAYMENT_METHODS, $rows);
    }

    private static function store(string $key, array $value): void
    {
        $before = $key === Setting::GYM_DETAILS ? self::details() : self::methodSummary(self::methods());

        DB::transaction(function () use ($key, $value) {
            $setting = Setting::where('key', $key)->lockForUpdate()->first() ?? (new Setting())->forceFill(['key' => $key, 'created_by' => auth()->id()]);
            $setting->value = $value;
            $setting->updated_by = auth()->id();
            $setting->save();
        });

        Cache::forget(self::CACHE_KEY);
        self::apply();

        // Readable audit entry (R56): only the fields / methods that changed.
        $after = $key === Setting::GYM_DETAILS ? self::details() : self::methodSummary(self::methods());
        $old = $new = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $field) {
            if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                $old[$field] = $before[$field] ?? null;
                $new[$field] = $after[$field] ?? null;
            }
        }
        if ($new !== []) {
            AuditTrail::record('settings_changed', ['Setting', null, $key === Setting::GYM_DETAILS ? 'Gym details' : 'Payment methods'], $old, $new);
        }
    }

    /** key => "Label (active|inactive)" @param list<array{key: string, label: string, active: bool}> $methods */
    private static function methodSummary(array $methods): array
    {
        return collect($methods)->mapWithKeys(fn ($m) => [$m['key'] => $m['label'] . ($m['active'] ? '' : ' (inactive)')])->all();
    }

    private static function newKey(string $label, array $used): string
    {
        $base = Str::slug($label, '_') ?: 'method';
        $base = Str::limit($base, 40, '');
        $key = $base;
        for ($i = 2; in_array($key, $used, true); $i++) {
            $key = $base . '_' . $i;
        }

        return $key;
    }

    private static function decode(mixed $value): mixed
    {
        return is_string($value) ? json_decode($value, true) : $value;
    }
}
