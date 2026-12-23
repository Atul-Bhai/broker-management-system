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

function pnAdminTableExists($conn, string $table): bool {
    if (!$conn) return false;
    $clean = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if ($clean === '') return false;
    try {
        $safeTable = $conn->real_escape_string($clean);
        $chk = @$conn->query("SHOW TABLES LIKE '{$safeTable}'");
        return (bool)($chk && $chk->num_rows > 0);
    } catch (Throwable $err) {
        return false;
    }
}

function pnAdminHasCol($conn, string $table, string $col): bool {
    if (!$conn) return false;
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeCol   = $conn->real_escape_string($col);
    try {
        $res = @$conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
        return (bool)($res && $res->num_rows > 0);
    } catch (Throwable $err) {
        return false;
    }
}

function pnDefaultBlogCount(): int {
    return 15;
}

function pnDashRedirect(string $ok = '', string $err = ''): never {
    if ($ok !== '') $_SESSION['pn_dash_ok'] = $ok;
    if ($err !== '') $_SESSION['pn_dash_err'] = $err;
    header('Location: dashboard.php?updated=1');
    exit;
}

$dashMsg = '';
$dashErr = '';
if (isset($_GET['updated'])) {
    if (!empty($_SESSION['pn_dash_ok'])) {
        $dashMsg = (string)$_SESSION['pn_dash_ok'];
        unset($_SESSION['pn_dash_ok']);
    }
    if (!empty($_SESSION['pn_dash_err'])) {
        $dashErr = (string)$_SESSION['pn_dash_err'];
        unset($_SESSION['pn_dash_err']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && pnAdminTableExists($conn, 'properties')) {
    $dashAction = (string)($_POST['dash_prop_action'] ?? '');

    if ($dashAction === 'set_prop_status') {
        $propId    = (int)($_POST['prop_id'] ?? 0);
        $newStatus = strtolower(trim((string)($_POST['new_status'] ?? '')));
        if ($propId > 0 && in_array($newStatus, ['available', 'sold'], true) && pnAdminHasCol($conn, 'properties', 'status')) {
            $stmt = @$conn->prepare("UPDATE `properties` SET `status` = ? WHERE `id` = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("si", $newStatus, $propId);
                if ($stmt->execute()) {
                    $stmt->close();
                    pnDashRedirect("Property #{$propId} status '{$newStatus}' set ho gaya.");
                }
                $stmt->close();
            }
        }
        pnDashRedirect('', 'Property status update nahi ho saka.');
    }

    if ($dashAction === 'delete_prop') {
        $propId = (int)($_POST['prop_id'] ?? 0);
        if ($propId > 0) {
            if (pnAdminHasCol($conn, 'properties', 'status')) {
                $soft = @$conn->prepare("UPDATE `properties` SET `status` = 'deleted' WHERE `id` = ? LIMIT 1");
                if ($soft) {
                    $soft->bind_param("i", $propId);
                    if ($soft->execute()) {
                        $soft->close();
                        pnDashRedirect("Property #{$propId} deleted status mein move ho gayi.");
                    }
                    $soft->close();
                }
            }

            $imgPaths = [];
            if (pnAdminTableExists($conn, 'property_images')) {
                $qImg = @$conn->prepare("SELECT `image_path` FROM `property_images` WHERE `property_id` = ?");
                if ($qImg) {
                    $qImg->bind_param("i", $propId);
                    $qImg->execute();
                    $rImg = $qImg->get_result();
                    while ($rImg && $rowImg = $rImg->fetch_assoc()) {
                        if (!empty($rowImg['image_path'])) {
                            $rel = ltrim(preg_replace("#^(\./|\.\./)+#", "", (string)$rowImg['image_path']), "/\\");
                            $full = @realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . $rel);
                            $root = @realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
                            if ($full && $root && strpos($full, $root) === 0 && is_file($full)) {
                                $imgPaths[] = $full;
                            }
                        }
                    }
                    $qImg->close();
                }
            }

            $conn->begin_transaction();
            try {
                if (pnAdminTableExists($conn, 'property_images')) {
                    $dImg = @$conn->prepare("DELETE FROM `property_images` WHERE `property_id` = ?");
                    if ($dImg) {
                        $dImg->bind_param("i", $propId);
                        $dImg->execute();
                        $dImg->close();
                    }
                }
                $dProp = @$conn->prepare("DELETE FROM `properties` WHERE `id` = ? LIMIT 1");
                if (!$dProp) {
                    throw new Exception('Delete query prepare nahi ho saki.');
                }
                $dProp->bind_param("i", $propId);
                if (!$dProp->execute()) {
                    $dProp->close();
                    throw new Exception('Property delete nahi ho saki.');
                }
                $dProp->close();
                $conn->commit();

                foreach ($imgPaths as $fp) {
                    if (is_file($fp)) @unlink($fp);
                }
                pnDashRedirect("Property #{$propId} delete ho gayi.");
            } catch (Throwable $ex) {
                $conn->rollback();
                pnDashRedirect('', $ex->getMessage());
            }
        }
        pnDashRedirect('', 'Invalid property ID.');
    }

    if ($dashAction === 'edit_prop') {
        $propId   = (int)($_POST['prop_id'] ?? 0);
        $title    = trim((string)($_POST['title'] ?? ''));
        $ptype    = trim((string)($_POST['property_type'] ?? 'Residential'));
        $ltype    = trim((string)($_POST['listing_type'] ?? 'Sale'));
        $location = trim((string)($_POST['location'] ?? ''));
        $price    = (float)($_POST['price'] ?? 0);
        $status   = strtolower(trim((string)($_POST['status'] ?? 'available')));

        if ($propId <= 0 || $title === '' || $location === '' || $price < 0 || !in_array($status, ['available', 'sold', 'pending', 'deleted'], true)) {
            pnDashRedirect('', 'Edit ke liye sahi details bharein.');
        }

        $sets = [];
        $types = '';
        $vals  = [];

        $addSet = static function (string $col, string $bType, $val) use (&$sets, &$types, &$vals, $conn): void {
            if (pnAdminHasCol($conn, 'properties', $col)) {
                $sets[] = "`{$col}` = ?";
                $types .= $bType;
                $vals[] = $val;
            }
        };

        $addSet('title', 's', $title);
        $addSet('property_type', 's', $ptype);
        $addSet('listing_type', 's', $ltype);
        $addSet('location', 's', $location);
        $addSet('price', 'd', $price);
        $addSet('status', 's', $status);

        if (!empty($sets)) {
            $sql = "UPDATE `properties` SET " . implode(', ', $sets) . " WHERE `id` = ? LIMIT 1";
            $stmt = @$conn->prepare($sql);
            if ($stmt) {
                $types .= 'i';
                $vals[] = $propId;
                $stmt->bind_param($types, ...$vals);
                if ($stmt->execute()) {
                    $stmt->close();
                    pnDashRedirect("Property #{$propId} update ho gayi.");
                }
                $stmt->close();
            }
        }
        pnDashRedirect('', 'Property update nahi ho saki.');
    }
}

function pnAdminCount($conn, string $table): int {
    if (!pnAdminTableExists($conn, $table)) {
        return ($table === 'blogs') ? pnDefaultBlogCount() : 0;
    }
    try {
        $where = "";
        if ($table === 'properties' && pnAdminHasCol($conn, 'properties', 'status')) {
            $where = " WHERE LOWER(TRIM(COALESCE(`status`, ''))) NOT IN ('deleted', 'inactive')";
        } elseif ($table === 'blogs' && pnAdminHasCol($conn, 'blogs', 'status')) {
            $where = " WHERE LOWER(TRIM(COALESCE(`status`, ''))) NOT IN ('deleted', 'inactive', 'trash')";
        }
        $res = @$conn->query("SELECT COUNT(*) AS total FROM `{$table}`{$where}");
        if ($res && $row = $res->fetch_assoc()) {
            $cnt = (int)($row['total'] ?? 0);
            if ($table === 'blogs' && $cnt === 0) {
                return pnDefaultBlogCount();
            }
            return $cnt;
        }
    } catch (Throwable $err) {
        return ($table === 'blogs') ? pnDefaultBlogCount() : 0;
    }
    return ($table === 'blogs') ? pnDefaultBlogCount() : 0;
}

function pnAdminRows($conn, string $table, int $limit = 6): array {
    $rows = [];
    if (!pnAdminTableExists($conn, $table)) {
        return $rows;
    }
    $safeLimit = max(1, min(50, $limit));
    $whereSql  = ($table === 'properties' && pnAdminHasCol($conn, 'properties', 'status'))
        ? " WHERE LOWER(TRIM(COALESCE(`status`, ''))) NOT IN ('deleted', 'inactive')"
        : "";
    $orderSql  = pnAdminHasCol($conn, $table, 'id') ? " ORDER BY `id` DESC" : "";
    try {
        $res = @$conn->query("SELECT * FROM `{$table}`{$whereSql}{$orderSql} LIMIT {$safeLimit}");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
    } catch (Throwable $err) {
        $rows = [];
    }
    return $rows;
}

$propCount        = pnAdminCount($conn, 'properties');
$brokerCount      = pnAdminCount($conn, 'brokers');
$clientCount      = pnAdminCount($conn, 'clients');
$dealCount        = pnAdminCount($conn, 'deals');
$enquiryCount     = pnAdminCount($conn, 'enquiries');
$appointmentCount = pnAdminCount($conn, 'appointments');
$blogCount        = pnAdminCount($conn, 'blogs');
$paymentCount     = pnAdminCount($conn, 'payments');
$commissionCount  = pnAdminCount($conn, 'commissions');

$recentProps      = pnAdminRows($conn, 'properties', 8);
$recentEnquiries  = pnAdminRows($conn, 'enquiries', 6);
$recentAppts      = pnAdminRows($conn, 'appointments', 6);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard | PrimeNest Realty</title>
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
      font-size: 0.94rem;
      font-weight: 400;
      line-height: 1.5;
    }

    h1, h2, h3, h4, .sidebar-brand, .banner h1, .stat-card strong, .panel-head h3, th, .partner-item strong {
      font-weight: 400 !important;
      letter-spacing: -0.01em;
    }

    a { text-decoration: none; color: inherit; }
    button { font-family: inherit; }

    .workspace { display: flex; min-height: 100vh; width: 100%; }

    .sidebar {
      width: 230px;
      flex-shrink: 0;
      background: linear-gradient(180deg, #071a3d 0%, #0b192c 100%);
      border-right: 3px solid #c59b27;
      color: #ffffff;
      padding: 16px 11px;
    }
    .sidebar-brand { font-size: 1.35rem; color: #ffffff; padding: 0 10px 4px; display: block; }
    .sidebar-sub {
      font-size: 0.68rem; letter-spacing: 1.6px; text-transform: uppercase;
      color: #fde68a; padding: 0 10px 9px; margin-bottom: 9px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    }
    .sidebar-nav { display: flex; flex-direction: column; gap: 4px; }
    .side-link {
      display: block; padding: 8px 11px; border-radius: 8px;
      font-size: 0.82rem; font-weight: 400; color: #e2e8f0; transition: all 0.2s ease;
    }
    .side-link:hover { background: rgba(197, 155, 39, 0.18); color: #fde68a; }
    .side-link.active { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #ffffff; }

    .main-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }

    .banner {
      background: linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
      color: #ffffff;
      padding: 16px clamp(16px, 3vw, 36px);
      border-bottom: 3px solid #c59b27;
    }
    .banner-top { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
    .banner-left { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .banner h1 { font-size: clamp(19px, 2.2vw, 25px); line-height: 1.15; margin: 0; }
    .banner p { color: #fde68a; font-size: 0.82rem; font-weight: 400; margin-top: 2px; }

    .btn {
      display: inline-block; padding: 6px 12px; border-radius: 8px;
      font-size: 0.8rem; font-weight: 400; border: 1px solid rgba(224, 186, 76, 0.45);
      background: rgba(255, 255, 255, 0.12); color: #fff; cursor: pointer;
    }
    .btn:hover { background: #c59b27; color: #071a3d; border-color: #e0ba4c; }
    .btn-primary {
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      color: #fff; border-color: rgba(224, 186, 76, 0.4); padding: 7px 14px;
    }
    .btn-primary:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #fff; }
    .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fca5a5; padding: 5px 10px; font-size: 0.76rem; }
    .btn-danger:hover { background: #dc2626; color: #fff; border-color: #dc2626; }
    .btn-avail { background: #dcfce7; color: #166534; border-color: #86efac; padding: 5px 10px; font-size: 0.76rem; }
    .btn-avail:hover, .btn-avail.is-active {
      background: #16a34a !important;
      color: #ffffff !important;
      border-color: #14532d !important;
      box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.35);
    }
    .btn-sold { background: #fef3c7; color: #92400e; border-color: #fcd34d; padding: 5px 10px; font-size: 0.76rem; }
    .btn-sold:hover, .btn-sold.is-active {
      background: #dc2626 !important;
      color: #ffffff !important;
      border-color: #991b1b !important;
      box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.35);
    }
    .btn-edit { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; padding: 5px 10px; font-size: 0.76rem; }
    .btn-edit:hover { background: #2563eb; color: #fff; border-color: #1d4ed8; }

    .st-pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.74rem; text-transform: capitalize; }
    .st-available { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
    .st-sold { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    .st-other { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }

    .wrap { flex: 1; min-width: 0; width: 100%; padding: 18px clamp(16px, 3vw, 36px) 36px; }

    .alert-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; }
    .alert-err { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; }

    .cards-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 12px;
      margin-bottom: 16px;
    }
    .stat-card {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-left: 4px solid #c59b27;
      border-radius: 12px;
      padding: 13px 15px;
      box-shadow: 0 5px 16px rgba(15, 23, 42, 0.04);
      transition: transform 0.2s ease;
    }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card strong { display: block; font-size: 1.3rem; color: #0b192c; }
    .stat-card span { font-size: 0.8rem; color: #475569; font-weight: 400; }

    .card {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px;
      padding: clamp(14px, 2vw, 20px);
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
      margin-bottom: 12px;
    }
    .panel-head h3 { font-size: 1.02rem; color: #0b192c; }

    .edit-strip {
      display: none;
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      border-radius: 10px;
      padding: 12px;
      margin-bottom: 12px;
    }
    .edit-strip.open { display: block; }
    .edit-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
      gap: 8px;
      margin-top: 8px;
      align-items: center;
    }
    input, select {
      width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1;
      border-radius: 8px; font-size: 0.8rem; background: #fff; color: #0f172a;
    }

    .table-wrap { width: 100%; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; background: #fff; min-width: 680px; }
    th, td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 0.8rem; font-weight: 400; }
    th { background: #0b192c; color: #ffffff; font-size: 0.76rem; }
    tbody tr:hover { background: #faf9f6; }
    .act-flex { display: flex; gap: 4px; flex-wrap: wrap; align-items: center; }

    .partners-strip {
      background: #fff; border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px; padding: 14px 16px; display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;
    }
    .partner-item strong { display: block; color: #0b192c; font-size: 0.88rem; }
    .partner-item small { display: block; color: #475569; margin: 2px 0 4px; font-size: 0.78rem; font-weight: 400; }
    .partner-item a { color: #9a7414; font-weight: 400; font-size: 0.82rem; }

    @media (max-width: 900px) {
      .workspace { flex-direction: column; }
      .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #c59b27; padding: 12px; }
      .sidebar-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 5px; }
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
            <p>Overview of properties, brokers, clients, enquiries, appointments, and deals across PrimeNest Realty</p>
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
      <?php if ($dashMsg !== ''): ?>
        <div class="alert-ok">✓ <?= e($dashMsg) ?></div>
      <?php endif; ?>
      <?php if ($dashErr !== ''): ?>
        <div class="alert-err">⚠ <?= e($dashErr) ?></div>
      <?php endif; ?>

      <div class="cards-grid">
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
        <a href="module.php?type=enquiries" class="stat-card">
          <strong><?= $enquiryCount ?></strong>
          <span>Enquiries</span>
        </a>
        <a href="module.php?type=appointments" class="stat-card">
          <strong><?= $appointmentCount ?></strong>
          <span>Appointments</span>
        </a>
        <a href="module.php?type=blogs" class="stat-card">
          <strong><?= $blogCount ?></strong>
          <span>Blogs</span>
        </a>
        <a href="module.php?type=payments" class="stat-card">
          <strong><?= $paymentCount ?></strong>
          <span>Payments</span>
        </a>
        <a href="commissions.php" class="stat-card">
          <strong><?= $commissionCount ?></strong>
          <span>Commissions</span>
        </a>
      </div>

      <div class="card">
        <div class="panel-head">
          <h3>Recent Properties</h3>
          <a href="module.php?type=properties" class="btn btn-primary">Manage All Properties →</a>
        </div>

        <div id="dashEditStrip" class="edit-strip">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <span id="dashEditLabel">Edit Property</span>
            <button type="button" class="btn btn-danger" onclick="closeDashEdit()">Close</button>
          </div>
          <form method="POST" class="edit-grid">
            <input type="hidden" name="dash_prop_action" value="edit_prop" />
            <input type="hidden" name="prop_id" id="edit_prop_id" value="" />
            <input type="text" name="title" id="edit_title" placeholder="Title *" required />
            <input type="text" name="property_type" id="edit_property_type" placeholder="Type" required />
            <select name="listing_type" id="edit_listing_type">
              <option value="Sale">Sale</option>
              <option value="Rent">Rent</option>
              <option value="Lease">Lease</option>
            </select>
            <input type="text" name="location" id="edit_location" placeholder="Location *" required />
            <input type="number" name="price" id="edit_price" placeholder="Price *" min="0" required />
            <select name="status" id="edit_status">
              <option value="available">Available</option>
              <option value="sold">Sold</option>
            </select>
            <button type="submit" class="btn btn-primary">Update</button>
          </form>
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
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($recentProps) > 0): ?>
                <?php foreach ($recentProps as $rp): ?>
                  <?php
                  $pid      = (int)($rp['id'] ?? 0);
                  $rawP     = $rp['price'] ?? 0;
                  $fmtP     = is_numeric($rawP) ? formatInr($rawP) : (string)$rawP;
                  $stRaw    = strtolower(trim((string)($rp['status'] ?? 'available')));
                  $stClass  = $stRaw === 'available' ? 'st-available' : ($stRaw === 'sold' ? 'st-sold' : 'st-other');
                  ?>
                  <tr>
                    <td>#<?= $pid ?></td>
                    <td><?= e($rp['title'] ?? 'Property') ?></td>
                    <td><?= e($rp['property_type'] ?? 'Residential') ?></td>
                    <td><?= e($rp['listing_type'] ?? 'Sale') ?></td>
                    <td><?= e($rp['location'] ?? '') ?><?= !empty($rp['city']) ? ', ' . e($rp['city']) : '' ?></td>
                    <td><?= e($fmtP) ?></td>
                    <td><span class="st-pill <?= e($stClass) ?>"><?= e($stRaw !== '' ? $stRaw : 'available') ?></span></td>
                    <td>
                      <div class="act-flex">
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="dash_prop_action" value="set_prop_status" />
                          <input type="hidden" name="prop_id" value="<?= $pid ?>" />
                          <input type="hidden" name="new_status" value="available" />
                          <button type="submit" class="btn btn-avail <?= $stRaw === 'available' ? 'is-active' : '' ?>">Available</button>
                        </form>
                        <form method="POST" style="display:inline;">
                          <input type="hidden" name="dash_prop_action" value="set_prop_status" />
                          <input type="hidden" name="prop_id" value="<?= $pid ?>" />
                          <input type="hidden" name="new_status" value="sold" />
                          <button type="submit" class="btn btn-sold <?= $stRaw === 'sold' ? 'is-active' : '' ?>">Sold</button>
                        </form>
                        <button
                          type="button"
                          class="btn btn-edit"
                          data-id="<?= $pid ?>"
                          data-title="<?= e($rp['title'] ?? '') ?>"
                          data-type="<?= e($rp['property_type'] ?? 'Residential') ?>"
                          data-listing="<?= e($rp['listing_type'] ?? 'Sale') ?>"
                          data-location="<?= e($rp['location'] ?? '') ?>"
                          data-price="<?= e(is_numeric($rawP) ? (string)(float)$rawP : '0') ?>"
                          data-status="<?= e($stRaw === 'sold' ? 'sold' : 'available') ?>"
                          onclick="openDashEdit(this)"
                        >Edit</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete property #<?= $pid ?>?');">
                          <input type="hidden" name="dash_prop_action" value="delete_prop" />
                          <input type="hidden" name="prop_id" value="<?= $pid ?>" />
                          <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="8">No properties found yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="panel-head">
          <h3>Recent Enquiries</h3>
          <a href="module.php?type=enquiries" class="btn btn-primary">Manage Enquiries →</a>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Client</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Interest</th>
                <th>Notes</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($recentEnquiries) > 0): ?>
                <?php foreach ($recentEnquiries as $enq): ?>
                  <tr>
                    <td>#<?= (int)($enq['id'] ?? 0) ?></td>
                    <td><?= e($enq['client_name'] ?? ($enq['name'] ?? '')) ?></td>
                    <td><?= e($enq['phone'] ?? '') ?></td>
                    <td><?= e($enq['email'] ?? '') ?></td>
                    <td><?= e($enq['interest'] ?? '') ?></td>
                    <td><?= e($enq['notes'] ?? ($enq['message'] ?? '')) ?></td>
                    <td><?= e($enq['status'] ?? 'Open') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7">No enquiries found yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="panel-head">
          <h3>Recent Appointments</h3>
          <a href="module.php?type=appointments" class="btn btn-primary">Manage Appointments →</a>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Client / User</th>
                <th>Property</th>
                <th>Date</th>
                <th>Time</th>
                <th>Purpose / Notes</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($recentAppts) > 0): ?>
                <?php foreach ($recentAppts as $ap): ?>
                  <?php
                  $clientLabel = $ap['client_name'] ?? ($ap['name'] ?? (!empty($ap['client_id']) ? 'Client #' . (int)$ap['client_id'] : '—'));
                  $propLabel   = $ap['property_title'] ?? (!empty($ap['property_id']) ? 'Property #' . (int)$ap['property_id'] : '—');
                  $dateLabel   = $ap['visit_date'] ?? ($ap['appointment_date'] ?? ($ap['date'] ?? '—'));
                  $timeLabel   = $ap['visit_time'] ?? ($ap['appointment_time'] ?? ($ap['time'] ?? '—'));
                  $noteLabel   = $ap['purpose'] ?? ($ap['notes'] ?? '—');
                  ?>
                  <tr>
                    <td>#<?= (int)($ap['id'] ?? 0) ?></td>
                    <td><?= e($clientLabel) ?></td>
                    <td><?= e($propLabel) ?></td>
                    <td><?= e($dateLabel) ?></td>
                    <td><?= e($timeLabel) ?></td>
                    <td><?= e($noteLabel) ?></td>
                    <td><?= e(ucfirst((string)($ap['status'] ?? 'Scheduled'))) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7">No appointments found yet.</td>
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

<script>
function openDashEdit(btn) {
  const strip = document.getElementById('dashEditStrip');
  if (!strip) return;
  document.getElementById('edit_prop_id').value = btn.dataset.id || '';
  document.getElementById('edit_title').value = btn.dataset.title || '';
  document.getElementById('edit_property_type').value = btn.dataset.type || 'Residential';
  document.getElementById('edit_listing_type').value = btn.dataset.listing || 'Sale';
  document.getElementById('edit_location').value = btn.dataset.location || '';
  document.getElementById('edit_price').value = btn.dataset.price || '0';
  document.getElementById('edit_status').value = btn.dataset.status || 'available';
  document.getElementById('dashEditLabel').textContent = 'Edit Property #' + (btn.dataset.id || '');
  strip.classList.add('open');
  strip.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
function closeDashEdit() {
  const strip = document.getElementById('dashEditStrip');
  if (strip) strip.classList.remove('open');
}
</script>
</body>
</html>