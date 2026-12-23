<?php
/*
|--------------------------------------------------------------------------
| PROPERTY MANAGEMENT SYSTEM
| ADD PROPERTY + MULTIPLE PROPERTIES + MULTIPLE PHOTO UPLOAD
|--------------------------------------------------------------------------
|
| File:
| broker-management-system/properties/add.php
|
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

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

/*
|--------------------------------------------------------------------------
| LOAD ACTIVE BROKERS
|--------------------------------------------------------------------------
*/

$brokers = [];

$sql = "
    SELECT
        b.id,
        b.phone,
        u.name
    FROM brokers b
    INNER JOIN users u ON b.user_id = u.id
    WHERE b.status = 'active'
    ORDER BY u.name ASC
";

$result = $conn ? @$conn->query($sql) : false;

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $brokers[] = $row;
    }
}

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| FORM SUBMISSION (SUPPORTS SINGLE OR MULTIPLE PROPERTIES)
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titles        = $_POST['title'] ?? [];
    $propertyTypes = $_POST['property_type'] ?? [];
    $categories    = $_POST['category'] ?? [];
    $listingTypes  = $_POST['listing_type'] ?? [];
    $descriptions  = $_POST['description'] ?? [];
    $prices        = $_POST['price'] ?? [];
    $locations     = $_POST['location'] ?? [];
    $cities        = $_POST['city'] ?? [];
    $bedroomsArr   = $_POST['bedrooms'] ?? [];
    $bathroomsArr  = $_POST['bathrooms'] ?? [];
    $areas         = $_POST['area'] ?? [];
    $carpetAreas   = $_POST['carpet_area'] ?? [];
    $amenitiesArr  = $_POST['amenities'] ?? [];
    $brokerIds     = $_POST['broker_id'] ?? [];
    $statuses      = $_POST['status'] ?? [];

    $rowCount = is_array($titles) ? count($titles) : 0;
    $entries  = [];

    $allowedMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];
    $maxFileSize = 5 * 1024 * 1024; // 5 MB
    $finfo = @new finfo(FILEINFO_MIME_TYPE);

    if ($rowCount === 0) {
        $error = 'Please fill all required fields.';
    }

    for ($idx = 0; $idx < $rowCount && $error === ''; $idx++) {
        $title        = trim((string)($titles[$idx] ?? ''));
        $propertyType = trim((string)($propertyTypes[$idx] ?? ''));
        $category     = trim((string)($categories[$idx] ?? ''));
        $listingType  = trim((string)($listingTypes[$idx] ?? 'Sale'));
        $description  = trim((string)($descriptions[$idx] ?? ''));
        $price        = trim((string)($prices[$idx] ?? ''));
        $location     = trim((string)($locations[$idx] ?? ''));
        $city         = trim((string)($cities[$idx] ?? ''));
        $bedrooms     = trim((string)($bedroomsArr[$idx] ?? ''));
        $bathrooms    = trim((string)($bathroomsArr[$idx] ?? ''));
        $area         = trim((string)($areas[$idx] ?? ''));
        $carpetArea   = trim((string)($carpetAreas[$idx] ?? ''));
        $amenities    = trim((string)($amenitiesArr[$idx] ?? ''));
        $brokerId     = !empty($brokerIds[$idx]) ? (int)$brokerIds[$idx] : null;
        $status       = trim((string)($statuses[$idx] ?? 'available'));

        $propNum = $idx + 1;

        if (
            $title === '' ||
            $propertyType === '' ||
            $price === '' ||
            $location === '' ||
            $city === '' ||
            $bedrooms === '' ||
            $bathrooms === '' ||
            $area === ''
        ) {
            $error = "Property #{$propNum}: Please fill all required fields.";
            break;
        } elseif (!is_numeric($price) || (float)$price < 0) {
            $error = "Property #{$propNum}: Please enter a valid property price.";
            break;
        } elseif (!is_numeric($bedrooms) || (int)$bedrooms < 0) {
            $error = "Property #{$propNum}: Please enter a valid number of bedrooms.";
            break;
        } elseif (!is_numeric($bathrooms) || (int)$bathrooms < 0) {
            $error = "Property #{$propNum}: Please enter a valid number of bathrooms.";
            break;
        } elseif (!is_numeric($area) || (float)$area <= 0) {
            $error = "Property #{$propNum}: Please enter a valid area.";
            break;
        } elseif (!in_array($status, ['available', 'pending', 'sold'], true)) {
            $error = "Property #{$propNum}: Invalid property status.";
            break;
        }

        $uploadedFiles = [];

        if (
            isset($_FILES['photos']['name'][$idx]) &&
            is_array($_FILES['photos']['name'][$idx]) &&
            !empty($_FILES['photos']['name'][$idx][0])
        ) {
            $photoNames = $_FILES['photos']['name'][$idx];
            $totalPhotos = count($photoNames);

            if ($totalPhotos > 10) {
                $error = "Property #{$propNum}: You can upload maximum 10 photos.";
                break;
            }

            for ($i = 0; $i < $totalPhotos; $i++) {
                if (($_FILES['photos']['error'][$idx][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    $error = "Property #{$propNum}: One of the selected photos could not be uploaded.";
                    break 2;
                }

                $tmpName  = $_FILES['photos']['tmp_name'][$idx][$i] ?? '';
                $fileSize = (int)($_FILES['photos']['size'][$idx][$i] ?? 0);

                if ($tmpName === '' || $fileSize <= 0 || $fileSize > $maxFileSize) {
                    $error = "Property #{$propNum}: Each property photo must be 5 MB or smaller.";
                    break 2;
                }

                $mimeType = $finfo ? @$finfo->file($tmpName) : '';

                if (!in_array($mimeType, $allowedMimeTypes, true)) {
                    $error = "Property #{$propNum}: Only JPG, JPEG, PNG and WEBP photos are allowed.";
                    break 2;
                }

                if (@getimagesize($tmpName) === false) {
                    $error = "Property #{$propNum}: One of the selected files is not a valid image.";
                    break 2;
                }

                $extension = match ($mimeType) {
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    default      => 'jpg'
                };

                $safeName = 'property_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;

                $uploadedFiles[] = [
                    'tmp_name' => $tmpName,
                    'filename' => $safeName
                ];
            }
        }

        $entries[] = [
            'broker_id'      => $brokerId,
            'title'          => $title,
            'property_type'  => $propertyType,
            'category'       => $category,
            'listing_type'   => $listingType,
            'description'    => $description,
            'price'          => (float)$price,
            'location'       => $location,
            'city'           => $city,
            'bedrooms'       => (int)$bedrooms,
            'bathrooms'      => (int)$bathrooms,
            'area'           => (float)$area,
            'carpet_area'    => $carpetArea,
            'amenities'      => $amenities,
            'status'         => $status,
            'uploaded_files' => $uploadedFiles,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT PROPERTY / MULTIPLE PROPERTIES
    |--------------------------------------------------------------------------
    */

    if ($error === '' && $conn && !empty($entries)) {
        $conn->begin_transaction();
        $savedPhotoPaths = [];

        try {
            $stmt = $conn->prepare("
                INSERT INTO properties
                (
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
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if (!$stmt) {
                throw new Exception('Unable to prepare property query.');
            }

            $uploadDirectory = __DIR__ . '/../uploads/properties/';

            if (!is_dir($uploadDirectory)) {
                if (!@mkdir($uploadDirectory, 0755, true)) {
                    throw new Exception('Unable to create property upload directory.');
                }
            }

            $imageStmt = $conn->prepare("
                INSERT INTO property_images
                (
                    property_id,
                    image_path
                )
                VALUES (?, ?)
            ");

            if (!$imageStmt) {
                throw new Exception('Unable to prepare image query.');
            }

            foreach ($entries as $entry) {
                $stmt->bind_param(
                    "isssssdssiidsss",
                    $entry['broker_id'],
                    $entry['title'],
                    $entry['property_type'],
                    $entry['category'],
                    $entry['listing_type'],
                    $entry['description'],
                    $entry['price'],
                    $entry['location'],
                    $entry['city'],
                    $entry['bedrooms'],
                    $entry['bathrooms'],
                    $entry['area'],
                    $entry['carpet_area'],
                    $entry['amenities'],
                    $entry['status']
                );

                if (!$stmt->execute()) {
                    throw new Exception('Unable to save property: ' . $stmt->error);
                }

                $propertyId = $conn->insert_id;

                foreach ($entry['uploaded_files'] as $photo) {
                    $destination = $uploadDirectory . $photo['filename'];

                    if (!move_uploaded_file($photo['tmp_name'], $destination)) {
                        throw new Exception('Unable to save property photo.');
                    }

                    $imagePath = 'uploads/properties/' . $photo['filename'];
                    $imageStmt->bind_param("is", $propertyId, $imagePath);

                    if (!$imageStmt->execute()) {
                        throw new Exception('Unable to save property photo information.');
                    }

                    $savedPhotoPaths[] = $destination;
                }
            }

            $stmt->close();
            $imageStmt->close();

            $conn->commit();
            header("Location: index.php?success=property_added");
            exit;

        } catch (Throwable $err) {
            $conn->rollback();
            foreach ($savedPhotoPaths as $savedPhoto) {
                if (is_file($savedPhoto)) {
                    @unlink($savedPhoto);
                }
            }
            $error = $err->getMessage();
        }
    }
}

$displayCount = max(1, is_array($_POST['title'] ?? null) ? count($_POST['title']) : 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Property | PrimeNest Realty</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: 18px;
        }

        html, body {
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

        .layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .sidebar {
            width: 265px;
            flex-shrink: 0;
            background: linear-gradient(180deg, #071a3d 0%, #0b192c 100%);
            border-right: 3px solid #c59b27;
            color: white;
            padding: 28px 18px;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 30px;
            font-weight: 800;
        }

        .logo span {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            letter-spacing: 3px;
            color: #fde68a;
            font-weight: 800;
        }

        .menu a {
            display: block;
            padding: 13px 16px;
            margin-bottom: 7px;
            border-radius: 9px;
            color: #e2e8f0;
            font-size: 1rem;
            font-weight: 600;
            transition: 0.2s;
        }

        .menu a:hover {
            background: rgba(197, 155, 39, 0.16);
            color: #fde68a;
        }

        .menu a.active {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
            color: #ffffff;
            font-weight: 700;
        }

        .main {
            flex: 1;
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

        .page-header h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            margin-bottom: 4px;
            color: #0b192c;
        }

        .page-header p {
            color: #475569;
            font-size: 1.02rem;
        }

        .card {
            background: white;
            border: 1px solid rgba(197, 155, 39, 0.25);
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 8px 26px rgba(11, 25, 44, 0.05);
            width: 100%;
        }

        .card-title {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 1.75rem;
            font-weight: 800;
            margin-bottom: 22px;
            color: #0b192c;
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

        .property-block + .property-block {
            margin-top: 28px;
            padding-top: 26px;
            border-top: 2px dashed rgba(197, 155, 39, 0.35);
        }

        .block-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .block-label {
            font-weight: 800;
            color: #0b192c;
            font-size: 1.08rem;
        }

        .remove-row-btn {
            border: 1px solid #fca5a5;
            background: #fef2f2;
            color: #991b1b;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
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
            color: #1e293b;
            margin-bottom: 7px;
        }

        label span {
            color: #dc2626;
        }

        input, textarea, select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #fdfcfb;
            color: #0f172a;
            font-size: 1.02rem;
            outline: none;
        }

        input:focus, textarea:focus, select:focus {
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .photo-box {
            background: #faf9f6;
            border: 2px dashed rgba(197, 155, 39, 0.45);
            border-radius: 12px;
            padding: 24px;
            text-align: center;
        }

        .photo-box input {
            border: none;
            padding: 8px;
            background: transparent;
            cursor: pointer;
        }

        .photo-help {
            margin-top: 8px;
            color: #475569;
            font-size: 0.96rem;
            line-height: 1.6;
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
            padding: 13px 24px;
            font-size: 1.02rem;
            font-weight: 700;
            cursor: pointer;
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

        .partners-strip {
            margin-top: 26px;
            background: white;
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

        @media (max-width: 768px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
                border-right: none;
                border-bottom: 3px solid #c59b27;
            }

            .logo {
                margin-bottom: 14px;
            }

            .menu {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
            }

            .menu a {
                margin-bottom: 0;
                padding: 8px 12px;
                font-size: 0.94rem;
            }
        }
    </style>
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <div class="logo">
            <h1>PrimeNest</h1>
            <span>REALTY</span>
        </div>

        <nav class="menu">
            <a href="../admin/dashboard.php">Dashboard</a>
            <a href="../client/index.php">Clients</a>
            <a href="../broker/index.php">Brokers</a>
            <a href="index.php" class="active">Properties</a>
            <a href="../appointments/index.php">Appointments</a>
            <a href="../deals/index.php">Deals</a>
            <a href="../payments/index.php">Payments</a>
            <a href="../reports/index.php">Reports</a>
            <a href="../index.php">Website Home</a>
        </nav>
    </aside>

    <main class="main">
        <div class="top-bar">
            <div class="top-left">
                <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
                <div class="page-header">
                    <h2>Add Property</h2>
                    <p>Create one or multiple properties and upload property photos.</p>
                </div>
            </div>
            <a href="../properties.php" class="btn btn-secondary">View Public Listing →</a>
        </div>

        <div class="card">
            <div class="card-title">Property Information</div>

            <?php if ($error !== ''): ?>
                <div class="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" id="propertyForm">
                <div id="propertyBlocks">
                    <?php for ($k = 0; $k < $displayCount; $k++): ?>
                        <?php
                            $valTitle        = $_POST['title'][$k] ?? '';
                            $valType         = $_POST['property_type'][$k] ?? '';
                            $valCategory     = $_POST['category'][$k] ?? '';
                            $valListingType  = $_POST['listing_type'][$k] ?? 'Sale';
                            $valPrice        = $_POST['price'][$k] ?? '';
                            $valLocation     = $_POST['location'][$k] ?? '';
                            $valCity         = $_POST['city'][$k] ?? '';
                            $valBedrooms     = $_POST['bedrooms'][$k] ?? '';
                            $valBathrooms    = $_POST['bathrooms'][$k] ?? '';
                            $valArea         = $_POST['area'][$k] ?? '';
                            $valCarpetArea   = $_POST['carpet_area'][$k] ?? '';
                            $valBrokerId     = $_POST['broker_id'][$k] ?? '';
                            $valStatus       = $_POST['status'][$k] ?? 'available';
                            $valAmenities    = $_POST['amenities'][$k] ?? '';
                            $valDescription  = $_POST['description'][$k] ?? '';
                        ?>
                        <div class="property-block" data-index="<?= $k ?>">
                            <div class="block-header">
                                <span class="block-label">Property #<?= $k + 1 ?></span>
                                <?php if ($k > 0): ?>
                                    <button type="button" class="remove-row-btn" onclick="removePropertyBlock(this)">Remove</button>
                                <?php endif; ?>
                            </div>

                            <div class="form-grid">
                                <div class="form-group full">
                                    <label>Property Title <span>*</span></label>
                                    <input
                                        type="text"
                                        name="title[]"
                                        placeholder="Enter property title"
                                        value="<?= e($valTitle) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Property Type <span>*</span></label>
                                    <input
                                        type="text"
                                        name="property_type[]"
                                        placeholder="e.g. Residential, Commercial, Plot/Land"
                                        value="<?= e($valType) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Category</label>
                                    <input
                                        type="text"
                                        name="category[]"
                                        placeholder="e.g. Apartment, Villa, House, Office"
                                        value="<?= e($valCategory) ?>"
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Listing Type</label>
                                    <select name="listing_type[]">
                                        <?php foreach (['Sale', 'Rent', 'Lease'] as $lt): ?>
                                            <option value="<?= e($lt) ?>" <?= ($valListingType === $lt) ? 'selected' : '' ?>>
                                                <?= e($lt) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Price (₹) <span>*</span></label>
                                    <input
                                        type="number"
                                        name="price[]"
                                        placeholder="Enter property price"
                                        min="0"
                                        step="0.01"
                                        value="<?= e($valPrice) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Location <span>*</span></label>
                                    <input
                                        type="text"
                                        name="location[]"
                                        placeholder="e.g. Vesu, Adajan"
                                        value="<?= e($valLocation) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>City <span>*</span></label>
                                    <input
                                        type="text"
                                        name="city[]"
                                        placeholder="e.g. Surat"
                                        value="<?= e($valCity) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Bedrooms <span>*</span></label>
                                    <input
                                        type="number"
                                        name="bedrooms[]"
                                        min="0"
                                        placeholder="e.g. 3"
                                        value="<?= e($valBedrooms) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Bathrooms <span>*</span></label>
                                    <input
                                        type="number"
                                        name="bathrooms[]"
                                        min="0"
                                        placeholder="e.g. 2"
                                        value="<?= e($valBathrooms) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Area (sq.ft.) <span>*</span></label>
                                    <input
                                        type="number"
                                        name="area[]"
                                        min="1"
                                        step="0.01"
                                        placeholder="e.g. 1450"
                                        value="<?= e($valArea) ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Carpet Area</label>
                                    <input
                                        type="text"
                                        name="carpet_area[]"
                                        placeholder="e.g. 1150 sq.ft"
                                        value="<?= e($valCarpetArea) ?>"
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Assigned Broker</label>
                                    <select name="broker_id[]">
                                        <option value="">-- Not Assigned --</option>
                                        <?php foreach ($brokers as $broker): ?>
                                            <option
                                                value="<?= (int)$broker['id'] ?>"
                                                <?= ($valBrokerId !== '' && (int)$valBrokerId === (int)$broker['id']) ? 'selected' : '' ?>
                                            >
                                                <?= e($broker['name'] ?? '') ?>
                                                <?php if (!empty($broker['phone'])): ?>
- <?= e($broker['phone']) ?>
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Status <span>*</span></label>
                                    <select name="status[]" required>
                                        <option value="available" <?= ($valStatus === 'available') ? 'selected' : '' ?>>Available</option>
                                        <option value="pending" <?= ($valStatus === 'pending') ? 'selected' : '' ?>>Pending</option>
                                        <option value="sold" <?= ($valStatus === 'sold') ? 'selected' : '' ?>>Sold</option>
                                    </select>
                                </div>

                                <div class="form-group full">
                                    <label>Amenities (comma separated)</label>
                                    <input
                                        type="text"
                                        name="amenities[]"
                                        placeholder="e.g. Garden, Parking, Club House, Lift, Security"
                                        value="<?= e($valAmenities) ?>"
                                    >
                                </div>

                                <div class="form-group full">
                                    <label>Description</label>
                                    <textarea
                                        name="description[]"
                                        placeholder="Enter property description..."
                                    ><?= e($valDescription) ?></textarea>
                                </div>

                                <div class="form-group full">
                                    <label>Property Photos</label>
                                    <div class="photo-box">
                                        <input
                                            type="file"
                                            name="photos[<?= $k ?>][]"
                                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                            multiple
                                        >
                                        <div class="photo-help">
                                            You can select up to <strong>10 photos</strong>.<br>
                                            JPG, JPEG, PNG and WEBP only. Maximum <strong>5 MB</strong> per photo.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-secondary" onclick="addPropertyBlock()">+ Add Another Property</button>
                    <button type="submit" class="btn btn-primary">Save Property</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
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
    </main>
</div>

<script>
function reindexPropertyBlocks() {
    const blocks = document.querySelectorAll('#propertyBlocks .property-block');
    blocks.forEach((block, index) => {
        block.dataset.index = index;
        const label = block.querySelector('.block-label');
        if (label) {
            label.textContent = 'Property #' + (index + 1);
        }
        const fileInput = block.querySelector('input[type="file"]');
        if (fileInput) {
            fileInput.name = 'photos[' + index + '][]';
        }
    });
}

function addPropertyBlock() {
    const container = document.getElementById('propertyBlocks');
    const firstBlock = container.querySelector('.property-block');
    if (!firstBlock) return;

    const clone = firstBlock.cloneNode(true);

    clone.querySelectorAll('input, textarea, select').forEach((el) => {
        if (el.type === 'file') {
            el.value = '';
        } else if (el.tagName === 'SELECT') {
            if (el.name.startsWith('listing_type')) {
                el.value = 'Sale';
            } else if (el.name.startsWith('status')) {
                el.value = 'available';
            } else {
                el.selectedIndex = 0;
            }
        } else {
            el.value = '';
        }
    });

    const header = clone.querySelector('.block-header');
    if (header && !header.querySelector('.remove-row-btn')) {
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'remove-row-btn';
        removeBtn.textContent = 'Remove';
        removeBtn.onclick = function() {
            removePropertyBlock(removeBtn);
        };
        header.appendChild(removeBtn);
    }

    container.appendChild(clone);
    reindexPropertyBlocks();
}

function removePropertyBlock(btn) {
    const container = document.getElementById('propertyBlocks');
    const blocks = container.querySelectorAll('.property-block');
    if (blocks.length <= 1) return;
    const block = btn.closest('.property-block');
    if (block) {
        block.remove();
        reindexPropertyBlocks();
    }
}
</script>

</body>
</html>