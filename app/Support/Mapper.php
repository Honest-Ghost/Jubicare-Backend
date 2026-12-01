<?php

namespace App\Support;

/** Tiny value converters used by every DTO mapper (IDs are strings in JSON). */
final class Mapper
{
    public static function id(int|string $id): string
    {
        return (string) $id;
    }

    public static function idOrNull(int|string|null $id): ?string
    {
        return $id === null ? null : (string) $id;
    }

    public static function num(int|float|string|null $value): int|float|null
    {
        if ($value === null) {
            return null;
        }

        return is_string($value) && str_contains($value, '.') ? (float) $value : (is_numeric($value) ? $value + 0 : null);
    }

    public static function int(int|string|null $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    public static function bool(int|string|bool|null $value): ?bool
    {
        return $value === null ? null : (bool) $value;
    }

    public static function fileUrl(int|string|null $attachmentId): ?string
    {
        return $attachmentId === null ? null : "/files/{$attachmentId}";
    }

    /** @return array{id: string, url: string} */
    public static function fileRef(int|string $attachmentId): array
    {
        return ['id' => (string) $attachmentId, 'url' => "/files/{$attachmentId}"];
    }

    /** Display age = stored age in years, or computed from the date of birth. */
    public static function effectiveAge(object $patient, string $today): ?int
    {
        if ($patient->age_years !== null) {
            return (int) $patient->age_years;
        }

        return $patient->dob ? max(0, Dates::yearsBetween($patient->dob, $today)) : null;
    }

    /** "1618001 (Medihelp)" */
    public static function patientDisplayId(int|string $id, string $partnerShortName): string
    {
        return "{$id} ({$partnerShortName})";
    }

    /** Vitals block of an appointment row. */
    public static function vitals(object $a): array
    {
        return [
            'bpLow' => self::int($a->bp_low),
            'bpHigh' => self::int($a->bp_high),
            'sugarMgdl' => self::num($a->sugar_mgdl),
            'temperatureF' => self::num($a->temperature_f),
            'spo2' => self::int($a->spo2),
            'pulseBpm' => self::int($a->pulse_bpm),
            'hemoglobin' => self::num($a->hemoglobin),
        ];
    }

    /** Vitals body (camelCase) → appointment columns; absent keys are left untouched. */
    public static function vitalsColumns(?array $vitals): array
    {
        $map = [
            'bpLow' => 'bp_low', 'bpHigh' => 'bp_high', 'sugarMgdl' => 'sugar_mgdl', 'temperatureF' => 'temperature_f',
            'spo2' => 'spo2', 'pulseBpm' => 'pulse_bpm', 'hemoglobin' => 'hemoglobin',
        ];
        $cols = [];
        foreach ($map as $key => $col) {
            if ($vitals !== null && array_key_exists($key, $vitals)) {
                $cols[$col] = $vitals[$key];
            }
        }

        return $cols;
    }
}
