<?php
session_start();
require_once __DIR__ . '/config/database.php';
if (file_exists(__DIR__ . '/config/helpers.php')) {
    require_once __DIR__ . '/config/helpers.php';
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if ($role === '' && $conn && !empty($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $rStmt = @$conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    if ($rStmt) {
        $rStmt->bind_param("i", $uid);
        $rStmt->execute();
        $rRes = $rStmt->get_result();
        if ($rRes && $rRow = $rRes->fetch_assoc()) {
            $role = strtolower(trim((string)($rRow['role'] ?? '')));
            $_SESSION['user_role'] = $role;
        }
        $rStmt->close();
    }
}

$isBrokerOrAdmin = (!empty($_SESSION['admin_id']) || in_array($role, ['broker', 'admin'], true));
if (!$isBrokerOrAdmin) {
    if (!empty($_SESSION['user_id'])) {
        header('Location: user/dashboard.php');
    } else {
        header('Location: auth/login.php');
    }
    exit;
}

function pnPostHasColumn($conn, string $table, string $column): bool {
    if (!$conn) return false;
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeCol   = $conn->real_escape_string($column);
    $res = @$conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
    return (bool)($res && $res->num_rows > 0);
}

function pnPostHasTable($conn, string $table): bool {
    if (!$conn) return false;
    $safeTable = $conn->real_escape_string($table);
    $res = @$conn->query("SHOW TABLES LIKE '{$safeTable}'");
    return (bool)($res && $res->num_rows > 0);
}

$cssPath = __DIR__ . '/assets/css/primenest-style.css';
$cssVer  = file_exists($cssPath) ? (string)filemtime($cssPath) : '20261202';

$msg = '';
$err = '';

$title        = trim($_POST['title'] ?? '');
$location     = trim($_POST['location'] ?? '');
$city         = trim($_POST['city'] ?? 'Surat');
$price        = (float)($_POST['price'] ?? 0);
$propertyType = trim($_POST['property_type'] ?? 'Residential');
$category     = trim($_POST['category'] ?? 'Apartment');
$listingType  = trim($_POST['listing_type'] ?? 'Sale');
$bedrooms     = (int)($_POST['bedrooms'] ?? 2);
$bathrooms    = (int)($_POST['bathrooms'] ?? 2);
$area         = trim($_POST['area'] ?? '');
$description  = trim($_POST['description'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($title === '' || $location === '' || $price <= 0) {
        $err = 'Please enter a valid Title, Location, and Price.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } else {
        $uploadedRelPath = '';
        if (!empty($_FILES['property_image']['name']) && (int)($_FILES['property_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['property_image']['tmp_name'];
            $ext = strtolower(pathinfo((string)$_FILES['property_image']['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowedExts, true)) {
                $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'properties';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $newFile = 'prop_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                if (@move_uploaded_file($tmpName, $uploadDir . DIRECTORY_SEPARATOR . $newFile)) {
                    $uploadedRelPath = 'uploads/properties/' . $newFile;
                }
            } else {
                $err = 'Please upload only JPG, PNG, WEBP, or GIF images.';
            }
        }

        if ($err === '') {
            $cols = ['title', 'location', 'city', 'price', 'property_type', 'listing_type', 'area', 'description', 'status'];
            $placeholders = ['?', '?', '?', '?', '?', '?', '?', '?', "'available'"];
            $typesStr = 'sssdssss';
            $vals = [$title, $location, $city, $price, $propertyType, $listingType, $area, $description];

            if (pnPostHasColumn($conn, 'properties', 'category') && $category !== '') {
                $cols[] = 'category';
                $placeholders[] = '?';
                $typesStr .= 's';
                $vals[] = $category;
            }
            if (pnPostHasColumn($conn, 'properties', 'bedrooms')) {
                $cols[] = 'bedrooms';
                $placeholders[] = '?';
                $typesStr .= 'i';
                $vals[] = $bedrooms;
            }
            if (pnPostHasColumn($conn, 'properties', 'bathrooms')) {
                $cols[] = 'bathrooms';
                $placeholders[] = '?';
                $typesStr .= 'i';
                $vals[] = $bathrooms;
            }
            if ($uploadedRelPath !== '' && pnPostHasColumn($conn, 'properties', 'image')) {
                $cols[] = 'image';
                $placeholders[] = '?';
                $typesStr .= 's';
                $vals[] = $uploadedRelPath;
            }

            $sql = "INSERT INTO properties (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = @$conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param($typesStr, ...$vals);
                if ($stmt->execute()) {
                    $newPropId = (int)$conn->insert_id;
                    if ($uploadedRelPath !== '' && $newPropId > 0 && pnPostHasTable($conn, 'property_images')) {
                        $imgStmt = @$conn->prepare("INSERT INTO property_images (property_id, image_path) VALUES (?, ?)");
                        if ($imgStmt) {
                            $imgStmt->bind_param("is", $newPropId, $uploadedRelPath);
                            @$imgStmt->execute();
                            $imgStmt->close();
                        }
                    }
                    $msg = 'Property published successfully! It is now live on the Properties page.';
                    $title = $location = $area = $description = '';
                    $price = 0;
                } else {
                    $err = 'Unable to publish property: ' . e($stmt->error);
                }
                $stmt->close();
            } else {
                $err = 'Unable to prepare statement.';
            }
        }
    }
}

$loggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
if (!empty($_SESSION['admin_id']) || $role === 'admin') {
    $dashUrl = 'admin/dashboard.php';
    $dashLabel = 'Admin Dashboard';
} elseif ($role === 'broker') {
    $dashUrl = 'broker/dashboard.php';
    $dashLabel = 'Broker Dashboard';
} else {
    $dashUrl = 'user/dashboard.php';
    $dashLabel = 'User Dashboard';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Post Property | PrimeNest Realty</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #f5f7fa;
      color: #0f172a;
      font-size: 0.94rem;
      font-weight: 400;
      line-height: 1.5;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    a { text-decoration: none; color: inherit; }
    button, input, select, textarea { font-family: inherit; }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .f-brand, .section-head-bar h2, .connect-banner h2 {
      font-weight: 400 !important;
      letter-spacing: -0.01em;
    }

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .topbar-inner {
      width: 100%;
      padding: 9px clamp(14px, 2.5vw, 36px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: nowrap;
    }
    .brand-left { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 11px;
      border-radius: 999px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #0f172a;
      font-size: 0.78rem;
      font-weight: 400;
      cursor: pointer;
    }
    .back-btn:hover { background: #163a6d; color: #ffffff; border-color: #163a6d; }
    .brand-logo { font-size: 17px; color: #163a6d; line-height: 1.06; }
    .brand-logo span { display: block; font-size: 8.5px; letter-spacing: 1.5px; color: #b45309; }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 15px;
      font-size: 0.85rem;
      font-weight: 400;
      color: #334155;
    }
    .nav-links a { padding: 3px 2px; border-bottom: 2px solid transparent; white-space: nowrap; }
    .nav-links a:hover { color: #163a6d; }
    .nav-links a.active { color: #163a6d; border-bottom-color: #163a6d; }

    .nav-right { display: flex; align-items: center; gap: 8px; font-size: 0.78rem; flex-shrink: 0; white-space: nowrap; }
    .login-pill { background: #163a6d; color: #ffffff; padding: 5px 11px; border-radius: 6px; font-weight: 400; }
    .logout-pill { background: #dc2626; color: #ffffff; padding: 5px 10px; border-radius: 6px; font-weight: 400; }

    .menu-wrap { position: relative; }
    .menu-toggle {
      display: inline-flex;
      flex-direction: column;
      justify-content: center;
      gap: 4px;
      width: 36px;
      height: 32px;
      padding: 0 8px;
      border-radius: 6px;
      border: 1px solid #163a6d;
      background: #163a6d;
      cursor: pointer;
    }
    .menu-toggle span {
      display: block;
      width: 100%;
      height: 2px;
      background: #ffffff;
      border-radius: 2px;
    }
    .menu-toggle:hover { background: #1d324c; }

    .menu-dropdown {
      display: none;
      position: absolute;
      right: 0;
      top: calc(100% + 8px);
      min-width: 210px;
      background: #ffffff;
      color: #0f172a;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16);
      padding: 6px;
      z-index: 200;
    }
    .menu-dropdown.open { display: block; }
    .menu-dropdown a {
      display: block;
      padding: 7px 11px;
      border-radius: 6px;
      font-size: 0.82rem;
      font-weight: 400;
      color: #0f172a;
    }
    .menu-dropdown a:hover {
      background: #f1f5f9;
      color: #163a6d;
    }

    .banner-strip {
      background: #163a6d;
      color: #ffffff;
      padding: 20px clamp(16px, 2.5vw, 36px);
      border-bottom: 3px solid #c59b27;
    }
    .banner-strip h1 { font-size: clamp(18px, 1.8vw, 22px); margin-bottom: 4px; }
    .banner-strip p { color: #dbeafe; font-size: 0.82rem; }

    .wrap {
      flex: 1;
      width: 100%;
      padding: 20px clamp(16px, 2.5vw, 36px) 40px;
    }

    .form-card {
      background: #ffffff;
      border-radius: 10px;
      padding: clamp(16px, 2.2vw, 24px);
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
      border: 1px solid #e2e8f0;
      margin-bottom: 18px;
    }
    .section-head-bar {
      padding-bottom: 10px;
      margin-bottom: 15px;
      border-bottom: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }
    .section-head-bar h2 { font-size: 0.96rem; color: #163a6d; }
    .section-head-bar span { font-size: 0.74rem; color: #64748b; }

    .grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
      gap: 12px;
    }
    .field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px; }
    .field label { font-size: 0.76rem; color: #334155; }
    .field input, .field select, .field textarea {
      width: 100%;
      padding: 8px 11px;
      border-radius: 7px;
      border: 1px solid #cbd5e1;
      font-size: 0.82rem;
      background: #ffffff;
      color: #0f172a;
    }
    .field input[type="file"] {
      padding: 6px 9px;
      background: #f8fafc;
      font-size: 0.78rem;
    }
    .field input:focus, .field select:focus, .field textarea:focus {
      outline: none;
      border-color: #163a6d;
      box-shadow: 0 0 0 3px rgba(22, 58, 109, 0.12);
    }

    .form-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      margin-top: 6px;
    }
    .submit-btn {
      background: #163a6d;
      color: #ffffff;
      border: none;
      padding: 9px 18px;
      border-radius: 7px;
      font-size: 0.8rem;
      font-weight: 400;
      cursor: pointer;
    }
    .submit-btn:hover { background: #0f294d; }
    .view-props-btn {
      background: #f1f5f9;
      color: #0f172a;
      border: 1px solid #cbd5e1;
      padding: 8px 15px;
      border-radius: 7px;
      font-size: 0.78rem;
      font-weight: 400;
    }
    .view-props-btn:hover { background: #e2e8f0; }

    .alert-ok {
      background: #dcfce7;
      color: #166534;
      padding: 10px 13px;
      border-radius: 8px;
      margin-bottom: 14px;
      font-size: 0.8rem;
      border: 1px solid #86efac;
    }
    .alert-err {
      background: #fee2e2;
      color: #991b1b;
      padding: 10px 13px;
      border-radius: 8px;
      margin-bottom: 14px;
      font-size: 0.8rem;
      border: 1px solid #fca5a5;
    }

    .connect-banner {
      width: 100%;
      background: #1e2022;
      color: #ffffff;
      text-align: center;
      padding: 30px clamp(16px, 3vw, 44px);
    }
    .connect-banner h2 { font-size: 1.08rem; margin-bottom: 6px; }
    .connect-banner p { color: #cbd5e1; font-size: 0.8rem; max-width: 720px; margin: 0 auto 12px; }
    .connect-btn {
      display: inline-block;
      background: #163a6d;
      color: #ffffff;
      border: 1px solid #3b82f6;
      padding: 7px 15px;
      border-radius: 7px;
      font-size: 0.78rem;
    }

    .rich-footer {
      width: 100%;
      background: #1a497d;
      color: #e2e8f0;
      padding: 28px clamp(16px, 3vw, 48px) 16px;
    }
    .footer-top {
      display: grid;
      grid-template-columns: 1.4fr 1fr;
      gap: 20px;
      padding-bottom: 16px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    }
    .f-brand { font-size: 17px; color: #ffffff; line-height: 1.08; }
    .f-brand span { display: block; font-size: 8.5px; letter-spacing: 1.6px; color: #facc15; margin-top: 2px; }
    .f-est { font-size: 0.66rem; color: #cbd5e1; margin: 6px 0 5px; letter-spacing: 1px; }
    .f-desc { font-size: 0.78rem; color: #e2e8f0; max-width: 450px; margin-bottom: 6px; }
    .f-addr { font-size: 0.76rem; color: #cbd5e1; }

    .f-contact h4 { font-size: 0.84rem; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
    .f-contact-list { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.78rem; }
    .f-contact-list a:hover { color: #facc15; }

    .footer-socials {
      display: flex;
      justify-content: center;
      gap: 18px;
      flex-wrap: wrap;
      padding: 12px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
      font-size: 0.76rem;
    }
    .footer-socials a:hover { color: #facc15; }

    .footer-cols {
      display: grid;
      grid-template-columns: repeat(3, minmax(150px, 1fr));
      gap: 18px;
      padding: 17px 0 14px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    }
    .footer-col h4 { font-size: 0.84rem; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
    .footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.76rem; color: #dbeafe; }
    .footer-col a:hover { color: #facc15; }

    .footer-copy {
      padding-top: 12px;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
      font-size: 0.74rem;
      color: #cbd5e1;
    }

    @media (max-width: 1024px) {
      .topbar-inner { flex-wrap: wrap; }
      .footer-top { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
      .footer-cols { grid-template-columns: 1fr; }
    }
  </style>
  <link rel="stylesheet" href="assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
        <a href="index.php" class="brand-logo">PrimeNest<span>REALTY</span></a>
      </div>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="index.php">Home</a>
        <a href="properties.php">Properties</a>
        <a href="blogs.php">Blogs</a>
        <a href="about.php">About</a>
        <a href="contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="tel:919638350798">📞 +91 96383 50798</a>
        <?php if ($loggedIn): ?>
          <div class="menu-wrap">
            <button type="button" class="menu-toggle" id="postMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
              <span></span>
              <span></span>
              <span></span>
            </button>
            <div class="menu-dropdown" id="postMenuDropdown">
              <a href="<?= e($dashUrl) ?>"><?= e($dashLabel) ?></a>
              <a href="user/properties.php">Client Properties</a>
              <a href="user/appointments.php">My Appointments</a>
              <a href="auth/logout.php">Logout</a>
            </div>
          </div>
          <a href="auth/logout.php" class="logout-pill">Logout</a>
        <?php else: ?>
          <a href="auth/login.php" class="login-pill">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <section class="banner-strip">
    <h1>Post Your Property</h1>
    <p>List residential, commercial, or plot properties for sale, rent, or lease in Surat.</p>
  </section>

  <main class="wrap">
    <?php if ($msg !== ''): ?><div class="alert-ok">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert-err">⚠ <?= e($err) ?></div><?php endif; ?>

    <section class="form-card">
      <div class="section-head-bar">
        <h2>Property &amp; Listing Details</h2>
        <span>Fields marked with * are required</span>
      </div>

      <form method="POST" enctype="multipart/form-data">
        <div class="grid-2">
          <div class="field">
            <label>Property Title *</label>
            <input type="text" name="title" value="<?= e($title) ?>" placeholder="e.g. 3 BHK Luxury Flat - Vesu, Surat" required />
          </div>
          <div class="field">
            <label>Price (INR) *</label>
            <input type="number" step="0.01" name="price" value="<?= e($price > 0 ? (string)$price : '') ?>" placeholder="e.g. 25000 or 6500000" required />
          </div>
          <div class="field">
            <label>Location / Locality *</label>
            <input type="text" name="location" value="<?= e($location) ?>" placeholder="e.g. Vesu, Dindoli, Adajan" required />
          </div>
          <div class="field">
            <label>City</label>
            <input type="text" name="city" value="<?= e($city) ?>" placeholder="e.g. Surat" />
          </div>
          <div class="field">
            <label>Property Type</label>
            <select name="property_type">
              <?php foreach (['Residential','Commercial','Plot/Land','Industrial'] as $pt): ?>
                <option value="<?= e($pt) ?>" <?= $propertyType === $pt ? 'selected' : '' ?>><?= e($pt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Category</label>
            <select name="category">
              <?php foreach (['Apartment','Villa','Row House','Penthouse','Office','Shop','Showroom','Plot','Warehouse'] as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Listing Type</label>
            <select name="listing_type">
              <?php foreach (['Sale','Rent','Lease'] as $lt): ?>
                <option value="<?= e($lt) ?>" <?= $listingType === $lt ? 'selected' : '' ?>><?= e($lt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Bedrooms (BHK)</label>
            <input type="number" name="bedrooms" min="0" value="<?= (int)$bedrooms ?>" placeholder="e.g. 3" />
          </div>
          <div class="field">
            <label>Bathrooms</label>
            <input type="number" name="bathrooms" min="0" value="<?= (int)$bathrooms ?>" placeholder="e.g. 2" />
          </div>
          <div class="field">
            <label>Area (sq.ft.)</label>
            <input type="text" name="area" value="<?= e($area) ?>" placeholder="e.g. 1,320 sqft" />
          </div>
          <div class="field">
            <label>Property Photo (JPG / PNG / WEBP)</label>
            <input type="file" name="property_image" accept="image/*" />
          </div>
        </div>

        <div class="field">
          <label>Property Highlights &amp; Description</label>
          <textarea name="description" rows="4" placeholder="Add carpet area, parking, amenities, floor details, or nearby landmarks..."><?= e($description) ?></textarea>
        </div>

        <div class="form-actions">
          <button type="submit" class="submit-btn">Continue &amp; Publish Property →</button>
          <a href="properties.php" class="view-props-btn">View All Properties →</a>
        </div>
      </form>
    </section>
  </main>

  <section class="connect-banner">
    <h2>Connect With Us</h2>
    <p>If you're looking for trusted, high-value, well-managed real estate opportunities or want to collaborate for leasing &amp; property solutions — feel free to connect.</p>
    <a href="contact.php" class="connect-btn">Get In Touch →</a>
  </section>

  <footer class="rich-footer">
    <div class="footer-top">
      <div>
        <div class="f-brand">PrimeNest Realty<span>PROPERTY MANAGEMENT</span></div>
        <div class="f-est">SURAT · GUJARAT</div>
        <p class="f-desc">Premium residential and commercial real estate across Vesu, Adajan, Dindoli, and Piplod — guided by local market expertise.</p>
        <div class="f-addr">📍 Vesu &amp; Dindoli, Surat, Gujarat 395007</div>
      </div>

      <div class="f-contact">
        <h4>Contact</h4>
        <ul class="f-contact-list">
          <li><a href="tel:919638350798">📞 Atul Baghel: +91 96383 50798</a></li>
          <li><a href="tel:918140189202">📞 Sumit Sharma: +91 81401 89202</a></li>
          <li><a href="tel:918866257719">📞 Kanhaiya Patel: +91 88662 57719</a></li>
          <li><a href="mailto:contact@primenestrealty.in">✉ contact@primenestrealty.in</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-socials">
      <a href="contact.php">Facebook</a>
      <a href="contact.php">Instagram</a>
      <a href="contact.php">LinkedIn</a>
      <a href="contact.php">YouTube</a>
      <a href="https://wa.me/919638350798" target="_blank" rel="noopener">WhatsApp</a>
    </div>

    <div class="footer-cols">
      <div class="footer-col">
        <h4>Explore</h4>
        <ul>
          <li><a href="properties.php">2 BHK &amp; 3 BHK Apartments</a></li>
          <li><a href="properties.php">Villas &amp; Row Houses</a></li>
          <li><a href="properties.php">Office &amp; Commercial Spaces</a></li>
          <li><a href="properties.php">Buy Property in Surat</a></li>
          <li><a href="properties.php">Rent &amp; Lease in Surat</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Company</h4>
        <ul>
          <li><a href="about.php">About Us</a></li>
          <li><a href="properties.php">Projects</a></li>
          <li><a href="blogs.php">Blogs &amp; Market Guides</a></li>
          <li><a href="contact.php">Contact Us</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Resources</h4>
        <ul>
          <li><a href="properties.php?location=Vesu">Vesu Properties</a></li>
          <li><a href="properties.php?location=Adajan">Adajan Properties</a></li>
          <li><a href="properties.php?location=Dindoli">Dindoli Plots &amp; Homes</a></li>
          <li><a href="properties.php?location=Piplod">Piplod Commercial</a></li>
          <li><a href="auth/login.php">Broker / Admin Login</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-copy">
      <div>© <?= date('Y') ?> PrimeNest Realty, Surat. All rights reserved.</div>
      <div>Atul Baghel · Sumit Sharma · Kanhaiya Patel</div>
    </div>
  </footer>

  <script>
    (function () {
      var pBtn = document.getElementById('postMenuBtn');
      var pMenu = document.getElementById('postMenuDropdown');
      if (pBtn && pMenu) {
        pBtn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          var open = pMenu.classList.toggle('open');
          pBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function () {
          pMenu.classList.remove('open');
          pBtn.setAttribute('aria-expanded', 'false');
        });
      }
    })();
  </script>
</body>
</html>