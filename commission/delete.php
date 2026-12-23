<?php
/*
|--------------------------------------------------------------------------
| COMMISSION DELETE
|--------------------------------------------------------------------------
| File:
| broker-management-system/commissions/delete.php
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

function pnCommissionDeleteRedirect(string $url): never {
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
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['admin_id'])) {
    pnCommissionDeleteRedirect("../admin/login.php");
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!$conn) {
    pnCommissionDeleteRedirect("index.php?error=database_error");
}

/*
|--------------------------------------------------------------------------
| VALIDATE ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    pnCommissionDeleteRedirect("index.php?error=invalid_id");
}

$id = (int) $_GET['id'];

if ($id <= 0) {
    pnCommissionDeleteRedirect("index.php?error=invalid_id");
}

/*
|--------------------------------------------------------------------------
| CHECK COMMISSION EXISTS
|--------------------------------------------------------------------------
*/

$check = $conn->prepare("
    SELECT id
    FROM commissions
    WHERE id = ?
    LIMIT 1
");

if (!$check) {
    pnCommissionDeleteRedirect("index.php?error=database_error");
}

$check->bind_param("i", $id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows === 0) {
    $check->close();
    pnCommissionDeleteRedirect("index.php?error=commission_not_found");
}

$check->close();

/*
|--------------------------------------------------------------------------
| DELETE COMMISSION SAFELY
|--------------------------------------------------------------------------
*/

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("
        DELETE FROM commissions
        WHERE id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception("Prepare failed");
    }

    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        $stmt->close();
        throw new Exception("Execute failed");
    }

    $stmt->close();
    $conn->commit();

    pnCommissionDeleteRedirect("index.php?success=commission_deleted");
} catch (Throwable $err) {
    $conn->rollback();
    pnCommissionDeleteRedirect("index.php?error=commission_delete_failed");
}