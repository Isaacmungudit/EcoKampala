<?php
declare(strict_types=1);

function start_api_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    if (function_exists('load_env')) load_env(dirname(__DIR__, 3) . '/.env');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $name = getenv('SESSION_NAME') ?: 'ecokampala_session';
    session_name($name);
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || getenv('APP_FORCE_HTTPS') === '1';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    session_start();
    if (empty($_SESSION['_csrf_token'])) $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_token(): string {
    start_api_session();
    return (string)$_SESSION['_csrf_token'];
}

function csrf_token_is_valid(string $token): bool {
    $expected = csrf_token();
    return $token !== '' && hash_equals($expected, $token);
}

function require_csrf_token(): void {
    $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!csrf_token_is_valid($token)) json_error('csrf_failed', 'Request verification failed. Refresh and try again.', 403);
}

function require_auth(): array {
    start_api_session();
    if (empty($_SESSION['user'])) json_error('unauthorized', 'Authentication required.', 401);
    return $_SESSION['user'];
}

function require_role(array $roles): array {
    $user = require_auth();
    if (!in_array($user['role'] ?? '', $roles, true)) {
        json_error('forbidden', 'Insufficient permissions.', 403);
    }
    return $user;
}
