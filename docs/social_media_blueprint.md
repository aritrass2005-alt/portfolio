# Production-Ready Social Media Application Blueprint (PHP + MySQL)

This document is a complete implementation blueprint for a secure, scalable social media platform on a LAMP stack using **PHP 8.2+** and **MySQL 8.0+**.

---

## 1) System Architecture

### 1.1 High-Level Components

- **Web Layer (Apache + PHP-FPM)**
  - Routes incoming requests.
  - Applies middleware (auth, CSRF, rate limiting, role checks).
  - Delegates business logic to services.
- **Application Layer (MVC)**
  - Controllers: HTTP input/output handling.
  - Services: business logic, validation orchestration, permissions.
  - Repositories: SQL access via PDO prepared statements.
- **Data Layer (MySQL)**
  - Relational schema with strict foreign keys.
  - Full-text and B-tree indexes for search and feed queries.
- **Storage Layer (Media)**
  - Local storage (`storage/uploads`) or object storage (S3-compatible) in production.
  - Virus scanning + MIME validation pipeline.
- **Background Workers (optional but recommended)**
  - Async jobs for image processing, notifications, and search denormalization.

### 1.2 Request Flow

1. Client sends request to Apache.
2. `public/index.php` bootstraps app and resolves route.
3. Middleware runs: session, CSRF, auth, rate-limit.
4. Controller validates request DTO.
5. Service enforces policy and performs transaction(s).
6. Repository executes SQL with prepared statements.
7. Response serialized as JSON (API) or rendered server-side template.

### 1.3 Deployment Topology (LAMP)

- **Nginx/Apache reverse proxy** → **PHP-FPM app containers/VMs**
- **MySQL primary + read replica(s)**
- **Redis** for sessions, rate limiting, cache, queues
- **Object storage + CDN** for media
- **WAF + TLS termination**

---

## 2) MVC Folder Structure

```text
social-app/
├─ app/
│  ├─ Controllers/
│  │  ├─ AuthController.php
│  │  ├─ ProfileController.php
│  │  ├─ PostController.php
│  │  ├─ FeedController.php
│  │  ├─ SearchController.php
│  │  ├─ CommentController.php
│  │  ├─ ReactionController.php
│  │  └─ ModerationController.php
│  ├─ Middleware/
│  │  ├─ AuthMiddleware.php
│  │  ├─ CsrfMiddleware.php
│  │  ├─ RateLimitMiddleware.php
│  │  ├─ RoleMiddleware.php
│  │  └─ NsfwPreferenceMiddleware.php
│  ├─ Models/
│  │  ├─ User.php
│  │  ├─ Profile.php
│  │  ├─ Post.php
│  │  ├─ Comment.php
│  │  ├─ Reaction.php
│  │  └─ Report.php
│  ├─ Services/
│  │  ├─ AuthService.php
│  │  ├─ PostService.php
│  │  ├─ FeedService.php
│  │  ├─ SearchService.php
│  │  ├─ MediaService.php
│  │  └─ ModerationService.php
│  ├─ Repositories/
│  │  ├─ UserRepository.php
│  │  ├─ PostRepository.php
│  │  ├─ CommentRepository.php
│  │  ├─ ReactionRepository.php
│  │  └─ SearchRepository.php
│  ├─ Policies/
│  │  ├─ PostPolicy.php
│  │  ├─ CommentPolicy.php
│  │  └─ ModerationPolicy.php
│  ├─ Validation/
│  │  ├─ Validator.php
│  │  └─ Rules.php
│  └─ Support/
│     ├─ Database.php
│     ├─ Session.php
│     ├─ Response.php
│     └─ Security.php
├─ config/
│  ├─ app.php
│  ├─ database.php
│  ├─ auth.php
│  └─ storage.php
├─ database/
│  ├─ migrations/
│  └─ seeds/
├─ public/
│  ├─ index.php
│  ├─ assets/
│  └─ uploads/ (symlink or direct static path)
├─ resources/
│  ├─ views/
│  └─ lang/
├─ routes/
│  ├─ web.php
│  └─ api.php
├─ storage/
│  ├─ logs/
│  ├─ cache/
│  └─ uploads/
├─ tests/
├─ composer.json
└─ .env
```

---

## 3) Database Schema (MySQL 8)

> Notes:
> - Use `utf8mb4` + `utf8mb4_0900_ai_ci`.
> - Use strict SQL mode.
> - Enforce FK and unique constraints.

```sql
CREATE DATABASE IF NOT EXISTS social_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_0900_ai_ci;
USE social_app;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(32) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','moderator','admin') NOT NULL DEFAULT 'user',
  status ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active',
  nsfw_opt_in BOOLEAN NOT NULL DEFAULT FALSE,
  email_verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  display_name VARCHAR(80) NOT NULL,
  bio VARCHAR(500) NULL,
  avatar_url VARCHAR(1024) NULL,
  website_url VARCHAR(1024) NULL,
  location VARCHAR(120) NULL,
  birth_date DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_profiles_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE posts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  visibility ENUM('public','followers','private') NOT NULL DEFAULT 'public',
  content_rating ENUM('safe','nsfw') NOT NULL DEFAULT 'safe',
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  dislike_count INT UNSIGNED NOT NULL DEFAULT 0,
  comment_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  CONSTRAINT fk_posts_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,
  FULLTEXT KEY ftx_posts_body (body),
  INDEX idx_posts_feed (visibility, content_rating, created_at DESC),
  INDEX idx_posts_user_created (user_id, created_at DESC)
) ENGINE=InnoDB;

CREATE TABLE post_media (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  media_type ENUM('image','video') NOT NULL,
  storage_path VARCHAR(1024) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size_bytes BIGINT UNSIGNED NOT NULL,
  width INT UNSIGNED NULL,
  height INT UNSIGNED NULL,
  duration_seconds INT UNSIGNED NULL,
  sha256_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_media_post
    FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE,
  INDEX idx_media_post_id (post_id),
  UNIQUE KEY uq_media_hash_post (post_id, sha256_hash)
) ENGINE=InnoDB;

CREATE TABLE tags (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(64) NOT NULL UNIQUE,
  is_nsfw BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FULLTEXT KEY ftx_tags_name (name)
) ENGINE=InnoDB;

CREATE TABLE post_tags (
  post_id BIGINT UNSIGNED NOT NULL,
  tag_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, tag_id),
  CONSTRAINT fk_post_tags_post
    FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_post_tags_tag
    FOREIGN KEY (tag_id) REFERENCES tags(id)
    ON DELETE CASCADE,
  INDEX idx_post_tags_tag (tag_id, post_id)
) ENGINE=InnoDB;

CREATE TABLE comments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  parent_id BIGINT UNSIGNED NULL,
  body VARCHAR(1000) NOT NULL,
  status ENUM('visible','hidden','deleted') NOT NULL DEFAULT 'visible',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_comments_post
    FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_comments_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_comments_parent
    FOREIGN KEY (parent_id) REFERENCES comments(id)
    ON DELETE CASCADE,
  FULLTEXT KEY ftx_comments_body (body),
  INDEX idx_comments_post_created (post_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE reactions (
  user_id BIGINT UNSIGNED NOT NULL,
  post_id BIGINT UNSIGNED NOT NULL,
  reaction_type ENUM('like','dislike') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, post_id),
  CONSTRAINT fk_reactions_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_reactions_post
    FOREIGN KEY (post_id) REFERENCES posts(id)
    ON DELETE CASCADE,
  INDEX idx_reactions_post_type (post_id, reaction_type)
) ENGINE=InnoDB;

CREATE TABLE followers (
  follower_id BIGINT UNSIGNED NOT NULL,
  followee_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (follower_id, followee_id),
  CONSTRAINT fk_followers_follower
    FOREIGN KEY (follower_id) REFERENCES users(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_followers_followee
    FOREIGN KEY (followee_id) REFERENCES users(id)
    ON DELETE CASCADE,
  INDEX idx_followers_followee (followee_id)
) ENGINE=InnoDB;

CREATE TABLE reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_user_id BIGINT UNSIGNED NOT NULL,
  target_type ENUM('post','comment','profile') NOT NULL,
  target_id BIGINT UNSIGNED NOT NULL,
  reason ENUM('spam','harassment','nsfw_mislabel','illegal','other') NOT NULL,
  details VARCHAR(1000) NULL,
  status ENUM('open','reviewing','resolved','rejected') NOT NULL DEFAULT 'open',
  assigned_moderator_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reports_reporter
    FOREIGN KEY (reporter_user_id) REFERENCES users(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_reports_assigned_mod
    FOREIGN KEY (assigned_moderator_id) REFERENCES users(id)
    ON DELETE SET NULL,
  INDEX idx_reports_status_created (status, created_at),
  INDEX idx_reports_target (target_type, target_id)
) ENGINE=InnoDB;

CREATE TABLE sessions (
  id CHAR(64) PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  ip_address VARBINARY(16) NOT NULL,
  user_agent VARCHAR(255) NOT NULL,
  payload JSON NOT NULL,
  last_activity DATETIME NOT NULL,
  CONSTRAINT fk_sessions_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL,
  INDEX idx_sessions_user (user_id),
  INDEX idx_sessions_last_activity (last_activity)
) ENGINE=InnoDB;
```

---

## 4) Search System (High Priority)

### 4.1 Goals

- Accurate ranking for users and posts.
- Partial matching support.
- Fast results at scale.
- Safe filtering (visibility + NSFW preferences).

### 4.2 Hybrid Search Strategy

Use a **hybrid of MySQL FULLTEXT + prefix matching + weighted scoring**.

#### Users Search Ranking

Score weights (example):
- Exact username match: +100
- Username prefix match: +50
- Display name full-text hit: +25
- Bio full-text hit: +10
- Follower count normalization bonus: +log(1+followers)*5

#### Posts Search Ranking

Score weights (example):
- Full-text post body relevance (`MATCH AGAINST` in BOOLEAN mode): dynamic score
- Tag exact match: +40
- Tag prefix match: +20
- Recentness decay factor: `score * e^(-age_hours/336)` (2-week half-life style)
- Engagement bonus: `log(1 + like_count + comment_count*1.5)`

### 4.3 Search SQL (Posts)

```sql
SELECT
  p.id,
  p.user_id,
  p.body,
  p.created_at,
  p.content_rating,
  (
    (MATCH(p.body) AGAINST (:q_bool IN BOOLEAN MODE) * 4.0)
    + (CASE WHEN t.name = :q_exact THEN 40 ELSE 0 END)
    + (CASE WHEN t.name LIKE CONCAT(:q_prefix, '%') THEN 20 ELSE 0 END)
    + LOG(1 + p.like_count + (p.comment_count * 1.5))
  ) * EXP(-TIMESTAMPDIFF(HOUR, p.created_at, NOW()) / 336.0) AS relevance
FROM posts p
LEFT JOIN post_tags pt ON pt.post_id = p.id
LEFT JOIN tags t ON t.id = pt.tag_id
WHERE
  p.deleted_at IS NULL
  AND p.visibility = 'public'
  AND (
    MATCH(p.body) AGAINST (:q_bool IN BOOLEAN MODE)
    OR t.name LIKE CONCAT('%', :q_partial, '%')
  )
  AND (:allow_nsfw = 1 OR p.content_rating = 'safe')
GROUP BY p.id
ORDER BY relevance DESC, p.created_at DESC
LIMIT :limit OFFSET :offset;
```

### 4.4 Search SQL (Users)

```sql
SELECT
  u.id,
  u.username,
  pr.display_name,
  pr.bio,
  (
    (CASE WHEN u.username = :q_exact THEN 100 ELSE 0 END)
    + (CASE WHEN u.username LIKE CONCAT(:q_prefix, '%') THEN 50 ELSE 0 END)
    + (MATCH(pr.display_name, pr.bio) AGAINST (:q_bool IN BOOLEAN MODE) * 25)
  ) AS relevance
FROM users u
JOIN profiles pr ON pr.user_id = u.id
WHERE
  u.status = 'active'
  AND (
    u.username LIKE CONCAT('%', :q_partial, '%')
    OR pr.display_name LIKE CONCAT('%', :q_partial, '%')
    OR MATCH(pr.display_name, pr.bio) AGAINST (:q_bool IN BOOLEAN MODE)
  )
ORDER BY relevance DESC, u.created_at DESC
LIMIT :limit OFFSET :offset;
```

### 4.5 Performance Optimization for Search

- Maintain proper FULLTEXT indexes (`posts.body`, `profiles.display_name,bio`, `tags.name`).
- Keep search query pagination cursor-based for large pages.
- Cache popular queries in Redis for short TTL (30–120s).
- Add denormalized `search_documents` table only if scale demands advanced ranking.
- Consider Elasticsearch/OpenSearch migration when search workload dominates.

---

## 5) NSFW / SFW Content Separation

### 5.1 Data Model

- `posts.content_rating` = `safe` or `nsfw`.
- `tags.is_nsfw` indicates NSFW tags.
- `users.nsfw_opt_in` preference controls visibility.

### 5.2 Enforcement Rules

1. Public default: users only see `safe` content.
2. Authenticated users can opt into NSFW in settings.
3. NSFW endpoints require age gate + explicit preference.
4. Post creation requires explicit `content_rating` and tag checks.
5. Moderators can relabel content and audit mislabeling.

### 5.3 Feed Separation

- `/feed/global?safe_only=1` for general feed.
- `/feed/nsfw` requires `nsfw_opt_in=1` and authenticated user.

---

## 6) API Endpoints / Controller Design

### 6.1 Authentication

- `POST /api/auth/register`
- `POST /api/auth/login`
- `POST /api/auth/logout`
- `POST /api/auth/password/reset/request`
- `POST /api/auth/password/reset/confirm`

### 6.2 Profiles

- `GET /api/users/{username}`
- `PATCH /api/profile`
- `POST /api/profile/avatar`

### 6.3 Posts / Interactions

- `POST /api/posts`
- `PATCH /api/posts/{id}`
- `DELETE /api/posts/{id}`
- `POST /api/posts/{id}/reactions` (like/dislike upsert)
- `DELETE /api/posts/{id}/reactions`
- `POST /api/posts/{id}/comments`
- `PATCH /api/comments/{id}`
- `DELETE /api/comments/{id}`

### 6.4 Feeds / Search

- `GET /api/feed/global`
- `GET /api/feed/user/{username}`
- `GET /api/search?q=...&type=users|posts|all`

### 6.5 Moderation

- `POST /api/reports`
- `GET /api/mod/reports`
- `PATCH /api/mod/reports/{id}`
- `PATCH /api/mod/posts/{id}/rating`
- `DELETE /api/mod/posts/{id}`

---

## 7) Production-Ready Example Code (Structured, Full Files)

### 7.1 `public/index.php`

```php
<?php

declare(strict_types=1);

use App\Support\Response;

require_once __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

try {
    $app->handle($_SERVER, $_GET, $_POST, $_FILES);
} catch (Throwable $e) {
    error_log($e);
    Response::json(['error' => 'Internal Server Error'], 500);
}
```

### 7.2 `app/Support/Database.php`

```php
<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $_ENV['DB_HOST'],
            $_ENV['DB_PORT'] ?? '3306',
            $_ENV['DB_NAME']
        );

        try {
            self::$pdo = new PDO(
                $dsn,
                $_ENV['DB_USER'],
                $_ENV['DB_PASS'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed', 0, $e);
        }

        return self::$pdo;
    }
}
```

### 7.3 `app/Services/AuthService.php`

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

final class AuthService
{
    public function register(string $username, string $email, string $password): int
    {
        $this->assertPasswordStrength($password);

        $pdo = Database::connection();
        $sql = 'INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':username' => mb_strtolower(trim($username)),
            ':email' => mb_strtolower(trim($email)),
            ':password_hash' => password_hash($password, PASSWORD_ARGON2ID),
        ]);

        $userId = (int) $pdo->lastInsertId();

        $profileStmt = $pdo->prepare('INSERT INTO profiles (user_id, display_name) VALUES (:user_id, :display_name)');
        $profileStmt->execute([
            ':user_id' => $userId,
            ':display_name' => $username,
        ]);

        return $userId;
    }

    public function login(string $email, string $password): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, password_hash, role, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || $user['status'] !== 'active') {
            return null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID)) {
            $rehash = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $rehash->execute([
                ':hash' => password_hash($password, PASSWORD_ARGON2ID),
                ':id' => $user['id'],
            ]);
        }

        $update = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $update->execute([':id' => $user['id']]);

        return [
            'id' => (int) $user['id'],
            'role' => $user['role'],
        ];
    }

    private function assertPasswordStrength(string $password): void
    {
        if (strlen($password) < 12) {
            throw new \InvalidArgumentException('Password must be at least 12 characters.');
        }

        if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new \InvalidArgumentException('Password must include upper, lower, and number characters.');
        }
    }
}
```

### 7.4 `app/Services/MediaService.php`

```php
<?php

declare(strict_types=1);

namespace App\Services;

final class MediaService
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'video/mp4'  => 'mp4',
    ];

    private const MAX_BYTES = 20_000_000;

    public function storeUpload(array $file, string $baseDir): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed');
        }

        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new \RuntimeException('File too large');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new \RuntimeException('Unsupported file type');
        }

        $ext = self::ALLOWED_MIME[$mime];
        $hash = hash_file('sha256', $file['tmp_name']);
        $name = $hash . '.' . $ext;
        $targetDir = rtrim($baseDir, '/') . '/' . date('Y/m/d');

        if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
            throw new \RuntimeException('Cannot create upload directory');
        }

        $targetPath = $targetDir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new \RuntimeException('Cannot persist uploaded file');
        }

        chmod($targetPath, 0640);

        return [
            'storage_path' => $targetPath,
            'mime_type' => $mime,
            'sha256_hash' => $hash,
            'size' => (int) $file['size'],
        ];
    }
}
```

### 7.5 `app/Controllers/PostController.php`

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\PostService;
use App\Support\Response;

final class PostController
{
    public function __construct(private PostService $postService)
    {
    }

    public function create(array $request, int $actorId): void
    {
        $body = trim((string) ($request['body'] ?? ''));
        $visibility = (string) ($request['visibility'] ?? 'public');
        $contentRating = (string) ($request['content_rating'] ?? 'safe');
        $tags = $request['tags'] ?? [];

        if ($body === '' || mb_strlen($body) > 5000) {
            Response::json(['error' => 'Invalid body length'], 422);
            return;
        }

        $post = $this->postService->createPost($actorId, $body, $visibility, $contentRating, $tags, $_FILES['media'] ?? null);
        Response::json(['data' => $post], 201);
    }

    public function update(int $postId, array $request, int $actorId): void
    {
        $ok = $this->postService->updatePost($postId, $actorId, $request);
        Response::json(['updated' => $ok]);
    }

    public function delete(int $postId, int $actorId): void
    {
        $ok = $this->postService->deletePost($postId, $actorId);
        Response::json(['deleted' => $ok]);
    }
}
```

### 7.6 `app/Services/SearchService.php`

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

final class SearchService
{
    public function searchPosts(string $query, bool $allowNsfw, int $limit = 20, int $offset = 0): array
    {
        $pdo = Database::connection();
        $sql = <<<SQL
SELECT
  p.id,
  p.user_id,
  p.body,
  p.created_at,
  p.content_rating,
  (
    (MATCH(p.body) AGAINST (:q_bool IN BOOLEAN MODE) * 4.0)
    + (CASE WHEN t.name = :q_exact THEN 40 ELSE 0 END)
    + (CASE WHEN t.name LIKE CONCAT(:q_prefix, '%') THEN 20 ELSE 0 END)
    + LOG(1 + p.like_count + (p.comment_count * 1.5))
  ) * EXP(-TIMESTAMPDIFF(HOUR, p.created_at, NOW()) / 336.0) AS relevance
FROM posts p
LEFT JOIN post_tags pt ON pt.post_id = p.id
LEFT JOIN tags t ON t.id = pt.tag_id
WHERE
  p.deleted_at IS NULL
  AND p.visibility = 'public'
  AND (
    MATCH(p.body) AGAINST (:q_bool2 IN BOOLEAN MODE)
    OR t.name LIKE CONCAT('%', :q_partial, '%')
  )
  AND (:allow_nsfw = 1 OR p.content_rating = 'safe')
GROUP BY p.id
ORDER BY relevance DESC, p.created_at DESC
LIMIT :limit OFFSET :offset
SQL;

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':q_bool', $this->toBooleanQuery($query));
        $stmt->bindValue(':q_bool2', $this->toBooleanQuery($query));
        $stmt->bindValue(':q_exact', mb_strtolower($query));
        $stmt->bindValue(':q_prefix', mb_strtolower($query));
        $stmt->bindValue(':q_partial', mb_strtolower($query));
        $stmt->bindValue(':allow_nsfw', $allowNsfw ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchUsers(string $query, int $limit = 20, int $offset = 0): array
    {
        $pdo = Database::connection();
        $sql = <<<SQL
SELECT
  u.id,
  u.username,
  pr.display_name,
  pr.bio,
  (
    (CASE WHEN u.username = :q_exact THEN 100 ELSE 0 END)
    + (CASE WHEN u.username LIKE CONCAT(:q_prefix, '%') THEN 50 ELSE 0 END)
    + (MATCH(pr.display_name, pr.bio) AGAINST (:q_bool IN BOOLEAN MODE) * 25)
  ) AS relevance
FROM users u
JOIN profiles pr ON pr.user_id = u.id
WHERE
  u.status = 'active'
  AND (
    u.username LIKE CONCAT('%', :q_partial, '%')
    OR pr.display_name LIKE CONCAT('%', :q_partial2, '%')
    OR MATCH(pr.display_name, pr.bio) AGAINST (:q_bool2 IN BOOLEAN MODE)
  )
ORDER BY relevance DESC, u.created_at DESC
LIMIT :limit OFFSET :offset
SQL;

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':q_exact', mb_strtolower($query));
        $stmt->bindValue(':q_prefix', mb_strtolower($query));
        $stmt->bindValue(':q_bool', $this->toBooleanQuery($query));
        $stmt->bindValue(':q_partial', mb_strtolower($query));
        $stmt->bindValue(':q_partial2', mb_strtolower($query));
        $stmt->bindValue(':q_bool2', $this->toBooleanQuery($query));
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function toBooleanQuery(string $query): string
    {
        $tokens = preg_split('/\s+/', trim(mb_strtolower($query))) ?: [];
        $tokens = array_values(array_filter($tokens, static fn(string $t): bool => mb_strlen($t) >= 2));
        if ($tokens === []) {
            return '';
        }

        return implode(' ', array_map(static fn(string $t): string => '+' . $t . '*', $tokens));
    }
}
```

### 7.7 `app/Controllers/ModerationController.php`

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ModerationService;
use App\Support\Response;

final class ModerationController
{
    public function __construct(private ModerationService $moderationService)
    {
    }

    public function report(array $request, int $actorId): void
    {
        $reportId = $this->moderationService->createReport(
            $actorId,
            (string) ($request['target_type'] ?? ''),
            (int) ($request['target_id'] ?? 0),
            (string) ($request['reason'] ?? 'other'),
            (string) ($request['details'] ?? '')
        );

        Response::json(['report_id' => $reportId], 201);
    }

    public function updatePostRating(int $postId, array $request, int $actorId): void
    {
        $ok = $this->moderationService->setPostRating(
            $postId,
            (string) ($request['content_rating'] ?? 'safe'),
            $actorId
        );

        Response::json(['updated' => $ok]);
    }
}
```

---

## 8) Security Requirements and Controls

### 8.1 SQL Injection

- PDO prepared statements only.
- Disable emulate prepares.
- No dynamic SQL with user-provided identifiers.

### 8.2 XSS

- Escape output in templates (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- Sanitize user-generated HTML with strict allowlist (if rich text enabled).
- Use CSP headers:
  - `Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; object-src 'none';`

### 8.3 CSRF

- Synchronizer token pattern for state-changing requests.
- Verify token on `POST/PATCH/DELETE`.
- Set session cookies `SameSite=Lax` or `Strict`.

### 8.4 Session Security

- Regenerate session ID after login.
- `HttpOnly`, `Secure`, and `SameSite` cookie flags.
- Server-side session storage (Redis/DB), short idle timeout, and absolute timeout.

### 8.5 File Upload Security

- Validate MIME using `finfo` and extension allowlist.
- Rename files to content hash, never trust client filename.
- Store uploads outside web root or serve via signed routes.
- Optional AV scan (ClamAV) before publish.
- Strip EXIF metadata for privacy.

### 8.6 Access Control

- Policy checks on every edit/delete action.
- Ownership + role model (`user`, `moderator`, `admin`).
- Soft delete for forensic traceability.

### 8.7 Rate Limiting and Abuse Prevention

- Redis sliding window per IP + per user.
- CAPTCHA after suspicious auth failures.
- Brute-force lockout with exponential backoff.

---

## 9) Feed Logic

### 9.1 Global Feed Query

- Show `public` posts.
- Exclude NSFW unless user opted in.
- Order by `created_at DESC`, optionally blended with engagement score.

### 9.2 User Feed Query

- Posts from followed users + self.
- Respect post visibility:
  - `public` visible to all.
  - `followers` visible if relation exists.
  - `private` visible only to owner.

### 9.3 Cursor Pagination

- Prefer `(created_at, id)` cursor over offset at scale.
- Prevent duplication/missing items during high write traffic.

---

## 10) Moderation and Admin Controls

- Report queue with statuses (`open`, `reviewing`, `resolved`, `rejected`).
- Moderator actions:
  - hide/unhide posts and comments,
  - relabel NSFW/SFW,
  - suspend users,
  - add moderation notes.
- Immutable moderation audit log table recommended:
  - `moderation_actions(id, actor_id, target_type, target_id, action, metadata_json, created_at)`.

---

## 11) Scalability and Performance

- Use Redis for:
  - sessions,
  - rate limiting,
  - hot feed/search cache.
- Add read replicas for heavy feed/search reads.
- Move media to object storage + CDN.
- Async jobs for thumbnails and video transcode.
- Add observability:
  - structured logs,
  - slow query logging,
  - metrics dashboards (latency, QPS, error rates).

---

## 12) Deployment Hardening Checklist (LAMP)

1. Enable HTTPS only; redirect HTTP → HTTPS.
2. Disable directory listing and PHP execution in upload directories.
3. Set secure PHP INI values:
   - `display_errors=Off`
   - `session.cookie_httponly=1`
   - `session.cookie_secure=1`
   - `expose_php=Off`
4. Use least-privilege DB user.
5. Rotate secrets using environment variables / secret manager.
6. Configure backups + restore drills (DB + media metadata).
7. Apply migration strategy and zero-downtime rollout.
8. Add automated tests and CI pipeline before production deploy.

---

## 13) End-to-End Build Plan

1. Implement migrations and seed admin/moderator users.
2. Build auth flow + session middleware + CSRF.
3. Build profile management and avatar upload pipeline.
4. Build posts with media and tags.
5. Add reactions/comments with authorization policies.
6. Implement global/user feeds and cursor pagination.
7. Implement hybrid search and relevance tuning.
8. Add NSFW controls and moderation/reporting.
9. Add caching, rate limiting, observability, and hardening.
10. Load test critical endpoints and optimize indexes.

This blueprint is implementation-ready and can be used directly by backend and DevOps teams to build and deploy a production social media platform on a standard LAMP stack.
