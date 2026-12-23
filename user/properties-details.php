<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261202';

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('formatInr')) {
    function formatInr($amount, int $decimals = 0): string {
        if (!is_numeric($amount)) {
            return e((string)$amount);
        }
        $num = (float)$amount;
        if ($num >= 10000000) {
            return "₹" . number_format($num / 10000000, 2) . " Cr";
        } elseif ($num >= 100000) {
            return "₹" . number_format($num / 100000, 2) . " Lac";
        }
        return "₹" . number_format($num, $decimals, ".", ",");
    }
}

$hasUserSession  = isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
$hasAdminSession = isset($_SESSION["admin_id"]) && (int)$_SESSION["admin_id"] > 0;
$currentRole     = strtolower(trim((string)($_SESSION["user_role"] ?? "")));

if (!$hasUserSession && !$hasAdminSession) {
    header("Location: ../auth/login.php");
    exit;
}

if ($hasUserSession && !$hasAdminSession && !in_array($currentRole, ["client", "user", "broker"], true)) {
    header("Location: ../auth/login.php");
    exit;
}

$loggedInUserId = $hasUserSession ? (int)$_SESSION["user_id"] : 0;

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

$successMessage = "";
$errorMessage = "";

if (isset($_GET["enquiry"]) && $_GET["enquiry"] === "sent") {
    $successMessage = "Your enquiry has been sent successfully. The broker will contact you soon.";
}

$clientId = 0;

if ($loggedInUserId > 0) {
    $clientSql = "SELECT id FROM clients WHERE user_id = ? LIMIT 1";
    $clientStmt = $conn->prepare($clientSql);

    if (!$clientStmt) {
        die("Database error: Unable to identify client.");
    }

    $clientStmt->bind_param("i", $loggedInUserId);
    $clientStmt->execute();
    $clientResult = $clientStmt->get_result();

    if ($clientResult->num_rows > 0) {
        $clientRow = $clientResult->fetch_assoc();
        $clientId = (int) $clientRow["id"];
    }
    $clientStmt->close();

    if ($clientId <= 0) {
        $createClientSql = "INSERT INTO clients (user_id) VALUES (?)";
        $createClientStmt = $conn->prepare($createClientSql);

        if (!$createClientStmt) {
            die("Unable to create client profile. Please contact administrator.");
        }

        $createClientStmt->bind_param("i", $loggedInUserId);

        if (!$createClientStmt->execute()) {
            $createClientStmt->close();
            die("Unable to create client profile. Please contact administrator.");
        }

        $clientId = (int) $conn->insert_id;
        $createClientStmt->close();
    }

    if ($clientId <= 0) {
        die("Client profile could not be created. Please contact administrator.");
    }
}

$propertyId = (int) ($_GET["id"] ?? 0);

if ($propertyId <= 0) {
    die("Invalid property ID.");
}

if (empty($_SESSION["property_enquiry_token"])) {
    $_SESSION["property_enquiry_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["property_enquiry_token"];

$sql = "SELECT * FROM properties WHERE id = ? LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error.");
}

$stmt->bind_param("i", $propertyId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $stmt->close();
    die("Property not found.");
}

$property = $result->fetch_assoc();
$stmt->close();

$title        = $property["title"] ?? "Property";
$price        = $property["price"] ?? null;
$brokerId     = $property["broker_id"] ?? null;
$city         = $property["city"] ?? "";
$location     = $property["location"] ?? "";
$description  = $property["description"] ?? "No description available for this property.";
$propertyType = $property["property_type"] ?? "";
$category     = $property["category"] ?? "";
$listingType  = $property["listing_type"] ?? "";
$bedrooms     = $property["bedrooms"] ?? "";
$bathrooms    = $property["bathrooms"] ?? "";
$area         = $property["area"] ?? "";
$carpetArea   = $property["carpet_area"] ?? "";
$amenities    = $property["amenities"] ?? "";
$status       = $property["status"] ?? "Available";

$formattedPrice = "";
if ($price !== null && $price !== "") {
    $formattedPrice = formatInr($price);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postedToken = $_POST["csrf_token"] ?? "";

    if ($clientId <= 0) {
        $errorMessage = "Please sign in with a client or user account to send an enquiry.";
    } elseif (!hash_equals($csrfToken, $postedToken)) {
        $errorMessage = "Security verification failed. Please refresh the page.";
    } else {
        $appointmentDate = trim($_POST["appointment_date"] ?? "");
        $appointmentTime = trim($_POST["appointment_time"] ?? "");
        $purpose         = trim($_POST["purpose"] ?? "");
        $notes           = trim($_POST["notes"] ?? "");

        if ($appointmentDate === "") {
            $errorMessage = "Please select a preferred date.";
        } elseif ($appointmentTime === "") {
            $errorMessage = "Please select a preferred time.";
        } elseif ($purpose === "") {
            $errorMessage = "Please enter your enquiry purpose.";
        } elseif (!$brokerId || (int) $brokerId <= 0) {
            $errorMessage = "This property is not currently assigned to a broker.";
        } else {
            $brokerCheckSql = "SELECT id FROM brokers WHERE id = ? LIMIT 1";
            $brokerCheckStmt = $conn->prepare($brokerCheckSql);

            if (!$brokerCheckStmt) {
                $errorMessage = "Database error while checking broker.";
            } else {
                $brokerCheckStmt->bind_param("i", $brokerId);
                $brokerCheckStmt->execute();
                $brokerCheckResult = $brokerCheckStmt->get_result();

                if ($brokerCheckResult->num_rows !== 1) {
                    $errorMessage = "The assigned broker could not be found.";
                }
                $brokerCheckStmt->close();
            }
        }

        if ($errorMessage === "") {
            $insertSql = "
                INSERT INTO appointments
                (
                    client_id,
                    broker_id,
                    property_id,
                    appointment_date,
                    appointment_time,
                    purpose,
                    status,
                    notes
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    'Scheduled',
                    ?
                )
            ";

            $insertStmt = $conn->prepare($insertSql);

            if (!$insertStmt) {
                $errorMessage = "Unable to create enquiry. Database error.";
            } else {
                $insertStmt->bind_param(
                    "iiissss",
                    $clientId,
                    $brokerId,
                    $propertyId,
                    $appointmentDate,
                    $appointmentTime,
                    $purpose,
                    $notes
                );

                if ($insertStmt->execute()) {
                    $insertStmt->close();
                    $_SESSION["property_enquiry_token"] = bin2hex(random_bytes(32));
                    header("Location: properties-details.php?id=" . $propertyId . "&enquiry=sent");
                    exit;
                } else {
                    $errorMessage = "Unable to send enquiry. " . $insertStmt->error;
                    $insertStmt->close();
                }
            }
        }
    }
}

$gallery = [];
$imageSql = "SELECT id, image_path, created_at FROM property_images WHERE property_id = ? ORDER BY id ASC";
$imageStmt = $conn->prepare($imageSql);

if ($imageStmt) {
    $imageStmt->bind_param("i", $propertyId);
    $imageStmt->execute();
    $imageResult = $imageStmt->get_result();

    while ($imageRow = $imageResult->fetch_assoc()) {
        $gallery[] = $imageRow;
    }
    $imageStmt->close();
}

function propertyImageUrl($path)
{
    $path = trim((string) $path);
    if ($path === "") {
        return "";
    }
    if (preg_match("/^https?:\/\//i", $path)) {
        return $path;
    }
    $path = ltrim($path, "/");
    $path = preg_replace("#^(\./|\.\./)+#", "", $path);
    return "../" . $path;
}

$defaultTypeImages = [
    'Residential' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=85',
    'Commercial'  => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1200&q=85',
    'Plot/Land'   => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1200&q=85',
    'Industrial'  => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=1200&q=85',
];
$fallbackPool = [
    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=85',
    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=1200&q=85',
    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=85',
    'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=85',
    'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1200&q=85',
    'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=85',
    'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1200&q=85',
    'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=1200&q=85',
];

$mainImage = "";
if (!empty($gallery)) {
    $mainImage = propertyImageUrl($gallery[0]["image_path"]);
} elseif (!empty($property["image"])) {
    $mainImage = propertyImageUrl($property["image"]);
}
if ($mainImage === "") {
    $mainImage = $defaultTypeImages[$propertyType] ?? $fallbackPool[$propertyId % count($fallbackPool)];
}

$waInquiryText = urlencode("Hi PrimeNest Realty, I am interested in property: " . $title . ($location ? " (" . $location . ")" : ""));
$amenityChips = !empty($amenities) ? array_filter(array_map("trim", explode(",", $amenities))) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | PrimeNest Realty</title>
<link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
<style>
*, *::before, *::after {
    box-sizing: border-box;
}

html {
    font-size: 15.5px;
}

html, body {
    margin: 0;
    padding: 0;
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    scroll-behavior: smooth;
    font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
    background: #faf9f6;
    color: #0f172a;
    font-size: 0.94rem;
    font-weight: 400;
    line-height: 1.5;
}

/* Headlines & Titles Normal Weight (400) */
h1, h2, h3, h4, .logo h2, .hero-info h1, .price, .feature-value, .partner-card strong {
    font-weight: 400 !important;
    letter-spacing: -0.01em;
}

a {
    text-decoration: none;
    color: inherit;
}

.header {
    position: sticky;
    top: 0;
    z-index: 1000;
    width: 100%;
    background: linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
    color: white;
    padding: 10px clamp(16px, 3vw, 40px);
    border-bottom: 3px solid #c59b27;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.back-history-btn {
    color: white;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(224, 186, 76, 0.45);
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 400;
    cursor: pointer;
}

.back-history-btn:hover {
    background: #c59b27;
    color: #071a3d;
}

.logo h2 {
    margin: 0;
    font-size: 19px;
    line-height: 1.05;
}

.logo span {
    display: block;
    font-size: 9px;
    letter-spacing: 1.8px;
    color: #fde68a;
}

.header-actions {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

.back-btn {
    color: #071a3d;
    background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%);
    padding: 6px 13px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 400;
}

.container {
    width: 100%;
    max-width: 100%;
    padding: 20px clamp(16px, 3vw, 40px) 40px;
}

.breadcrumb {
    margin-bottom: 12px;
    font-size: 0.82rem;
    color: #475569;
}

.breadcrumb a {
    color: #9a7414;
}

.property-box {
    width: 100%;
    background: white;
    border: 1px solid rgba(197, 155, 39, 0.25);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 12px 32px rgba(11, 25, 44, .08);
}

.hero {
    min-height: 320px;
    position: relative;
    display: flex;
    align-items: flex-end;
    overflow: hidden;
    background: linear-gradient(135deg, #071a3d, #13294b);
}

.hero-image {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    cursor: pointer;
    transition: transform .4s ease;
}

.hero:hover .hero-image {
    transform: scale(1.02);
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(transparent 20%, rgba(7, 26, 61, .85));
    z-index: 2;
}

.hero-info {
    position: relative;
    z-index: 5;
    width: 100%;
    padding: 22px 24px;
    color: white;
}

.status {
    display: inline-block;
    background: #16a34a;
    color: white;
    padding: 3px 11px;
    border-radius: 20px;
    font-size: 0.76rem;
    margin-bottom: 7px;
    text-transform: capitalize;
}

.hero-info h1 {
    margin: 0 0 5px;
    font-size: clamp(20px, 2.2vw, 26px);
    line-height: 1.15;
}

.hero-location {
    font-size: 0.88rem;
    color: #fde68a;
}

.content {
    padding: 20px 24px;
}

.top-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 18px;
    flex-wrap: wrap;
}

.price-box {
    background: #faf9f6;
    border: 1px solid rgba(197, 155, 39, 0.45);
    border-left: 4px solid #c59b27;
    border-radius: 12px;
    padding: 12px 16px;
    min-width: 185px;
}

.price-label {
    color: #475569;
    font-size: 0.72rem;
    margin-bottom: 2px;
}

.price {
    color: #0b192c;
    font-size: 1.22rem;
}

.alert {
    padding: 10px 14px;
    border-radius: 10px;
    margin-bottom: 14px;
    font-size: 0.84rem;
}

.alert-success {
    background: #ecfdf5;
    color: #166534;
    border: 1px solid #86efac;
}

.alert-error {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.gallery-section {
    margin-bottom: 20px;
}

.gallery-section h2 {
    margin: 0 0 10px;
    font-size: 1.12rem;
    color: #0b192c;
}

.gallery {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px;
}

.gallery-item {
    border: 1px solid #e2e8f0;
    padding: 0;
    height: 110px;
    border-radius: 10px;
    overflow: hidden;
    cursor: pointer;
    background: #edf2f7;
}

.gallery-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.features {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
    gap: 10px;
    margin-bottom: 20px;
}

.feature {
    background: #faf9f6;
    border: 1px solid rgba(197, 155, 39, 0.25);
    border-radius: 11px;
    padding: 12px;
    text-align: center;
}

.feature-icon { font-size: 20px; margin-bottom: 3px; }
.feature-label { font-size: 0.7rem; color: #475569; text-transform: uppercase; }
.feature-value { font-size: 0.86rem; margin-top: 2px; color: #0b192c; }

.amenities-wrap { display: flex; gap: 7px; flex-wrap: wrap; margin-top: 7px; }
.amenity-pill {
    background: rgba(197, 155, 39, 0.14);
    border: 1px solid rgba(197, 155, 39, 0.35);
    color: #0b192c;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 0.78rem;
}

.section { margin-top: 18px; padding-top: 18px; border-top: 1px solid #e2e8f0; }
.section h2 { margin: 0 0 8px; font-size: 1.12rem; color: #0b192c; }
.description { color: #334155; font-size: 0.86rem; }

.partners-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-top: 8px; }
.partner-card { background: #faf9f6; border: 1px solid rgba(197, 155, 39, 0.28); border-radius: 10px; padding: 12px; }
.partner-card strong { display: block; color: #0b192c; font-size: 0.88rem; }
.partner-card span { display: block; color: #475569; font-size: 0.78rem; margin: 2px 0 5px; }
.partner-card a { color: #9a7414; font-size: 0.82rem; }

.actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 9px; margin-top: 20px; }
.action {
    display: flex; justify-content: center; align-items: center; gap: 6px;
    min-height: 40px; padding: 8px 13px; border-radius: 9px;
    font-size: 0.82rem; font-weight: 400; cursor: pointer; border: none;
}
.primary { background: linear-gradient(135deg, #0b192c 0%, #13294b 100%); color: white; }
.secondary { background: #e2e8f0; color: #0b192c; }
.contact { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: white; }
.whatsapp { background: #16a34a; color: white; }

.modal { display: none; position: fixed; z-index: 5000; inset: 0; background: rgba(7, 26, 61, .78); padding: 16px; overflow: auto; }
.modal.active { display: flex; align-items: center; justify-content: center; }
.modal-box { width: min(540px, 100%); background: white; border-radius: 16px; padding: 20px; position: relative; }
.modal-close { position: absolute; right: 12px; top: 10px; border: none; background: #f1f5f9; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 17px; }
.form-group { margin-bottom: 12px; }
.form-group label { display: block; font-size: 0.8rem; margin-bottom: 4px; color: #1e293b; }
.form-control { width: 100%; padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.84rem; }
.form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 9px; }
.submit-btn { width: 100%; border: none; background: #0b192c; color: white; padding: 10px; border-radius: 9px; font-size: 0.84rem; cursor: pointer; }

.lightbox { display: none; position: fixed; z-index: 6000; inset: 0; background: rgba(0,0,0,.92); align-items: center; justify-content: center; padding: 20px; }
.lightbox.active { display: flex; }
.lightbox img { max-width: 95vw; max-height: 90vh; object-fit: contain; border-radius: 8px; }
.lightbox-close { position: fixed; top: 18px; right: 20px; border: none; background: rgba(255,255,255,.15); color: white; width: 38px; height: 38px; border-radius: 50%; font-size: 18px; cursor: pointer; }
.secure-note { text-align: center; color: #64748b; font-size: 0.78rem; margin-top: 16px; }
</style>
</head>
<body>

<header class="header">
    <div class="header-left">
        <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='properties.php';}">← Back</button>
        <a href="dashboard.php" class="logo">
            <h2>PrimeNest</h2>
            <span>REALTY</span>
        </a>
    </div>

    <div class="header-actions">
        <a href="properties.php" class="back-btn">← Properties</a>
        <a href="appointments.php" class="back-btn">My Appointments</a>
        <a href="dashboard.php" class="back-btn">Dashboard</a>
        <a href="../index.php" class="back-btn">Home</a>
    </div>
</header>

<main class="container">
    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a> / <a href="properties.php">Properties</a> / <?= e($title) ?>
    </div>

    <?php if ($successMessage !== ""): ?>
        <div class="alert alert-success">✅ <?= e($successMessage) ?> <a href="appointments.php">View My Appointments →</a></div>
    <?php endif; ?>

    <?php if ($errorMessage !== ""): ?>
        <div class="alert alert-error">⚠️ <?= e($errorMessage) ?></div>
    <?php endif; ?>

    <div class="property-box">
        <div class="hero">
            <img
                src="<?= e($mainImage) ?>"
                class="hero-image"
                alt="<?= e($title) ?>"
                onclick='openLightbox(<?= json_encode($mainImage) ?>)'
            >
            <div class="hero-overlay"></div>
            <div class="hero-info">
                <div class="status"><?= e($status) ?></div>
                <h1><?= e($title) ?></h1>
                <?php if ($city !== "" || $location !== ""): ?>
                    <div class="hero-location">📍 <?= e($city) ?><?= $location !== "" ? " — " . e($location) : "" ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="content">
            <div class="top-row">
                <div>
                    <h2 style="margin:0 0 3px; font-size:1.15rem; color:#0b192c;">Property Overview</h2>
                    <div style="color:#475569; font-size:0.84rem;">Explore complete property specifications, pricing, and partner contact.</div>
                </div>

                <?php if ($formattedPrice !== ""): ?>
                    <div class="price-box">
                        <div class="price-label">PROPERTY PRICE</div>
                        <div class="price"><?= e($formattedPrice) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($gallery)): ?>
                <div class="gallery-section">
                    <h2>🖼️ Property Gallery</h2>
                    <div class="gallery">
                        <?php foreach ($gallery as $image): ?>
                            <?php $imageUrl = propertyImageUrl($image["image_path"]); ?>
                            <?php if ($imageUrl !== ""): ?>
                                <button type="button" class="gallery-item" onclick='openLightbox(<?= json_encode($imageUrl) ?>)'>
                                    <img src="<?= e($imageUrl) ?>" alt="Property image" loading="lazy">
                                </button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="features">
                <?php if ($propertyType !== ""): ?>
                    <div class="feature"><div class="feature-icon">🏠</div><div class="feature-label">Property Type</div><div class="feature-value"><?= e($propertyType) ?></div></div>
                <?php endif; ?>
                <?php if ($category !== ""): ?>
                    <div class="feature"><div class="feature-icon">🏷️</div><div class="feature-label">Category</div><div class="feature-value"><?= e($category) ?></div></div>
                <?php endif; ?>
                <?php if ($listingType !== ""): ?>
                    <div class="feature"><div class="feature-icon">📌</div><div class="feature-label">Listing</div><div class="feature-value"><?= e($listingType) ?></div></div>
                <?php endif; ?>
                <?php if ($bedrooms !== ""): ?>
                    <div class="feature"><div class="feature-icon">🛏️</div><div class="feature-label">Bedrooms</div><div class="feature-value"><?= e($bedrooms) ?></div></div>
                <?php endif; ?>
                <?php if ($bathrooms !== ""): ?>
                    <div class="feature"><div class="feature-icon">🚿</div><div class="feature-label">Bathrooms</div><div class="feature-value"><?= e($bathrooms) ?></div></div>
                <?php endif; ?>
                <?php if ($area !== ""): ?>
                    <div class="feature"><div class="feature-icon">📐</div><div class="feature-label">Area</div><div class="feature-value"><?= e($area) ?></div></div>
                <?php endif; ?>
                <?php if ($carpetArea !== ""): ?>
                    <div class="feature"><div class="feature-icon">📏</div><div class="feature-label">Carpet Area</div><div class="feature-value"><?= e($carpetArea) ?></div></div>
                <?php endif; ?>
                <div class="feature"><div class="feature-icon">🔐</div><div class="feature-label">Status</div><div class="feature-value"><?= e($status) ?></div></div>
            </div>

            <?php if (!empty($amenityChips)): ?>
                <div class="section">
                    <h2>✨ Amenities</h2>
                    <div class="amenities-wrap">
                        <?php foreach ($amenityChips as $chip): ?>
                            <span class="amenity-pill"><?= e($chip) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($location !== ""): ?>
                <div class="section">
                    <h2>📍 Property Location</h2>
                    <div class="description"><?= nl2br(e($location)) ?></div>
                </div>
            <?php endif; ?>

            <div class="section">
                <h2>📝 About This Property</h2>
                <div class="description"><?= nl2br(e($description)) ?></div>
            </div>

            <div class="section">
                <h2>🤝 Connect With PrimeNest Realty Partners</h2>
                <div class="partners-grid">
                    <?php foreach ($partners as $p): ?>
                        <?php $rawPhone = $p["raw"] ?? preg_replace('/\D+/', '', (string)($p["phone"] ?? "")); ?>
                        <div class="partner-card">
                            <strong><?= e($p["name"] ?? "") ?></strong>
                            <span><?= e($p["role"] ?? "") ?></span>
                            <a href="tel:<?= e($rawPhone) ?>">📞 <?= e($p["phone"] ?? "") ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="actions">
                <a href="properties.php" class="action secondary">← Back to Properties</a>
                <button type="button" class="action contact" onclick="openEnquiryModal()">📞 Book Site Visit</button>
                <button type="button" class="action primary" onclick="openEnquiryModal()">📝 Send Enquiry</button>
                <a href="https://wa.me/919638350798?text=<?= e($waInquiryText) ?>" target="_blank" class="action whatsapp">💬 WhatsApp</a>
            </div>

            <div class="secure-note">🔒 PrimeNest Realty • Secure Client Area</div>
        </div>
    </div>
</main>

<div class="modal" id="enquiryModal">
    <div class="modal-box">
        <button type="button" class="modal-close" onclick="closeEnquiryModal()">×</button>
        <h2 style="margin:0 0 5px; font-size:1.15rem; color:#0b192c;">📞 Contact Broker</h2>
        <div style="color:#475569; font-size:0.84rem; margin-bottom:14px;">Send an enquiry for: <span><?= e($title) ?></span></div>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Preferred Date</label>
                    <input type="date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Preferred Time</label>
                    <input type="time" name="appointment_time" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Enquiry Purpose</label>
                <input type="text" name="purpose" class="form-control" placeholder="Example: Property visit / Price discussion" maxlength="255" required>
            </div>
            <div class="form-group">
                <label>Message / Notes</label>
                <textarea name="notes" class="form-control" rows="3" placeholder="Write your message to the broker..."></textarea>
            </div>
            <button type="submit" class="submit-btn">📤 Send Enquiry to Broker</button>
        </form>
    </div>
</div>

<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <button type="button" class="lightbox-close" onclick="closeLightbox()">×</button>
    <img id="lightboxImage" src="" alt="Property image" onclick="event.stopPropagation()">
</div>

<script>
function openEnquiryModal() {
    document.getElementById("enquiryModal").classList.add("active");
    document.body.style.overflow = "hidden";
}
function closeEnquiryModal() {
    document.getElementById("enquiryModal").classList.remove("active");
    document.body.style.overflow = "";
}
function openLightbox(imageUrl) {
    document.getElementById("lightboxImage").src = imageUrl;
    document.getElementById("lightbox").classList.add("active");
    document.body.style.overflow = "hidden";
}
function closeLightbox() {
    document.getElementById("lightbox").classList.remove("active");
    document.getElementById("lightboxImage").src = "";
    document.body.style.overflow = "";
}
document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        closeEnquiryModal();
        closeLightbox();
    }
});
document.getElementById("enquiryModal").addEventListener("click", function(event) {
    if (event.target === this) {
        closeEnquiryModal();
    }
});
</script>
</body>
</html>