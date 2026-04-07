<?php

use App\Helpers\Database;

function db(): PDO
{
    return Database::getInstance();
}

function config(string $file, string $key = null)
{
    static $cache = [];
    if (!isset($cache[$file])) {
        $cache[$file] = require BASE_PATH . "/config/{$file}.php";
    }
    return $key ? ($cache[$file][$key] ?? null) : $cache[$file];
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function slugify(string $text): string
{
    $text = mb_strtolower($text);
    $text = preg_replace('/[^\w\s-]/u', '', $text);
    $text = preg_replace('/[\s_-]+/', '-', $text);
    return trim($text, '-');
}

function extract_hashtags(string $text): array
{
    preg_match_all('/#(\w+)/u', $text, $matches);
    return array_unique(array_map('mb_strtolower', $matches[1]));
}

function extract_mentions(string $text): array
{
    preg_match_all('/@(\w+)/', $text, $matches);
    return array_unique($matches[1]);
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return $diff . 's';
    if ($diff < 3600)    return floor($diff / 60) . 'm';
    if ($diff < 86400)   return floor($diff / 3600) . 'h';
    if ($diff < 604800)  return floor($diff / 86400) . 'd';
    return date('M j', strtotime($datetime));
}

function format_count(int $n): string
{
    if ($n >= 1_000_000) return round($n / 1_000_000, 1) . 'M';
    if ($n >= 1_000)     return round($n / 1_000, 1) . 'K';
    return (string) $n;
}

function avatar_url(?string $path): string
{
    if ($path && file_exists(BASE_PATH . '/storage/uploads/avatars/' . $path)) {
        return '/storage/uploads/avatars/' . $path;
    }
    return '/public/img/default-avatar.svg';
}

function redirect(string $url): void
{
    header("Location: {$url}");
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(): bool
{
    $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function view(string $template, array $data = []): void
{
    extract($data);
    $file = BASE_PATH . '/resources/views/' . str_replace('.', '/', $template) . '.php';
    if (!file_exists($file)) {
        http_response_code(404);
        die("View not found: {$template}");
    }
    require $file;
}

function asset(string $path): string
{
    return '/public/' . ltrim($path, '/');
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function require_auth(): void
{
    if (!is_logged_in()) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            json_response(['error' => 'Unauthorized'], 401);
        }
        redirect('/login');
    }
}

function require_admin(): void
{
    require_auth();
    if (empty($_SESSION['user']['is_admin'])) {
        json_response(['error' => 'Forbidden'], 403);
    }
}
