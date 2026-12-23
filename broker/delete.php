<?php
/*
|--------------------------------------------------------------------------
| BROKER DELETE
|--------------------------------------------------------------------------
| File: broker/delete.php
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function pnBrokerDeleteRedirect(string $url): never {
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

$sessRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
$isAdmin  = (!empty($_SESSION['admin_id']) || (!empty($_SESSION['user_id']) && $sessRole === 'admin'));

if (!$isAdmin) {
    if (!empty($_SESSION['user_id'])) {
        pnBrokerDeleteRedirect("../auth/login.php");
    }
    pnBrokerDeleteRedirect("../admin/login.php");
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
    pnBrokerDeleteRedirect("index.php?error=delete_failed");
}

/*
|--------------------------------------------------------------------------
| GET & VALIDATE BROKER ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    pnBrokerDeleteRedirect("index.php?error=invalid_id");
}

$broker_id = (int) $_GET['id'];

if ($broker_id <= 0) {
    pnBrokerDeleteRedirect("index.php?error=invalid_id");
}

/*
|--------------------------------------------------------------------------
| GET USER ID OF BROKER (IF COLUMN EXISTS)
|--------------------------------------------------------------------------
*/

$user_id = 0;
$hasUserIdCol = false;
$colRes = @$conn->query("SHOW COLUMNS FROM `brokers` LIKE 'user_id'");
if ($colRes && $colRes->num_rows > 0) {
    $hasUserIdCol = true;
}

if ($hasUserIdCol) {
    $sql = "SELECT user_id FROM brokers WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        pnBrokerDeleteRedirect("index.php?error=delete_failed");
    }

    mysqli_stmt_bind_param($stmt, "i", $broker_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $broker = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$broker) {
        pnBrokerDeleteRedirect("index.php?error=broker_not_found");
    }

    $user_id = !empty($broker['user_id']) ? (int) $broker['user_id'] : 0;
} else {
    $chkSql = "SELECT id FROM brokers WHERE id = ? LIMIT 1";
    $chkStmt = mysqli_prepare($conn, $chkSql);
    if (!$chkStmt) {
        pnBrokerDeleteRedirect("index.php?error=delete_failed");
    }
    mysqli_stmt_bind_param($chkStmt, "i", $broker_id);
    mysqli_stmt_execute($chkStmt);
    $chkRes = mysqli_stmt_get_result($chkStmt);
    $foundBroker = mysqli_fetch_assoc($chkRes);
    mysqli_stmt_close($chkStmt);

    if (!$foundBroker) {
        pnBrokerDeleteRedirect("index.php?error=broker_not_found");
    }
}

/*
|--------------------------------------------------------------------------
| DELETE BROKER SAFELY
|--------------------------------------------------------------------------
*/

mysqli_begin_transaction($conn);

try {
    $deleteBrokerSql = "DELETE FROM brokers WHERE id = ? LIMIT 1";
    $delBrokerStmt = mysqli_prepare($conn, $deleteBrokerSql);

    if (!$delBrokerStmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($delBrokerStmt, "i", $broker_id);

    if (!mysqli_stmt_execute($delBrokerStmt)) {
        $err = mysqli_stmt_error($delBrokerStmt);
        mysqli_stmt_close($delBrokerStmt);
        throw new Exception($err);
    }

    mysqli_stmt_close($delBrokerStmt);

    if ($user_id > 0) {
        $deleteUserSql = "DELETE FROM users WHERE id = ? AND LOWER(role) = 'broker' LIMIT 1";
        $delUserStmt = mysqli_prepare($conn, $deleteUserSql);

        if (!$delUserStmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param($delUserStmt, "i", $user_id);

        if (!mysqli_stmt_execute($delUserStmt)) {
            $err = mysqli_stmt_error($delUserStmt);
            mysqli_stmt_close($delUserStmt);
            throw new Exception($err);
        }

        mysqli_stmt_close($delUserStmt);
    }

    mysqli_commit($conn);
    pnBrokerDeleteRedirect("index.php?success=broker_deleted");

} catch (Throwable $err) {
    mysqli_rollback($conn);
    pnBrokerDeleteRedirect("index.php?error=delete_failed");
}