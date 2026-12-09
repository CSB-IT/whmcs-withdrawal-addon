<?php

namespace Withdrawal;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Times. The module stores its own timestamps in UTC; WHMCS stores its dates (order date,
 * activity log) in the server's local time, which is read in PHP's default time zone.
 * Customers and staff see Europe/Budapest time.
 */
final class Clock
{
    const LOCAL_TZ = 'Europe/Budapest';
    const DB_FORMAT = 'Y-m-d H:i:s';

    public static function utc(): DateTimeZone
    {
        return new DateTimeZone('UTC');
    }

    public static function local(): DateTimeZone
    {
        return new DateTimeZone(self::LOCAL_TZ);
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::utc());
    }

    public static function nowUtcString(): string
    {
        return self::now()->format(self::DB_FORMAT);
    }

    public static function fromUtc(?string $value): ?DateTimeImmutable
    {
        return self::parse($value, self::utc());
    }

    /** A date read from a WHMCS table, in the server's time zone. */
    public static function fromWhmcs(?string $value): ?DateTimeImmutable
    {
        return self::parse($value, new DateTimeZone(date_default_timezone_get()));
    }

    public static function toUtcString(?DateTimeImmutable $time): ?string
    {
        return $time ? $time->setTimezone(self::utc())->format(self::DB_FORMAT) : null;
    }

    /** "2026. 11. 30. 17:45:03 (budapesti idő)" in the given language. */
    public static function formatLocal(?DateTimeImmutable $time, string $language, bool $withTime = true): string
    {
        if (!$time) {
            return '';
        }
        $local = $time->setTimezone(self::local());
        if (!$withTime) {
            return $local->format(Lang::t($language, 'date_format'));
        }
        return $local->format(Lang::t($language, 'datetime_format')) . ' ' . Lang::t($language, 'timezone_suffix');
    }

    /** Admin area format: "2026-11-30 17:45:03". */
    public static function formatAdmin(?DateTimeImmutable $time, bool $withTime = true): string
    {
        if (!$time) {
            return '-';
        }
        return $time->setTimezone(self::local())->format($withTime ? 'Y-m-d H:i:s' : 'Y-m-d');
    }

    private static function parse(?string $value, DateTimeZone $zone): ?DateTimeImmutable
    {
        if (!$value || strpos($value, '0000-00-00') === 0) {
            return null;
        }
        try {
            return new DateTimeImmutable($value, $zone);
        } catch (\Exception $e) {
            return null;
        }
    }
}
