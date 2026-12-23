<?php
session_start();

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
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

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';

/*
|--------------------------------------------------------------------------
| SUCCESS / ERROR MESSAGES
|--------------------------------------------------------------------------
*/

$message     = "";
$messageType = "";

if (isset($_GET["added"]) && $_GET["added"] === "1") {
    $message     = "Appointment added successfully.";
    $messageType = "success";
}

if (isset($_GET["updated"]) && $_GET["updated"] === "1") {
    $message     = "Appointment updated successfully.";
    $messageType = "success";
}

if (isset($_GET["deleted"]) && $_GET["deleted"] === "1") {
    $message     = "Appointment deleted successfully.";
    $messageType = "success";
}

if (isset($_GET["error"])) {
    switch ($_GET["error"]) {
        case "invalid_id":
            $message = "Invalid appointment ID.";
            break;
        case "not_found":
            $message = "Appointment not found.";
            break;
        default:
            $message = "Something went wrong.";
            break;
    }
    $messageType = "error";
}

/*
|--------------------------------------------------------------------------
| SEARCH / FILTER VALUES
|--------------------------------------------------------------------------
*/

$search       = trim($_GET["search"] ?? "");
$statusFilter = strtolower(trim($_GET["status"] ?? ""));
$dateFilter   = trim($_GET["date"] ?? "");

$allowedStatus = ["scheduled", "completed", "cancelled"];
if ($statusFilter !== "" && !in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = "";
}

/*
|--------------------------------------------------------------------------
| LOAD APPOINTMENTS
|--------------------------------------------------------------------------
*/

$appointments = [];

$sql = "
    SELECT
        a.id,
        a.client_id,
        a.broker_id,
        a.property_id,
        a.appointment_date,
        a.appointment_time,
        a.purpose,
        a.status,
        a.notes,
        client_user.name AS client_name,
        broker_user.name AS broker_name,
        p.title AS property_title,
        p.city AS property_city
    FROM appointments a
    INNER JOIN clients c ON a.client_id = c.id
    INNER JOIN users client_user ON c.user_id = client_user.id
    INNER JOIN brokers b ON a.broker_id = b.id
    INNER JOIN users broker_user ON b.user_id = broker_user.id
    LEFT JOIN properties p ON a.property_id = p.id
    WHERE 1 = 1
";

$params = [];
$types  = "";

if ($search !== "") {
    $sql .= "
        AND (
            client_user.name LIKE ?
            OR broker_user.name LIKE ?
            OR p.title LIKE ?
            OR p.city LIKE ?
            OR a.purpose LIKE ?
            OR a.notes LIKE ?
        )
    ";
    $searchValue = "%" . $search . "%";
    array_push($params, $searchValue, $searchValue, $searchValue, $searchValue, $searchValue, $searchValue);
    $types .= "ssssss";
}

if ($statusFilter !== "") {
    $sql .= " AND LOWER(a.status) = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

if ($dateFilter !== "") {
    $sql .= " AND a.appointment_date = ?";
    $params[] = $dateFilter;
    $types .= "s";
}

$sql .= "
    ORDER BY
        a.appointment_date ASC,
        a.appointment_time ASC,
        a.id DESC
";

$stmt = @$conn->prepare($sql);
if (!$stmt) {
    die("Database Error: " . e($conn->error));
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    $stmt->close();
    die("Unable to load appointments.");
}

$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}
$stmt->close();

$totalAppointments = count($appointments);
$scheduledCount    = 0;
$completedCount    = 0;
$cancelledCount    = 0;

foreach ($appointments as $appointment) {
    $currentStatus = strtolower(trim((string)($appointment["status"] ?? "")));
    switch ($currentStatus) {
        case "scheduled":
            $scheduledCount++;
            break;
        case "completed":
            $completedCount++;
            break;
        case "cancelled":
            $cancelledCount++;
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments | PrimeNest Realty</title>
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
            min-height: 100vh;
            color: #0f172a;
            font-size: 1.05rem;
            line-height: 1.65;
            background:
                radial-gradient(circle at top left, rgba(197, 155, 39, 0.14), transparent 36%),
                radial-gradient(circle at bottom right, rgba(11, 25, 44, 0.08), transparent 36%),
                #faf9f6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .top-header {
            width: 100%;
            min-height: 220px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 24px clamp(18px, 3.5vw, 48px) 88px;
            background: radial-gradient(circle at 85% 15%, rgba(197, 155, 39, 0.24) 0%, transparent 45%),
                        linear-gradient(135deg, #071a3d 0%, #0b192c 55%, #13294b 100%);
            border-bottom: 3px solid #c59b27;
            box-shadow: 0 15px 40px rgba(7, 26, 61, 0.22);
        }

        .top-bar {
            position: relative;
            z-index: 3;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .nav-chip {
            padding: 9px 17px;
            border-radius: 999px;
            border: 1px solid rgba(224, 186, 76, 0.45);
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .nav-chip:hover {
            background: #c59b27;
            color: #071a3d;
            border-color: #e0ba4c;
        }

        .header-content {
            position: relative;
            z-index: 2;
            text-align: center;
            margin-top: 12px;
        }

        .header-content h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            color: #ffffff;
            font-size: clamp(36px, 4.6vw, 52px);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 8px;
            text-shadow: 0 5px 15px rgba(0,0,0,.25);
        }

        .header-content p {
            color: #fde68a;
            font-size: 1.08rem;
            font-weight: 600;
        }

        .container {
            width: 100%;
            max-width: 100%;
            padding: 0 clamp(18px, 3.5vw, 48px) 54px;
            margin-top: -56px;
            position: relative;
            z-index: 5;
        }

        .main-card {
            width: 100%;
            background: rgba(255, 255, 255, 0.99);
            border-radius: 20px;
            padding: clamp(24px, 3.4vw, 38px);
            border: 1px solid rgba(197, 155, 39, 0.28);
            box-shadow: 0 22px 54px rgba(11, 25, 44, 0.12);
        }

        .page-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 22px;
            margin-bottom: 24px;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }

        .page-title-left h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(28px, 3.5vw, 36px);
            font-weight: 800;
            color: #0b192c;
            margin-bottom: 4px;
        }

        .page-title-left p {
            color: #475569;
            font-size: 1.02rem;
        }

        .add-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: 10px;
            color: #ffffff;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            font-size: 1.02rem;
            font-weight: 700;
            box-shadow: 0 8px 20px rgba(11, 25, 44, 0.22);
            transition: all 0.2s ease;
        }

        .add-btn:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
            transform: translateY(-1px);
        }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 22px;
            font-size: 1.02rem;
            font-weight: 700;
        }

        .alert-success { background: #ecfdf5; border: 1px solid #86efac; color: #166534; }
        .alert-error { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-left: 4px solid #c59b27;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 6px 18px rgba(11, 25, 44, 0.05);
        }

        .stat-label {
            color: #475569;
            font-size: 0.9rem;
            font-weight: 700;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .stat-number {
            font-size: 1.9rem;
            font-weight: 800;
            color: #0b192c;
        }

        .filter-card {
            background: #faf9f6;
            border: 1px solid rgba(197, 155, 39, 0.26);
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 24px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr)) auto auto;
            gap: 14px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .filter-group label {
            font-size: 0.96rem;
            font-weight: 700;
            color: #1e293b;
        }

        input, select {
            width: 100%;
            height: 48px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            color: #0f172a;
            padding: 0 14px;
            outline: none;
            font-size: 1rem;
        }

        input:focus, select:focus {
            border-color: #c59b27;
            box-shadow: 0 0 0 4px rgba(197, 155, 39, 0.15);
        }

        .filter-btn {
            height: 48px;
            padding: 0 22px;
            border: 1px solid rgba(224, 186, 76, 0.4);
            border-radius: 10px;
            background: #0b192c;
            color: #ffffff;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
        }

        .filter-btn:hover { background: #9a7414; }

        .clear-btn {
            height: 48px;
            padding: 0 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            color: #334155;
            font-size: 1rem;
            font-weight: 700;
        }

        .clear-btn:hover { background: #f1f5f9; }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            background: #ffffff;
        }

        .appointments-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        .appointments-table th {
            padding: 15px 16px;
            text-align: left;
            background: #0b192c;
            color: #ffffff;
            font-size: 0.94rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .4px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .appointments-table td {
            padding: 15px 16px;
            border-bottom: 1px solid #eef2f7;
            font-size: 1rem;
            vertical-align: middle;
        }

        .appointments-table tbody tr:hover { background: #faf9f6; }
        .appointments-table tbody tr:last-child td { border-bottom: none; }

        .appointment-id { color: #0b192c; font-weight: 800; white-space: nowrap; }
        .person-name { color: #0f172a; font-weight: 700; margin-bottom: 3px; }
        .small-text { color: #64748b; font-size: 0.92rem; }
        .property-name { color: #1e293b; font-weight: 700; margin-bottom: 3px; }
        .property-city { color: #64748b; font-size: 0.92rem; }
        .date-text { color: #0f172a; font-weight: 700; white-space: nowrap; }
        .time-text { color: #475569; font-size: 0.92rem; margin-top: 3px; }
        .purpose-text { max-width: 225px; color: #334155; line-height: 1.5; }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.86rem;
            font-weight: 800;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .status-scheduled { background: #eff6ff; color: #1d4ed8; }
        .status-pending { background: #fff7ed; color: #c2410c; }
        .status-completed { background: #ecfdf5; color: #166534; }
        .status-cancelled { background: #fef2f2; color: #991b1b; }

        .actions { display: flex; align-items: center; gap: 8px; }

        .action-btn {
            min-width: 74px;
            height: 38px;
            padding: 0 12px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
        }

        .edit-btn { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .edit-btn:hover { background: #dbeafe; }
        .delete-btn { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .delete-btn:hover { background: #fee2e2; }

        .empty-state { padding: 65px 25px; text-align: center; }
        .empty-icon {
            width: 74px;
            height: 74px;
            margin: 0 auto 16px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(197, 155, 39, 0.14);
            color: #0b192c;
            font-size: 34px;
        }
        .empty-state h3 { color: #0b192c; font-size: 1.5rem; margin-bottom: 8px; }
        .empty-state p { color: #475569; font-size: 1.02rem; margin-bottom: 20px; }
        .empty-add-btn {
            display: inline-flex;
            padding: 12px 20px;
            border-radius: 10px;
            background: #0b192c;
            color: #ffffff;
            font-size: 1rem;
            font-weight: 700;
        }

        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding-top: 20px;
            color: #475569;
            font-size: 0.98rem;
            flex-wrap: wrap;
        }

        .partners-strip {
            margin-top: 24px;
            background: #faf9f6;
            border: 1px solid rgba(197, 155, 39, 0.28);
            border-radius: 16px;
            padding: 22px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
        }

        .partner-item strong { display: block; color: #0b192c; font-size: 1.12rem; font-weight: 800; }
        .partner-item small { display: block; color: #475569; margin: 4px 0 6px; font-size: 0.95rem; }
        .partner-item a { color: #9a7414; font-weight: 700; font-size: 1.02rem; }

        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(11, 25, 44, .62);
            backdrop-filter: blur(5px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 9999;
        }

        .modal-overlay.active { display: flex; }

        .modal {
            width: min(460px, 100%);
            background: #ffffff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 30px 80px rgba(0,0,0,.25);
        }

        .modal-icon {
            width: 58px;
            height: 58px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fef2f2;
            color: #991b1b;
            font-size: 26px;
            margin-bottom: 16px;
        }

        .modal h3 { font-size: 1.5rem; color: #0b192c; margin-bottom: 8px; }
        .modal p { color: #475569; font-size: 1rem; line-height: 1.6; margin-bottom: 22px; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap; }
        .modal-btn {
            border: none;
            border-radius: 9px;
            padding: 11px 18px;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .modal-cancel { background: #e2e8f0; color: #0b192c; }
        .modal-delete { background: #dc2626; color: #ffffff; }

        @media (max-width: 750px) {
            .filter-form { grid-template-columns: 1fr; }
            .add-btn, .filter-btn, .clear-btn { width: 100%; }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
</head>
<body>

<header class="top-header">
    <div class="top-bar">
        <button type="button" class="nav-chip" onclick="if(history.length>1){history.back();}else{location.href='../admin/dashboard.php';}">← Back</button>
        <a href="../admin/dashboard.php" class="nav-chip">Dashboard</a>
    </div>

    <div class="header-content">
        <h1>Appointments</h1>
        <p>Manage and schedule property appointments</p>
    </div>
</header>

<main class="container">
    <div class="main-card">
        <div class="page-title">
            <div class="page-title-left">
                <h2>Appointment Management</h2>
                <p>View, search, update and manage appointments.</p>
            </div>

            <a href="add.php" class="add-btn">＋ Add Appointment</a>
        </div>

        <?php if ($message !== ""): ?>
            <div class="alert <?= $messageType === "success" ? "alert-success" : "alert-error" ?>">
                <?= $messageType === "success" ? "✓" : "⚠" ?> <?= e($message) ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total</div>
                <div class="stat-number"><?= (int)$totalAppointments ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Scheduled</div>
                <div class="stat-number"><?= (int)$scheduledCount ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Completed</div>
                <div class="stat-number"><?= (int)$completedCount ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Cancelled</div>
                <div class="stat-number"><?= (int)$cancelledCount ?></div>
            </div>
        </div>

        <div class="filter-card">
            <form method="GET" action="index.php" class="filter-form">
                <div class="filter-group">
                    <label for="search">Search</label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        placeholder="Client, broker, property, purpose..."
                        value="<?= e($search) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="">All Status</option>
                        <option value="scheduled" <?= $statusFilter === "scheduled" ? "selected" : "" ?>>Scheduled</option>
                        <option value="completed" <?= $statusFilter === "completed" ? "selected" : "" ?>>Completed</option>
                        <option value="cancelled" <?= $statusFilter === "cancelled" ? "selected" : "" ?>>Cancelled</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="date">Date</label>
                    <input type="date" name="date" id="date" value="<?= e($dateFilter) ?>">
                </div>

                <button type="submit" class="filter-btn">🔍 Search</button>
                <a href="index.php" class="clear-btn">Clear</a>
            </form>
        </div>

        <div class="table-wrapper">
            <?php if ($totalAppointments > 0): ?>
                <table class="appointments-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Broker</th>
                            <th>Property</th>
                            <th>Date / Time</th>
                            <th>Purpose</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php
                        $currentStatus = strtolower(trim((string)($appointment["status"] ?? "")));
                        $statusClass   = "status-" . $currentStatus;
                        $displayStatus = ucfirst($currentStatus);

                        $appointmentDate = (string)($appointment["appointment_date"] ?? "");
                        $formattedDate   = $appointmentDate;
                        if ($appointmentDate !== "") {
                            $ts = strtotime($appointmentDate);
                            if ($ts !== false) {
                                $formattedDate = date("d M Y", $ts);
                            }
                        }

                        $appointmentTime = (string)($appointment["appointment_time"] ?? "");
                        $formattedTime   = $appointmentTime;
                        if ($appointmentTime !== "") {
                            $ts = strtotime($appointmentTime);
                            if ($ts !== false) {
                                $formattedTime = date("h:i A", $ts);
                            }
                        }
                        ?>
                        <tr>
                            <td><div class="appointment-id">#<?= (int)($appointment["id"] ?? 0) ?></div></td>
                            <td>
                                <div class="person-name"><?= e($appointment["client_name"] ?? "Unknown Client") ?></div>
                                <div class="small-text">Client</div>
                            </td>
                            <td>
                                <div class="person-name"><?= e($appointment["broker_name"] ?? "Unknown Broker") ?></div>
                                <div class="small-text">Broker</div>
                            </td>
                            <td>
                                <?php if (!empty($appointment["property_title"])): ?>
                                    <div class="property-name"><?= e($appointment["property_title"]) ?></div>
                                    <?php if (!empty($appointment["property_city"])): ?>
                                        <div class="property-city">📍 <?= e($appointment["property_city"]) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="small-text">No property</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="date-text"><?= e($formattedDate) ?></div>
                                <div class="time-text"><?= e($formattedTime) ?></div>
                            </td>
                            <td><div class="purpose-text"><?= e($appointment["purpose"] ?? "-") ?></div></td>
                            <td><span class="status <?= e($statusClass) ?>"><?= e($displayStatus) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a href="edit.php?id=<?= (int)($appointment["id"] ?? 0) ?>" class="action-btn edit-btn">✏ Edit</a>
                                    <button type="button" class="action-btn delete-btn" onclick="openDeleteModal(<?= (int)($appointment["id"] ?? 0) ?>)">🗑 Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📅</div>
                    <h3>No appointments found</h3>
                    <p>
                        <?php if ($search !== "" || $statusFilter !== "" || $dateFilter !== ""): ?>
                            No appointment matches your current search or filter.
                        <?php else: ?>
                            There are no appointments yet.
                        <?php endif; ?>
                    </p>
                    <?php if ($search === "" && $statusFilter === "" && $dateFilter === ""): ?>
                        <a href="add.php" class="empty-add-btn">＋ Add First Appointment</a>
                    <?php else: ?>
                        <a href="index.php" class="empty-add-btn">Clear Filters</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="table-footer">
            <div>Showing <strong><?= (int)$totalAppointments ?></strong> appointment(s)</div>
            <div><?= ($search !== "" || $statusFilter !== "" || $dateFilter !== "") ? "Filters are active" : "Appointment Management" ?></div>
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
    </div>
</main>

<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <div class="modal-icon">🗑</div>
        <h3>Delete Appointment?</h3>
        <p>Are you sure you want to delete this appointment? This action cannot be undone.</p>
        <div class="modal-actions">
            <button type="button" class="modal-btn modal-cancel" onclick="closeDeleteModal()">Cancel</button>
            <a href="#" id="confirmDeleteBtn" class="modal-btn modal-delete">Delete Appointment</a>
        </div>
    </div>
</div>

<script>
const deleteModal = document.getElementById("deleteModal");
const confirmDeleteBtn = document.getElementById("confirmDeleteBtn");

function openDeleteModal(id) {
    if (!deleteModal || !confirmDeleteBtn) return;
    confirmDeleteBtn.href = "delete.php?id=" + encodeURIComponent(id);
    deleteModal.classList.add("active");
}

function closeDeleteModal() {
    if (!deleteModal) return;
    deleteModal.classList.remove("active");
}

if (deleteModal) {
    deleteModal.addEventListener("click", function(event) {
        if (event.target === deleteModal) closeDeleteModal();
    });
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") closeDeleteModal();
});

setTimeout(function() {
    const alert = document.querySelector(".alert-success");
    if (alert) {
        alert.style.transition = "opacity .4s ease";
        alert.style.opacity = "0";
        setTimeout(function() { alert.remove(); }, 450);
    }
}, 4000);
</script>

</body>
</html>