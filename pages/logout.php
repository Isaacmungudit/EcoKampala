<?php
require_once __DIR__ . '/../api/v1/config/database.php';
require_once __DIR__ . '/../api/v1/utils/auth.php';
start_api_session();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
require_auth();
if (!csrf_token_is_valid((string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('Request verification failed.');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: /projects/ecokampala/pages/login.php');
exit;
