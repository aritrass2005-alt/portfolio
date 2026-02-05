<?php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'");

require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/PostController.php';
require_once __DIR__ . '/../app/controllers/SearchController.php';
require_once __DIR__ . '/../app/controllers/CommentController.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';
require_once __DIR__ . '/../app/middleware/CSRFMiddleware.php';

$routes = require __DIR__ . '/../routes/web.php';
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/csrf') {
    echo json_encode(['csrf' => CSRFMiddleware::issueToken()]);
    exit;
}

try {
    foreach ($routes as [$routeMethod, $routeUri, $action]) {
        if ($routeMethod === $method && $routeUri === $uri) {
            [$controllerName, $controllerMethod] = explode('@', $action);
            $controller = new $controllerName();
            echo json_encode($controller->$controllerMethod(), JSON_UNESCAPED_SLASHES);
            exit;
        }
    }

    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
} catch (Throwable $exception) {
    http_response_code(http_response_code() >= 400 ? http_response_code() : 400);
    echo json_encode(['error' => $exception->getMessage()]);
}
