<?php

namespace App\Support\Assessments;

/**
 * The one place body-assessment measurements are defined: column, label, unit
 * (decisions C26), sanity range (R17) and the unit words accepted when
 * converting legacy text values (R20).
 */
final class Metrics
{
    private const LB = ['lb', 'lbs', 'lb.', 'lbs.', 'pound', 'pounds'];
    private const IN = ['in', 'in.', 'inch', 'inches', '"', "''"];
    private const PCT = ['%', 'percent', 'pct'];

    /** @var array<string, array{label:string, unit:string, min:float, max:float, legacy_units:list<string>}> */
    public const ALL = [
        'weight' => ['label' => 'Weight', 'unit' => 'lb', 'min' => 40, 'max' => 700, 'legacy_units' => self::LB],
        'bmi' => ['label' => 'BMI', 'unit' => '', 'min' => 8, 'max' => 90, 'legacy_units' => []],
        'body_fat' => ['label' => 'Body fat', 'unit' => '%', 'min' => 1, 'max' => 80, 'legacy_units' => self::PCT],
        'muscle' => ['label' => 'Muscle', 'unit' => 'lb', 'min' => 0, 'max' => 400, 'legacy_units' => self::LB],
        'bone' => ['label' => 'Bone', 'unit' => 'lb', 'min' => 0, 'max' => 40, 'legacy_units' => self::LB],
        'water' => ['label' => 'Water', 'unit' => '%', 'min' => 1, 'max' => 80, 'legacy_units' => self::PCT],
        'waist' => ['label' => 'Waist', 'unit' => 'in', 'min' => 3, 'max' => 100, 'legacy_units' => self::IN],
        'thigh' => ['label' => 'Thigh', 'unit' => 'in', 'min' => 3, 'max' => 100, 'legacy_units' => self::IN],
        'leg' => ['label' => 'Leg', 'unit' => 'in', 'min' => 3, 'max' => 100, 'legacy_units' => self::IN],
        'arm' => ['label' => 'Arm', 'unit' => 'in', 'min' => 3, 'max' => 100, 'legacy_units' => self::IN],
        'bust' => ['label' => 'Bust', 'unit' => 'in', 'min' => 3, 'max' => 100, 'legacy_units' => self::IN],
    ];

    /** Body-composition metrics (the old "initial measurements" on the client). */
    public const COMPOSITION = ['weight', 'bmi', 'body_fat', 'muscle', 'bone', 'water'];

    /** Tape measurements (the old progress report fields, without weight). */
    public const CIRCUMFERENCES = ['waist', 'thigh', 'leg', 'arm', 'bust'];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::ALL);
    }

    /** "Weight (lb)", "BMI". */
    public static function labelWithUnit(string $key): string
    {
        $m = self::ALL[$key];

        return $m['unit'] === '' ? $m['label'] : "{$m['label']} ({$m['unit']})";
    }

    /** Validation rules for an array of measurement inputs, e.g. prefix "form.values" -> "form.values.weight". */
    public static function rules(string $prefix): array
    {
        $rules = [];
        foreach (self::ALL as $key => $m) {
            $rules["{$prefix}.{$key}"] = ['nullable', 'numeric', 'decimal:0,2', "between:{$m['min']},{$m['max']}"];
        }

        return $rules;
    }

    /** Validation attribute names so messages say "weight" rather than "form.values.weight". */
    public static function attributes(string $prefix): array
    {
        $names = [];
        foreach (self::ALL as $key => $m) {
            $names["{$prefix}.{$key}"] = strtolower($m['label']);
        }

        return $names;
    }

    /**
     * Form strings -> column values: blank becomes null, everything else is kept as
     * the validated numeric string (stored in a decimal column, so no float maths).
     *
     * @return array<string, ?string>
     */
    public static function normalise(array $input): array
    {
        $out = [];
        foreach (self::keys() as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            $out[$key] = $value === '' ? null : $value;
        }

        return $out;
    }

    public static function hasAnyValue(array $input): bool
    {
        return count(array_filter(self::normalise($input), fn ($v) => $v !== null)) > 0;
    }

    /** "180.5 lb", "24.3 %", "22" (BMI); "—" when empty. */
    public static function format(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        $number = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        $unit = self::ALL[$key]['unit'];

        return match ($unit) {
            '' => $number,
            '%' => $number . '%',
            default => $number . ' ' . $unit,
        };
    }
}
