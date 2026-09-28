<?php

namespace App;

use PDO;
use PDOException;

/**
 * PDO connection singleton. Always used with prepared statements —
 * no raw string-interpolated SQL anywhere in this codebase.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $config = Config::get();
            $db     = $config['db'];

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset']
            );

            try {
                self::$instance = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);

                // Force the DB session to UTC regardless of the MySQL server's own
                // system timezone. PHP's date_default_timezone_set() only affects
                // PHP-side date functions, not MySQL's NOW()/CURDATE(). If the two
                // disagree, any comparison that mixes a PHP timestamp with a stored
                // DATETIME (e.g. account lockout expiry) silently gives the wrong
                // answer. Standardizing both sides on UTC removes the whole class
                // of bugs; convert to local time only when displaying to a user.
                self::$instance->exec("SET time_zone = '+00:00'");
            } catch (PDOException $e) {
                // Never leak DSN/credentials to the client.
                error_log('Database connection failed: ' . $e->getMessage());
                http_response_code(500);
                die('A server error occurred. Please try again later.');
            }
        }

        return self::$instance;
    }
}
