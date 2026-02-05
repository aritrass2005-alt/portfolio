<?php

declare(strict_types=1);

class CSRFMiddleware
{
    public static function issueToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function verify(?string $token): void
    {
        $sessionToken = $_SESSION['csrf'] ?? '';
        if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
            http_response_code(419);
            throw new RuntimeException('Invalid CSRF token.');
        }
    }
}
