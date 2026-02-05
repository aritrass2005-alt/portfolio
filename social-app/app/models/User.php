<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class User
{
    public static function findById(int $id): ?array
    {
        $stmt = Database::connect()->prepare('SELECT id, username, email, avatar, bio, allow_nsfw, role, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function setNsfwPreference(int $id, bool $allow): void
    {
        $stmt = Database::connect()->prepare('UPDATE users SET allow_nsfw = ? WHERE id = ?');
        $stmt->execute([$allow ? 1 : 0, $id]);
    }
}
