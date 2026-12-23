<?php
/*
|--------------------------------------------------------------------------
| DEAL DELETE
|--------------------------------------------------------------------------
| File:
| broker-management-system/deals/delete.php
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function pnDealDeleteRedirect(string $url): never {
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
    pnDealDeleteRedirect("../admin/login.php");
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
    pnDealDeleteRedirect("index.php?error=database_error");
}

/*
|--------------------------------------------------------------------------
| GET & VALIDATE DEAL ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    pnDealDeleteRedirect("index.php?error=invalid_deal");
}

$id = (int) $_GET['id'];

if ($id <= 0) {
    pnDealDeleteRedirect("index.php?error=invalid_deal");
}

/*
|--------------------------------------------------------------------------
| CHECK DEAL EXISTS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT id
    FROM deals
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    pnDealDeleteRedirect("index.php?error=database_error");
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    pnDealDeleteRedirect("index.php?error=deal_not_found");
}

$stmt->close();

/*
|--------------------------------------------------------------------------
| DELETE DEAL SAFELY
|--------------------------------------------------------------------------
*/

$conn->begin_transaction();

try {
    $delStmt = $conn->prepare("
        DELETE FROM deals
        WHERE id = ?
        LIMIT 1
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

    pnDealDeleteRedirect("index.php?success=deal_deleted");
} catch (Throwable $err) {
    $conn->rollback();
    pnDealDeleteRedirect("index.php?error=delete_failed");
}