<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"] ?? '/',
        $params["domain"] ?? '',
        (bool)($params["secure"] ?? false),
        (bool)($params["httponly"] ?? true)
    );
}

session_destroy();

if (!headers_sent()) {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header('Location: ../index.php');
    exit;
}

echo '<meta http-equiv="refresh" content="0;url=../index.php" />';
echo '<script>window.location.replace("../index.php");</script>';
exit;