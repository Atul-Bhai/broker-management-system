<?php
/*
|--------------------------------------------------------------------------
| PRIMENEST REALTY
| REPORTS & ANALYTICS
|--------------------------------------------------------------------------
| File:
| broker-management-system/reports/index.php
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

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

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

function pnTableExists($conn, string $table): bool
{
    if (!$conn) {
        return false;
    }
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $chk  = @$conn->query("SHOW TABLES LIKE '{$safe}'");
    return (bool)($chk && $chk->num_rows > 0);
}

function getCount($conn, $table)
{
    $allowedTables = [
        "appointments",
        "brokers",
        "clients",
        "properties",
        "deals",
        "payments",
        "commissions"
    ];

    if (!$conn || !in_array($table, $allowedTables, true) || !pnTableExists($conn, $table)) {
        return 0;
    }

    $result = @$conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result && $row = $result->fetch_assoc()) {
        return (int)$row['total'];
    }

    return 0;
}

$appointments_count = getCount($conn, "appointments");
$brokers_count      = getCount($conn, "brokers");
$clients_count      = getCount($conn, "clients");
$properties_count   = getCount($conn, "properties");
$deals_count        = getCount($conn, "deals");
$payments_count     = getCount($conn, "payments");
$commissions_count  = getCount($conn, "commissions");

$total_deal_amount       = 0;
$total_payment_amount    = 0;
$total_commission_amount = 0;

if ($conn) {
    if (pnTableExists($conn, "deals")) {
        $result = @$conn->query("SELECT COALESCE(SUM(deal_amount), 0) AS total FROM deals");
        if ($result && $row = $result->fetch_assoc()) {
            $total_deal_amount = (float)$row['total'];
        }
    }

    if (pnTableExists($conn, "payments")) {
        $result = @$conn->query("SELECT COALESCE(SUM(amount), 0) AS total FROM payments");
        if ($result && $row = $result->fetch_assoc()) {
            $total_payment_amount = (float)$row['total'];
        }
    }

    if (pnTableExists($conn, "commissions")) {
        $result = @$conn->query("SELECT COALESCE(SUM(commission_amount), 0) AS total FROM commissions");
        if ($result && $row = $result->fetch_assoc()) {
            $total_commission_amount = (float)$row['total'];
        }
    }
}

$scheduled = 0;
$pending   = 0;
$completed = 0;
$cancelled = 0;

if ($conn && pnTableExists($conn, "appointments")) {
    $result = @$conn->query("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $status = strtolower(trim((string)($row['status'] ?? '')));
            $total  = (int)$row['total'];

            switch ($status) {
                case "scheduled":
                    $scheduled = $total;
                    break;
                case "pending":
                    $pending = $total;
                    break;
                case "completed":
                    $completed = $total;
                    break;
                case "cancelled":
                case "canceled":
                    $cancelled = $total;
                    break;
            }
        }
    }
}

$deal_statuses = [];
if ($conn && pnTableExists($conn, "deals")) {
    $result = @$conn->query("SELECT status, COUNT(*) AS total FROM deals GROUP BY status");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $deal_statuses[] = $row;
        }
    }
}

$chartAppointmentLabels = [];
$chartAppointmentValues = [];

if ($conn && pnTableExists($conn, "appointments")) {
    $result = @$conn->query("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $chartAppointmentLabels[] = ucfirst(strtolower((string)($row['status'] ?? 'Unknown')));
            $chartAppointmentValues[] = (int)$row['total'];
        }
    }
}

$chartDealLabels = [];
$chartDealValues = [];

if ($conn && pnTableExists($conn, "deals")) {
    $result = @$conn->query("SELECT status, COUNT(*) AS total FROM deals GROUP BY status");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $chartDealLabels[] = ucfirst(strtolower((string)($row['status'] ?? 'Unknown')));
            $chartDealValues[] = (int)$row['total'];
        }
    }
}

$recent_deals = [];
if ($conn && pnTableExists($conn, "deals")) {
    $result = @$conn->query("
        SELECT
            d.id,
            d.deal_amount,
            d.deal_date,
            d.status,
            p.title AS property_name
        FROM deals d
        LEFT JOIN properties p ON d.property_id = p.id
        ORDER BY d.id DESC
        LIMIT 5
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_deals[] = $row;
        }
    }
}

$recent_payments = [];
if ($conn && pnTableExists($conn, "payments")) {
    $result = @$conn->query("
        SELECT
            id,
            amount,
            payment_date,
            payment_method,
            status
        FROM payments
        ORDER BY id DESC
        LIMIT 5
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_payments[] = $row;
        }
    }
}

$recent_commissions = [];
if ($conn && pnTableExists($conn, "commissions")) {
    $result = @$conn->query("
        SELECT
            id,
            commission_amount
        FROM commissions
        ORDER BY id DESC
        LIMIT 5
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_commissions[] = $row;
        }
    }
}

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports &amp; Analytics | PrimeNest Realty</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: 18px;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #faf9f6;
            color: #0f172a;
            font-size: 1.05rem;
            line-height: 1.65;
            min-height: 100vh;
            width: 100%;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .topbar {
            background: #ffffff;
            border-bottom: 1px solid rgba(197, 155, 39, 0.25);
            position: sticky;
            top: 0;
            z-index: 40;
        }

        .topbar-inner {
            width: 100%;
            padding: 14px clamp(18px, 3.5vw, 48px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }

        .brand-box {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .back-btn {
            padding: 8px 15px;
            border-radius: 999px;
            border: 1px solid rgba(197, 155, 39, 0.35);
            background: #faf9f6;
            color: #0b192c;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
        }

        .back-btn:hover {
            background: #0b192c;
            color: #ffffff;
        }

        .brand-logo {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 28px;
            font-weight: 800;
            color: #0b192c;
            line-height: 1.05;
        }

        .brand-logo span {
            display: block;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 11px;
            letter-spacing: 2.2px;
            color: #9a7414;
            font-weight: 800;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            font-size: 1.02rem;
            font-weight: 600;
            color: #13294b;
        }

        .nav-links a.active,
        .nav-links a:hover {
            color: #9a7414;
        }

        .nav-links a.active {
            border-bottom: 3px solid #c59b27;
            padding-bottom: 4px;
            font-weight: 800;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .print-btn {
            border: 1px solid rgba(224, 186, 76, 0.45);
            cursor: pointer;
            padding: 10px 18px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 0.98rem;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .print-btn:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .banner-strip {
            background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                        linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
            color: #ffffff;
            padding: 34px clamp(18px, 3.5vw, 48px);
            border-bottom: 3px solid #c59b27;
        }

        .banner-strip h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(34px, 4.2vw, 48px);
            font-weight: 800;
            margin-bottom: 6px;
        }

        .banner-strip p {
            color: #e2e8f0;
            font-size: 1.06rem;
        }

        .container {
            width: 100%;
            max-width: 100%;
            padding: 30px clamp(18px, 3.5vw, 48px) 54px;
        }

        .section-title {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 1.9rem;
            font-weight: 800;
            margin: 32px 0 16px;
            color: #0b192c;
        }

        .section-title:first-child {
            margin-top: 0;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
        }

        .card {
            background: #ffffff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-left: 4px solid #c59b27;
            transition: transform .2s ease;
        }

        .card:hover {
            transform: translateY(-3px);
        }

        .card-icon {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .card-title {
            color: #475569;
            font-size: 0.98rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .card-value {
            font-size: 2rem;
            font-weight: 800;
            color: #0b192c;
        }

        .financial {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .financial-card {
            background: #ffffff;
            padding: 24px;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            border: 1px solid rgba(197, 155, 39, 0.25);
        }

        .financial-card h3 {
            font-size: 1rem;
            color: #475569;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .amount {
            font-size: 1.9rem;
            font-weight: 800;
            color: #047857;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 22px;
        }

        .chart-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            border: 1px solid rgba(15, 23, 42, 0.1);
        }

        .chart-card h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            margin-bottom: 16px;
            font-size: 1.55rem;
            font-weight: 800;
            color: #0b192c;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 22px;
        }

        .report-box {
            background: #ffffff;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            border: 1px solid rgba(15, 23, 42, 0.1);
        }

        .report-box h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            margin-bottom: 16px;
            font-size: 1.55rem;
            font-weight: 800;
            color: #0b192c;
        }

        .status-row {
            display: flex;
            justify-content: space-between;
            padding: 13px 0;
            border-bottom: 1px solid #e2e8f0;
            font-size: 1.02rem;
        }

        .status-row:last-child {
            border-bottom: none;
        }

        .status-number {
            font-weight: 800;
            color: #0b192c;
        }

        .table-box {
            background: #ffffff;
            border-radius: 14px;
            padding: 24px;
            margin-top: 24px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            border: 1px solid rgba(15, 23, 42, 0.1);
            overflow-x: auto;
        }

        .table-box h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            margin-bottom: 16px;
            font-size: 1.55rem;
            font-weight: 800;
            color: #0b192c;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            text-align: left;
            padding: 14px;
            background: #0b192c;
            color: #ffffff;
            font-size: 0.96rem;
            font-weight: 700;
            white-space: nowrap;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 1rem;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(197, 155, 39, 0.16);
            color: #0b192c;
            font-size: 0.88rem;
            font-weight: 700;
        }

        .money {
            color: #047857;
            font-weight: 800;
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            color: #475569;
            padding: 22px;
            font-size: 1.02rem;
        }

        .partner-footer {
            margin-top: 28px;
            background: #ffffff;
            border: 1px solid rgba(197, 155, 39, 0.28);
            border-radius: 14px;
            padding: 18px 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            font-size: 1rem;
        }

        .partner-footer a {
            color: #9a7414;
            font-weight: 700;
        }

        .footer {
            text-align: center;
            padding: 24px;
            color: #475569;
            font-size: 0.98rem;
        }

        .print-header {
            display: none;
        }

        @media print {
            @page { size: A4; margin: 12mm; }
            body { background: white; color: #111827; font-size: 14px; }
            .topbar, .banner-strip, .no-print { display: none !important; }
            .container { padding: 0; }
            .print-header {
                display: block;
                text-align: center;
                margin-bottom: 18px;
                padding-bottom: 12px;
                border-bottom: 2px solid #111827;
            }
            .card, .financial-card, .chart-card, .report-box, .table-box, .partner-footer {
                box-shadow: none;
                border: 1px solid #d1d5db;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<header class="topbar no-print">
    <div class="topbar-inner">
        <div class="brand-box">
            <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../admin/dashboard.php';}">← Back</button>
            <a href="../admin/dashboard.php" class="brand-logo">PrimeNest<span>REALTY</span></a>
        </div>

        <nav class="nav-links">
            <a href="../admin/dashboard.php">Dashboard</a>
            <a href="../properties/index.php">Properties</a>
            <a href="../deals/index.php">Deals</a>
            <a href="../payments/index.php">Payments</a>
            <a href="index.php" class="active">Reports</a>
        </nav>

        <div class="nav-right">
            <button type="button" class="print-btn" onclick="printReport()">🖨️ Print Report</button>
        </div>
    </div>
</header>

<section class="banner-strip no-print">
    <h1>Reports &amp; Business Analytics</h1>
    <p>Live overview of properties, appointments, deals, payments, and broker commissions.</p>
</section>

<div class="container">
    <div class="print-header">
        <h1>PrimeNest Realty</h1>
        <p>Real Estate Management Report</p>
        <p>Generated on: <?= e(date("d M Y, h:i A")) ?></p>
    </div>

    <h2 class="section-title">📊 System Summary</h2>
    <div class="cards">
        <div class="card"><div class="card-icon">📅</div><div class="card-title">Appointments</div><div class="card-value"><?= (int)$appointments_count ?></div></div>
        <div class="card"><div class="card-icon">👨‍💼</div><div class="card-title">Brokers</div><div class="card-value"><?= (int)$brokers_count ?></div></div>
        <div class="card"><div class="card-icon">👥</div><div class="card-title">Clients</div><div class="card-value"><?= (int)$clients_count ?></div></div>
        <div class="card"><div class="card-icon">🏠</div><div class="card-title">Properties</div><div class="card-value"><?= (int)$properties_count ?></div></div>
        <div class="card"><div class="card-icon">🤝</div><div class="card-title">Deals</div><div class="card-value"><?= (int)$deals_count ?></div></div>
        <div class="card"><div class="card-icon">💳</div><div class="card-title">Payments</div><div class="card-value"><?= (int)$payments_count ?></div></div>
        <div class="card"><div class="card-icon">💰</div><div class="card-title">Commissions</div><div class="card-value"><?= (int)$commissions_count ?></div></div>
    </div>

    <h2 class="section-title">💵 Financial Overview</h2>
    <div class="financial">
        <div class="financial-card">
            <h3>Total Deal Value</h3>
            <div class="amount"><?= e(formatInr($total_deal_amount)) ?></div>
        </div>
        <div class="financial-card">
            <h3>Total Payments</h3>
            <div class="amount"><?= e(formatInr($total_payment_amount)) ?></div>
        </div>
        <div class="financial-card">
            <h3>Total Commission</h3>
            <div class="amount"><?= e(formatInr($total_commission_amount)) ?></div>
        </div>
    </div>

    <h2 class="section-title">📈 Reports Analytics</h2>
    <div class="charts-grid">
        <div class="chart-card">
            <h2>📅 Appointment Status</h2>
            <div class="chart-container"><canvas id="appointmentChart"></canvas></div>
        </div>
        <div class="chart-card">
            <h2>🤝 Deal Status</h2>
            <div class="chart-container"><canvas id="dealChart"></canvas></div>
        </div>
    </div>

    <h2 class="section-title">📋 Status Reports</h2>
    <div class="report-grid">
        <div class="report-box">
            <h2>📅 Appointment Overview</h2>
            <div class="status-row"><span>Scheduled</span><span class="status-number"><?= (int)$scheduled ?></span></div>
            <div class="status-row"><span>Pending</span><span class="status-number"><?= (int)$pending ?></span></div>
            <div class="status-row"><span>Completed</span><span class="status-number"><?= (int)$completed ?></span></div>
            <div class="status-row"><span>Cancelled</span><span class="status-number"><?= (int)$cancelled ?></span></div>
        </div>

        <div class="report-box">
            <h2>🤝 Deal Status</h2>
            <?php if (count($deal_statuses) > 0): ?>
                <?php foreach ($deal_statuses as $deal): ?>
                    <div class="status-row">
                        <span><?= e($deal['status'] ?? '-') ?></span>
                        <span class="status-number"><?= (int)($deal['total'] ?? 0) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty">No deal records found.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-box">
        <h2>🏠 Recent Deals</h2>
        <?php if (count($recent_deals) > 0): ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Property</th><th>Deal Amount</th><th>Date</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent_deals as $deal): ?>
                    <tr>
                        <td>#<?= (int)($deal['id'] ?? 0) ?></td>
                        <td><?= e($deal['property_name'] ?? 'N/A') ?></td>
                        <td><span class="money"><?= e(formatInr($deal['deal_amount'] ?? 0)) ?></span></td>
                        <td><?= e($deal['deal_date'] ?? '-') ?></td>
                        <td><span class="badge"><?= e($deal['status'] ?? '-') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty">No deal records found.</div>
        <?php endif; ?>
    </div>

    <div class="table-box">
        <h2>💳 Recent Payments</h2>
        <?php if (count($recent_payments) > 0): ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Amount</th><th>Payment Date</th><th>Payment Method</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent_payments as $payment): ?>
                    <tr>
                        <td>#<?= (int)($payment['id'] ?? 0) ?></td>
                        <td><span class="money"><?= e(formatInr($payment['amount'] ?? 0)) ?></span></td>
                        <td><?= e($payment['payment_date'] ?? '-') ?></td>
                        <td><?= e($payment['payment_method'] ?? '-') ?></td>
                        <td><span class="badge"><?= e($payment['status'] ?? '-') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty">No payment records found.</div>
        <?php endif; ?>
    </div>

    <div class="table-box">
        <h2>💰 Recent Commissions</h2>
        <?php if (count($recent_commissions) > 0): ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Commission Amount</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent_commissions as $commission): ?>
                    <tr>
                        <td>#<?= (int)($commission['id'] ?? 0) ?></td>
                        <td><span class="money"><?= e(formatInr($commission['commission_amount'] ?? 0)) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty">No commission records found.</div>
        <?php endif; ?>
    </div>

    <div class="partner-footer">
        <div><strong>PrimeNest Realty Partners:</strong></div>
        <?php foreach ($partners as $p): ?>
            <?php $cleanPhone = preg_replace('/\D+/', '', (string)($p['raw'] ?? $p['phone'] ?? '')); ?>
            <div><?= e($p['name'] ?? '') ?> <a href="tel:<?= e($cleanPhone) ?>"><?= e($p['phone'] ?? '') ?></a></div>
        <?php endforeach; ?>
    </div>
</div>

<footer class="footer">
    PrimeNest Realty © <?= e(date('Y')) ?> — Atul Baghel | Sumit Sharma | Kanhaiya Patel
</footer>

<script>
function printReport() {
    window.print();
}

const appointmentLabels = <?= json_encode($chartAppointmentLabels) ?>;
const appointmentValues = <?= json_encode($chartAppointmentValues) ?>;

new Chart(document.getElementById('appointmentChart'), {
    type: 'doughnut',
    data: {
        labels: appointmentLabels,
        datasets: [{ data: appointmentValues, borderWidth: 2 }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

const dealLabels = <?= json_encode($chartDealLabels) ?>;
const dealValues = <?= json_encode($chartDealValues) ?>;

new Chart(document.getElementById('dealChart'), {
    type: 'bar',
    data: {
        labels: dealLabels,
        datasets: [{ label: 'Deals', data: dealValues, borderWidth: 1 }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        plugins: { legend: { display: false } }
    }
});
</script>
</body>
</html>