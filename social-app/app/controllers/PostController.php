<?php

declare(strict_types=1);

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/CSRFMiddleware.php';
require_once __DIR__ . '/../models/Post.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/UploadService.php';

class PostController
{
    public function create(): array
    {
        AuthMiddleware::check();
        CSRFMiddleware::verify($_POST['csrf'] ?? null);

        $media = null;
        if (!empty($_FILES['media']['name'])) {
            $media = UploadService::upload($_FILES['media']);
        }

        $postId = Post::create(
            (int) $_SESSION['user_id'],
            trim($_POST['content'] ?? ''),
            $media,
            in_array($_POST['visibility'] ?? 'public', ['public', 'followers', 'private'], true) ? $_POST['visibility'] : 'public',
            isset($_POST['nsfw'])
        );

        return ['post_id' => $postId];
    }

    public function feed(): array
    {
        $allowNsfw = false;
        if (!empty($_SESSION['user_id'])) {
            $user = User::findById((int) $_SESSION['user_id']);
            $allowNsfw = (bool) ($user['allow_nsfw'] ?? false);
        }

        return ['data' => Post::feed($allowNsfw)];
    }
}
