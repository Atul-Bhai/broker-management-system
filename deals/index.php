<?php
/*
|--------------------------------------------------------------------------
| DEAL MANAGEMENT
|--------------------------------------------------------------------------
| File: deals/index.php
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

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);
if (!$conn) {
    die("Database connection is unavailable.");
}

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

$search = trim($_GET['search'] ?? '');
$statusFilter = strtolower(trim($_GET['status'] ?? ''));

$sql = "
    SELECT
        d.id,
        d.property_id,
        d.broker_id,
        d.buyer_id,
        d.seller_name,
        d.deal_amount,
        d.deal_date,
        d.status,
        d.created_at,
        p.title AS property_title,
        u.name AS broker_name,
        bu.name AS buyer_name
    FROM deals d
    LEFT JOIN properties p ON d.property_id = p.id
    LEFT JOIN brokers b ON d.broker_id = b.id
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN clients c ON d.buyer_id = c.id
    LEFT JOIN users bu ON c.user_id = bu.id
    WHERE 1=1
";

$params = [];
$types  = "";

if ($search !== '') {
    $sql .= " AND (p.title LIKE ? OR u.name LIKE ? OR d.seller_name LIKE ? OR bu.name LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "ssss";
}
if (in_array($statusFilter, ['pending', 'completed', 'cancelled'], true)) {
    $sql .= " AND LOWER(d.status) = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$sql .= " ORDER BY d.id DESC";

$stmt = @$conn->prepare($sql);
if (!$stmt) {
    die("Database Error: " . e($conn->error));
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    $errMsg = $stmt->error;
    $stmt->close();
    die("Database Error: " . e($errMsg));
}

$result = $stmt->get_result();

$dealsList = [];
$totalDealValue = 0;
$completedCount = 0;
$pendingCount = 0;

while ($result && $row = $result->fetch_assoc()) {
    $dealsList[] = $row;
    $totalDealValue += (float)($row['deal_amount'] ?? 0);
    $st = strtolower(trim((string)($row['status'] ?? 'pending')));
    if ($st === 'completed') {
        $completedCount++;
    } elseif ($st === 'pending') {
        $pendingCount++;
    }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deals | PrimeNest Realty</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: 18px;
        }

        html, body {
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

        .layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .sidebar {
            width: 265px;
            flex-shrink: 0;
            background: linear-gradient(180deg, #071a3d 0%, #0b192c 100%);
            border-right: 3px solid #c59b27;
            color: white;
            padding: 28px 18px;
        }

        .brand {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 30px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .brand span {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            letter-spacing: 3.5px;
            color: #fde68a;
            font-weight: 800;
        }

        .menu {
            list-style: none;
        }

        .menu li {
            margin-bottom: 7px;
        }

        .menu a {
            display: block;
            padding: 13px 16px;
            color: #e2e8f0;
            border-radius: 9px;
            font-size: 1rem;
            font-weight: 600;
            transition: .2s ease;
        }

        .menu a:hover {
            background: rgba(197, 155, 39, 0.16);
            color: #fde68a;
        }

        .menu a.active {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
            color: white;
            font-weight: 700;
        }

        .main {
            flex: 1;
            width: 100%;
            max-width: 100%;
            padding: 32px clamp(18px, 3.5vw, 48px) 54px;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .back-history-btn {
            padding: 10px 16px;
            border-radius: 9px;
            border: 1px solid rgba(197, 155, 39, 0.35);
            background: #fff;
            color: #0b192c;
            font-weight: 700;
            font-size: 0.96rem;
            cursor: pointer;
        }

        .back-history-btn:hover {
            background: #0b192c;
            color: #fff;
        }

        .page-title h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            color: #0b192c;
        }

        .page-title p {
            margin-top: 4px;
            color: #475569;
            font-size: 1.02rem;
        }

        .add-btn {
            display: inline-block;
            padding: 12px 22px;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            color: white;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1rem;
        }

        .add-btn:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .stat-box {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-left: 4px solid #c59b27;
        }

        .stat-box small {
            display: block;
            color: #475569;
            font-size: 0.96rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .stat-box strong {
            font-size: 1.85rem;
            font-weight: 800;
            color: #0b192c;
        }

        .filter-form {
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
            border: 1px solid rgba(197, 155, 39, 0.25);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)) auto;
            gap: 12px;
            align-items: center;
        }

        .filter-form input,
        .filter-form select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 1rem;
            background: #fdfcfb;
            color: #0f172a;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            outline: none;
            border-color: #c59b27;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .filter-btn {
            padding: 12px 22px;
            border: 1px solid rgba(224, 186, 76, 0.4);
            border-radius: 9px;
            background: #0b192c;
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
        }

        .filter-btn:hover {
            background: #9a7414;
        }

        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(11, 25, 44, .07);
            border: 1px solid rgba(15, 23, 42, 0.1);
            overflow: hidden;
            width: 100%;
        }

        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .card-header h3 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            color: #0b192c;
            font-size: 1.65rem;
            font-weight: 800;
        }

        .deal-count {
            background: rgba(197, 155, 39, 0.16);
            border: 1px solid rgba(197, 155, 39, 0.35);
            color: #0b192c;
            padding: 7px 15px;
            border-radius: 20px;
            font-size: 0.94rem;
            font-weight: 700;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1040px;
        }

        thead {
            background: #0b192c;
        }

        th {
            padding: 15px 16px;
            text-align: left;
            font-size: 0.92rem;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        td {
            padding: 15px 16px;
            border-bottom: 1px solid #eef2f7;
            font-size: 1rem;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #faf9f6;
        }

        .property-title { font-weight: 800; color: #0b192c; }

        .broker-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            background: #ecfdf5;
            color: #166534;
            font-size: 0.9rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .buyer { color: #0f172a; font-weight: 700; }
        .seller { color: #334155; }
        .not-available { color: #64748b; }
        .amount { font-weight: 800; color: #047857; white-space: nowrap; }
        .date { color: #334155; white-space: nowrap; }

        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-pending { background: #fffbeb; color: #b45309; }
        .status-completed { background: #ecfdf5; color: #166534; }
        .status-cancelled { background: #fef2f2; color: #991b1b; }

        .actions { display: flex; gap: 8px; flex-wrap: wrap; }

        .btn {
            display: inline-block;
            padding: 8px 13px;
            border-radius: 7px;
            font-size: 0.92rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .btn-edit { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .btn-edit:hover { background: #dbeafe; }
        .btn-delete { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .btn-delete:hover { background: #fee2e2; }

        .empty {
            padding: 55px 20px;
            text-align: center;
            color: #475569;
            font-size: 1.02rem;
        }

        .empty-icon { font-size: 44px; margin-bottom: 10px; }
        .empty h3 { color: #0b192c; font-size: 1.5rem; margin-bottom: 6px; }

        .partners-strip {
            margin-top: 26px;
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
            border: 1px solid rgba(197, 155, 39, 0.28);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
        }

        .partner-item strong { display: block; color: #0b192c; font-size: 1.12rem; font-weight: 800; }
        .partner-item small { display: block; color: #475569; margin: 4px 0 6px; font-size: 0.95rem; }
        .partner-item a { color: #9a7414; font-weight: 700; font-size: 1.02rem; }

        @media (max-width: 768px) {
            .layout { flex-direction: column; }
            .sidebar { width: 100%; padding: 18px; border-right: none; border-bottom: 3px solid #c59b27; }
            .brand { margin-bottom: 14px; }
            .menu { display: flex; flex-wrap: wrap; gap: 6px; }
            .menu li { margin-bottom: 0; }
            .menu a { padding: 8px 12px; font-size: 0.94rem; }
            .filter-form { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <div class="brand">
            <h1>PrimeNest</h1>
            <span>REALTY</span>
        </div>

        <ul class="menu">
            <li><a href="../admin/dashboard.php">Dashboard</a></li>
            <li><a href="../client/index.php">Clients</a></li>
            <li><a href="../broker/index.php">Brokers</a></li>
            <li><a href="../properties/index.php">Properties</a></li>
            <li><a href="../appointments/index.php">Appointments</a></li>
            <li><a href="index.php" class="active">Deals</a></li>
            <li><a href="../payments/index.php">Payments</a></li>
            <li><a href="../reports/index.php">Reports</a></li>
            <li><a href="../auth/logout.php">Logout</a></li>
        </ul>
    </aside>

    <main class="main">
        <div class="page-header">
            <div class="header-left">
                <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='../admin/dashboard.php';}">← Back</button>
                <div class="page-title">
                    <h2>Deals</h2>
                    <p>Manage property deals and transaction details.</p>
                </div>
            </div>

            <a href="add.php" class="add-btn">+ Add Deal</a>
        </div>

        <div class="stats-row">
            <div class="stat-box">
                <small>Total Deals</small>
                <strong><?= count($dealsList) ?></strong>
            </div>
            <div class="stat-box">
                <small>Total Deal Value</small>
                <strong><?= e(formatInr($totalDealValue)) ?></strong>
            </div>
            <div class="stat-box">
                <small>Completed Deals</small>
                <strong><?= (int)$completedCount ?></strong>
            </div>
            <div class="stat-box">
                <small>Pending Deals</small>
                <strong><?= (int)$pendingCount ?></strong>
            </div>
        </div>

        <form method="GET" class="filter-form">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search property, broker, buyer, seller...">
            <select name="status">
                <option value="">All Status</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
            <button type="submit" class="filter-btn">Filter</button>
        </form>

        <div class="card">
            <div class="card-header">
                <h3>Deal List</h3>
                <span class="deal-count"><?= count($dealsList) ?> Deals</span>
            </div>

            <?php if (count($dealsList) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Property</th>
                                <th>Broker</th>
                                <th>Buyer</th>
                                <th>Seller</th>
                                <th>Deal Amount</th>
                                <th>Deal Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($dealsList as $deal): ?>
                            <?php
                            $status = strtolower(trim((string)($deal['status'] ?? 'pending')));
                            $status_class = match ($status) {
                                'completed' => 'status-completed',
                                'cancelled' => 'status-cancelled',
                                default     => 'status-pending',
                            };
                            ?>
                            <tr>
                                <td>#<?= (int)($deal['id'] ?? 0) ?></td>
                                <td>
                                    <div class="property-title"><?= e($deal['property_title'] ?? 'Unknown Property') ?></div>
                                </td>
                                <td>
                                    <span class="broker-badge"><?= e($deal['broker_name'] ?? 'Unknown Broker') ?></span>
                                </td>
                                <td>
                                    <span class="buyer">
                                        <?= !empty($deal['buyer_name']) ? e($deal['buyer_name']) : 'Client #' . (int)($deal['buyer_id'] ?? 0) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($deal['seller_name'])): ?>
                                        <span class="seller"><?= e($deal['seller_name']) ?></span>
                                    <?php else: ?>
                                        <span class="not-available">Not Provided</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="amount"><?= e(formatInr((float)($deal['deal_amount'] ?? 0))) ?></span>
                                </td>
                                <td>
                                    <span class="date">
                                        <?= !empty($deal['deal_date']) ? e(date('d M Y', strtotime((string)$deal['deal_date']))) : '-' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status <?= e($status_class) ?>"><?= e(ucfirst($status)) ?></span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="edit.php?id=<?= (int)($deal['id'] ?? 0) ?>" class="btn btn-edit">Edit</a>
                                        <a href="delete.php?id=<?= (int)($deal['id'] ?? 0) ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this deal?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">
                    <div class="empty-icon">🤝</div>
                    <h3>No Deals Found</h3>
                    <p>There are currently no deals in the system.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="partners-strip">
            <?php foreach ($partners as $p): ?>
                <?php $cleanPhone = preg_replace('/\D+/', '', (string)($p["raw"] ?? $p["phone"] ?? "")); ?>
                <div class="partner-item">
                    <strong><?= e($p["name"] ?? "") ?></strong>
                    <small><?= e($p["role"] ?? "") ?></small>
                    <a href="tel:<?= e($cleanPhone) ?>">📞 <?= e($p["phone"] ?? "") ?></a>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

</body>
</html>