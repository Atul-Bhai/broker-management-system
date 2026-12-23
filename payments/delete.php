<?php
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

function pnPaymentDeleteRedirect(string $url): never {
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    }
    echo '<meta http-equiv="refresh" content="0;url=' . e($url) . '" />';
    echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
    exit;
}

/*
|--------------------------------------------------------------------------
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["admin_id"])) {
    pnPaymentDeleteRedirect("../admin/login.php");
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!$conn) {
    pnPaymentDeleteRedirect("index.php?error=database_error");
}

/*
|--------------------------------------------------------------------------
| GET & VALIDATE PAYMENT ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    pnPaymentDeleteRedirect("index.php?error=invalid_id");
}

$id = (int) $_GET["id"];

if ($id <= 0) {
    pnPaymentDeleteRedirect("index.php?error=invalid_id");
}

/*
|--------------------------------------------------------------------------
| CHECK PAYMENT EXISTS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT id
    FROM payments
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    pnPaymentDeleteRedirect("index.php?error=database_error");
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    pnPaymentDeleteRedirect("index.php?error=payment_not_found");
}

$stmt->close();

/*
|--------------------------------------------------------------------------
| DELETE PAYMENT SAFELY
|--------------------------------------------------------------------------
*/

$conn->begin_transaction();

try {
    $delStmt = $conn->prepare("
        DELETE FROM payments
        WHERE id = ?
    ");

    if (!$delStmt) {
        throw new Exception("Prepare failed");
    }

    $delStmt->bind_param("i", $id);

    if (!$delStmt->execute()) {
        $delStmt->close();
        throw new Exception("Execute failed");
    }

    $delStmt->close();
    $conn->commit();

    pnPaymentDeleteRedirect("index.php?success=payment_deleted");
} catch (Throwable $err) {
    $conn->rollback();
    pnPaymentDeleteRedirect("index.php?error=delete_failed");
}