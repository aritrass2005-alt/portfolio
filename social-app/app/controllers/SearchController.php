<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/SearchService.php';

class SearchController
{
    public function search(): array
    {
        $query = trim($_GET['q'] ?? '');
        if ($query === '') {
            return ['posts' => [], 'users' => []];
        }

        $allowNsfw = false;
        if (!empty($_SESSION['user_id'])) {
            $user = User::findById((int) $_SESSION['user_id']);
            $allowNsfw = (bool) ($user['allow_nsfw'] ?? false);
        }

        return [
            'posts' => SearchService::posts($query, $allowNsfw),
            'users' => SearchService::users($query),
        ];
    }
}
