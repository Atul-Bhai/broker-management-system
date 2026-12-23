<?php
/*
|--------------------------------------------------------------------------
| PROPERTY MANAGEMENT
|--------------------------------------------------------------------------
| File: properties/index.php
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

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

if (!$conn) {
    die("Database connection is unavailable.");
}

/*
|--------------------------------------------------------------------------
| QUICK STATUS TOGGLE (AVAILABLE / SOLD)
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_status') {
    $propId = (int)($_POST['id'] ?? 0);
    $newStatus = strtolower(trim((string)($_POST['status'] ?? '')));

    if ($propId > 0 && in_array($newStatus, ['available', 'sold'], true)) {
        $updStmt = @$conn->prepare("UPDATE properties SET status = ? WHERE id = ? LIMIT 1");
        if ($updStmt) {
            $updStmt->bind_param("si", $newStatus, $propId);
            if ($updStmt->execute()) {
                $updStmt->close();
                header("Location: index.php?success=status_updated");
                exit;
            }
            $updStmt->close();
        }
    }
    header("Location: index.php?error=status_update_failed");
    exit;
}

$searchFilter = trim($_GET['search'] ?? '');
$typeFilter   = trim($_GET['type'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$properties = [];
$sql = "
    SELECT
        p.id,
        p.broker_id,
        p.title,
        p.property_type,
        p.category,
        p.listing_type,
        p.description,
        p.price,
        p.location,
        p.city,
        p.bedrooms,
        p.bathrooms,
        p.area,
        p.carpet_area,
        p.status,
        p.created_at,
        u.name AS broker_name
    FROM properties p
    LEFT JOIN brokers b ON p.broker_id = b.id
    LEFT JOIN users u ON b.user_id = u.id
    WHERE 1=1
";

$params = [];
$types  = "";

if ($searchFilter !== '') {
    $sql .= " AND (p.title LIKE ? OR p.location LIKE ? OR p.city LIKE ? OR p.description LIKE ?)";
    $like = '%' . $searchFilter . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "ssss";
}
if ($typeFilter !== '') {
    $sql .= " AND p.property_type = ?";
    $params[] = $typeFilter;
    $types .= "s";
}
if ($statusFilter !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$sql .= " ORDER BY p.id DESC";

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

$res = $stmt->get_result();
while ($res && $row = $res->fetch_assoc()) {
    $properties[] = $row;
}
$stmt->close();

$alertMsg  = '';
$alertType = 'success';

if (!empty($_GET['success'])) {
    $mapSuccess = [
        'property_added'   => 'Property successfully add ho gayi hai!',
        'property_updated' => 'Property successfully update ho gayi hai!',
        'property_deleted' => 'Property successfully delete ho gayi hai!',
        'status_updated'   => 'Property status successfully update ho gaya hai!',
    ];
    $alertMsg = $mapSuccess[$_GET['success']] ?? 'Action completed successfully.';
} elseif (!empty($_GET['error'])) {
    $alertType = 'error';
    $mapError = [
        'invalid_property_id'    => 'Invalid property ID.',
        'property_not_found'     => 'Property nahi mili.',
        'property_delete_failed' => 'Property delete karne mein dikkat aayi.',
        'status_update_failed'   => 'Property status update karne mein dikkat aayi.',
    ];
    $alertMsg = $mapError[$_GET['error']] ?? 'Kuch error aaya hai.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties | PrimeNest Realty</title>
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

        body {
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
            padding: 32px clamp(18px, 3.5vw, 48px) 52px;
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

        .header-btns {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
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

        .secondary-top-btn {
            display: inline-block;
            padding: 12px 18px;
            background: #fff;
            color: #0b192c;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1rem;
        }

        .alert-ok {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .alert-err {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .filter-box {
            background: white;
            border: 1px solid rgba(197, 155, 39, 0.25);
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)) auto;
            gap: 12px;
            align-items: center;
        }

        .filter-box input,
        .filter-box select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 1rem;
            background: #fdfcfb;
            color: #0f172a;
        }

        .filter-box input:focus,
        .filter-box select:focus {
            outline: none;
            border-color: #c59b27;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .filter-submit {
            padding: 12px 22px;
            background: #0b192c;
            color: #fff;
            border: 1px solid rgba(224, 186, 76, 0.4);
            border-radius: 9px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
        }

        .filter-submit:hover {
            background: #9a7414;
        }

        .card {
            background: white;
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(11, 25, 44, .07);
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

        .property-count {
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
            min-width: 1120px;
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

        .property-title {
            font-weight: 800;
            color: #0b192c;
        }

        .property-description {
            margin-top: 3px;
            font-size: 0.92rem;
            color: #475569;
            max-width: 260px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .type-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            background: #f1f5f9;
            color: #1e293b;
            font-size: 0.9rem;
            font-weight: 700;
        }

        .price {
            font-weight: 800;
            color: #047857;
            white-space: nowrap;
        }

        .location { color: #0f172a; font-weight: 600; }
        .city { margin-top: 3px; color: #475569; font-size: 0.92rem; }

        .details {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .detail-item {
            font-size: 0.9rem;
            color: #334155;
            background: #faf9f6;
            padding: 4px 10px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }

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

        .not-assigned {
            color: #64748b;
            font-size: 0.94rem;
        }

        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 700;
            white-space: nowrap;
            text-transform: capitalize;
        }

        .status-available { background: #ecfdf5; color: #166534; }
        .status-sold { background: #fef2f2; color: #991b1b; }
        .status-pending { background: #fffbeb; color: #b45309; }
        .status-default { background: #f1f5f9; color: #334155; }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .btn {
            display: inline-block;
            padding: 8px 13px;
            border-radius: 7px;
            font-size: 0.92rem;
            font-weight: 700;
            white-space: nowrap;
            cursor: pointer;
        }

        .btn-status-avail { background: #ecfdf5; color: #166534; border: 1px solid #86efac; }
        .btn-status-avail:hover { background: #dcfce7; }
        .btn-status-sold { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; }
        .btn-status-sold:hover { background: #fee2e2; }
        .btn-edit { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .btn-edit:hover { background: #dbeafe; }
        .btn-delete { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .btn-delete:hover { background: #fee2e2; }

        .empty {
            padding: 52px 20px;
            text-align: center;
            color: #475569;
            font-size: 1.02rem;
        }

        .empty-icon {
            font-size: 44px;
            margin-bottom: 10px;
        }

        .partners-strip {
            margin-top: 26px;
            background: white;
            border: 1px solid rgba(197, 155, 39, 0.28);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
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
            .filter-box { grid-template-columns: 1fr; }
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
            <li><a href="index.php" class="active">Properties</a></li>
            <li><a href="../appointments/index.php">Appointments</a></li>
            <li><a href="../deals/index.php">Deals</a></li>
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
                    <h2>Properties</h2>
                    <p>Manage all properties and their professional details.</p>
                </div>
            </div>

            <div class="header-btns">
                <a href="../properties.php" class="secondary-top-btn">Public View</a>
                <a href="add.php" class="add-btn">+ Add Property</a>
            </div>
        </div>

        <?php if ($alertMsg !== ''): ?>
            <div class="<?= $alertType === 'success' ? 'alert-ok' : 'alert-err' ?>">
                <?= e($alertMsg) ?>
            </div>
        <?php endif; ?>

        <form method="GET" class="filter-box">
            <input type="text" name="search" value="<?= e($searchFilter) ?>" placeholder="Search title, location, city...">
            <select name="type">
                <option value="">All Types</option>
                <?php foreach (['Residential', 'Commercial', 'Plot/Land', 'Industrial', 'House', 'Flat', 'Villa', 'Plot', 'Office', 'Shop'] as $pt): ?>
                    <option value="<?= e($pt) ?>" <?= $typeFilter === $pt ? 'selected' : '' ?>><?= e($pt) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>>Available</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="sold" <?= $statusFilter === 'sold' ? 'selected' : '' ?>>Sold</option>
                <option value="rented" <?= $statusFilter === 'rented' ? 'selected' : '' ?>>Rented</option>
            </select>
            <button type="submit" class="filter-submit">Filter</button>
        </form>

        <div class="card">
            <div class="card-header">
                <h3>Property List</h3>
                <span class="property-count"><?= count($properties) ?> Properties</span>
            </div>

            <?php if (count($properties) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Property</th>
                                <th>Type &amp; Listing</th>
                                <th>Price</th>
                                <th>Location</th>
                                <th>Details</th>
                                <th>Broker</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($properties as $property): ?>
                            <?php
                            $propId = (int)($property['id'] ?? 0);
                            $status = strtolower(trim((string)($property['status'] ?? '')));
                            $status_class = match ($status) {
                                'available' => 'status-available',
                                'sold'      => 'status-sold',
                                'pending'   => 'status-pending',
                                default     => 'status-default',
                            };
                            ?>
                            <tr>
                                <td>#<?= $propId ?></td>
                                <td>
                                    <div class="property-title"><?= e($property['title'] ?? 'Untitled Property') ?></div>
                                    <?php if (!empty($property['description'])): ?>
                                        <div class="property-description"><?= e($property['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="type-badge">
                                        <?= e($property['property_type'] ?? '-') ?>
                                        <?php if (!empty($property['listing_type'])): ?>
                                            · <?= e($property['listing_type']) ?>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="price"><?= e(formatInr($property['price'] ?? 0)) ?></span>
                                </td>
                                <td>
                                    <div class="location"><?= e($property['location'] ?? '-') ?></div>
                                    <div class="city"><?= e($property['city'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <div class="details">
                                        <span class="detail-item">🛏 <?= (int)($property['bedrooms'] ?? 0) ?> Beds</span>
                                        <span class="detail-item">🛁 <?= (int)($property['bathrooms'] ?? 0) ?> Baths</span>
                                        <span class="detail-item">📐 <?= e($property['area'] ?? 0) ?> sq.ft.</span>
                                        <?php if (!empty($property['carpet_area'])): ?>
                                            <span class="detail-item">Carpet: <?= e($property['carpet_area']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($property['broker_name'])): ?>
                                        <span class="broker-badge"><?= e($property['broker_name']) ?></span>
                                    <?php else: ?>
                                        <span class="not-assigned">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status <?= e($status_class) ?>"><?= e($property['status'] ?? 'Unknown') ?></span>
                                </td>
                                <td>
                                    <?= !empty($property['created_at']) ? date('d M Y', strtotime((string)$property['created_at'])) : '-' ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <?php if ($status !== 'available'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="set_status">
                                                <input type="hidden" name="id" value="<?= $propId ?>">
                                                <input type="hidden" name="status" value="available">
                                                <button type="submit" class="btn btn-status-avail">Available</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($status !== 'sold'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="set_status">
                                                <input type="hidden" name="id" value="<?= $propId ?>">
                                                <input type="hidden" name="status" value="sold">
                                                <button type="submit" class="btn btn-status-sold">Sold</button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="edit.php?id=<?= $propId ?>" class="btn btn-edit">Edit</a>
                                        <a href="delete.php?id=<?= $propId ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this property?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">
                    <div class="empty-icon">🏠</div>
                    <h3>No Properties Found</h3>
                    <p>There are currently no properties matching your filter.</p>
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