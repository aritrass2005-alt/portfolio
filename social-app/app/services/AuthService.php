<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class AuthService
{
    public static function register(string $username, string $email, string $password): int
    {
        $db = Database::connect();

        $stmt = $db->prepare('INSERT INTO users(username, email, password_hash) VALUES(?,?,?)');
        $stmt->execute([
            $username,
            $email,
            password_hash($password, PASSWORD_BCRYPT),
        ]);

        return (int) $db->lastInsertId();
    }

    public static function login(string $email, string $password): bool
    {
        $db = Database::connect();

        $stmt = $db->prepare('SELECT id, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new RuntimeException('Invalid credentials.');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $user['role'];

        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
    }
}
