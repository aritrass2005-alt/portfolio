<?php

declare(strict_types=1);

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../models/Post.php';
require_once __DIR__ . '/../../config/database.php';

class AdminController
{
    public function deletePost(): array
    {
        AuthMiddleware::adminOnly();
        CSRFMiddleware::verify($_POST['csrf'] ?? null);

        Post::remove((int) ($_POST['post_id'] ?? 0));

        return ['deleted' => true];
    }

    public function reportQueue(): array
    {
        AuthMiddleware::adminOnly();
        $stmt = Database::connect()->query('SELECT * FROM reports WHERE status = "pending" ORDER BY created_at ASC LIMIT 200');

        return ['reports' => $stmt->fetchAll()];
    }
}
