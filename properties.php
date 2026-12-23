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
if (!function_exists('formatInr')) {
    function formatInr($amount, int $decimals = 0): string {
        $num = (float)$amount;
        if ($num >= 10000000) return '₹' . number_format($num / 10000000, 2) . ' Cr';
        if ($num >= 100000) return '₹' . number_format($num / 100000, 2) . ' Lac';
        return '₹' . number_format($num, $decimals);
    }
}

$cssPath = __DIR__ . '/assets/css/primenest-style.css';
$cssVer  = file_exists($cssPath) ? (string)filemtime($cssPath) : '20261202';

$defaultImages = [
    'Residential' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
    'Commercial'  => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=900&q=80',
    'Plot/Land'   => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=80',
    'Industrial'  => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=900&q=80',
];
$galleryPool = [
    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=900&q=80',
];

$sampleProperties = [
    [
        'id' => 101,
        'title' => '2 BHK Flat For Rent - Vesu, Surat',
        'location' => 'Vesu',
        'city' => 'Surat',
        'price' => 25000,
        'price_label' => '₹25,000 / mo',
        'property_type' => 'Residential',
        'category' => 'Apartment',
        'listing_type' => 'Rent',
        'bedrooms' => 2,
        'area' => '1,320 sqft',
        'carpet' => '850 sqft carpet',
        'tags' => ['Rent', 'Apartment', 'Garden', 'Parking'],
        'image' => $galleryPool[1]
    ],
    [
        'id' => 102,
        'title' => '3 BHK Corner Villa - Adajan, Surat',
        'location' => 'Adajan',
        'city' => 'Surat',
        'price' => 14500000,
        'price_label' => '',
        'property_type' => 'Residential',
        'category' => 'Villa',
        'listing_type' => 'Sale',
        'bedrooms' => 3,
        'area' => '2,400 sqft',
        'carpet' => '1,850 sqft carpet',
        'tags' => ['Sale', 'Villa', '24/7 Security', 'Parking'],
        'image' => $galleryPool[0]
    ],
    [
        'id' => 103,
        'title' => 'Commercial Showroom & Office - Piplod',
        'location' => 'Piplod',
        'city' => 'Surat',
        'price' => 120000,
        'price_label' => '₹1,20,000 / mo',
        'property_type' => 'Commercial',
        'category' => 'Office',
        'listing_type' => 'Lease',
        'bedrooms' => 0,
        'area' => '1,800 sqft',
        'carpet' => '1,400 sqft carpet',
        'tags' => ['Lease', 'Office', 'Elevator', 'Parking'],
        'image' => $galleryPool[4]
    ],
    [
        'id' => 104,
        'title' => 'Clear Title NA Plot - Dindoli, Surat',
        'location' => 'Dindoli',
        'city' => 'Surat',
        'price' => 5800000,
        'price_label' => '',
        'property_type' => 'Plot/Land',
        'category' => 'Plot',
        'listing_type' => 'Sale',
        'bedrooms' => 0,
        'area' => '3,000 sqft',
        'carpet' => 'Corner Plot',
        'tags' => ['Sale', 'Plot', 'Wide Road'],
        'image' => $galleryPool[6]
    ],
];

$location     = trim($_GET['location'] ?? '');
$propertyType = trim($_GET['property_type'] ?? '');
$category     = trim($_GET['category'] ?? '');
$listingType  = trim($_GET['listing_type'] ?? '');
$minPrice     = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : 0;
$maxPrice     = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : 1000000000;
$bedrooms     = trim($_GET['bedrooms'] ?? '');
$amenities    = isset($_GET['amenities']) && is_array($_GET['amenities']) ? $_GET['amenities'] : [];

$properties = [];
if ($conn) {
    $sql = "SELECT * FROM properties WHERE 1=1";
    $params = [];
    $types = "";

    if ($location !== '') {
        $sql .= " AND (location LIKE ? OR city LIKE ? OR title LIKE ?)";
        $like = '%' . $location . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= "sss";
    }
    if ($propertyType !== '') {
        $sql .= " AND property_type = ?";
        $params[] = $propertyType;
        $types .= "s";
    }
    if ($category !== '') {
        $sql .= " AND (category = ? OR property_type LIKE ?)";
        $params[] = $category;
        $params[] = '%' . $category . '%';
        $types .= "ss";
    }
    if ($listingType !== '') {
        $sql .= " AND listing_type = ?";
        $params[] = $listingType;
        $types .= "s";
    }

    $sql .= " ORDER BY id DESC";
    $stmt = @$conn->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            while ($res && $row = $res->fetch_assoc()) {
                $pAmt = (float)($row['price'] ?? 0);
                if ($pAmt < $minPrice || $pAmt > $maxPrice) {
                    continue;
                }
                if ($bedrooms !== '' && (int)($row['bedrooms'] ?? 0) < (int)$bedrooms) {
                    continue;
                }
                $row['price_label'] = (string)($row['price_label'] ?? '');
                $row['carpet'] = (string)($row['carpet'] ?? '');

                $existingImg = trim((string)($row['image'] ?? ''));
                if ($existingImg !== '') {
                    $row['image'] = $existingImg;
                } else {
                    $ptype = (string)($row['property_type'] ?? '');
                    $idx = ((int)($row['id'] ?? 0)) % count($galleryPool);
                    $row['image'] = $defaultImages[$ptype] ?? $galleryPool[$idx];
                }

                $row['tags'] = array_values(array_filter([
                    $row['listing_type'] ?? 'Sale',
                    $row['category'] ?? ($row['property_type'] ?? 'Property'),
                ]));
                $properties[] = $row;
            }
        }
        $stmt->close();
    }
}

$usingSample = false;
if (count($properties) === 0 && $location === '' && $propertyType === '' && $category === '' && $listingType === '' && $bedrooms === '' && empty($amenities) && $minPrice === 0.0 && $maxPrice === 1000000000.0) {
    $properties = $sampleProperties;
    $usingSample = true;
}

$role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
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
  <title>Properties | PrimeNest Realty</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #f4f6f9;
      color: #0f172a;
      font-size: 0.94rem;
      font-weight: 400;
      line-height: 1.5;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    a { text-decoration: none; color: inherit; }
    button, input, select { font-family: inherit; }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .f-brand, .results-top h2, .p-title, .p-price, .connect-banner h2 {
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

    .main-layout {
      flex: 1;
      width: 100%;
      padding: 20px clamp(16px, 2.5vw, 36px) 40px;
      display: grid;
      grid-template-columns: 270px 1fr;
      gap: 18px;
      align-items: start;
    }

    .filter-box {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 15px;
      box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
    }
    .filter-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-bottom: 9px;
      margin-bottom: 12px;
      border-bottom: 1px solid #e2e8f0;
      font-size: 0.86rem;
      color: #163a6d;
    }
    .f-group { margin-bottom: 12px; }
    .f-group label { display: block; font-size: 0.74rem; color: #334155; margin-bottom: 4px; }
    .f-group input[type="text"],
    .f-group input[type="number"],
    .f-group select {
      width: 100%;
      padding: 7px 10px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 0.8rem;
      background: #ffffff;
      color: #0f172a;
    }
    .price-row { display: grid; grid-template-columns: 1fr 1fr; gap: 7px; }
    .chip-group { display: flex; flex-wrap: wrap; gap: 5px; }
    .chip-btn {
      padding: 4px 9px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      background: #ffffff;
      font-size: 0.72rem;
      font-weight: 400;
      cursor: pointer;
    }
    .chip-btn.active { background: #163a6d; color: #ffffff; border-color: #163a6d; }
    .check-list { display: flex; flex-direction: column; gap: 6px; font-size: 0.76rem; color: #334155; }
    .check-list label { display: flex; align-items: center; gap: 6px; margin: 0; cursor: pointer; }
    .check-list input { width: auto; }

    .apply-btn {
      width: 100%;
      padding: 8px;
      border: none;
      border-radius: 7px;
      background: #163a6d;
      color: #ffffff;
      font-size: 0.8rem;
      font-weight: 400;
      cursor: pointer;
      margin-top: 5px;
    }
    .apply-btn:hover { background: #0f294d; }

    .results-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 12px;
    }
    .results-top h2 { font-size: 0.98rem; color: #0f172a; }
    .results-top span { font-size: 0.76rem; color: #64748b; }

    .prop-list { display: flex; flex-direction: column; gap: 12px; }
    .prop-row-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      overflow: hidden;
      display: grid;
      grid-template-columns: 245px 1fr;
      box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
    }
    .prop-thumb { width: 100%; height: 100%; min-height: 160px; max-height: 190px; object-fit: cover; display: block; }
    .prop-content {
      padding: 13px 16px;
      display: flex;
      justify-content: space-between;
      gap: 12px;
      align-items: center;
      flex-wrap: wrap;
    }
    .prop-main { flex: 1; min-width: 210px; }
    .p-tags { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 6px; }
    .p-tag {
      font-size: 0.68rem;
      padding: 2px 8px;
      border-radius: 999px;
      background: #eff6ff;
      color: #163a6d;
      border: 1px solid #bfdbfe;
    }
    .p-title { font-size: 0.9rem; color: #0f172a; margin-bottom: 3px; }
    .p-loc { font-size: 0.78rem; color: #64748b; margin-bottom: 5px; }
    .p-specs { font-size: 0.76rem; color: #475569; }

    .prop-side {
      text-align: right;
      min-width: 145px;
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 6px;
    }
    .p-price { font-size: 0.96rem; color: #163a6d; }
    .explore-btn {
      background: #163a6d;
      color: #ffffff;
      padding: 7px 13px;
      border-radius: 7px;
      font-size: 0.76rem;
      font-weight: 400;
      display: inline-block;
    }
    .explore-btn:hover { background: #0f294d; }
    .call-mini {
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #0f172a;
      padding: 5px 11px;
      border-radius: 6px;
      font-size: 0.74rem;
      font-weight: 400;
      display: inline-block;
    }

    .connect-banner {
      width: 100%;
      background: #1e2022;
      color: #ffffff;
      text-align: center;
      padding: 30px clamp(16px, 2.5vw, 36px);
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
    @media (max-width: 900px) {
      .main-layout { grid-template-columns: 1fr; }
      .prop-row-card { grid-template-columns: 1fr; }
      .prop-thumb { max-height: 190px; }
      .prop-side { align-items: flex-start; text-align: left; }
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
        <a href="properties.php" class="active">Properties</a>
        <a href="blogs.php">Blogs</a>
        <a href="about.php">About</a>
        <a href="contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="tel:919638350798">📞 +91 96383 50798</a>
        <?php if ($loggedIn): ?>
          <div class="menu-wrap">
            <button type="button" class="menu-toggle" id="propsMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
              <span></span>
              <span></span>
              <span></span>
            </button>
            <div class="menu-dropdown" id="propsMenuDropdown">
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
    <h1>Properties for Sale and Rent</h1>
    <p>Verified residential, commercial, and land listings across PrimeNest Realty.</p>
  </section>

  <div class="main-layout">
    <aside class="filter-box">
      <div class="filter-head">
        <span>Filters</span>
        <a href="properties.php" style="font-size:0.74rem; color:#1d4ed8;">Reset</a>
      </div>

      <form method="GET">
        <div class="f-group">
          <label>Property Type</label>
          <select name="property_type">
            <option value="">All</option>
            <?php foreach (['Residential','Commercial','Plot/Land','Industrial'] as $pt): ?>
              <option value="<?= e($pt) ?>" <?= $propertyType === $pt ? 'selected' : '' ?>><?= e($pt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="f-group">
          <label>Category</label>
          <select name="category">
            <option value="">Select category</option>
            <?php foreach (['Apartment','Villa','Office','Plot'] as $cat): ?>
              <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="f-group">
          <label>Listing Type</label>
          <select name="listing_type">
            <option value="">All</option>
            <?php foreach (['Sale','Rent','Lease'] as $lt): ?>
              <option value="<?= e($lt) ?>" <?= $listingType === $lt ? 'selected' : '' ?>><?= e($lt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="f-group">
          <label>Price Range (₹)</label>
          <div class="price-row">
            <input type="number" name="min_price" value="<?= $minPrice > 0 ? e((string)$minPrice) : '' ?>" placeholder="Min price" />
            <input type="number" name="max_price" value="<?= $maxPrice < 1000000000 ? e((string)$maxPrice) : '' ?>" placeholder="Max price" />
          </div>
        </div>

        <div class="f-group">
          <label>Location</label>
          <input type="text" name="location" value="<?= e($location) ?>" placeholder="Search location..." />
        </div>

        <div class="f-group">
          <label>Bedrooms</label>
          <div class="chip-group">
            <?php foreach (['1','2','3','4','5'] as $bhk): ?>
              <button type="submit" name="bedrooms" value="<?= $bhk ?>" class="chip-btn <?= $bedrooms === $bhk ? 'active' : '' ?>"><?= $bhk ?> BHK</button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="f-group">
          <label>Amenities</label>
          <div class="check-list">
            <?php foreach (['Swimming Pool','Gym & Fitness Center','Garden','24/7 Security','Elevator','Parking'] as $am): ?>
              <label>
                <input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= in_array($am, $amenities, true) ? 'checked' : '' ?> />
                <?= e($am) ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <button type="submit" class="apply-btn">Apply Filters</button>
      </form>
    </aside>

    <section>
      <div class="results-top">
        <div>
          <h2>All Properties</h2>
          <span><?= count($properties) ?> properties found<?= $usingSample ? ' (sample preview)' : '' ?></span>
        </div>
      </div>

      <div class="prop-list">
        <?php foreach ($properties as $p): ?>
          <?php
          $priceText = !empty($p['price_label']) ? $p['price_label'] : formatInr($p['price'] ?? 0);
          $imgUrl = $p['image'] ?? $galleryPool[0];
          ?>
          <article class="prop-row-card">
            <img src="<?= e($imgUrl) ?>" alt="<?= e($p['title'] ?? 'Property') ?>" class="prop-thumb" />
            <div class="prop-content">
              <div class="prop-main">
                <div class="p-tags">
                  <?php foreach (($p['tags'] ?? ['Sale']) as $tg): ?>
                    <span class="p-tag"><?= e($tg) ?></span>
                  <?php endforeach; ?>
                </div>
                <h3 class="p-title"><?= e($p['title'] ?? 'Property') ?></h3>
                <div class="p-loc">📍 <?= e($p['location'] ?? '') ?><?= !empty($p['city']) ? ', ' . e($p['city']) : '' ?></div>
                <div class="p-specs">
                  <?php if (!empty($p['area'])): ?><?= e($p['area']) ?><?php endif; ?>
                  <?php if (!empty($p['carpet'])): ?> · <?= e($p['carpet']) ?><?php endif; ?>
                  <?php if (!empty($p['bedrooms'])): ?> · <?= (int)$p['bedrooms'] ?> BHK<?php endif; ?>
                </div>
              </div>

              <div class="prop-side">
                <div class="p-price"><?= e($priceText) ?></div>
                <a href="user/properties-details.php?id=<?= (int)($p['id'] ?? 0) ?>" class="explore-btn">Explore Property →</a>
                <a href="tel:919638350798" class="call-mini">📞 Call</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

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
      var pBtn = document.getElementById('propsMenuBtn');
      var pMenu = document.getElementById('propsMenuDropdown');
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