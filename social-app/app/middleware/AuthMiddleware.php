<?php

declare(strict_types=1);

class AuthMiddleware
{
    public static function check(): void
    {
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            throw new RuntimeException('Authentication required.');
        }
    }

    public static function adminOnly(): void
    {
        self::check();
        if (($_SESSION['role'] ?? 'user') !== 'admin') {
            http_response_code(403);
            throw new RuntimeException('Admin access required.');
        }
    }
}
