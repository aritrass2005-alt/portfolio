<?php

declare(strict_types=1);

session_start();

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

if ($method === 'GET' && $uri === '/') {
    header('Content-Type: text/html; charset=utf-8');
    echo <<<'HTML'
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Social App API</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 700px; margin: 2rem auto; line-height: 1.5; }
    form { border: 1px solid #ddd; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; }
    input, button { padding: .5rem; margin: .25rem 0; width: 100%; box-sizing: border-box; }
    pre { background: #111; color: #0f0; padding: 1rem; border-radius: 8px; overflow: auto; }
  </style>
</head>
<body>
  <h1>Social App</h1>
  <p>Start here: this is the main page. Use the forms below to register and login.</p>

  <form method="post" action="/register">
    <h2>Register</h2>
    <input type="hidden" name="csrf" id="csrf-register">
    <input name="username" placeholder="Username" required>
    <input name="email" type="email" placeholder="Email" required>
    <input name="password" type="password" placeholder="Password" required>
    <button type="submit">Create account</button>
  </form>

  <form method="post" action="/login">
    <h2>Login</h2>
    <input type="hidden" name="csrf" id="csrf-login">
    <input name="email" type="email" placeholder="Email" required>
    <input name="password" type="password" placeholder="Password" required>
    <button type="submit">Login</button>
  </form>

  <p>API endpoints remain available (example: <code>GET /feed</code>, <code>GET /search?q=term</code>).</p>
  <script>
    fetch('/csrf')
      .then((r) => r.json())
      .then((data) => {
        document.getElementById('csrf-register').value = data.csrf;
        document.getElementById('csrf-login').value = data.csrf;
      });
  </script>
</body>
</html>
HTML;
    exit;
}

header('Content-Type: application/json; charset=utf-8');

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
