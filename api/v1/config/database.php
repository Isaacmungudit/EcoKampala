<?php
declare(strict_types=1);

function load_env(string $path): void {
    if (!is_readable($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        // This application's project-local .env must override conflicting
        // global Apache variables (for example DB_USER from another site).
        putenv("$k=$v");
        $_ENV[$k] = $v;
    }
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $root = dirname(__DIR__, 3);
    load_env($root . '/.env');
    $required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'];
    $missing = array_values(array_filter($required, static fn($key) => getenv($key) === false));
    if ($missing) {
        throw new RuntimeException('Missing required database configuration: ' . implode(', ', $missing));
    }
    $host = (string)getenv('DB_HOST');
    $port = getenv('DB_PORT') !== false ? (string)getenv('DB_PORT') : '3306';
    $name = (string)getenv('DB_NAME');
    $user = (string)getenv('DB_USER');
    $pass = (string)getenv('DB_PASS');
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
