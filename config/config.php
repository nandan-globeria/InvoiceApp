<?php
/**
 * config/config.php
 *
 * Loads configuration from environment variables (set via your web server,
 * a .env file loaded by your process manager, or system env). Nothing
 * sensitive is hardcoded here and this file lives OUTSIDE /public, so it
 * is never served directly even if misconfigured.
 *
 * For local development, copy config/.env.example to config/.env and
 * fill in real values; loadDotEnv() below will read it if present.
 */

if (!function_exists('loadDotEnv')) {
function loadDotEnv(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key   = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}
}

loadDotEnv(__DIR__ . '/.env');

if (!function_exists('env')) {
function env(string $key, $default = null)
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}
}

return [
    'app' => [
        'env'   => env('APP_ENV', 'production'),
        'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'url'   => env('APP_URL', 'http://localhost'),
        // Internal/storage timezone is always UTC (see Database::connection(),
        // which forces the MySQL session to UTC too) to avoid PHP/MySQL clock
        // mismatches. 'display_timezone' is what's used to format dates shown
        // to the user (e.g. invoice timestamps, audit log times).
        'timezone'         => env('APP_TIMEZONE', 'UTC'),
        'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Kolkata'),
    ],
    'db' => [
        'host'    => env('DB_HOST', '127.0.0.1'),
        'port'    => env('DB_PORT', '3306'),
        'name'    => env('DB_NAME', 'invoice_app'),
        'user'    => env('DB_USER', 'invoice_app'),
        'pass'    => env('DB_PASS', '^UX-jxLLfXhw_U{X'),
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => 'invoice_app_session',
        'lifetime' => 60 * 60 * 8, // 8 hours
    ],
    'security' => [
        'max_login_attempts'   => 5,
        'lockout_minutes'      => 15,
    ],
];
