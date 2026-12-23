<?php
/*
|--------------------------------------------------------------------------
| PROPERTY DELETE
|--------------------------------------------------------------------------
| File:
| broker-management-system/properties/delete.php
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    if (!headers_sent()) {
        header("Location: ../admin/login.php");
        exit;
    }
    echo '<script>window.location.replace("../admin/login.php");</script>';
    exit;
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

function pnPropDeleteRedirect(string $url): never {
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    }
    echo '<meta http-equiv="refresh" content="0;url=' . e($url) . '" />';
    echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
    exit;
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

/*
|--------------------------------------------------------------------------
| GET PROPERTY ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    pnPropDeleteRedirect("index.php?error=invalid_property_id");
}

$id = (int) $_GET['id'];

if ($id <= 0 || !$conn) {
    pnPropDeleteRedirect("index.php?error=invalid_property_id");
}

/*
|--------------------------------------------------------------------------
| CHECK PROPERTY EXISTS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT id
    FROM properties
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    pnPropDeleteRedirect("index.php?error=property_delete_failed");
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    pnPropDeleteRedirect("index.php?error=property_not_found");
}

$stmt->close();

/*
|--------------------------------------------------------------------------
| COLLECT PROPERTY IMAGES BEFORE DELETE
|--------------------------------------------------------------------------
*/

$imageFiles = [];

$imgSelect = $conn->prepare("
    SELECT image_path
    FROM property_images
    WHERE property_id = ?
");

if ($imgSelect) {
    $imgSelect->bind_param("i", $id);
    $imgSelect->execute();
    $imgRes = $imgSelect->get_result();

    while ($imgRow = $imgRes->fetch_assoc()) {
        if (!empty($imgRow['image_path'])) {
            $cleanRel = ltrim((string)$imgRow['image_path'], "/\\");
            $cleanRel = preg_replace("#^(\./|\.\./)+#", "", $cleanRel);
            $fullPath = realpath(__DIR__ . "/../" . $cleanRel);
            $uploadsRoot = realpath(__DIR__ . "/../uploads");

            if ($fullPath && $uploadsRoot && strpos($fullPath, $uploadsRoot) === 0 && is_file($fullPath)) {
                $imageFiles[] = $fullPath;
            }
        }
    }
    $imgSelect->close();
}

/*
|--------------------------------------------------------------------------
| DELETE PROPERTY & GALLERY SAFELY
|--------------------------------------------------------------------------
*/

$conn->begin_transaction();

try {
    $imgDelete = $conn->prepare("DELETE FROM property_images WHERE property_id = ?");
    if ($imgDelete) {
        $imgDelete->bind_param("i", $id);
        $imgDelete->execute();
        $imgDelete->close();
    }

    $delStmt = $conn->prepare("DELETE FROM properties WHERE id = ?");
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

    foreach ($imageFiles as $filePath) {
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    pnPropDeleteRedirect("index.php?success=property_deleted");

} catch (Throwable $err) {
    $conn->rollback();
    pnPropDeleteRedirect("index.php?error=property_delete_failed");
}