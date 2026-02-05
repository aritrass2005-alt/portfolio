<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class Post
{
    public static function create(int $userId, string $content, ?string $mediaPath, string $visibility, bool $isNsfw): int
    {
        $stmt = Database::connect()->prepare(
            'INSERT INTO posts(user_id, content, media_path, visibility, is_nsfw) VALUES(?,?,?,?,?)'
        );
        $stmt->execute([$userId, $content, $mediaPath, $visibility, $isNsfw ? 1 : 0]);
        return (int) Database::connect()->lastInsertId();
    }

    public static function feed(bool $allowNsfw): array
    {
        $stmt = Database::connect()->prepare(
            'SELECT p.*, u.username, u.avatar
             FROM posts p
             JOIN users u ON u.id = p.user_id
             WHERE (p.is_nsfw = 0 OR ? = 1) AND p.visibility = "public"
             ORDER BY p.created_at DESC
             LIMIT 100'
        );
        $stmt->execute([$allowNsfw ? 1 : 0]);
        return $stmt->fetchAll();
    }

    public static function remove(int $postId): void
    {
        $stmt = Database::connect()->prepare('DELETE FROM posts WHERE id = ?');
        $stmt->execute([$postId]);
    }
}
