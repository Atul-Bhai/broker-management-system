<?php
/*
|--------------------------------------------------------------------------
| CLIENT MANAGEMENT
|--------------------------------------------------------------------------
| File: client/index.php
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
$cityFilter = trim($_GET['city'] ?? '');
$profileFilter = trim($_GET['profile'] ?? '');

$sql = "
    SELECT
        u.id AS user_id,
        u.name AS client_name,
        u.email AS client_email,
        u.status AS user_status,
        c.id AS client_id,
        c.phone,
        c.address,
        c.city,
        c.assigned_broker_id,
        c.created_at AS client_created_at,
        bu.name AS broker_name
    FROM users u
    LEFT JOIN clients c ON c.user_id = u.id
    LEFT JOIN brokers b ON c.assigned_broker_id = b.id
    LEFT JOIN users bu ON b.user_id = bu.id
    WHERE u.role = 'client'
";

$params = [];
$types  = "";

if ($search !== '') {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR c.phone LIKE ? OR c.address LIKE ? OR bu.name LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sssss";
}

if ($cityFilter !== '') {
    $sql .= " AND c.city = ?";
    $params[] = $cityFilter;
    $types .= "s";
}

if ($profileFilter === 'added') {
    $sql .= " AND c.id IS NOT NULL";
} elseif ($profileFilter === 'missing') {
    $sql .= " AND c.id IS NULL";
}

$sql .= " ORDER BY u.id DESC";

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

$cities = [];
$cityRes = @$conn->query("SELECT DISTINCT city FROM clients WHERE city IS NOT NULL AND city != '' ORDER BY city ASC");
if ($cityRes) {
    while ($cRow = $cityRes->fetch_assoc()) {
        $cities[] = $cRow['city'];
    }
}

$clientsList = [];
$withProfile = 0;
$withBroker  = 0;

while ($result && $row = $result->fetch_assoc()) {
    $clientsList[] = $row;
    if (!empty($row['client_id'])) {
        $withProfile++;
    }
    if (!empty($row['broker_name'])) {
        $withBroker++;
    }
}
$stmt->close();

$totalClients = count($clientsList);
$missingProfile = $totalClients - $withProfile;

$alertMsg = '';
$alertType = 'success';

if (!empty($_GET['success'])) {
    $successMap = [
        'client_added'   => 'Client successfully add ho gaya hai!',
        'client_updated' => 'Client profile successfully update ho gaya hai!',
        'client_deleted' => 'Client record successfully delete ho gaya hai!',
    ];
    $alertMsg = $successMap[$_GET['success']] ?? 'Action completed successfully.';
} elseif (!empty($_GET['error'])) {
    $alertType = 'error';
    $errorMap = [
        'invalid_client_id' => 'Invalid client ID.',
        'client_not_found'  => 'Client record nahi mila.',
        'delete_failed'     => 'Client delete karne mein dikkat aayi.',
    ];
    $alertMsg = $errorMap[$_GET['error']] ?? 'Kuch error aaya hai.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients | PrimeNest Realty</title>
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
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11,25,44,.05);
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-left: 4px solid #c59b27;
        }

        .stat-card small {
            display: block;
            color: #475569;
            font-size: 0.96rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .stat-card strong {
            font-size: 1.9rem;
            font-weight: 800;
            color: #0b192c;
        }

        .filter-box {
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: 0 8px 24px rgba(11,25,44,.05);
            border: 1px solid rgba(197, 155, 39, 0.25);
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

        .filter-btn {
            padding: 12px 22px;
            background: #0b192c;
            border: 1px solid rgba(224, 186, 76, 0.4);
            color: #fff;
            border-radius: 9px;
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
            box-shadow: 0 10px 28px rgba(11,25,44,.07);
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
            font-size: 1.75rem;
            font-weight: 800;
        }

        .client-count {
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
            min-width: 1020px;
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

        .client-name { font-weight: 800; color: #0b192c; }
        .client-email { margin-top: 3px; font-size: 0.92rem; color: #475569; }

        .profile-missing {
            display: inline-block;
            margin-top: 5px;
            padding: 4px 10px;
            border-radius: 12px;
            background: #fff7ed;
            color: #c2410c;
            font-size: 0.86rem;
            font-weight: 700;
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

        .not-assigned { color: #64748b; font-size: 0.96rem; }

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
        .btn-add-profile { background: #ecfdf5; color: #166534; border: 1px solid #bbf7d0; }
        .btn-add-profile:hover { background: #dcfce7; }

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
            box-shadow: 0 8px 24px rgba(11,25,44,.05);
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
            <li><a href="index.php" class="active">Clients</a></li>
            <li><a href="../broker/index.php">Brokers</a></li>
            <li><a href="../properties/index.php">Properties</a></li>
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
                    <h2>Clients</h2>
                    <p>Manage all registered clients and their assigned brokers.</p>
                </div>
            </div>

            <a href="add.php" class="add-btn">+ Add Client</a>
        </div>

        <?php if ($alertMsg !== ''): ?>
            <div class="<?= $alertType === 'success' ? 'alert-ok' : 'alert-err' ?>">
                <?= e($alertMsg) ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <small>Total Clients</small>
                <strong><?= (int)$totalClients ?></strong>
            </div>
            <div class="stat-card">
                <small>Profiles Completed</small>
                <strong><?= (int)$withProfile ?></strong>
            </div>
            <div class="stat-card">
                <small>Profile Pending</small>
                <strong><?= (int)$missingProfile ?></strong>
            </div>
            <div class="stat-card">
                <small>Broker Assigned</small>
                <strong><?= (int)$withBroker ?></strong>
            </div>
        </div>

        <form method="GET" class="filter-box">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search client name, email, phone, broker...">
            <select name="city">
                <option value="">All Cities</option>
                <?php foreach ($cities as $ct): ?>
                    <option value="<?= e($ct) ?>" <?= $cityFilter === $ct ? 'selected' : '' ?>>
                        <?= e($ct) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="profile">
                <option value="">All Profiles</option>
                <option value="added" <?= $profileFilter === 'added' ? 'selected' : '' ?>>Profile Added</option>
                <option value="missing" <?= $profileFilter === 'missing' ? 'selected' : '' ?>>Profile Missing</option>
            </select>
            <button type="submit" class="filter-btn">Filter</button>
        </form>

        <div class="card">
            <div class="card-header">
                <h3>Client List</h3>
                <span class="client-count"><?= (int)$totalClients ?> Clients</span>
            </div>

            <?php if ($totalClients > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>City</th>
                                <th>Assigned Broker</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($clientsList as $client): ?>
                            <?php $cleanTel = preg_replace('/[^0-9+]/', '', (string)($client['phone'] ?? '')); ?>
                            <tr>
                                <td>#<?= (int)($client['user_id'] ?? 0) ?></td>
                                <td>
                                    <div class="client-name"><?= e($client['client_name'] ?? 'Unknown') ?></div>
                                    <div class="client-email"><?= e($client['client_email'] ?? '-') ?></div>
                                    <?php if (empty($client['client_id'])): ?>
                                        <span class="profile-missing">Profile Not Added</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($client['phone'])): ?>
                                        <a href="tel:<?= e($cleanTel) ?>">
                                            <?= e($client['phone']) ?>
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?= e($client['address'] ?? '-') ?></td>
                                <td><?= e($client['city'] ?? '-') ?></td>
                                <td>
                                    <?php if (!empty($client['broker_name'])): ?>
                                        <span class="broker-badge"><?= e($client['broker_name']) ?></span>
                                    <?php else: ?>
                                        <span class="not-assigned">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= !empty($client['client_created_at']) ? e(date('d M Y', strtotime((string)$client['client_created_at']))) : '-' ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <?php if (!empty($client['client_id'])): ?>
                                            <a href="edit.php?id=<?= (int)$client['client_id'] ?>" class="btn btn-edit">Edit</a>
                                            <a href="delete.php?id=<?= (int)$client['client_id'] ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this client?');">Delete</a>
                                        <?php else: ?>
                                            <a href="add.php?user_id=<?= (int)($client['user_id'] ?? 0) ?>" class="btn btn-add-profile">Add Profile</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">
                    <div class="empty-icon">👥</div>
                    <h3>No Clients Found</h3>
                    <p>There are currently no registered client accounts matching your filter.</p>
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