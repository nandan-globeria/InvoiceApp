<?php

namespace App\Middleware;

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** Renders a hidden input for use inside <form> views. */
    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
    }

    /** Verifies on every state-changing request (POST/PUT/DELETE). Aborts on failure. */
    public static function verify(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            return;
        }

        $submitted = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? null;

        $expected = $_SESSION['csrf_token'] ?? null;

        if (!$submitted || !$expected || !hash_equals($expected, $submitted)) {
            http_response_code(419);
            die('Your session has expired or the request could not be verified. Please refresh and try again.');
        }
    }
}
