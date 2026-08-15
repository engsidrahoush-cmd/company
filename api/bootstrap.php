<?php
/**
 * Cortexa Electronics — API bootstrap
 * Provides: $pdo (PDO), session, json helpers, require_auth, cors.
 *
 * All API endpoints include this file at the top.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate');

// ---- Config (returns array from config.php) ----
$config = require __DIR__ . '/config.php';

date_default_timezone_set($config['app_timezone'] ?? 'UTC');

if (!empty($config['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// ---- CORS: same-origin only. If you serve the API on a subdomain, set $config['allow_origin']. ----
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($config['allow_origin']) && $origin === $config['allow_origin']) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

// ---- Session (cookie-based, same-site Lax) ----
session_name($config['session_name'] ?? 'CORTEXA_SESS');
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => $config['session_lifetime'] ?? 28800,
    'path'     => '/',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- PDO connection (lazy) ----
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $config = require __DIR__ . '/config.php';
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['db_host'], $config['db_name'], $config['db_charset']
        );
        try {
            $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (Throwable $e) {
            json_error('Database connection failed: ' . $e->getMessage(), 500);
        }
    }
    return $pdo;
}

function json_input(): array {
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function json_ok($data = null, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $code = 400, $details = null): void {
    http_response_code($code);
    echo json_encode(
        ['ok' => false, 'error' => $message, 'details' => $details],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

function require_auth(): array {
    if (empty($_SESSION['user'])) {
        json_error('Unauthorized', 401);
    }
    return $_SESSION['user'];
}

function require_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_error('Method not allowed', 405);
    }
}
