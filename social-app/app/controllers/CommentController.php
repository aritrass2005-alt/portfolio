<?php

declare(strict_types=1);

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../models/Comment.php';

class CommentController
{
    public function create(): array
    {
        AuthMiddleware::check();
        CSRFMiddleware::verify($_POST['csrf'] ?? null);

        $commentId = Comment::create(
            (int) $_SESSION['user_id'],
            (int) ($_POST['post_id'] ?? 0),
            trim($_POST['comment'] ?? '')
        );

        return ['comment_id' => $commentId];
    }
}
