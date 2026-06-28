<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function json_input(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return $_POST;
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_response(['success' => false, 'message' => 'Invalid JSON request.'], 400);
    }
    return $data;
}

function clean_string(mixed $value, int $maxLength = 5000): string
{
    $value = trim((string) $value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    return mb_substr($value, 0, $maxLength);
}

function clean_multiline(mixed $value, int $maxLength = 10000): string
{
    $value = trim((string) $value);
    $value = preg_replace("/\r\n?/", "\n", $value) ?? '';
    return mb_substr($value, 0, $maxLength);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function require_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($method)) {
        json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
}

function enforce_same_origin(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($origin === '' || $host === '') {
        return;
    }
    $originHost = parse_url($origin, PHP_URL_HOST);
    if ($originHost && !hash_equals(strtolower($host), strtolower((string) $originHost))) {
        json_response(['success' => false, 'message' => 'Cross-origin request blocked.'], 403);
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
        json_response(['success' => false, 'message' => 'Invalid security token.'], 419);
    }
}

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin_api(): void
{
    if (!is_admin()) {
        json_response(['success' => false, 'message' => 'Administrator login required.'], 401);
    }
}

function require_admin_page(): void
{
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function random_reference(string $prefix): string
{
    return $prefix . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
}

function decode_product_row(array $row): array
{
    foreach (['gallery', 'features', 'benefits', 'usage', 'sizes', 'specifications'] as $field) {
        if (isset($row[$field]) && is_string($row[$field])) {
            $row[$field] = json_decode($row[$field], true) ?: [];
        }
    }
    $row['price'] = $row['price'] !== null ? (float) $row['price'] : null;
    $row['featured'] = (bool) ($row['featured'] ?? false);
    $row['rating'] = (float) ($row['rating'] ?? 0);
    $row['review_count'] = (int) ($row['review_count'] ?? 0);
    $row['stock'] = (int) ($row['stock'] ?? 0);
    return $row;
}

function static_json(string $filename): array
{
    $path = dirname(__DIR__, 2) . '/assets/data/' . basename($filename);
    if (!is_file($path)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function notify_business(string $subject, string $message): void
{
    if (APP_ENV !== 'production') {
        return;
    }
    $headers = [
        'From: ' . MAIL_FROM,
        'Reply-To: ' . MAIL_FROM,
        'Content-Type: text/plain; charset=UTF-8',
    ];
    @mail(BUSINESS_EMAIL, $subject, $message, implode("\r\n", $headers));
}

function rate_limit(string $key, int $limit = 20, int $windowSeconds = 3600): void
{
    $now = time();
    $_SESSION['rate_limits'] ??= [];
    $bucket = $_SESSION['rate_limits'][$key] ?? ['start' => $now, 'count' => 0];
    if ($now - (int) $bucket['start'] > $windowSeconds) {
        $bucket = ['start' => $now, 'count' => 0];
    }
    $bucket['count']++;
    $_SESSION['rate_limits'][$key] = $bucket;
    if ($bucket['count'] > $limit) {
        json_response(['success' => false, 'message' => 'Too many requests. Please try again later.'], 429);
    }
}
