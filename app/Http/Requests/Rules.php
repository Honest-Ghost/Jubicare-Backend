<?php

namespace App\Http\Requests;

use Closure;

/** Reusable validation fragments mirroring src/contracts (one place per limit). */
final class Rules
{
    public const ID = ['string', 'regex:/^\d+$/'];

    public const MOBILE = ['string', 'regex:/^[6-9]\d{9}$/'];

    public const CODE_PART = ['string', 'regex:/^[A-Za-z0-9]{1,20}$/'];

    public const DATE = ['date_format:Y-m-d'];

    /** JSON boolean only (true/false), like the contract — not "1"/"yes". */
    public static function bool(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! is_bool($value)) {
                $fail("The {$attribute} field must be true or false.");
            }
        };
    }

    public static function int(int $min, int $max): array
    {
        return ['integer', "min:{$min}", "max:{$max}"];
    }

    public static function decimal(int|float $min, int|float $max): array
    {
        return ['numeric', "min:{$min}", "max:{$max}"];
    }

    /** Seven optional vitals (07 §3); BP high > BP low is checked in extraChecks(). */
    public static function vitals(string $prefix = 'vitals'): array
    {
        return [
            $prefix => ['sometimes', 'array'],
            "{$prefix}.bpLow" => ['nullable', ...self::int(30, 150)],
            "{$prefix}.bpHigh" => ['nullable', ...self::int(60, 260)],
            "{$prefix}.sugarMgdl" => ['nullable', ...self::decimal(20, 700)],
            "{$prefix}.temperatureF" => ['nullable', ...self::decimal(90, 110)],
            "{$prefix}.spo2" => ['nullable', ...self::int(50, 100)],
            "{$prefix}.pulseBpm" => ['nullable', ...self::int(30, 220)],
            "{$prefix}.hemoglobin" => ['nullable', ...self::decimal(3, 20)],
        ];
    }

    /** Age as years(+months) or a date of birth. */
    public static function ageOrDob(string $prefix = ''): array
    {
        return [
            "{$prefix}ageYears" => ['nullable', ...self::int(0, 120)],
            "{$prefix}ageMonths" => ['nullable', ...self::int(0, 11)],
            "{$prefix}dob" => ['nullable', ...self::DATE, 'before_or_equal:today'],
        ];
    }

    public static function bpCheck(?array $vitals): array
    {
        $low = $vitals['bpLow'] ?? null;
        $high = $vitals['bpHigh'] ?? null;

        return $low !== null && $high !== null && $high <= $low ? ['vitals.bpHigh' => 'BP High must be greater than BP Low'] : [];
    }
}
