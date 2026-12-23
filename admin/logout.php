<?php
/*
|--------------------------------------------------------------------------
| PRIMENEST REALTY
| ADMIN LOGOUT
|--------------------------------------------------------------------------
|
| File:
| admin/logout.php
|
| Partners:
| Atul Baghel (9638350798) | Sumit Sharma (8140189202) | Kanhaiya Patel (88662 57719)
|
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbConfigPath = __DIR__ . '/../config/database.php';
if (file_exists($dbConfigPath)) {
    require_once $dbConfigPath;
}

$helpersPath = __DIR__ . '/../config/helpers.php';
if (file_exists($helpersPath)) {
    require_once $helpersPath;
}

/*
|--------------------------------------------------------------------------
| CLEAR ADMIN SESSION
|--------------------------------------------------------------------------
*/

unset($_SESSION["admin_id"]);
unset($_SESSION["admin_name"]);
unset($_SESSION["admin_email"]);
unset($_SESSION["admin_role"]);

$_SESSION = [];

session_unset();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"] ?? "/",
        $params["domain"] ?? "",
        (bool)($params["secure"] ?? false),
        (bool)($params["httponly"] ?? true)
    );
}

/*
|--------------------------------------------------------------------------
| DESTROY SESSION
|--------------------------------------------------------------------------
*/

session_destroy();

/*
|--------------------------------------------------------------------------
| REDIRECT TO ADMIN LOGIN
|--------------------------------------------------------------------------
*/

if (!headers_sent()) {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Location: login.php");
    exit;
}

echo '<meta http-equiv="refresh" content="0;url=login.php" />';
echo '<script>window.location.replace("login.php");</script>';
exit;