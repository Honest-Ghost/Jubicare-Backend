<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/** Storage is UTC; business "today" is Asia/Kolkata. JSON datetimes are ISO-8601 UTC with ms. */
final class Dates
{
    public static function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(config('jubicare.business_timezone'))))->format('Y-m-d');
    }

    /** Current UTC instant formatted for a DATETIME(3) column. */
    public static function nowDb(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.v');
    }

    public static function nowIso(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
    }

    /** DB DATETIME (UTC) → ISO-8601 string, or null. */
    public static function iso(?string $db): ?string
    {
        if ($db === null || $db === '') {
            return null;
        }

        return (new DateTimeImmutable($db, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
    }

    /** UTC DATETIME at which a business-timezone calendar day starts (for delivered_at ranges). */
    public static function businessDayStartDb(string $date): string
    {
        return (new DateTimeImmutable($date.' 00:00:00', new DateTimeZone(config('jubicare.business_timezone'))))
            ->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.v');
    }

    public static function addDays(string $date, int $days): string
    {
        return (new DateTimeImmutable($date.' 00:00:00', new DateTimeZone('UTC')))->modify("{$days} days")->format('Y-m-d');
    }

    /** Whole years between a date of birth and a reference date. */
    public static function yearsBetween(string $dob, string $reference): int
    {
        $diff = (new DateTimeImmutable($dob))->diff(new DateTimeImmutable($reference));

        return $diff->invert ? -$diff->y : $diff->y;
    }
}
