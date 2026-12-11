<?php
require_once __DIR__ . '/layout.php';

function require_admin_page(): void {
    start_api_session();
    if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
        header('Location: /projects/ecokampala/pages/login.php'); exit;
    }
    $s=db()->prepare("SELECT role,status FROM users WHERE id=? LIMIT 1");
    $s->execute([(int)$_SESSION['user']['id']]);$u=$s->fetch();
    if (!$u || $u['role'] !== 'admin' || $u['status'] !== 'active') {
        $_SESSION=[];session_destroy();header('Location: /projects/ecokampala/pages/login.php');exit;
    }
}

function admin_page_start(string $title,string $active,string $subtitle=''): void {
    require_admin_page();
    page_start($title,['role'=>'admin','active'=>$active,'heading'=>$title,'sub'=>$subtitle,'body_class'=>'admin-page']);
}
?>