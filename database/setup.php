<?php
// CLI setup helper: php database/setup.php
// Requires .env configured. Creates schema; demo seeding is development-only.
declare(strict_types=1);
require_once __DIR__ . '/../api/v1/config/database.php';
$pdo = db();
$sql = file_get_contents(__DIR__ . '/schema.sql');
$pdo->exec($sql);
echo "Schema applied.\n";
$count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$env = strtolower(trim((string)getenv('APP_ENV')));
if ($count === 0) {
    if ($env !== 'development') {
        echo "Seed skipped: demo seed is development-only. Set APP_ENV=development and use a disposable local database.\n";
    } else {
        $seed = file_get_contents(__DIR__ . '/seeds/seed.sql');
        $pdo->exec($seed);
        echo "Development/demo seed applied. Never use these credentials in production.\n";
    }
} else {
    echo "Seed skipped; users table not empty.\n";
}
