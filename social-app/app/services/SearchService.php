<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class SearchService
{
    public static function posts(string $query, bool $allowNsfw): array
    {
        $db = Database::connect();

        $stmt = $db->prepare(
            'SELECT id, user_id, content, media_path, created_at, is_nsfw,
                    MATCH(content) AGAINST(? IN NATURAL LANGUAGE MODE) AS score
             FROM posts
             WHERE MATCH(content) AGAINST(? IN NATURAL LANGUAGE MODE)
               AND (is_nsfw = 0 OR ? = 1)
             ORDER BY score DESC, created_at DESC
             LIMIT 50'
        );
        $stmt->execute([$query, $query, $allowNsfw ? 1 : 0]);

        return $stmt->fetchAll();
    }

    public static function users(string $query): array
    {
        $db = Database::connect();

        $stmt = $db->prepare(
            'SELECT id, username, bio,
                    MATCH(username, bio) AGAINST(? IN NATURAL LANGUAGE MODE) AS score
             FROM users
             WHERE MATCH(username, bio) AGAINST(? IN NATURAL LANGUAGE MODE)
             ORDER BY score DESC
             LIMIT 25'
        );
        $stmt->execute([$query, $query]);

        return $stmt->fetchAll();
    }
}
