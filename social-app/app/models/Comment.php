<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class Comment
{
    public static function create(int $userId, int $postId, string $comment): int
    {
        $stmt = Database::connect()->prepare('INSERT INTO comments(user_id, post_id, comment) VALUES(?,?,?)');
        $stmt->execute([$userId, $postId, $comment]);
        return (int) Database::connect()->lastInsertId();
    }
}
