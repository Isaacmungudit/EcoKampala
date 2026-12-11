<?php
require_once __DIR__ . '/layout.php';

function require_portal_page(array $roles): void {
    start_api_session();
    $role = $_SESSION['user']['role'] ?? '';
    if (empty($_SESSION['user']) || !in_array($role, $roles, true)) {
        header('Location: /projects/ecokampala/pages/login.php'); exit;
    }
    $s = db()->prepare('SELECT role,status FROM users WHERE id=? LIMIT 1');
    $s->execute([(int)$_SESSION['user']['id']]); $u = $s->fetch();
    if (!$u || !in_array($u['role'], $roles, true) || $u['status'] !== 'active') {
        $_SESSION = []; session_destroy();
        header('Location: /projects/ecokampala/pages/login.php'); exit;
    }
}

function portal_page_start(string $title, string $active, string $role, string $subtitle = ''): void {
    require_portal_page(array_values(array_unique([$role, 'admin'])));
    page_start($title, ['role' => $role, 'active' => $active, 'heading' => $title, 'sub' => $subtitle]);
}
