<?php
declare(strict_types=1);
require_once __DIR__ . '/api/v1/config/database.php';
require_once __DIR__ . '/api/v1/utils/auth.php';
start_api_session();
$base = '/projects/ecokampala';
if (!empty($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? '';
    if ($role === 'collector') { header('Location: ' . $base . '/pages/collector/route.php'); exit; }
    if ($role === 'depot_operator') { header('Location: ' . $base . '/pages/depot/dashboard.php'); exit; }
    if ($role === 'authority') { header('Location: ' . $base . '/pages/authority/dashboard.php'); exit; }
    if ($role === 'admin') { header('Location: ' . $base . '/pages/admin/dashboard.php'); exit; }
    header('Location: ' . $base . '/pages/resident/home.php'); exit;
}
header('Location: ' . $base . '/pages/splash.php'); exit;
