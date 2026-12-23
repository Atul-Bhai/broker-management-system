<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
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

$partners = function_exists('pn_partners_list') ? pn_partners_list() : (function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
]);

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261202';

if (empty($_SESSION['admin_id']) && empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$adminName = (string)($_SESSION['user_name'] ?? 'Admin');

function pnAdminIndexCount($conn, string $table): int {
    $allowed = ['properties', 'blogs', 'brokers', 'clients', 'deals', 'appointments', 'payments', 'commissions', 'enquiries'];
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

$propCount   = pnAdminIndexCount($conn, 'properties');
$brokerCount = pnAdminIndexCount($conn, 'brokers');
$clientCount = pnAdminIndexCount($conn, 'clients');
$dealCount   = pnAdminIndexCount($conn, 'deals');

$recentProps = [];
if ($conn) {
    try {
        $chk = @$conn->query("SHOW TABLES LIKE 'properties'");
        if ($chk && $chk->num_rows > 0) {
            $res = @$conn->query("SELECT id, title, property_type, listing_type, location, city, price, status FROM properties ORDER BY id DESC LIMIT 8");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $recentProps[] = $row;
                }
            }
        }
    } catch (Throwable $err) {
        $recentProps = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Panel | PrimeNest Realty</title>
  <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    html, body {
      width: 100%;
      max-width: 100%;
      overflow-x: hidden;
      font-family: 'Segoe UI', system-ui, Arial, Helvetica, sans-serif;
      background: #faf9f6;
      color: #0f172a;
      font-size: 0.96rem;
      font-weight: 400;
      line-height: 1.55;
    }
    a { text-decoration: none; color: inherit; }
    button { font-family: inherit; }

    .workspace { display: flex; min-height: 100vh; width: 100%; }

    .sidebar {
      width: 235px;
      flex-shrink: 0;
      background: linear-gradient(180deg, #071a3d 0%, #0b192c 100%);
      border-right: 3px solid #c59b27;
      color: #ffffff;
      padding: 18px 12px;
    }
    .sidebar-brand { font-size: 1.5rem; font-weight: 700; color: #ffffff; padding: 0 10px 4px; display: block; }
    .sidebar-sub {
      font-size: 0.72rem; font-weight: 700; letter-spacing: 1.8px; text-transform: uppercase;
      color: #fde68a; padding: 0 10px 10px; margin-bottom: 10px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    }
    .sidebar-nav { display: flex; flex-direction: column; gap: 5px; }
    .side-link {
      display: block; padding: 9px 12px; border-radius: 8px;
      font-size: 0.9rem; font-weight: 400; color: #e2e8f0; transition: all 0.2s ease;
    }
    .side-link:hover { background: rgba(197, 155, 39, 0.18); color: #fde68a; }
    .side-link.active { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #ffffff; font-weight: 600; }

    .main-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }

    .banner {
      background: linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
      color: #ffffff;
      padding: 18px clamp(16px, 3vw, 36px);
      border-bottom: 3px solid #c59b27;
    }
    .banner-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .banner-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .banner h1 { font-size: clamp(21px, 2.6vw, 30px); font-weight: 700; line-height: 1.15; margin: 0; }
    .banner p { color: #fde68a; font-size: 0.88rem; font-weight: 400; margin-top: 2px; }

    .btn {
      display: inline-block; padding: 7px 13px; border-radius: 8px;
      font-size: 0.86rem; font-weight: 400; border: 1px solid rgba(224, 186, 76, 0.45);
      background: rgba(255, 255, 255, 0.12); color: #fff; cursor: pointer;
    }
    .btn:hover { background: #c59b27; color: #071a3d; border-color: #e0ba4c; }
    .btn-primary {
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      color: #fff; border-color: rgba(224, 186, 76, 0.4); padding: 8px 16px; font-weight: 600;
    }
    .btn-primary:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #fff; }
    .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fca5a5; padding: 7px 13px; font-size: 0.86rem; font-weight: 400; }
    .btn-danger:hover { background: #dc2626; color: #fff; border-color: #dc2626; }

    .wrap { flex: 1; min-width: 0; width: 100%; padding: 20px clamp(16px, 3vw, 36px) 40px; }

    .cards-4 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
      gap: 14px;
      margin-bottom: 18px;
    }
    .stat-card {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-left: 4px solid #c59b27;
      border-radius: 12px;
      padding: 16px 18px;
      box-shadow: 0 5px 16px rgba(15, 23, 42, 0.04);
      transition: transform 0.2s ease;
    }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card strong { display: block; font-size: 1.55rem; font-weight: 700; color: #0b192c; }
    .stat-card span { font-size: 0.88rem; color: #475569; font-weight: 400; }

    .card {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px;
      padding: clamp(15px, 2.2vw, 22px);
      margin-bottom: 16px;
      box-shadow: 0 5px 16px rgba(15, 23, 42, 0.04);
      width: 100%;
    }
    .panel-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .panel-head h3 { font-size: 1.12rem; font-weight: 700; color: #0b192c; }

    .table-wrap { width: 100%; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; background: #fff; min-width: 680px; }
    th, td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 0.88rem; font-weight: 400; }
    th { background: #0b192c; color: #ffffff; font-weight: 600; font-size: 0.84rem; }
    tbody tr:hover { background: #faf9f6; }

    .partners-strip {
      background: #fff; border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px; padding: 16px 18px; display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px;
    }
    .partner-item strong { display: block; color: #0b192c; font-size: 0.98rem; font-weight: 700; }
    .partner-item small { display: block; color: #475569; margin: 2px 0 4px; font-size: 0.84rem; font-weight: 400; }
    .partner-item a { color: #9a7414; font-weight: 400; font-size: 0.9rem; }

    @media (max-width: 900px) {
      .workspace { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #c59b27; padding: 14px; }
      .sidebar-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 6px; }
    }
  </style>
</head>
<body>
<div class="workspace">
  <aside class="sidebar">
    <a href="dashboard.php" class="sidebar-brand">PrimeNest</a>
    <div class="sidebar-sub">Admin Menu</div>
    <nav class="sidebar-nav">
      <a href="dashboard.php" class="side-link active">Dashboard</a>
      <a href="module.php?type=properties" class="side-link">Properties</a>
      <a href="module.php?type=blogs" class="side-link">Blogs</a>
      <a href="module.php?type=brokers" class="side-link">Brokers</a>
      <a href="module.php?type=clients" class="side-link">Clients</a>
      <a href="module.php?type=appointments" class="side-link">Appointments</a>
      <a href="module.php?type=deals" class="side-link">Deals</a>
      <a href="module.php?type=payments" class="side-link">Payments</a>
      <a href="module.php?type=commissions" class="side-link">Commissions</a>
      <a href="module.php?type=enquiries" class="side-link">Enquiries</a>
      <a href="commissions.php" class="side-link">Commissions &amp; Payouts</a>
    </nav>
  </aside>

  <div class="main-col">
    <header class="banner">
      <div class="banner-top">
        <div class="banner-left">
          <button type="button" class="btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
          <div>
            <h1>Admin Control Center — <?= e($adminName) ?></h1>
            <p>Overview of properties, brokers, clients, and deals across PrimeNest Realty</p>
          </div>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <a href="dashboard.php" class="btn">Dashboard</a>
          <a href="commissions.php" class="btn">Commissions</a>
          <a href="../index.php" class="btn">View Website</a>
          <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
      </div>
    </header>

    <main class="wrap">
      <div class="cards-4">
        <a href="module.php?type=properties" class="stat-card">
          <strong><?= $propCount ?></strong>
          <span>Properties</span>
        </a>
        <a href="module.php?type=brokers" class="stat-card">
          <strong><?= $brokerCount ?></strong>
          <span>Brokers</span>
        </a>
        <a href="module.php?type=clients" class="stat-card">
          <strong><?= $clientCount ?></strong>
          <span>Clients</span>
        </a>
        <a href="module.php?type=deals" class="stat-card">
          <strong><?= $dealCount ?></strong>
          <span>Deals</span>
        </a>
      </div>

      <div class="card">
        <div class="panel-head">
          <h3>Recent Properties</h3>
          <a href="module.php?type=properties" class="btn btn-primary">Manage All Properties →</a>
        </div>

        <div class="table-wrap">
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
              <?php if (count($recentProps) > 0): ?>
                <?php foreach ($recentProps as $rp): ?>
                  <?php
                  $rawP = $rp['price'] ?? 0;
                  $fmtP = is_numeric($rawP) ? formatInr($rawP) : (string)$rawP;
                  ?>
                  <tr>
                    <td>#<?= (int)($rp['id'] ?? 0) ?></td>
                    <td><?= e($rp['title'] ?? 'Property') ?></td>
                    <td><?= e($rp['property_type'] ?? 'Residential') ?></td>
                    <td><?= e($rp['listing_type'] ?? 'Sale') ?></td>
                    <td><?= e($rp['location'] ?? '') ?><?= !empty($rp['city']) ? ', ' . e($rp['city']) : '' ?></td>
                    <td><?= e($fmtP) ?></td>
                    <td><?= e(ucfirst((string)($rp['status'] ?? 'available'))) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7">No properties found yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="partners-strip">
        <?php foreach ($partners as $p): ?>
          <?php $cleanPhone = preg_replace('/\D+/', '', (string)($p["raw"] ?? $p["phone"] ?? "")); ?>
          <div class="partner-item">
            <strong><?= e($p["name"] ?? "") ?></strong>
            <small><?= e($p["role"]) ?></small>
            <a href="tel:<?= e($cleanPhone) ?>">📞 <?= e($p["phone"]) ?></a>
          </div>
        <?php endforeach; ?>
      </div>
    </main>
  </div>
</div>
</body>
</html>