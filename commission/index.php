<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
if (!function_exists('formatInr')) {
    function formatInr($amount, int $decimals = 2): string {
        $num = (float)$amount;
        if ($num >= 10000000) {
            return "₹" . number_format($num / 10000000, 2) . " Cr";
        } elseif ($num >= 100000) {
            return "₹" . number_format($num / 100000, 2) . " Lac";
        }
        return "₹" . number_format($num, $decimals);
    }
}

/*
|--------------------------------------------------------------------------
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin/login.php");
    exit;
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

/*
|--------------------------------------------------------------------------
| SUCCESS / ERROR MESSAGE
|--------------------------------------------------------------------------
*/

$success = "";
$error = "";

if (isset($_GET["success"])) {
    if ($_GET["success"] === "commission_added") {
        $success = "Commission added successfully.";
    }
    if ($_GET["success"] === "commission_updated") {
        $success = "Commission updated successfully.";
    }
    if ($_GET["success"] === "commission_deleted") {
        $success = "Commission deleted successfully.";
    }
}

/*
|--------------------------------------------------------------------------
| GET COMMISSIONS
|--------------------------------------------------------------------------
*/

$commissions = [];

$sql = "
    SELECT
        c.id,
        c.deal_id,
        c.broker_id,
        c.commission_rate,
        c.commission_amount,
        c.paid_amount,
        c.pending_amount,
        c.status,
        c.created_at,

        COALESCE(u.name, CONCAT('Broker #', c.broker_id))
        AS broker_name

    FROM commissions c

    LEFT JOIN brokers b
        ON c.broker_id = b.id

    LEFT JOIN users u
        ON b.user_id = u.id

    ORDER BY c.id DESC
";

$result = $conn ? @$conn->query($sql) : false;

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $commissions[] = $row;
    }
} else {
    $error = "Unable to load commissions: " . ($conn ? $conn->error : "DB error");
}

/*
|--------------------------------------------------------------------------
| SUMMARY
|--------------------------------------------------------------------------
*/

$total_commissions = count($commissions);
$total_amount      = 0;
$total_paid        = 0;
$total_pending     = 0;

foreach ($commissions as $commission) {
    $total_amount  += (float)($commission["commission_amount"] ?? 0);
    $total_paid    += (float)($commission["paid_amount"] ?? 0);
    $total_pending += (float)($commission["pending_amount"] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commissions | PrimeNest Realty</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            font-size: 18px;
        }

        html, body {
            margin: 0;
            padding: 0;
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

        .header {
            width: 100%;
            background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                        linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
            color: white;
            padding: 24px clamp(18px, 3.5vw, 48px);
            border-bottom: 3px solid #c59b27;
            box-shadow: 0 10px 28px rgba(7, 26, 61, 0.2);
        }

        .header-inner {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .back-history-btn {
            color: white;
            padding: 9px 16px;
            border-radius: 9px;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(224, 186, 76, 0.45);
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
        }

        .back-history-btn:hover {
            background: #c59b27;
            color: #071a3d;
        }

        .brand h1 {
            margin: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            line-height: 1.1;
        }

        .brand p {
            margin: 4px 0 0;
            color: #fde68a;
            font-size: 1rem;
            font-weight: 600;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .dashboard-btn {
            color: #071a3d;
            padding: 10px 18px;
            border-radius: 9px;
            background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%);
            font-size: 0.96rem;
            font-weight: 700;
        }

        .container {
            width: 100%;
            max-width: 100%;
            padding: 32px clamp(18px, 3.5vw, 48px) 54px;
        }

        .page-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .page-title h2 {
            margin: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            color: #0b192c;
        }

        .page-title p {
            margin: 4px 0 0;
            color: #475569;
            font-size: 1.02rem;
        }

        .add-btn {
            display: inline-block;
            color: white;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            padding: 12px 22px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1rem;
            box-shadow: 0 8px 20px rgba(11, 25, 44,.18);
        }

        .add-btn:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .error { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(225px, 1fr));
            gap: 18px;
            margin-bottom: 26px;
        }

        .summary-card {
            background: white;
            border-radius: 15px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11,25,44,.06);
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-left: 4px solid #c59b27;
        }

        .summary-icon {
            width: 46px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: rgba(197, 155, 39, 0.14);
            font-size: 22px;
            margin-bottom: 10px;
        }

        .summary-label { color: #475569; font-size: 0.96rem; font-weight: 700; margin-bottom: 6px; }
        .summary-value { font-size: 1.85rem; font-weight: 800; color: #0b192c; }

        .table-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(11,25,44,.07);
            border: 1px solid rgba(15, 23, 42, 0.1);
            overflow: hidden;
            width: 100%;
        }

        .table-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .table-header h3 { margin: 0; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.75rem; font-weight: 800; color: #0b192c; }
        .count { color: #475569; font-size: 0.98rem; font-weight: 700; }

        .table-wrapper { width: 100%; overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 940px;
        }

        th {
            background: #0b192c;
            color: #ffffff;
            font-size: 0.92rem;
            text-transform: uppercase;
            letter-spacing: .5px;
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        td {
            padding: 15px 16px;
            border-bottom: 1px solid #eef2f7;
            font-size: 1rem;
        }

        tbody tr:hover { background: #faf9f6; }

        .deal { font-weight: 800; color: #0b192c; }
        .broker { font-weight: 700; color: #0f172a; }
        .amount { font-weight: 800; color: #047857; }

        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 800;
            text-transform: capitalize;
        }

        .status-pending { background: #fff7ed; color: #c2410c; }
        .status-partial { background: #eff6ff; color: #1d4ed8; }
        .status-paid { background: #dcfce7; color: #166534; }

        .actions { display: flex; gap: 8px; }

        .action-btn {
            display: inline-block;
            padding: 8px 13px;
            border-radius: 7px;
            font-size: 0.92rem;
            font-weight: 700;
        }

        .edit-btn { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .delete-btn { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

        .partners-box {
            margin-top: 26px;
            background: white;
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11,25,44,.05);
            border: 1px solid rgba(197, 155, 39, 0.28);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
        }

        .partner-card strong { display: block; color: #0b192c; font-size: 1.12rem; font-weight: 800; }
        .partner-card small { display: block; color: #475569; margin: 4px 0 6px; font-size: 0.95rem; }
        .partner-card a { color: #9a7414; font-weight: 700; font-size: 1.02rem; }

        .empty {
            padding: 60px 20px;
            text-align: center;
            color: #475569;
            font-size: 1.02rem;
        }

        .empty-icon { font-size: 48px; margin-bottom: 12px; }
        .empty h3 { margin: 0 0 6px; color: #0b192c; font-size: 1.5rem; }
    </style>
</head>
<body>

<header class="header">
    <div class="header-inner">
        <div class="header-left">
            <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='../admin/dashboard.php';}">← Back</button>
            <div class="brand">
                <h1>PrimeNest Realty</h1>
                <p>Commission Management System</p>
            </div>
        </div>

        <div class="header-actions">
            <a href="../admin/dashboard.php" class="dashboard-btn">← Dashboard</a>
            <a href="../reports/index.php" class="dashboard-btn">Reports</a>
        </div>
    </div>
</header>

<div class="container">
    <div class="page-top">
        <div class="page-title">
            <h2>Commission</h2>
            <p>Manage broker commissions and earnings.</p>
        </div>

        <a href="add.php" class="add-btn">+ Add Commission</a>
    </div>

    <?php if ($success !== ""): ?>
        <div class="alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-icon">📊</div>
            <div class="summary-label">Total Commissions</div>
            <div class="summary-value"><?= number_format($total_commissions) ?></div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">💰</div>
            <div class="summary-label">Total Commission</div>
            <div class="summary-value"><?= e(formatInr($total_amount)) ?></div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">✅</div>
            <div class="summary-label">Paid Commission</div>
            <div class="summary-value"><?= e(formatInr($total_paid)) ?></div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">⏳</div>
            <div class="summary-label">Pending Commission</div>
            <div class="summary-value"><?= e(formatInr($total_pending)) ?></div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-header">
            <h3>Commission List</h3>
            <div class="count">
                <?= (int)$total_commissions ?> Commission<?= $total_commissions === 1 ? "" : "s" ?>
            </div>
        </div>

        <?php if (count($commissions) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Deal</th>
                            <th>Broker</th>
                            <th>Rate</th>
                            <th>Commission</th>
                            <th>Paid</th>
                            <th>Pending</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($commissions as $commission): ?>
                        <?php
                        $rawStatus = strtolower(trim((string)($commission["status"] ?? "pending")));
                        $status = in_array($rawStatus, ["pending", "partial", "paid"], true) ? $rawStatus : "pending";
                        ?>
                        <tr>
                            <td><?= (int)($commission["id"] ?? 0) ?></td>
                            <td><span class="deal">#<?= (int)($commission["deal_id"] ?? 0) ?></span></td>
                            <td><span class="broker"><?= e($commission["broker_name"] ?? "") ?></span></td>
                            <td><?= e(number_format((float)($commission["commission_rate"] ?? 0), 2)) ?>%</td>
                            <td><span class="amount"><?= e(formatInr((float)($commission["commission_amount"] ?? 0))) ?></span></td>
                            <td><?= e(formatInr((float)($commission["paid_amount"] ?? 0))) ?></td>
                            <td><?= e(formatInr((float)($commission["pending_amount"] ?? 0))) ?></td>
                            <td>
                                <span class="status status-<?= e($status) ?>">
                                    <?= e(ucfirst($status)) ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit.php?id=<?= (int)($commission["id"] ?? 0) ?>" class="action-btn edit-btn">Edit</a>
                                    <a href="delete.php?id=<?= (int)($commission["id"] ?? 0) ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this commission?');">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty">
                <div class="empty-icon">💰</div>
                <h3>No Commissions Found</h3>
                <p>There are currently no commission records.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="partners-box">
        <?php foreach ($partners as $p): ?>
            <?php $cleanPhone = preg_replace('/\D+/', '', (string)($p["raw"] ?? $p["phone"] ?? "")); ?>
            <div class="partner-card">
                <strong><?= e($p["name"] ?? "") ?></strong>
                <small><?= e($p["role"] ?? "") ?></small>
                <a href="tel:<?= e($cleanPhone) ?>">📞 <?= e($p["phone"] ?? "") ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>