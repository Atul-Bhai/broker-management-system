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
        $num = (float)$amount;
        if ($num >= 10000000) return '₹' . number_format($num / 10000000, 2) . ' Cr';
        if ($num >= 100000) return '₹' . number_format($num / 100000, 2) . ' Lac';
        return '₹' . number_format($num, $decimals);
    }
}

if (empty($_SESSION['user_id']) && empty($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$sessRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if ($sessRole !== '' && $sessRole !== 'broker' && $sessRole !== 'admin') {
    header('Location: ../user/dashboard.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$properties = [];

if ($conn) {
    try {
        if ($search !== '') {
            $stmt = @$conn->prepare("SELECT * FROM properties WHERE title LIKE ? OR location LIKE ? OR city LIKE ? ORDER BY id DESC");
            if ($stmt) {
                $like = '%' . $search . '%';
                $stmt->bind_param("sss", $like, $like, $like);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($res && $row = $res->fetch_assoc()) {
                    $properties[] = $row;
                }
                $stmt->close();
            }
        } else {
            $res = @$conn->query("SELECT * FROM properties ORDER BY id DESC");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $properties[] = $row;
                }
            }
        }
    } catch (Throwable $err) {
        $properties = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Broker Properties | PrimeNest Realty</title>
  <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    body {
      font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #faf9f6;
      color: #0f172a;
      font-size: 0.96rem;
      font-weight: 400;
      line-height: 1.55;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    a { text-decoration: none; color: inherit; }
    button, input { font-family: inherit; }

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
    .brand-logo { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 22px; font-weight: 800; color: #0b192c; line-height: 1.05; }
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
    .nav-links a { padding: 5px 10px; border-radius: 8px; }
    .nav-links a:hover, .nav-links a.active { color: #9a7414; background: rgba(197, 155, 39, 0.14); font-weight: 700; }

    .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 0.84rem; font-weight: 500; }
    .btn-navy { background: linear-gradient(135deg, #0b192c 0%, #13294b 100%); color: #ffffff; padding: 7px 13px; border-radius: 8px; font-weight: 600; border: 1px solid rgba(224, 186, 76, 0.4); }
    .btn-navy:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); }
    .btn-outline { background: #ffffff; color: #0b192c; border: 1px solid #cbd5e1; padding: 7px 13px; border-radius: 8px; font-weight: 500; }
    .btn-outline:hover { border-color: #c59b27; color: #9a7414; }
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

    .panel {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px;
      padding: 18px 20px;
      box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
    }
    .panel-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 16px;
    }
    .search-form { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .search-form input {
      padding: 9px 13px;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      font-size: 0.92rem;
      font-weight: 400;
      min-width: 220px;
      background: #fdfcfb;
      color: #0f172a;
    }
    .search-form input:focus {
      outline: none;
      border-color: #c59b27;
      box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
    }

    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; font-weight: 400; }
    th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    th { background: #0b192c; font-weight: 700; color: #ffffff; font-size: 0.82rem; }
    tbody tr:hover { background: #faf9f6; }
  </style>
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
        <a href="../broker/dashboard.php">Dashboard</a>
        <a href="properties.php" class="active">Listings</a>
        <a href="enquires.php">Leads</a>
        <a href="appointment.php">Site Visits</a>
        <a href="../broker/dashboard.php?tab=property">+ Post Property</a>
        <a href="../broker/dashboard.php?tab=blog">+ Add Blog</a>
      </nav>

      <div class="nav-right">
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Broker Property Inventory</h1>
    <p>Search and review active residential, commercial, and land listings.</p>
  </section>

  <main class="wrap">
    <div class="panel">
      <div class="panel-top">
        <form method="GET" class="search-form">
          <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search title, location, or city..." />
          <button type="submit" class="btn-navy">Search</button>
          <?php if ($search !== ''): ?>
            <a href="properties.php" class="btn-outline">Reset</a>
          <?php endif; ?>
        </form>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <a href="../index.php" class="btn-outline">← Home Page</a>
          <a href="../broker/dashboard.php" class="btn-outline">Back to Broker Desk →</a>
        </div>
      </div>

      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Title</th>
              <th>Type</th>
              <th>Listing</th>
              <th>Location</th>
              <th>Price</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($properties) > 0): ?>
              <?php foreach ($properties as $p): ?>
                <?php
                $rawPrice = $p['price'] ?? 0;
                $dispPrice = is_numeric($rawPrice) ? formatInr($rawPrice) : (string)$rawPrice;
                ?>
                <tr>
                  <td>#<?= (int)($p['id'] ?? 0) ?></td>
                  <td><?= e($p['title'] ?? 'Property') ?></td>
                  <td><?= e($p['property_type'] ?? 'Residential') ?></td>
                  <td><?= e($p['listing_type'] ?? 'Sale') ?></td>
                  <td><?= e($p['location'] ?? '') ?><?= !empty($p['city']) ? ', ' . e($p['city']) : '' ?></td>
                  <td><?= e($dispPrice) ?></td>
                  <td><?= e(ucfirst((string)($p['status'] ?? 'available'))) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="7">No matching properties found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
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