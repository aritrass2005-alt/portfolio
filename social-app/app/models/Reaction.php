<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class Reaction
{
    public static function upsert(int $userId, int $postId, string $type): void
    {
        $stmt = Database::connect()->prepare(
            'INSERT INTO reactions(user_id, post_id, type)
             VALUES(?,?,?)
             ON DUPLICATE KEY UPDATE type = VALUES(type)'
        );
        $stmt->execute([$userId, $postId, $type]);
    }
}
