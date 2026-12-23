<?php
/*
|--------------------------------------------------------------------------
| PROPERTY EDIT
|--------------------------------------------------------------------------
| File:
| broker-management-system/properties/edit.php
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);
if (!$conn) {
    die("Database connection is unavailable.");
}

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int) $_GET['id'];

$uploadDir = __DIR__ . '/../uploads/properties/';

if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

$stmt = $conn->prepare("
    SELECT
        id,
        broker_id,
        title,
        property_type,
        category,
        listing_type,
        description,
        price,
        location,
        city,
        bedrooms,
        bathrooms,
        area,
        carpet_area,
        amenities,
        status
    FROM properties
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: index.php?error=property_not_found");
    exit;
}

$property = $result->fetch_assoc();
$stmt->close();

$brokers = [];
$brokerQuery = $conn->query("
    SELECT
        brokers.id,
        users.name
    FROM brokers
    INNER JOIN users ON brokers.user_id = users.id
    ORDER BY users.name ASC
");

if ($brokerQuery) {
    while ($row = $brokerQuery->fetch_assoc()) {
        $brokers[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| DELETE PROPERTY IMAGE
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['delete_image_id'])
) {
    $imageId = (int) $_POST['delete_image_id'];

    $imageStmt = $conn->prepare("
        SELECT image_path
        FROM property_images
        WHERE id = ?
        AND property_id = ?
        LIMIT 1
    ");

    $imageStmt->bind_param("ii", $imageId, $id);
    $imageStmt->execute();
    $imageResult = $imageStmt->get_result();

    if ($imageResult->num_rows > 0) {
        $image = $imageResult->fetch_assoc();
        $imageName = basename((string)($image['image_path'] ?? ''));
        $uploadsRoot = realpath($uploadDir);
        $fullImagePath = ($imageName !== '' && $uploadsRoot) ? realpath($uploadsRoot . DIRECTORY_SEPARATOR . $imageName) : false;

        if ($fullImagePath && $uploadsRoot && strpos($fullImagePath, $uploadsRoot) === 0 && is_file($fullImagePath)) {
            @unlink($fullImagePath);
        }

        $deleteStmt = $conn->prepare("
            DELETE FROM property_images
            WHERE id = ?
            AND property_id = ?
        ");

        $deleteStmt->bind_param("ii", $imageId, $id);
        $deleteStmt->execute();
        $deleteStmt->close();
    }

    $imageStmt->close();
    header("Location: edit.php?id=" . $id . "&success=image_deleted");
    exit;
}

/*
|--------------------------------------------------------------------------
| UPDATE PROPERTY
|--------------------------------------------------------------------------
*/

$error = "";
$allowedStatuses = ['available', 'pending', 'sold', 'rented', 'inactive'];

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    !isset($_POST['delete_image_id'])
) {
    $title         = trim($_POST['title'] ?? '');
    $property_type = trim($_POST['property_type'] ?? '');
    $category      = trim($_POST['category'] ?? '');
    $listing_type  = trim($_POST['listing_type'] ?? 'Sale');
    $description   = trim($_POST['description'] ?? '');
    $price         = trim($_POST['price'] ?? '');
    $location      = trim($_POST['location'] ?? '');
    $city          = trim($_POST['city'] ?? '');
    $bedrooms      = (int) ($_POST['bedrooms'] ?? 0);
    $bathrooms     = (int) ($_POST['bathrooms'] ?? 0);
    $area          = trim($_POST['area'] ?? '');
    $carpet_area   = trim($_POST['carpet_area'] ?? '');
    $amenities     = trim($_POST['amenities'] ?? '');
    $broker_id     = !empty($_POST['broker_id']) ? (int) $_POST['broker_id'] : null;
    $status        = trim($_POST['status'] ?? 'available');

    if (
        $title === '' ||
        $property_type === '' ||
        $price === '' ||
        $location === '' ||
        $city === ''
    ) {
        $error = "Please fill all required fields.";
    } elseif (!is_numeric($price) || (float)$price < 0) {
        $error = "Please enter a valid property price.";
    } elseif ($bedrooms < 0 || $bathrooms < 0) {
        $error = "Bedrooms and bathrooms cannot be negative.";
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $error = "Invalid property status.";
    } else {
        $priceVal = (float) $price;

        if ($broker_id !== null) {
            $stmt = $conn->prepare("
                UPDATE properties
                SET
                    broker_id = ?,
                    title = ?,
                    property_type = ?,
                    category = ?,
                    listing_type = ?,
                    description = ?,
                    price = ?,
                    location = ?,
                    city = ?,
                    bedrooms = ?,
                    bathrooms = ?,
                    area = ?,
                    carpet_area = ?,
                    amenities = ?,
                    status = ?
                WHERE id = ?
            ");

            if ($stmt) {
                $stmt->bind_param(
                    "isssssdssiissssi",
                    $broker_id,
                    $title,
                    $property_type,
                    $category,
                    $listing_type,
                    $description,
                    $priceVal,
                    $location,
                    $city,
                    $bedrooms,
                    $bathrooms,
                    $area,
                    $carpet_area,
                    $amenities,
                    $status,
                    $id
                );
            }
        } else {
            $stmt = $conn->prepare("
                UPDATE properties
                SET
                    broker_id = NULL,
                    title = ?,
                    property_type = ?,
                    category = ?,
                    listing_type = ?,
                    description = ?,
                    price = ?,
                    location = ?,
                    city = ?,
                    bedrooms = ?,
                    bathrooms = ?,
                    area = ?,
                    carpet_area = ?,
                    amenities = ?,
                    status = ?
                WHERE id = ?
            ");

            if ($stmt) {
                $stmt->bind_param(
                    "sssssdssiissssi",
                    $title,
                    $property_type,
                    $category,
                    $listing_type,
                    $description,
                    $priceVal,
                    $location,
                    $city,
                    $bedrooms,
                    $bathrooms,
                    $area,
                    $carpet_area,
                    $amenities,
                    $status,
                    $id
                );
            }
        }

        if ($stmt && $stmt->execute()) {
            $stmt->close();

            if (
                isset($_FILES['property_images']) &&
                isset($_FILES['property_images']['name']) &&
                is_array($_FILES['property_images']['name'])
            ) {
                $allowedTypes = [
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                    'image/gif'
                ];

                $totalImages = count($_FILES['property_images']['name']);

                for ($i = 0; $i < $totalImages; $i++) {
                    if (($_FILES['property_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        continue;
                    }

                    $tmpName      = $_FILES['property_images']['tmp_name'][$i] ?? '';
                    $originalName = $_FILES['property_images']['name'][$i] ?? '';
                    $fileSize     = (int)($_FILES['property_images']['size'][$i] ?? 0);

                    if ($tmpName === '' || $fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
                        continue;
                    }

                    $finfo = @finfo_open(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo ? @finfo_file($finfo, $tmpName) : '';
                    if ($finfo) {
                        @finfo_close($finfo);
                    }

                    if (!in_array($mimeType, $allowedTypes, true)) {
                        continue;
                    }

                    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    $newFileName = 'property_' . $id . '_' . time() . '_' . bin2hex(random_bytes(5)) . '.' . $extension;
                    $destination = $uploadDir . $newFileName;

                    if (move_uploaded_file($tmpName, $destination)) {
                        $imagePath = 'uploads/properties/' . $newFileName;
                        $imageStmt = $conn->prepare("
                            INSERT INTO property_images
                            (
                                property_id,
                                image_path
                            )
                            VALUES (?, ?)
                        ");

                        if ($imageStmt) {
                            $imageStmt->bind_param("is", $id, $imagePath);
                            $imageStmt->execute();
                            $imageStmt->close();
                        }
                    }
                }
            }

            header("Location: index.php?success=property_updated");
            exit;
        } else {
            $error = "Unable to update property. Please try again.";
            if ($stmt) {
                $stmt->close();
            }
        }
    }
}

$propertyImages = [];
$imageQuery = $conn->prepare("
    SELECT
        id,
        image_path,
        created_at
    FROM property_images
    WHERE property_id = ?
    ORDER BY id DESC
");

if ($imageQuery) {
    $imageQuery->bind_param("i", $id);
    $imageQuery->execute();
    $imageResult = $imageQuery->get_result();

    while ($row = $imageResult->fetch_assoc()) {
        $propertyImages[] = $row;
    }

    $imageQuery->close();
}

$imageDeletedNotice = (isset($_GET['success']) && $_GET['success'] === 'image_deleted');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Property | PrimeNest Realty</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            font-size: 18px;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, Arial, Helvetica, sans-serif;
            background: #faf9f6;
            color: #0f172a;
            font-size: 1.05rem;
            line-height: 1.65;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .page {
            width: 100%;
            max-width: 100%;
            padding: 32px clamp(18px, 3.5vw, 48px) 54px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .top-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .back-history-btn {
            padding: 10px 16px;
            border-radius: 9px;
            border: 1px solid rgba(197, 155, 39, 0.35);
            background: #fff;
            color: #0b192c;
            font-weight: 700;
            font-size: 0.96rem;
            cursor: pointer;
        }

        .back-history-btn:hover {
            background: #0b192c;
            color: #fff;
        }

        .header h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            margin: 0 0 4px;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            color: #0b192c;
        }

        .header p {
            margin: 0;
            color: #475569;
            font-size: 1.02rem;
        }

        .card {
            background: #ffffff;
            border: 1px solid rgba(197, 155, 39, 0.25);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 8px 26px rgba(11, 25, 44, 0.05);
            margin-bottom: 24px;
            width: 100%;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 7px;
            color: #1e293b;
        }

        input, select, textarea {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 1.02rem;
            outline: none;
            background: #fdfcfb;
            color: #0f172a;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .actions {
            margin-top: 28px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            border-radius: 10px;
            padding: 13px 22px;
            cursor: pointer;
            font-size: 1.02rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #0b192c;
        }

        .btn-secondary:hover {
            background: #cbd5e1;
        }

        .btn-danger {
            background: #dc2626;
            color: white;
            padding: 9px 14px;
            font-size: 0.92rem;
        }

        .btn-danger:hover {
            background: #b91c1c;
        }

        .alert {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .alert-ok {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .upload-box {
            border: 2px dashed rgba(197, 155, 39, 0.45);
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            background: #faf9f6;
        }

        .upload-box p {
            margin: 0 0 10px;
            color: #475569;
            font-size: 1rem;
            font-weight: 600;
        }

        .upload-box input {
            border: none;
            padding: 8px;
            background: transparent;
        }

        .photo-title {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 1.75rem;
            font-weight: 800;
            margin: 0 0 16px;
            color: #0b192c;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
            gap: 18px;
        }

        .photo-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
        }

        .photo-card img {
            width: 100%;
            height: 210px;
            object-fit: cover;
            display: block;
            background: #f1f5f9;
        }

        .photo-actions {
            padding: 12px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .photo-name {
            font-size: 0.94rem;
            color: #475569;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .no-photos {
            padding: 28px;
            text-align: center;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            color: #475569;
            font-size: 1.02rem;
        }

        .help-text {
            margin-top: 8px;
            font-size: 0.94rem;
            color: #64748b;
        }

        .partners-strip {
            background: #ffffff;
            border: 1px solid rgba(197, 155, 39, 0.28);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
        }

        .partner-item strong {
            display: block;
            color: #0b192c;
            font-size: 1.12rem;
            font-weight: 800;
        }

        .partner-item small {
            display: block;
            color: #475569;
            margin: 4px 0 6px;
            font-size: 0.95rem;
        }

        .partner-item a {
            color: #9a7414;
            font-weight: 700;
            font-size: 1.02rem;
        }
    </style>
</head>
<body>

<div class="page">
    <div class="top-bar">
        <div class="top-left">
            <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
            <div class="header">
                <h1>Edit Property</h1>
                <p>Update property information and manage property photos.</p>
            </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="index.php" class="btn btn-secondary">Properties List</a>
            <a href="../admin/dashboard.php" class="btn btn-secondary">Dashboard</a>
        </div>
    </div>

    <?php if ($imageDeletedNotice): ?>
        <div class="alert-ok">Property photo deleted successfully.</div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="title">Property Title *</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?= e($property['title'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="property_type">Property Type *</label>
                    <select id="property_type" name="property_type" required>
                        <option value="">Select Property Type</option>
                        <?php foreach (['Residential', 'Commercial', 'Plot/Land', 'Industrial', 'House', 'Flat', 'Villa', 'Plot', 'Office', 'Shop'] as $pt): ?>
                            <option value="<?= e($pt) ?>" <?= (($property['property_type'] ?? '') === $pt) ? 'selected' : '' ?>>
                                <?= e($pt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <input
                        type="text"
                        id="category"
                        name="category"
                        value="<?= e($property['category'] ?? '') ?>"
                        placeholder="e.g. Apartment, Villa, House, Office"
                    >
                </div>

                <div class="form-group">
                    <label for="listing_type">Listing Type</label>
                    <select id="listing_type" name="listing_type">
                        <?php foreach (['Sale', 'Rent', 'Lease'] as $lt): ?>
                            <option value="<?= e($lt) ?>" <?= (($property['listing_type'] ?? 'Sale') === $lt) ? 'selected' : '' ?>>
                                <?= e($lt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="price">Price (₹) *</label>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        step="0.01"
                        min="0"
                        value="<?= e($property['price'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="location">Location *</label>
                    <input
                        type="text"
                        id="location"
                        name="location"
                        value="<?= e($property['location'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="city">City *</label>
                    <input
                        type="text"
                        id="city"
                        name="city"
                        value="<?= e($property['city'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="broker_id">Assigned Broker</label>
                    <select id="broker_id" name="broker_id">
                        <option value="">Not Assigned</option>
                        <?php foreach ($brokers as $broker): ?>
                            <option
                                value="<?= (int) $broker['id'] ?>"
                                <?= ((int)($property['broker_id'] ?? 0) === (int)$broker['id']) ? 'selected' : '' ?>
                            >
                                <?= e($broker['name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="bedrooms">Bedrooms</label>
                    <input
                        type="number"
                        id="bedrooms"
                        name="bedrooms"
                        min="0"
                        value="<?= (int)($property['bedrooms'] ?? 0) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="bathrooms">Bathrooms</label>
                    <input
                        type="number"
                        id="bathrooms"
                        name="bathrooms"
                        min="0"
                        value="<?= (int)($property['bathrooms'] ?? 0) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="area">Area (sq. ft.)</label>
                    <input
                        type="text"
                        id="area"
                        name="area"
                        value="<?= e($property['area'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="carpet_area">Carpet Area</label>
                    <input
                        type="text"
                        id="carpet_area"
                        name="carpet_area"
                        value="<?= e($property['carpet_area'] ?? '') ?>"
                        placeholder="e.g. 1150 sq.ft"
                    >
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="available" <?= ($property['status'] ?? '') === 'available' ? 'selected' : '' ?>>Available</option>
                        <option value="pending" <?= ($property['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="sold" <?= ($property['status'] ?? '') === 'sold' ? 'selected' : '' ?>>Sold</option>
                        <option value="rented" <?= ($property['status'] ?? '') === 'rented' ? 'selected' : '' ?>>Rented</option>
                        <option value="inactive" <?= ($property['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="form-group full">
                    <label for="amenities">Amenities (comma separated)</label>
                    <input
                        type="text"
                        id="amenities"
                        name="amenities"
                        value="<?= e($property['amenities'] ?? '') ?>"
                        placeholder="e.g. Garden, Parking, Club House, Lift, Security"
                    >
                </div>

                <div class="form-group full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?= e($property['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div style="margin-top:26px;">
                <h2 class="photo-title">Property Photos</h2>
                <div class="upload-box">
                    <p>Select one or multiple property photos</p>
                    <input
                        type="file"
                        name="property_images[]"
                        accept="image/jpeg,image/png,image/webp,image/gif"
                        multiple
                    >
                    <div class="help-text">JPG, PNG, WEBP or GIF — maximum 5 MB per image.</div>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Update Property</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 class="photo-title">Existing Property Photos</h2>

        <?php if (count($propertyImages) > 0): ?>
            <div class="photo-grid">
                <?php foreach ($propertyImages as $image): ?>
                    <div class="photo-card">
                        <img
                            src="../<?= e(ltrim((string)($image['image_path'] ?? ''), '/')) ?>"
                            alt="Property Photo"
                        >
                        <div class="photo-actions">
                            <span class="photo-name"><?= e(basename((string)($image['image_path'] ?? ''))) ?></span>
                            <form method="POST" onsubmit="return confirm('Delete this property photo?');">
                                <input type="hidden" name="delete_image_id" value="<?= (int)($image['id'] ?? 0) ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-photos">No property photos uploaded yet.</div>
        <?php endif; ?>
    </div>

    <div class="partners-strip">
        <?php foreach ($partners as $p): ?>
            <?php $cleanPhone = preg_replace('/\D+/', '', (string)($p["raw"] ?? $p["phone"] ?? "")); ?>
            <div class="partner-item">
                <strong><?= e($p["name"] ?? "") ?></strong>
                <small><?= e($p["role"] ?? "") ?></small>
                <a href="tel:<?= e($cleanPhone) ?>">📞 <?= e($p["phone"] ?? "") ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>