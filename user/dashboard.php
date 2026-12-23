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

if (empty($_SESSION['user_id']) && empty($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$userId   = (int)($_SESSION['user_id'] ?? 0);
$userName = trim((string)($_SESSION['user_name'] ?? ''));
if ($userName === '') {
    $userName = 'Client User';
}

$userRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if ($userRole === '' && $conn && $userId > 0) {
    $rStmt = @$conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    if ($rStmt) {
        $rStmt->bind_param("i", $userId);
        $rStmt->execute();
        $rRes = $rStmt->get_result();
        if ($rRes && $rRow = $rRes->fetch_assoc()) {
            $userRole = strtolower(trim((string)($rRow['role'] ?? '')));
        }
        $rStmt->close();
    }
}
if ($userRole === '' || $userRole === 'user') {
    $userRole = !empty($_SESSION['admin_id']) ? 'admin' : 'client';
}
$_SESSION['user_role'] = $userRole;

if ($userRole === 'broker') {
    header('Location: ../broker/dashboard.php');
    exit;
} elseif ($userRole === 'admin') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$propCount        = 0;
$appointmentCount = 0;
$recentProps      = [];

if ($conn) {
    $cRes = @$conn->query("SELECT COUNT(*) AS total FROM properties");
    if ($cRes && $cRow = $cRes->fetch_assoc()) {
        $propCount = (int)($cRow['total'] ?? 0);
    }

    if ($userId > 0) {
        $appStmt = @$conn->prepare("
            SELECT COUNT(a.id) AS total
            FROM appointments a
            INNER JOIN clients c ON a.client_id = c.id
            WHERE c.user_id = ?
        ");
        if ($appStmt) {
            $appStmt->bind_param("i", $userId);
            $appStmt->execute();
            $appRes = $appStmt->get_result();
            if ($appRes && $appRow = $appRes->fetch_assoc()) {
                $appointmentCount = (int)($appRow['total'] ?? 0);
            }
            $appStmt->close();
        }
    }

    $pRes = @$conn->query("SELECT id, title, location, city, price, property_type, listing_type, status FROM properties ORDER BY id DESC LIMIT 6");
    if ($pRes) {
        while ($row = $pRes->fetch_assoc()) {
            $recentProps[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Client Dashboard | PrimeNest Realty</title>
  <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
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
    button { font-family: inherit; }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .stat-card strong, .panel-head h2, .footer strong {
      font-weight: 400 !important;
      letter-spacing: -0.01em;
    }

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid rgba(197, 155, 39, 0.25);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .topbar-inner {
      width: 100%;
      padding: 9px clamp(16px, 3vw, 40px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }
    .brand-left { display: flex; align-items: center; gap: 8px; }
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 11px;
      border-radius: 999px;
      border: 1px solid rgba(197, 155, 39, 0.35);
      background: #faf9f6;
      color: #0b192c;
      font-size: 0.78rem;
      font-weight: 400;
      cursor: pointer;
    }
    .back-btn:hover { background: #0b192c; color: #ffffff; }
    .brand-logo { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 20px; color: #0b192c; line-height: 1.05; }
    .brand-logo span { display: block; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 8.5px; letter-spacing: 1.8px; color: #9a7414; }

    .menu-wrap { position: relative; }
    .menu-toggle {
      display: inline-flex;
      flex-direction: column;
      justify-content: center;
      gap: 4px;
      width: 36px;
      height: 32px;
      padding: 0 8px;
      border-radius: 8px;
      border: 1px solid rgba(197, 155, 39, 0.45);
      background: #faf9f6;
      cursor: pointer;
    }
    .menu-toggle span {
      display: block;
      width: 100%;
      height: 2px;
      background: #0b192c;
      border-radius: 2px;
    }
    .menu-toggle:hover { background: #0b192c; }
    .menu-toggle:hover span { background: #fde68a; }

    .menu-dropdown {
      display: none;
      position: absolute;
      left: 0;
      top: calc(100% + 8px);
      min-width: 210px;
      background: #ffffff;
      color: #0f172a;
      border: 1px solid rgba(197, 155, 39, 0.35);
      border-radius: 10px;
      box-shadow: 0 12px 28px rgba(11, 25, 44, 0.16);
      padding: 6px;
      z-index: 200;
    }
    .menu-dropdown.open { display: block; }
    .menu-dropdown a {
      display: block;
      padding: 7px 11px;
      border-radius: 7px;
      font-size: 0.82rem;
      font-weight: 400;
      color: #0b192c;
    }
    .menu-dropdown a:hover, .menu-dropdown a.active {
      background: rgba(197, 155, 39, 0.16);
      color: #9a7414;
    }

    .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 0.78rem; font-weight: 400; }
    .btn-home { background: #ffffff; color: #0b192c; border: 1px solid #cbd5e1; padding: 6px 12px; border-radius: 8px; font-weight: 400; }
    .btn-home:hover { border-color: #c59b27; color: #9a7414; }
    .btn-navy { background: linear-gradient(135deg, #0b192c 0%, #13294b 100%); color: #ffffff; padding: 6px 12px; border-radius: 8px; font-weight: 400; border: 1px solid rgba(224, 186, 76, 0.4); }
    .btn-navy:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); }
    .btn-gold { background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%); color: #071a3d; padding: 6px 12px; border-radius: 8px; font-weight: 400; }
    .btn-logout { background: #fee2e2; color: #991b1b; padding: 6px 12px; border-radius: 8px; font-weight: 400; }

    .banner {
      background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                  linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
      color: #ffffff;
      padding: 20px clamp(16px, 3vw, 40px);
      border-bottom: 3px solid #c59b27;
    }
    .banner h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: clamp(20px, 2.2vw, 26px); margin-bottom: 4px; }
    .banner p { color: #e2e8f0; font-size: 0.84rem; font-weight: 400; }

    .wrap { flex: 1; width: 100%; padding: 18px clamp(16px, 3vw, 40px) 32px; }

    .cards-3 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 12px;
      margin-bottom: 16px;
    }
    .stat-card {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-left: 4px solid #c59b27;
      border-radius: 12px;
      padding: 13px 16px;
      box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
    }
    .stat-card strong { display: block; font-size: 1.25rem; color: #0b192c; }
    .stat-card span { font-size: 0.8rem; color: #475569; font-weight: 400; }

    .panel {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px;
      padding: 16px 18px;
      box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
    }
    .panel-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 12px;
    }
    .panel-head h2 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.15rem; color: #0b192c; }
    .panel-actions { display: flex; gap: 8px; flex-wrap: wrap; }

    table { width: 100%; border-collapse: collapse; font-size: 0.84rem; font-weight: 400; }
    th, td { padding: 9px 11px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    th { background: #0b192c; font-weight: 400; color: #ffffff; font-size: 0.78rem; }
    td a.prop-link { color: #0b192c; font-weight: 400; }
    td a.prop-link:hover { color: #9a7414; text-decoration: underline; }

    .footer {
      background: linear-gradient(180deg, #0b192c 0%, #071a3d 100%);
      color: #e2e8f0;
      border-top: 3px solid #c59b27;
      padding: 15px clamp(16px, 3vw, 40px);
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      font-size: 0.78rem;
      font-weight: 400;
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
        <a href="dashboard.php" class="brand-logo">PrimeNest<span>CLIENT PORTAL</span></a>
        <div class="menu-wrap">
          <button type="button" class="menu-toggle" id="dashMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
          </button>
          <div class="menu-dropdown" id="dashMenuDropdown">
            <a href="dashboard.php" class="active">User Dashboard</a>
            <a href="properties.php">Properties</a>
            <a href="appointments.php">My Appointments</a>
            <a href="../index.php">Home</a>
            <a href="../auth/logout.php">Logout</a>
          </div>
        </div>
      </div>

      <div class="nav-right">
        <a href="../index.php" class="btn-home">Home</a>
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Welcome, <?= e($userName) ?></h1>
    <p>Account Role: <?= e(strtoupper($userRole)) ?> · Browse properties and manage your site-visit appointments.</p>
  </section>

  <main class="wrap">
    <div class="cards-3">
      <div class="stat-card">
        <strong><?= $propCount ?></strong>
        <span>Total Active Properties</span>
      </div>
      <div class="stat-card">
        <strong><?= (int)$appointmentCount ?></strong>
        <span>My Appointments &amp; Enquiries</span>
      </div>
      <div class="stat-card">
        <strong>Surat, GJ</strong>
        <span>Primary Service Region</span>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Latest Properties</h2>
        <div class="panel-actions">
          <a href="appointments.php" class="btn-gold">My Appointments →</a>
          <a href="properties.php" class="btn-navy">Browse Client Properties →</a>
        </div>
      </div>

      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr>
              <th>Title</th>
              <th>Type</th>
              <th>Listing</th>
              <th>Location</th>
              <th>Price</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($recentProps) > 0): ?>
              <?php foreach ($recentProps as $rp): ?>
                <?php
                $rawP = $rp['price'] ?? '';
                $fmtP = is_numeric($rawP) ? formatInr($rawP) : (string)$rawP;
                $pid  = (int)($rp['id'] ?? 0);
                ?>
                <tr>
                  <td>
                    <?php if ($pid > 0): ?>
                      <a href="properties-details.php?id=<?= $pid ?>" class="prop-link"><?= e($rp['title'] ?? 'Property') ?></a>
                    <?php else: ?>
                      <?= e($rp['title'] ?? 'Property') ?>
                    <?php endif; ?>
                  </td>
                  <td><?= e($rp['property_type'] ?? 'Residential') ?></td>
                  <td><?= e($rp['listing_type'] ?? 'Sale') ?></td>
                  <td><?= e($rp['location'] ?? '') ?><?= !empty($rp['city']) ? ', ' . e($rp['city']) : '' ?></td>
                  <td><?= e($fmtP) ?></td>
                  <td><?= e(ucfirst((string)($rp['status'] ?? 'available'))) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6">No properties found yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer class="footer">
    <div><strong>PrimeNest Realty</strong> — Surat, Gujarat</div>
    <div>Atul Baghel (9638350798) · Sumit Sharma (8140189202) · Kanhaiya Patel (88662 57719)</div>
  </footer>

  <script>
  (function () {
    var btn = document.getElementById('dashMenuBtn');
    var menu = document.getElementById('dashMenuDropdown');
    if (!btn || !menu) return;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var isOpen = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function () {
      menu.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    });
  })();
  </script>
</body>
</html>