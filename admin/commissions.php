<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

if (!isset($_SESSION['admin_id']) && empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$partners = function_exists('pn_partners_list') ? pn_partners_list() : (function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
]);

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists('formatInr')) {
    function formatInr($amount): string
    {
        $num = (float)$amount;
        if ($num >= 10000000) {
            return '₹' . number_format($num / 10000000, 2) . ' Cr';
        }
        if ($num >= 100000) {
            return '₹' . number_format($num / 100000, 2) . ' Lac';
        }
        return '₹' . number_format($num, 2);
    }
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261202';

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);
$statusFilter = strtolower(trim($_GET['status'] ?? ''));
$filterQuery  = in_array($statusFilter, ['pending', 'paid'], true) ? ('?status=' . urlencode($statusFilter)) : '';
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_commission') {
        $dealAmt = (float)($_POST['deal_amount'] ?? 0);
        $commAmt = (float)($_POST['commission_amount'] ?? 0);
        $status  = strtolower(trim($_POST['payout_status'] ?? 'pending'));
        if (!in_array($status, ['pending', 'paid'], true)) {
            $status = 'pending';
        }

        if ($commAmt <= 0) {
            $err = 'Commission amount 0 se zyada hona chahiye.';
        } else {
            $stmt = @$conn->prepare("
                INSERT INTO commissions (deal_amount, commission_amount, payout_status, payout_date)
                VALUES (?, ?, ?, CURDATE())
            ");
            if ($stmt) {
                $stmt->bind_param("dds", $dealAmt, $commAmt, $status);
                if ($stmt->execute()) {
                    $stmt->close();
                    $_SESSION['comm_flash_ok'] = 'Nayi commission entry save ho gayi!';
                    header('Location: commissions.php' . $filterQuery . ($filterQuery !== '' ? '&saved=1' : '?saved=1'));
                    exit;
                } else {
                    $err = 'Commission entry save nahi ho saki.';
                }
                $stmt->close();
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $nextStatus = strtolower(trim($_POST['next_status'] ?? 'paid'));
        if ($id > 0 && in_array($nextStatus, ['pending', 'paid'], true)) {
            $stmt = @$conn->prepare("UPDATE commissions SET payout_status = ? WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("si", $nextStatus, $id);
                if ($stmt->execute()) {
                    $stmt->close();
                    $_SESSION['comm_flash_ok'] = 'Payout status update ho gaya!';
                    header('Location: commissions.php' . $filterQuery . ($filterQuery !== '' ? '&saved=1' : '?saved=1'));
                    exit;
                } else {
                    $err = 'Status update nahi ho saka.';
                }
                $stmt->close();
            }
        }
    }
}

if (isset($_GET['saved']) && !empty($_SESSION['comm_flash_ok'])) {
    $msg = (string)$_SESSION['comm_flash_ok'];
    unset($_SESSION['comm_flash_ok']);
}

$rows = [];
$totalDeal = 0.0;
$totalComm = 0.0;
$paidComm  = 0.0;
$pendComm  = 0.0;

if ($conn) {
    $chkComm = @$conn->query("SHOW TABLES LIKE 'commissions'");
    if ($chkComm && $chkComm->num_rows > 0) {
        $allRes = @$conn->query("SELECT deal_amount, commission_amount, payout_status FROM commissions");
        if ($allRes) {
            while ($r = $allRes->fetch_assoc()) {
                $d = (float)($r['deal_amount'] ?? 0);
                $c = (float)($r['commission_amount'] ?? 0);
                $s = strtolower(trim((string)($r['payout_status'] ?? 'pending')));
                $totalDeal += $d;
                $totalComm += $c;
                if ($s === 'paid') {
                    $paidComm += $c;
                } else {
                    $pendComm += $c;
                }
            }
        }

        if (in_array($statusFilter, ['pending', 'paid'], true)) {
            $stmt = @$conn->prepare("SELECT * FROM commissions WHERE LOWER(TRIM(payout_status)) = ? ORDER BY id DESC");
            if ($stmt) {
                $stmt->bind_param("s", $statusFilter);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
                $stmt->close();
            }
        } else {
            $res = @$conn->query("SELECT * FROM commissions ORDER BY id DESC");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Commissions &amp; Payouts | PrimeNest Admin</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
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

        /* Headlines & Titles Normal Weight (400) */
        h1, h2, h3, h4, .sidebar-brand, .banner h1, .stat-card strong, .card h3, th, td strong, .partner-item strong {
            font-weight: 400 !important;
            letter-spacing: -0.01em;
        }

        a { text-decoration: none; color: inherit; }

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
            color: #fff; border-color: rgba(224, 186, 76, 0.4); padding: 8px 16px;
        }
        .btn-primary:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #fff; }
        .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fca5a5; padding: 6px 12px; font-size: 0.8rem; }
        .btn-danger:hover { background: #dc2626; color: #fff; border-color: #dc2626; }
        .btn-sm { padding: 5px 10px; font-size: 0.78rem; background: #eff6ff; color: #071a3d; border-color: #bfdbfe; }
        .btn-sm:hover { background: #0b192c; color: #fff; border-color: #0b192c; }

        .wrap { flex: 1; min-width: 0; width: 100%; padding: 18px clamp(16px, 3vw, 36px) 36px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
            width: 100%;
        }
        .stat-card {
            background: #fff;
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-left: 4px solid #c59b27;
            border-radius: 12px;
            padding: 13px 16px;
            box-shadow: 0 5px 16px rgba(15, 23, 42, 0.04);
        }
        .stat-card small { display: block; color: #475569; font-size: 0.78rem; font-weight: 400; margin-bottom: 3px; }
        .stat-card strong { font-size: 1.25rem; color: #0b192c; }

        .card {
            background: #fff;
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 12px;
            padding: clamp(14px, 2vw, 20px);
            margin-bottom: 16px;
            box-shadow: 0 5px 16px rgba(15, 23, 42, 0.04);
            width: 100%;
        }
        .card h3 { font-size: 1.02rem; color: #0b192c; }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)) auto;
            gap: 10px;
            align-items: center;
        }
        input, select {
            width: 100%; padding: 8px 11px; border: 1px solid #cbd5e1;
            border-radius: 8px; font-size: 0.82rem; font-weight: 400; background: #fff; color: #0f172a;
        }
        input:focus, select:focus { outline: none; border-color: #c59b27; box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16); }

        .filter-bar { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
        .filter-pills { display: flex; gap: 7px; flex-wrap: wrap; }
        .pill {
            padding: 5px 12px; border-radius: 999px; border: 1px solid #cbd5e1;
            background: #f8fafc; color: #334155; font-size: 0.78rem; font-weight: 400;
        }
        .pill.active { background: #0b192c; color: #e0ba4c; border-color: #c59b27; }

        .table-wrap { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: #fff; min-width: 640px; }
        th, td { padding: 9px 11px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 0.82rem; font-weight: 400; }
        th { background: #0b192c; color: #ffffff; font-size: 0.78rem; }

        .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 0.72rem; font-weight: 400; text-transform: uppercase; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }

        .alert-ok {
            background: #dcfce7; color: #166534; border: 1px solid #86efac;
            padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; font-weight: 400;
        }
        .alert-err {
            background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;
            padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; font-weight: 400;
        }

        .partners-strip {
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 12px; padding: 14px 16px; display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; width: 100%;
        }
        .partner-item strong { display: block; color: #0b192c; font-size: 0.88rem; }
        .partner-item small { display: block; color: #475569; margin: 2px 0 4px; font-size: 0.78rem; font-weight: 400; }
        .partner-item a { color: #9a7414; font-weight: 400; font-size: 0.82rem; }

        @media (max-width: 900px) {
            .workspace { flex-direction: column; }
            .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #c59b27; padding: 12px; }
            .sidebar-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 5px; }
        }
        @media (max-width: 700px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="workspace">
    <aside class="sidebar">
        <a href="dashboard.php" class="sidebar-brand">PrimeNest</a>
        <div class="sidebar-sub">Admin Menu</div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="side-link">Dashboard</a>
            <a href="module.php?type=properties" class="side-link">Properties</a>
            <a href="module.php?type=blogs" class="side-link">Blogs</a>
            <a href="module.php?type=brokers" class="side-link">Brokers</a>
            <a href="module.php?type=clients" class="side-link">Clients</a>
            <a href="module.php?type=appointments" class="side-link">Appointments</a>
            <a href="module.php?type=deals" class="side-link">Deals</a>
            <a href="module.php?type=payments" class="side-link">Payments</a>
            <a href="module.php?type=commissions" class="side-link">Commissions</a>
            <a href="module.php?type=enquiries" class="side-link">Enquiries</a>
            <a href="commissions.php" class="side-link active">Commissions &amp; Payouts</a>
        </nav>
    </aside>

    <div class="main-col">
        <header class="banner">
            <div class="banner-top">
                <div class="banner-left">
                    <button type="button" class="btn" onclick="if(history.length>1){history.back();}else{location.href='dashboard.php';}">← Back</button>
                    <div>
                        <h1>Commission &amp; Payout Tracker</h1>
                        <p>PrimeNest Realty Admin Commission Control</p>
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
            <?php if ($msg !== ''): ?>
                <div class="alert-ok">✓ <?= e($msg) ?></div>
            <?php endif; ?>

            <?php if ($err !== ''): ?>
                <div class="alert-err">⚠ <?= e($err) ?></div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <small>Total Deal Value</small>
                    <strong><?= e(formatInr($totalDeal)) ?></strong>
                </div>
                <div class="stat-card">
                    <small>Total Commission</small>
                    <strong><?= e(formatInr($totalComm)) ?></strong>
                </div>
                <div class="stat-card">
                    <small>Paid Payouts</small>
                    <strong><?= e(formatInr($paidComm)) ?></strong>
                </div>
                <div class="stat-card">
                    <small>Pending Payouts</small>
                    <strong><?= e(formatInr($pendComm)) ?></strong>
                </div>
            </div>

            <div class="card">
                <h3 style="margin-bottom:11px;">Add Commission Entry</h3>
                <form method="POST" class="form-row">
                    <input type="hidden" name="action" value="add_commission" />
                    <input type="number" step="0.01" name="deal_amount" placeholder="Deal Amount (INR)" required />
                    <input type="number" step="0.01" name="commission_amount" placeholder="Commission Amount (INR)" required />
                    <select name="payout_status">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                    </select>
                    <button type="submit" class="btn btn-primary">+ Save Entry</button>
                </form>
            </div>

            <div class="card">
                <div class="filter-bar">
                    <h3>Commission Ledger</h3>
                    <div class="filter-pills">
                        <a href="commissions.php" class="pill <?= $statusFilter === '' ? 'active' : '' ?>">All</a>
                        <a href="commissions.php?status=pending" class="pill <?= $statusFilter === 'pending' ? 'active' : '' ?>">Pending</a>
                        <a href="commissions.php?status=paid" class="pill <?= $statusFilter === 'paid' ? 'active' : '' ?>">Paid</a>
                    </div>
                </div>

                <div class="table-wrap">
                    <?php if (count($rows) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Deal Amount</th>
                                    <th>Commission</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $st = strtolower(trim((string)($r['payout_status'] ?? 'pending')));
                                $isPaid = ($st === 'paid');
                                $nextSt = $isPaid ? 'pending' : 'paid';
                                ?>
                                <tr>
                                    <td>#<?= (int)($r['id'] ?? 0) ?></td>
                                    <td><?= e(formatInr($r['deal_amount'] ?? 0)) ?></td>
                                    <td><strong><?= e(formatInr($r['commission_amount'] ?? 0)) ?></strong></td>
                                    <td>
                                        <span class="badge <?= $isPaid ? 'badge-paid' : 'badge-pending' ?>">
                                            <?= e(ucfirst($st)) ?>
                                        </span>
                                    </td>
                                    <td><?= e((string)($r['payout_date'] ?? '-')) ?></td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle_status" />
                                            <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>" />
                                            <input type="hidden" name="next_status" value="<?= e($nextSt) ?>" />
                                            <button type="submit" class="btn btn-sm">
                                                Mark <?= e(ucfirst($nextSt)) ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="color:#475569; font-size:0.84rem; font-weight:400;">Abhi koi commission entry nahi hai.</p>
                    <?php endif; ?>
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