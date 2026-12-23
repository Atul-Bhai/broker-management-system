<?php
/*
|--------------------------------------------------------------------------
| APPOINTMENTS DELETE - PRIMENEST REALTY
|--------------------------------------------------------------------------
| File: appointments/delete.php
| Partners: Atul Baghel (9638350798) | Sumit Sharma (8140189202) | Kanhaiya Patel (88662 57719)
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
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

function pnSafeRedirect(string $url): never
{
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    }

    $safeUrl = e($url);
    echo '<meta http-equiv="refresh" content="0;url=' . $safeUrl . '" />';
    echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
    exit;
}

function redirectWithError(string $error): never
{
    pnSafeRedirect("index.php?error=" . urlencode($error));
}

if (!isset($_SESSION["admin_id"]) && !isset($_SESSION["user_id"])) {
    pnSafeRedirect("../admin/login.php");
}

if (!$conn) {
    redirectWithError("database_error");
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    redirectWithError("invalid_id");
}

$id = (int) $_GET["id"];

if ($id <= 0) {
    redirectWithError("invalid_id");
}

/*
|--------------------------------------------------------------------------
| CHECK APPOINTMENT EXISTS
|--------------------------------------------------------------------------
*/

$stmt = @$conn->prepare("
    SELECT id
    FROM appointments
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    redirectWithError("database_error");
}

$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    $stmt->close();
    redirectWithError("database_error");
}

$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    redirectWithError("not_found");
}

$stmt->close();

/*
|--------------------------------------------------------------------------
| DELETE APPOINTMENT SAFELY
|--------------------------------------------------------------------------
*/

$conn->begin_transaction();

try {
    $delete = @$conn->prepare("
        DELETE FROM appointments
        WHERE id = ?
        LIMIT 1
    ");

    if (!$delete) {
        throw new Exception("Prepare failed");
    }

    $delete->bind_param("i", $id);

    if (!$delete->execute()) {
        $delete->close();
        throw new Exception("Execute failed");
    }

    $deletedRows = $delete->affected_rows;
    $delete->close();

    if ($deletedRows <= 0) {
        throw new Exception("No rows deleted");
    }

    $conn->commit();
} catch (Throwable $err) {
    $conn->rollback();
    redirectWithError("delete_failed");
}

pnSafeRedirect("index.php?deleted=1");