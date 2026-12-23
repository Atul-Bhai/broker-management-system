<?php
/*
|--------------------------------------------------------------------------
| CLIENT DELETE
|--------------------------------------------------------------------------
| File: client/delete.php
|--------------------------------------------------------------------------
| Deletes:
| 1. Client profile from clients table
| 2. Client account from users table
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function pnClientDeleteRedirect(string $url): never {
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    }
    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    echo '<meta http-equiv="refresh" content="0;url=' . $safeUrl . '" />';
    echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
    exit;
}

/*
|--------------------------------------------------------------------------
| ADMIN LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['admin_id'])) {
    pnClientDeleteRedirect("../admin/login.php");
}

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION & HELPERS
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!$conn) {
    pnClientDeleteRedirect("index.php?error=delete_failed");
}

/*
|--------------------------------------------------------------------------
| GET & VALIDATE CLIENT ID
|--------------------------------------------------------------------------
*/

$client_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;

if ($client_id <= 0) {
    pnClientDeleteRedirect("index.php?error=invalid_client");
}

/*
|--------------------------------------------------------------------------
| FIND CLIENT
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "SELECT user_id FROM clients WHERE id = ? LIMIT 1"
);

if (!$stmt) {
    pnClientDeleteRedirect("index.php?error=delete_failed");
}

mysqli_stmt_bind_param($stmt, "i", $client_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$client = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$client) {
    pnClientDeleteRedirect("index.php?error=client_not_found");
}

$user_id = (int) ($client['user_id'] ?? 0);

/*
|--------------------------------------------------------------------------
| START TRANSACTION
|--------------------------------------------------------------------------
*/

mysqli_begin_transaction($conn);

try {
    $delClient = mysqli_prepare($conn, "DELETE FROM clients WHERE id = ?");
    if (!$delClient) {
        throw new Exception("Client delete prepare failed");
    }

    mysqli_stmt_bind_param($delClient, "i", $client_id);
    if (!mysqli_stmt_execute($delClient)) {
        mysqli_stmt_close($delClient);
        throw new Exception("Client profile could not be deleted");
    }
    mysqli_stmt_close($delClient);

    if ($user_id > 0) {
        $delUser = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'client'");
        if (!$delUser) {
            throw new Exception("User delete prepare failed");
        }

        mysqli_stmt_bind_param($delUser, "i", $user_id);
        if (!mysqli_stmt_execute($delUser)) {
            mysqli_stmt_close($delUser);
            throw new Exception("Client account could not be deleted");
        }
        mysqli_stmt_close($delUser);
    }

    mysqli_commit($conn);
    pnClientDeleteRedirect("index.php?success=client_deleted");

} catch (Throwable $err) {
    mysqli_rollback($conn);
    pnClientDeleteRedirect("index.php?error=delete_failed");
}