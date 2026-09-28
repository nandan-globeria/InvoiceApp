<?php

namespace App\Support;

use App\Config;
use DateTimeImmutable;
use DateTimeZone;

/**
 * All DATETIME values are stored and computed in UTC (see Database::connection()).
 * Use this helper anywhere a stored UTC datetime needs to be shown to a user,
 * so the storage/comparison layer and the display layer never get conflated
 * again (that conflation is what caused the account-lockout bug during testing).
 */
class Dates
{
    public static function displayTz(): DateTimeZone
    {
        static $tz = null;
        if ($tz === null) {
            $tz = new DateTimeZone(Config::get()['app']['display_timezone']);
        }
        return $tz;
    }

    /** @param string $utcDateTime e.g. a `created_at` value straight from the DB */
    public static function format(string $utcDateTime, string $format = 'd M Y, H:i'): string
    {
        $dt = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
        return $dt->setTimezone(self::displayTz())->format($format);
    }
}
