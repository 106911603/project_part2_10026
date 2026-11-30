<?php
// auth_check.inc - at the very TOP of manage.php (before any HTML), add:
//     require_once 'auth_check.inc';
// (inside a php opening tag). Sends visitors who are not logged in back to login.php.

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$timeout_seconds = 1800;   // log out after 30 minutes of inactivity

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_seconds) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}

$_SESSION['last_activity'] = time();
