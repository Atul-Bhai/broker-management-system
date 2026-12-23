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
| SEARCH & FILTER
|--------------------------------------------------------------------------
*/

$search = trim($_GET["search"] ?? "");
$statusFilter = strtolower(trim($_GET["status"] ?? ""));

if (!in_array($statusFilter, ["", "paid", "pending"], true)) {
    $statusFilter = "";
}

/*
|--------------------------------------------------------------------------
| FETCH PAYMENTS
|--------------------------------------------------------------------------
*/

$payments = [];

if ($conn) {
    $sql = "
        SELECT
            p.id,
            p.deal_id,
            p.client_id,
            p.amount,
            p.payment_date,
            p.payment_method,
            p.transaction_id,
            p.status,
            p.created_at,
            d.property_id,
            pr.title AS property_title,
            c.id AS client_db_id,
            u.name AS client_name,
            u.email AS client_email
        FROM payments p
        LEFT JOIN deals d ON p.deal_id = d.id
        LEFT JOIN properties pr ON d.property_id = pr.id
        LEFT JOIN clients c ON p.client_id = c.id
        LEFT JOIN users u ON c.user_id = u.id
        WHERE 1=1
    ";

    $params = [];
    $types  = "";

    if ($search !== "") {
        $sql .= "
            AND (
                p.transaction_id LIKE ?
                OR pr.title LIKE ?
                OR u.name LIKE ?
                OR p.payment_method LIKE ?
            )
        ";
        $like = "%" . $search . "%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= "ssss";
    }

    if ($statusFilter !== "") {
        $sql .= " AND LOWER(p.status) = ?";
        $params[] = $statusFilter;
        $types .= "s";
    }

    $sql .= " ORDER BY p.id DESC";

    $stmt = @$conn->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            while ($res && $row = $res->fetch_assoc()) {
                $payments[] = $row;
            }
        }
        $stmt->close();
    }
}

/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$totalPayments = count($payments);
$countPaid = 0;
$countPending = 0;
$totalReceived = 0;
$totalPending = 0;

foreach ($payments as $payment) {
    $status = strtolower(trim((string)($payment["status"] ?? "")));
    $amount = (float)($payment["amount"] ?? 0);

    if ($status === "paid") {
        $countPaid++;
        $totalReceived += $amount;
    }

    if ($status === "pending") {
        $countPending++;
        $totalPending += $amount;
    }
}

/*
|--------------------------------------------------------------------------
| SUCCESS / ERROR MESSAGE
|--------------------------------------------------------------------------
*/

$successMessage = "";
$errorMessage = "";

if (isset($_GET["success"])) {
    switch ($_GET["success"]) {
        case "payment_added":
            $successMessage = "Payment added successfully.";
            break;
        case "payment_updated":
            $successMessage = "Payment updated successfully.";
            break;
        case "payment_deleted":
            $successMessage = "Payment deleted successfully.";
            break;
    }
}

if (isset($_GET["error"])) {
    switch ($_GET["error"]) {
        case "invalid_id":
            $errorMessage = "Invalid payment ID.";
            break;
        case "payment_not_found":
            $errorMessage = "Payment record was not found.";
            break;
        case "delete_failed":
            $errorMessage = "Payment could not be deleted.";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payments | PrimeNest Realty</title>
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
    justify-content: space-between;
    align-items: center;
    gap: 18px;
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
    background: rgba(255,255,255,.14);
    padding: 9px 16px;
    border-radius: 9px;
    border: 1px solid rgba(224, 186, 76, 0.45);
    font-weight: 700;
    font-size: 0.96rem;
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

.back-btn {
    color: #071a3d;
    background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%);
    padding: 10px 18px;
    border-radius: 9px;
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
    justify-content: space-between;
    align-items: center;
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
    padding: 12px 22px;
    border-radius: 10px;
    background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
    border: 1px solid rgba(224, 186, 76, 0.45);
    color: white;
    font-weight: 700;
    font-size: 1rem;
    box-shadow: 0 8px 20px rgba(11, 25, 44, .18);
}

.add-btn:hover {
    background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
    transform: translateY(-2px);
}

.message {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 1rem;
    font-weight: 700;
}

.success-message {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.error-message {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.filter-card {
    background: white;
    padding: 20px;
    border-radius: 15px;
    border: 1px solid rgba(197, 155, 39, 0.25);
    box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
    margin-bottom: 24px;
}

.filter-form {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}

.search-input,
.filter-select {
    padding: 12px 15px;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    outline: none;
    font-size: 1rem;
    background: #fdfcfb;
    color: #0f172a;
}

.search-input:focus,
.filter-select:focus {
    border-color: #c59b27;
    box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
}

.search-input {
    flex: 1;
    min-width: 240px;
}

.filter-btn {
    border: 1px solid rgba(224, 186, 76, 0.4);
    padding: 12px 22px;
    border-radius: 9px;
    background: #0b192c;
    color: white;
    font-weight: 700;
    font-size: 1rem;
    cursor: pointer;
}

.filter-btn:hover {
    background: #9a7414;
}

.clear-btn {
    padding: 12px 18px;
    border-radius: 9px;
    background: #e2e8f0;
    color: #0b192c;
    font-size: 1rem;
    font-weight: 700;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
    gap: 18px;
    margin-bottom: 26px;
}

.stat {
    background: white;
    padding: 22px;
    border-radius: 16px;
    border: 1px solid rgba(15, 23, 42, 0.1);
    border-left: 4px solid #c59b27;
    box-shadow: 0 8px 24px rgba(11, 25, 44, .06);
}

.stat-icon { font-size: 28px; margin-bottom: 8px; }
.stat-title { color: #475569; font-size: 0.98rem; font-weight: 700; }
.stat-number { margin-top: 6px; font-size: 1.85rem; font-weight: 800; color: #0b192c; }

.table-card {
    background: white;
    padding: 24px;
    border-radius: 18px;
    box-shadow: 0 10px 28px rgba(11, 25, 44, .07);
    border: 1px solid rgba(15, 23, 42, 0.1);
    overflow-x: auto;
    width: 100%;
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.table-heading h2 { margin: 0; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.75rem; font-weight: 800; color: #0b192c; }
.count { color: #475569; font-size: 0.98rem; font-weight: 700; }

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1080px;
}

th {
    text-align: left;
    padding: 14px;
    background: #0b192c;
    color: #ffffff;
    font-size: 0.94rem;
    font-weight: 700;
    white-space: nowrap;
}

td {
    padding: 14px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 1rem;
    vertical-align: middle;
}

tbody tr:hover { background: #faf9f6; }

.payment-id { font-weight: 800; color: #0b192c; }
.property, .client { font-weight: 700; color: #0f172a; }
.amount { font-weight: 800; color: #047857; white-space: nowrap; }
.transaction { font-family: monospace; color: #334155; font-size: 0.92rem; }

.status {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.88rem;
    font-weight: 800;
}

.status.paid { background: #dcfce7; color: #166534; }
.status.pending { background: #fef3c7; color: #92400e; }

.actions { display: flex; gap: 8px; }

.action-btn {
    display: inline-block;
    padding: 8px 13px;
    border-radius: 7px;
    font-size: 0.92rem;
    font-weight: 700;
}

.edit { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.delete { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

.partners-box {
    margin-top: 26px;
    background: white;
    padding: 22px;
    border-radius: 16px;
    border: 1px solid rgba(197, 155, 39, 0.28);
    box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 18px;
}

.partner-card strong { display: block; color: #0b192c; font-size: 1.12rem; font-weight: 800; }
.partner-card small { display: block; color: #475569; margin: 4px 0 6px; font-size: 0.95rem; }
.partner-card a { color: #9a7414; font-weight: 700; font-size: 1.02rem; }

.empty {
    padding: 52px 20px;
    text-align: center;
    color: #475569;
    font-size: 1.02rem;
}

.empty-icon { font-size: 48px; margin-bottom: 10px; }
.empty h3 { margin: 0 0 7px; color: #0b192c; font-size: 1.5rem; }
</style>
</head>
<body>

<header class="header">
    <div class="header-inner">
        <div class="header-left">
            <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='../admin/dashboard.php';}">← Back</button>
            <div class="brand">
                <h1>PrimeNest Realty</h1>
                <p>Payment Management System</p>
            </div>
        </div>

        <div class="header-actions">
            <a href="../admin/dashboard.php" class="back-btn">← Dashboard</a>
            <a href="../reports/index.php" class="back-btn">Reports</a>
        </div>
    </div>
</header>

<div class="container">
    <div class="page-top">
        <div class="page-title">
            <h2>Payments</h2>
            <p>Manage property payment records and transactions.</p>
        </div>

        <a href="add.php" class="add-btn">+ Add Payment</a>
    </div>

    <?php if ($successMessage !== ""): ?>
        <div class="message success-message">✅ <?= e($successMessage) ?></div>
    <?php endif; ?>

    <?php if ($errorMessage !== ""): ?>
        <div class="message error-message">⚠️ <?= e($errorMessage) ?></div>
    <?php endif; ?>

    <div class="filter-card">
        <form method="GET" class="filter-form">
            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search property, client, transaction..."
                value="<?= e($search) ?>"
            >

            <select name="status" class="filter-select">
                <option value="">All Status</option>
                <option value="paid" <?= $statusFilter === "paid" ? "selected" : "" ?>>Paid</option>
                <option value="pending" <?= $statusFilter === "pending" ? "selected" : "" ?>>Pending</option>
            </select>

            <button type="submit" class="filter-btn">Search</button>
            <a href="index.php" class="clear-btn">Clear</a>
        </form>
    </div>

    <div class="stats">
        <div class="stat">
            <div class="stat-icon">💳</div>
            <div class="stat-title">Total Payments</div>
            <div class="stat-number"><?= (int)$totalPayments ?></div>
        </div>

        <div class="stat">
            <div class="stat-icon">✅</div>
            <div class="stat-title">Paid Payments</div>
            <div class="stat-number"><?= (int)$countPaid ?></div>
        </div>

        <div class="stat">
            <div class="stat-icon">⏳</div>
            <div class="stat-title">Pending Payments</div>
            <div class="stat-number"><?= (int)$countPending ?></div>
        </div>

        <div class="stat">
            <div class="stat-icon">💰</div>
            <div class="stat-title">Total Received</div>
            <div class="stat-number"><?= e(formatInr($totalReceived)) ?></div>
        </div>

        <div class="stat">
            <div class="stat-icon">📌</div>
            <div class="stat-title">Pending Amount</div>
            <div class="stat-number"><?= e(formatInr($totalPending)) ?></div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-heading">
            <h2>Payment List</h2>
            <span class="count"><?= (int)$totalPayments ?> Records</span>
        </div>

        <?php if ($totalPayments > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Property</th>
                        <th>Client</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Method</th>
                        <th>Transaction ID</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <?php
                    $status = strtolower(trim((string)($payment["status"] ?? "pending")));
                    if (!in_array($status, ["paid", "pending"], true)) {
                        $status = "pending";
                    }
                    ?>
                    <tr>
                        <td><span class="payment-id">#<?= (int)($payment["id"] ?? 0) ?></span></td>
                        <td><span class="property"><?= e($payment["property_title"] ?? "N/A") ?></span></td>
                        <td>
                            <span class="client"><?= e($payment["client_name"] ?? "N/A") ?></span>
                            <?php if (!empty($payment["client_email"])): ?>
                                <br><small style="color:#64748b"><?= e($payment["client_email"]) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="amount"><?= e(formatInr((float)($payment["amount"] ?? 0))) ?></span></td>
                        <td>
                            <?php
                            if (!empty($payment["payment_date"])) {
                                echo e(date("d M Y", strtotime((string)$payment["payment_date"])));
                            } else {
                                echo "N/A";
                            }
                            ?>
                        </td>
                        <td><?= e($payment["payment_method"] ?? "—") ?></td>
                        <td>
                            <span class="transaction">
                                <?= !empty($payment["transaction_id"]) ? e($payment["transaction_id"]) : "—" ?>
                            </span>
                        </td>
                        <td><span class="status <?= e($status) ?>"><?= e(ucfirst($status)) ?></span></td>
                        <td>
                            <div class="actions">
                                <a href="edit.php?id=<?= (int)($payment["id"] ?? 0) ?>" class="action-btn edit">Edit</a>
                                <a href="delete.php?id=<?= (int)($payment["id"] ?? 0) ?>" class="action-btn delete" onclick="return confirm('Are you sure you want to delete this payment?');">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty">
                <div class="empty-icon">💳</div>
                <h3>No Payments Found</h3>
                <p>No payment records match your current search/filter.</p>
                <br>
                <a href="add.php" class="add-btn">+ Add First Payment</a>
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