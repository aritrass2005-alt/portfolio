<?php

declare(strict_types=1);

require_once __DIR__ . '/../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../services/AuthService.php';

class AuthController
{
    public function register(): array
    {
        CSRFMiddleware::verify($_POST['csrf'] ?? null);
        $id = AuthService::register(trim($_POST['username'] ?? ''), trim($_POST['email'] ?? ''), $_POST['password'] ?? '');

        return ['user_id' => $id];
    }

    public function login(): array
    {
        CSRFMiddleware::verify($_POST['csrf'] ?? null);
        AuthService::login(trim($_POST['email'] ?? ''), $_POST['password'] ?? '');

        return ['authenticated' => true];
    }

    public function logout(): array
    {
        AuthService::logout();
        return ['authenticated' => false];
    }
}
