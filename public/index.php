<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('START_TIME', microtime(true));

// ── .env loader (must be first) ────────────────────────────────────────────
require BASE_PATH . '/app/Helpers/env.php';

// ── Autoloader ─────────────────────────────────────────────────────────────
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $rel  = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $rel . '.php';
    if (file_exists($file)) require $file;
});

require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/Database.php';
require BASE_PATH . '/app/Helpers/JWT.php';

// ── Session ────────────────────────────────────────────────────────────────
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');
session_name('chirp_sess');
session_start();

// ── Security headers ───────────────────────────────────────────────────────
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline';");

// ── Error handling ─────────────────────────────────────────────────────────
$debug = config('app', 'debug');
error_reporting($debug ? E_ALL : 0);
ini_set('display_errors', $debug ? '1' : '0');

set_exception_handler(function (Throwable $e) use ($debug): void {
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        $msg = $debug ? $e->getMessage() : 'Internal server error';
        json_response(['error' => $msg], 500);
    } else {
        http_response_code(500);
        view('errors.500', ['debug' => $debug, 'error' => $e]);
    }
});

// ── CORS for API ───────────────────────────────────────────────────────────
if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

    // JWT auth for API requests (fallback from session)
    if (!is_logged_in()) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.+)/i', $authHeader, $m)) {
            $payload = \App\Helpers\JWT::decode($m[1]);
            if ($payload) {
                $user = (new \App\Models\User())->find($payload['sub']);
                if ($user && !$user['is_suspended']) {
                    $_SESSION['user'] = [
                        'id'           => (int)$user['id'],
                        'username'     => $user['username'],
                        'email'        => $user['email'],
                        'display_name' => $user['display_name'],
                        'avatar_url'   => $user['avatar_url'],
                        'is_admin'     => (bool)$user['is_admin'],
                        'is_verified'  => (bool)$user['is_verified'],
                    ];
                }
            }
        }
    }
}

// ── Method override ────────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

// ── Serve storage files directly (dev server fallback) ────────────────────
$uri = strtok($_SERVER['REQUEST_URI'], '?');
if (str_starts_with($uri, '/storage/')) {
    $file = BASE_PATH . $uri;
    if (is_file($file) && !str_contains(realpath($file), '..')) {
        $mime = mime_content_type($file) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=604800');
        readfile($file);
        exit;
    }
    http_response_code(404);
    exit;
}

// ── Dispatch ───────────────────────────────────────────────────────────────
$router = require BASE_PATH . '/routes/web.php';
$router->dispatch($method, $_SERVER['REQUEST_URI']);
