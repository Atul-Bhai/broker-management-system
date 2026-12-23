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

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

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
        if ($num >= 10000000) return '₹' . number_format($num / 10000000, 2) . ' Cr';
        if ($num >= 100000) return '₹' . number_format($num / 100000, 2) . ' Lac';
        return '₹' . number_format($num, $decimals);
    }
}
function pnBrokerHasColumn($conn, string $table, string $column): bool {
    if (!$conn) return false;
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeCol   = $conn->real_escape_string($column);
    $res = @$conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
    return (bool)($res && $res->num_rows > 0);
}
function pnBrokerHasTable($conn, string $table): bool {
    if (!$conn) return false;
    $safeTable = $conn->real_escape_string($table);
    $res = @$conn->query("SHOW TABLES LIKE '{$safeTable}'");
    return (bool)($res && $res->num_rows > 0);
}

if (empty($_SESSION['user_id']) && empty($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$userId     = (int)($_SESSION['user_id'] ?? 0);
$brokerName = trim((string)($_SESSION['user_name'] ?? ''));
if ($brokerName === '') {
    $brokerName = 'Broker Partner';
}

$brokerRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if ($brokerRole === '' && $conn && $userId > 0) {
    $rStmt = @$conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    if ($rStmt) {
        $rStmt->bind_param("i", $userId);
        $rStmt->execute();
        $rRes = $rStmt->get_result();
        if ($rRes && $rRow = $rRes->fetch_assoc()) {
            $brokerRole = strtolower(trim((string)($rRow['role'] ?? '')));
        }
        $rStmt->close();
    }
}
if ($brokerRole === '') {
    $brokerRole = !empty($_SESSION['admin_id']) ? 'admin' : 'broker';
}
$_SESSION['user_role'] = $brokerRole;

if ($brokerRole !== 'broker' && $brokerRole !== 'admin') {
    header('Location: ../user/dashboard.php');
    exit;
}

$postMsg = '';
$postErr = '';

$reqTab = strtolower(trim((string)($_GET['tab'] ?? 'none')));
$activeBox = in_array($reqTab, ['property', 'blog'], true) ? $reqTab : 'none';

$pTitle        = trim($_POST['title'] ?? '');
$pLocation     = trim($_POST['location'] ?? '');
$pCity         = trim($_POST['city'] ?? 'Surat');
$pPrice        = (float)($_POST['price'] ?? 0);
$pPropertyType = trim($_POST['property_type'] ?? 'Residential');
$pCategory     = trim($_POST['category'] ?? 'Apartment');
$pListingType  = trim($_POST['listing_type'] ?? 'Sale');
$pBedrooms     = (int)($_POST['bedrooms'] ?? 2);
$pBathrooms    = (int)($_POST['bathrooms'] ?? 2);
$pArea         = trim($_POST['area'] ?? '');
$pDescription  = trim($_POST['description'] ?? '');

$bTitle    = trim($_POST['blog_title'] ?? '');
$bCategory = trim($_POST['blog_category'] ?? 'Market Guide');
$bExcerpt  = trim($_POST['blog_excerpt'] ?? '');
$bContent  = trim($_POST['blog_content'] ?? '');
$bStatus   = trim($_POST['blog_status'] ?? 'Published');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'broker_post_property') {
    $activeBox = 'property';
    if ($pTitle === '' || $pLocation === '' || $pPrice <= 0) {
        $postErr = 'Please enter valid Property Title, Location, and Price.';
    } elseif (!$conn) {
        $postErr = 'Database connection is unavailable.';
    } else {
        $uploadedRelPath = '';
        if (!empty($_FILES['property_image']['name']) && (int)($_FILES['property_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['property_image']['tmp_name'];
            $ext = strtolower(pathinfo((string)$_FILES['property_image']['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowedExts, true)) {
                $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'properties';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $newFile = 'prop_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                if (@move_uploaded_file($tmpName, $uploadDir . DIRECTORY_SEPARATOR . $newFile)) {
                    $uploadedRelPath = 'uploads/properties/' . $newFile;
                }
            } else {
                $postErr = 'Please upload only JPG, PNG, WEBP, or GIF images.';
            }
        }

        if ($postErr === '') {
            $cols = ['title', 'location', 'city', 'price', 'property_type', 'listing_type', 'area', 'description', 'status'];
            $placeholders = ['?', '?', '?', '?', '?', '?', '?', '?', "'available'"];
            $typesStr = 'sssdssss';
            $vals = [$pTitle, $pLocation, $pCity, $pPrice, $pPropertyType, $pListingType, $pArea, $pDescription];

            if (pnBrokerHasColumn($conn, 'properties', 'category') && $pCategory !== '') {
                $cols[] = 'category';
                $placeholders[] = '?';
                $typesStr .= 's';
                $vals[] = $pCategory;
            }
            if (pnBrokerHasColumn($conn, 'properties', 'bedrooms')) {
                $cols[] = 'bedrooms';
                $placeholders[] = '?';
                $typesStr .= 'i';
                $vals[] = $pBedrooms;
            }
            if (pnBrokerHasColumn($conn, 'properties', 'bathrooms')) {
                $cols[] = 'bathrooms';
                $placeholders[] = '?';
                $typesStr .= 'i';
                $vals[] = $pBathrooms;
            }
            if ($uploadedRelPath !== '' && pnBrokerHasColumn($conn, 'properties', 'image')) {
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
                    if ($uploadedRelPath !== '' && $newPropId > 0 && pnBrokerHasTable($conn, 'property_images')) {
                        $imgStmt = @$conn->prepare("INSERT INTO property_images (property_id, image_path) VALUES (?, ?)");
                        if ($imgStmt) {
                            $imgStmt->bind_param("is", $newPropId, $uploadedRelPath);
                            @$imgStmt->execute();
                            $imgStmt->close();
                        }
                    }
                    $postMsg = 'Property posted directly from your Broker Dashboard!';
                    $pTitle = $pLocation = $pArea = $pDescription = '';
                    $pPrice = 0;
                } else {
                    $postErr = 'Unable to save property: ' . e($stmt->error);
                }
                $stmt->close();
            } else {
                $postErr = 'Unable to prepare property insert query.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'broker_add_blog') {
    $activeBox = 'blog';
    if ($bTitle === '' || $bContent === '') {
        $postErr = 'Please enter both Blog Title and Blog Content.';
    } elseif (!$conn) {
        $postErr = 'Database connection is unavailable.';
    } else {
        if (!pnBrokerHasTable($conn, 'blogs')) {
            @$conn->query("
                CREATE TABLE IF NOT EXISTS `blogs` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `title` VARCHAR(255) NOT NULL,
                    `category` VARCHAR(100) DEFAULT 'Market Guide',
                    `excerpt` VARCHAR(500) DEFAULT '',
                    `content` LONGTEXT NOT NULL,
                    `author` VARCHAR(150) DEFAULT 'PrimeNest Team',
                    `status` VARCHAR(40) DEFAULT 'Published',
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (pnBrokerHasTable($conn, 'blogs')) {
            if ($bExcerpt === '') {
                $plain = trim(strip_tags($bContent));
                $bExcerpt = mb_substr($plain, 0, 180) . (mb_strlen($plain) > 180 ? '...' : '');
            }

            $cols = ['title'];
            $vals = [$bTitle];
            $types = 's';

            if (pnBrokerHasColumn($conn, 'blogs', 'category')) {
                $cols[] = 'category';
                $vals[] = $bCategory;
                $types .= 's';
            }
            if (pnBrokerHasColumn($conn, 'blogs', 'excerpt')) {
                $cols[] = 'excerpt';
                $vals[] = $bExcerpt;
                $types .= 's';
            }
            if (pnBrokerHasColumn($conn, 'blogs', 'content')) {
                $cols[] = 'content';
                $vals[] = $bContent;
                $types .= 's';
            } elseif (pnBrokerHasColumn($conn, 'blogs', 'description')) {
                $cols[] = 'description';
                $vals[] = $bContent;
                $types .= 's';
            }
            if (pnBrokerHasColumn($conn, 'blogs', 'author')) {
                $cols[] = 'author';
                $vals[] = $brokerName;
                $types .= 's';
            }
            if (pnBrokerHasColumn($conn, 'blogs', 'status')) {
                $cols[] = 'status';
                $vals[] = $bStatus;
                $types .= 's';
            }

            $ph = implode(', ', array_fill(0, count($cols), '?'));
            $bStmt = @$conn->prepare("INSERT INTO `blogs` (" . implode(', ', $cols) . ") VALUES ({$ph})");
            if ($bStmt) {
                $bStmt->bind_param($types, ...$vals);
                if ($bStmt->execute()) {
                    $postMsg = 'Blog published directly from your Broker Dashboard!';
                    $bTitle = $bExcerpt = $bContent = '';
                } else {
                    $postErr = 'Unable to save blog: ' . e($bStmt->error);
                }
                $bStmt->close();
            } else {
                $postErr = 'Unable to prepare blog insert query.';
            }
        } else {
            $postErr = 'Blogs table is unavailable.';
        }
    }
}

function pnBrokerCount($conn, string $table): int {
    $allowed = ['properties', 'clients', 'deals', 'enquiries', 'appointments', 'blogs'];
    if (!$conn || !in_array($table, $allowed, true)) {
        return 0;
    }
    try {
        $chk = @$conn->query("SHOW TABLES LIKE '$table'");
        if (!$chk || $chk->num_rows === 0) {
            return 0;
        }
        $res = @$conn->query("SELECT COUNT(*) AS total FROM `$table`");
        if ($res && $row = $res->fetch_assoc()) {
            return (int)($row['total'] ?? 0);
        }
    } catch (Throwable $err) {
        return 0;
    }
    return 0;
}

$propTotal   = pnBrokerCount($conn, 'properties');
$clientTotal = pnBrokerCount($conn, 'clients');
$dealTotal   = pnBrokerCount($conn, 'deals');
$leadTotal   = pnBrokerCount($conn, 'enquiries');

$commissionTotal = 0.0;
if ($conn) {
    try {
        $chkCom = @$conn->query("SHOW TABLES LIKE 'commissions'");
        if ($chkCom && $chkCom->num_rows > 0) {
            $cmRes = @$conn->query("SELECT COALESCE(SUM(commission_amount), 0) AS total FROM commissions");
            if ($cmRes && $cmRow = $cmRes->fetch_assoc()) {
                $commissionTotal = (float)($cmRow['total'] ?? 0);
            }
        }
    } catch (Throwable $err) {
        $commissionTotal = 0.0;
    }
}

$listings = [];
if ($conn) {
    try {
        $res = @$conn->query("SELECT id, title, property_type, listing_type, location, city, price, status FROM properties ORDER BY id DESC LIMIT 8");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $listings[] = $row;
            }
        }
    } catch (Throwable $err) {
        $listings = [];
    }
}

$recentBlogs = [];
if ($conn && pnBrokerHasTable($conn, 'blogs')) {
    try {
        $bRes = @$conn->query("SELECT * FROM `blogs` ORDER BY id DESC LIMIT 5");
        if ($bRes) {
            while ($bRow = $bRes->fetch_assoc()) {
                $recentBlogs[] = $bRow;
            }
        }
    } catch (Throwable $err) {
        $recentBlogs = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Broker Dashboard | PrimeNest Realty</title>
  <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15px; }
    body {
      font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #faf9f6;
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

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid rgba(197, 155, 39, 0.25);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .topbar-inner {
      width: 100%;
      padding: 11px clamp(16px, 3vw, 40px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .brand-left { display: flex; align-items: center; gap: 10px; }
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 6px 13px;
      border-radius: 999px;
      border: 1px solid rgba(197, 155, 39, 0.35);
      background: #faf9f6;
      color: #0b192c;
      font-size: 0.84rem;
      font-weight: 500;
      cursor: pointer;
    }
    .back-btn:hover { background: #0b192c; color: #ffffff; }
    .brand-logo { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 21px; font-weight: 800; color: #0b192c; line-height: 1.05; }
    .brand-logo span { display: block; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 9px; letter-spacing: 2px; color: #9a7414; font-weight: 700; }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 14px;
      flex-wrap: wrap;
      font-size: 0.88rem;
      font-weight: 500;
      color: #13294b;
    }
    .nav-links a {
      padding: 5px 10px;
      border-radius: 8px;
      border: 1px solid transparent;
      background: transparent;
      color: #13294b;
      font-weight: 500;
    }
    .nav-links a:hover { color: #9a7414; background: rgba(197, 155, 39, 0.14); }
    .nav-links a.pn-tab-active {
      color: #9a7414 !important;
      background: rgba(197, 155, 39, 0.18) !important;
      border-color: rgba(197, 155, 39, 0.5) !important;
      font-weight: 700 !important;
    }

    .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 0.84rem; font-weight: 500; }
    .btn-navy {
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      border: 1px solid rgba(224, 186, 76, 0.45);
      color: #ffffff;
      padding: 7px 13px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
    }
    .btn-navy:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #071a3d; }
    .btn-outline { background: #ffffff; color: #0b192c; border: 1px solid #cbd5e1; padding: 7px 13px; border-radius: 8px; font-weight: 600; cursor: pointer; }
    .btn-outline:hover { border-color: #c59b27; background: rgba(197, 155, 39, 0.16); color: #9a7414; }
    .btn-logout { background: #fee2e2; color: #991b1b; padding: 7px 12px; border-radius: 8px; font-weight: 600; }

    .banner {
      background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                  linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
      color: #ffffff;
      padding: 20px clamp(16px, 3vw, 40px);
      border-bottom: 3px solid #c59b27;
    }
    .banner h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: clamp(21px, 2.4vw, 27px); font-weight: 800; margin-bottom: 4px; }
    .banner p { color: #e2e8f0; font-size: 0.9rem; font-weight: 400; }

    .wrap { flex: 1; width: 100%; padding: 20px clamp(16px, 3vw, 40px) 36px; }

    .cards-4 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 14px;
      margin-bottom: 18px;
    }
    .stat-card {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-left: 4px solid #c59b27;
      border-radius: 12px;
      padding: 15px 17px;
      box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
    }
    .stat-card strong { display: block; font-size: 1.38rem; font-weight: 800; color: #0b192c; }
    .stat-card span { font-size: 0.84rem; color: #475569; font-weight: 500; }

    .panel {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px;
      padding: 18px 20px;
      box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
      margin-bottom: 18px;
    }
    .panel-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .panel-head h2 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.25rem; font-weight: 800; color: #0b192c; }

    .grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 12px;
    }
    .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 12px; }
    .field label { font-size: 0.84rem; font-weight: 600; color: #1e293b; }
    .field input, .field select, .field textarea {
      width: 100%;
      padding: 9px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 0.9rem;
      font-weight: 400;
      background: #fdfcfb;
      color: #0f172a;
    }

    .alert-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 11px 15px; border-radius: 9px; margin-bottom: 14px; font-weight: 600; font-size: 0.88rem; }
    .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; padding: 11px 15px; border-radius: 9px; margin-bottom: 14px; font-weight: 600; font-size: 0.88rem; }

    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; font-weight: 400; }
    th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    th { background: #0b192c; font-weight: 700; color: #ffffff; font-size: 0.82rem; }
    tbody tr:hover { background: #faf9f6; }
  </style>
  <script>
    function pnSwitchBrokerBox(boxName) {
      var propBox = document.getElementById('post-property-box');
      var blogBox = document.getElementById('add-blog-box');
      var dashData = document.getElementById('dashboard-overview-data');
      var propLink = document.getElementById('navTabProperty');
      var blogLink = document.getElementById('navTabBlog');
      var dashLink = document.getElementById('navTabDashboard');

      if (propBox) propBox.style.display = 'none';
      if (blogBox) blogBox.style.display = 'none';
      if (dashData) dashData.style.display = 'none';

      [propLink, blogLink, dashLink].forEach(function (el) {
        if (el) {
          el.classList.remove('active');
          el.classList.remove('pn-tab-active');
        }
      });

      if (boxName === 'property' && propBox) {
        propBox.style.display = 'block';
        if (propLink) propLink.classList.add('pn-tab-active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      } else if (boxName === 'blog' && blogBox) {
        blogBox.style.display = 'block';
        if (blogLink) blogLink.classList.add('pn-tab-active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      } else {
        if (dashData) dashData.style.display = 'block';
        if (dashLink) dashLink.classList.add('pn-tab-active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    }

    document.addEventListener('DOMContentLoaded', function () {
      var params = new URLSearchParams(window.location.search || '');
      var tabParam = (params.get('tab') || '').toLowerCase();
      var hash = window.location.hash || '';
      if (tabParam === 'blog' || hash === '#add-blog-box') {
        pnSwitchBrokerBox('blog');
      } else if (tabParam === 'property' || hash === '#post-property-box') {
        pnSwitchBrokerBox('property');
      } else {
        pnSwitchBrokerBox('none');
      }
    });
  </script>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
        <a href="../index.php" class="back-btn">🏠 Home</a>
        <a href="../index.php" class="brand-logo" title="Go to Home Page">PrimeNest<span>BROKER PORTAL</span></a>
      </div>

      <nav class="nav-links">
        <a href="dashboard.php" id="navTabDashboard" class="<?= $activeBox === 'none' ? 'pn-tab-active' : '' ?>" onclick="pnSwitchBrokerBox('none'); return false;">Dashboard</a>
        <a href="../broker-panel/properties.php">Listings</a>
        <a href="../broker-panel/enquires.php">Leads</a>
        <a href="../broker-panel/appointment.php">Site Visits</a>
        <a href="?tab=property" id="navTabProperty" class="<?= $activeBox === 'property' ? 'pn-tab-active' : '' ?>" onclick="pnSwitchBrokerBox('property'); return false;">+ Post Property</a>
        <a href="?tab=blog" id="navTabBlog" class="<?= $activeBox === 'blog' ? 'pn-tab-active' : '' ?>" onclick="pnSwitchBrokerBox('blog'); return false;">+ Add Blog</a>
      </nav>

      <div class="nav-right">
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Broker Desk — <?= e($brokerName) ?></h1>
    <p>Role: <?= e(strtoupper($brokerRole)) ?> · Monitor property listings, client inquiries, site visits, and active deals.</p>
  </section>

  <main class="wrap">
    <?php if ($postMsg !== ''): ?><div class="alert-ok">✓ <?= e($postMsg) ?></div><?php endif; ?>
    <?php if ($postErr !== ''): ?><div class="alert-err">⚠ <?= e($postErr) ?></div><?php endif; ?>

    <div id="dashboard-overview-data" style="display:<?= $activeBox === 'none' ? 'block' : 'none' ?>;">
      <div class="cards-4">
        <div class="stat-card">
          <strong><?= $propTotal ?></strong>
          <span>Total Properties</span>
        </div>
        <div class="stat-card">
          <strong><?= $leadTotal > 0 ? $leadTotal : $clientTotal ?></strong>
          <span><?= $leadTotal > 0 ? 'Client Leads' : 'Registered Clients' ?></span>
        </div>
        <div class="stat-card">
          <strong><?= $dealTotal ?></strong>
          <span>Active / Closed Deals</span>
        </div>
        <div class="stat-card">
          <strong><?= e(formatInr($commissionTotal)) ?></strong>
          <span>Commission Pipeline</span>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <h2>Recent Property Inventory</h2>
          <a href="../broker-panel/properties.php" class="btn-navy">Open Full Inventory →</a>
        </div>

        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Property Title</th>
                <th>Type</th>
                <th>Listing</th>
                <th>Location</th>
                <th>Price</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($listings) > 0): ?>
                <?php foreach ($listings as $item): ?>
                  <?php
                  $rawPrice = $item['price'] ?? '';
                  $dispPrice = is_numeric($rawPrice) ? formatInr($rawPrice) : (string)$rawPrice;
                  ?>
                  <tr>
                    <td>#<?= (int)($item['id'] ?? 0) ?></td>
                    <td><?= e($item['title'] ?? 'Property') ?></td>
                    <td><?= e($item['property_type'] ?? 'Residential') ?></td>
                    <td><?= e($item['listing_type'] ?? 'Sale') ?></td>
                    <td><?= e($item['location'] ?? '') ?><?= !empty($item['city']) ? ', ' . e($item['city']) : '' ?></td>
                    <td><?= e($dispPrice) ?></td>
                    <td><?= e(ucfirst((string)($item['status'] ?? 'available'))) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7">No property listings found in the database yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if (count($recentBlogs) > 0): ?>
        <div class="panel">
          <div class="panel-head">
            <h2>Recent Blogs</h2>
          </div>
          <div style="overflow-x:auto;">
            <table>
              <thead>
                <tr>
                  <th>Title</th>
                  <th>Category</th>
                  <th>Author</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentBlogs as $rb): ?>
                  <tr>
                    <td><?= e($rb['title'] ?? 'Blog Post') ?></td>
                    <td><?= e($rb['category'] ?? 'Market Guide') ?></td>
                    <td><?= e($rb['author'] ?? $brokerName) ?></td>
                    <td><?= e($rb['status'] ?? 'Published') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div id="post-property-box" class="panel" style="display:<?= $activeBox === 'property' ? 'block' : 'none' ?>;">
      <div class="panel-head">
        <h2>Post Property (Broker Desk)</h2>
        <button type="button" class="btn-outline" onclick="pnSwitchBrokerBox('none');">Back to Dashboard</button>
      </div>

      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="broker_post_property" />
        <div class="grid-2">
          <div class="field">
            <label>Property Title *</label>
            <input type="text" name="title" value="<?= e($pTitle) ?>" placeholder="e.g. 3 BHK Flat - Vesu, Surat" required />
          </div>
          <div class="field">
            <label>Price (INR) *</label>
            <input type="number" step="0.01" name="price" value="<?= e($pPrice > 0 ? (string)$pPrice : '') ?>" placeholder="e.g. 25000 or 6500000" required />
          </div>
          <div class="field">
            <label>Location / Locality *</label>
            <input type="text" name="location" value="<?= e($pLocation) ?>" placeholder="e.g. Vesu, Dindoli, Adajan" required />
          </div>
          <div class="field">
            <label>City</label>
            <input type="text" name="city" value="<?= e($pCity) ?>" placeholder="Surat" />
          </div>
          <div class="field">
            <label>Property Type</label>
            <select name="property_type">
              <?php foreach (['Residential','Commercial','Plot/Land','Industrial'] as $pt): ?>
                <option value="<?= e($pt) ?>" <?= $pPropertyType === $pt ? 'selected' : '' ?>><?= e($pt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Category</label>
            <select name="category">
              <?php foreach (['Apartment','Villa','Row House','Penthouse','Office','Shop','Showroom','Plot','Warehouse'] as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $pCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Listing Type</label>
            <select name="listing_type">
              <?php foreach (['Sale','Rent','Lease'] as $lt): ?>
                <option value="<?= e($lt) ?>" <?= $pListingType === $lt ? 'selected' : '' ?>><?= e($lt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Bedrooms (BHK)</label>
            <input type="number" name="bedrooms" min="0" value="<?= (int)$pBedrooms ?>" />
          </div>
          <div class="field">
            <label>Bathrooms</label>
            <input type="number" name="bathrooms" min="0" value="<?= (int)$pBathrooms ?>" />
          </div>
          <div class="field">
            <label>Area (sq.ft.)</label>
            <input type="text" name="area" value="<?= e($pArea) ?>" placeholder="e.g. 1,320 sqft" />
          </div>
          <div class="field">
            <label>Property Photo</label>
            <input type="file" name="property_image" accept="image/*" />
          </div>
        </div>

        <div class="field">
          <label>Highlights &amp; Description</label>
          <textarea name="description" rows="3" placeholder="Property details..."><?= e($pDescription) ?></textarea>
        </div>

        <button type="submit" class="btn-navy">Publish Property to Dashboard →</button>
      </form>
    </div>

    <div id="add-blog-box" class="panel" style="display:<?= $activeBox === 'blog' ? 'block' : 'none' ?>;">
      <div class="panel-head">
        <h2>Add Blog (Broker Desk)</h2>
        <button type="button" class="btn-outline" onclick="pnSwitchBrokerBox('none');">Back to Dashboard</button>
      </div>

      <form method="POST">
        <input type="hidden" name="action" value="broker_add_blog" />
        <div class="grid-2">
          <div class="field">
            <label>Blog Title *</label>
            <input type="text" name="blog_title" value="<?= e($bTitle) ?>" placeholder="e.g. Top Residential Areas in Vesu, Surat" required />
          </div>
          <div class="field">
            <label>Category</label>
            <select name="blog_category">
              <?php foreach (['Market Guide', 'Locality Insights', 'Buying Tips', 'Commercial', 'Investment'] as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $bCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Status</label>
            <select name="blog_status">
              <?php foreach (['Published', 'Draft'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $bStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Short Summary (Excerpt)</label>
            <input type="text" name="blog_excerpt" value="<?= e($bExcerpt) ?>" placeholder="Brief summary (optional)..." />
          </div>
        </div>

        <div class="field">
          <label>Blog Content *</label>
          <textarea name="blog_content" rows="4" placeholder="Write your blog article here..." required><?= e($bContent) ?></textarea>
        </div>

        <button type="submit" class="btn-navy">Publish Blog →</button>
      </form>
    </div>
  </main>

  <?php
  $showConnectBanner = false;
  if (file_exists(__DIR__ . '/../includes/footer.php')) {
      include __DIR__ . '/../includes/footer.php';
  } elseif (file_exists(__DIR__ . '/../components/footer.php')) {
      include __DIR__ . '/../components/footer.php';
  }
  ?>
</body>
</html>