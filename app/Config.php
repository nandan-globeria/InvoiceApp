<?php

namespace App;

/**
 * config.php is a plain file that returns an array. require_once only
 * returns that array on the FIRST include in a request — every later
 * require_once of the same path returns `true` instead. Since several
 * classes need the config (Database, Session, AuthController, the
 * front controller), we load it exactly once here and cache it,
 * rather than each caller doing its own require_once.
 */
class Config
{
    private static ?array $config = null;

    public static function get(): array
    {
        if (self::$config === null) {
            self::$config = require __DIR__ . '/../config/config.php';
        }
        return self::$config;
    }
}
