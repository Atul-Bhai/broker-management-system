<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261202';

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$hasUserSession  = isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
$hasAdminSession = isset($_SESSION["admin_id"]) && (int)$_SESSION["admin_id"] > 0;
$currentRole     = strtolower(trim((string)($_SESSION["user_role"] ?? "")));

if (!$hasUserSession && !$hasAdminSession) {
    header("Location: ../auth/login.php");
    exit;
}

if ($hasUserSession && !$hasAdminSession && !in_array($currentRole, ["client", "user", "broker"], true)) {
    header("Location: ../auth/login.php");
    exit;
}

if (!$conn) {
    die("Database connection is unavailable.");
}

$loggedInUserId = $hasUserSession ? (int)$_SESSION["user_id"] : 0;
$clientName     = $_SESSION["user_name"] ?? ($hasAdminSession ? "Admin" : "Client");

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

function pnTableColumns(mysqli $conn, string $table): array {
    $cols = [];
    $res = @$conn->query("SHOW COLUMNS FROM `{$table}`");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $cols[] = strtolower((string)($r['Field'] ?? ''));
        }
    }
    return $cols;
}

$appointments = [];
$clientId = 0;

if ($loggedInUserId > 0) {
    $clientSql = "SELECT id FROM clients WHERE user_id = ? LIMIT 1";
    $clientStmt = @$conn->prepare($clientSql);

    if ($clientStmt) {
        $clientStmt->bind_param("i", $loggedInUserId);
        $clientStmt->execute();
        $clientResult = $clientStmt->get_result();

        if ($clientResult && $clientResult->num_rows > 0) {
            $clientRow = $clientResult->fetch_assoc();
            $clientId  = (int)$clientRow["id"];
        }
        $clientStmt->close();
    }

    if ($clientId <= 0) {
        $createClientSql  = "INSERT INTO clients (user_id) VALUES (?)";
        $createClientStmt = @$conn->prepare($createClientSql);
        if ($createClientStmt) {
            $createClientStmt->bind_param("i", $loggedInUserId);
            if ($createClientStmt->execute()) {
                $clientId = (int)$conn->insert_id;
            }
            $createClientStmt->close();
        }
    }
}

$apptCols   = pnTableColumns($conn, 'appointments');
$propCols   = pnTableColumns($conn, 'properties');
$brokerCols = pnTableColumns($conn, 'brokers');
$userCols   = pnTableColumns($conn, 'users');

if (!empty($apptCols) && ($clientId > 0 || $hasAdminSession)) {
    $selectParts = ["a.*"];
    $joins = "";

    if (!empty($propCols) && in_array('property_id', $apptCols, true)) {
        $selectParts[] = in_array('title', $propCols, true) ? "p.title AS property_title" : "'Property' AS property_title";
        $selectParts[] = in_array('city', $propCols, true) ? "p.city AS property_city" : "'' AS property_city";
        $selectParts[] = in_array('location', $propCols, true) ? "p.location AS property_location" : "'' AS property_location";
        $joins .= " LEFT JOIN properties p ON a.property_id = p.id";
    }

    if (!empty($brokerCols) && in_array('broker_id', $apptCols, true)) {
        $joins .= " LEFT JOIN brokers b ON a.broker_id = b.id";
        $hasBrokerUserJoin = !empty($userCols) && in_array('user_id', $brokerCols, true);
        if ($hasBrokerUserJoin) {
            $joins .= " LEFT JOIN users bu ON b.user_id = bu.id";
        }

        if ($hasBrokerUserJoin && in_array('name', $userCols, true)) {
            $selectParts[] = "bu.name AS broker_name";
        } elseif (in_array('name', $brokerCols, true)) {
            $selectParts[] = "b.name AS broker_name";
        } elseif (in_array('full_name', $brokerCols, true)) {
            $selectParts[] = "b.full_name AS broker_name";
        } else {
            $selectParts[] = "'PrimeNest Realty Team' AS broker_name";
        }

        if ($hasBrokerUserJoin && in_array('email', $userCols, true)) {
            $selectParts[] = "bu.email AS broker_email";
        } elseif (in_array('email', $brokerCols, true)) {
            $selectParts[] = "b.email AS broker_email";
        } else {
            $selectParts[] = "'' AS broker_email";
        }

        if (in_array('phone', $brokerCols, true)) {
            $selectParts[] = "b.phone AS broker_phone";
        } elseif ($hasBrokerUserJoin && in_array('phone', $userCols, true)) {
            $selectParts[] = "bu.phone AS broker_phone";
        } else {
            $selectParts[] = "'' AS broker_phone";
        }
    }

    $whereSql = "";
    $useClientFilter = ($clientId > 0 && in_array('client_id', $apptCols, true));
    if ($useClientFilter) {
        $whereSql = " WHERE a.client_id = ?";
    } elseif (!$hasAdminSession && $loggedInUserId > 0 && in_array('user_id', $apptCols, true)) {
        $whereSql = " WHERE a.user_id = ?";
        $useClientFilter = true;
        $clientId = $loggedInUserId;
    } elseif (!$hasAdminSession) {
        $whereSql = " WHERE 1 = 0";
    }

    $orderParts = [];
    if (in_array('appointment_date', $apptCols, true)) {
        $orderParts[] = "a.appointment_date DESC";
    }
    if (in_array('appointment_time', $apptCols, true)) {
        $orderParts[] = "a.appointment_time DESC";
    }
    $orderParts[] = "a.id DESC";

    $sql = "SELECT " . implode(", ", $selectParts)
         . " FROM appointments a"
         . $joins
         . $whereSql
         . " ORDER BY " . implode(", ", $orderParts);

    $stmt = @$conn->prepare($sql);
    if ($stmt) {
        if ($useClientFilter) {
            $stmt->bind_param("i", $clientId);
        }
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($result && $row = $result->fetch_assoc()) {
                $appointments[] = $row;
            }
        }
        $stmt->close();
    }
}

function getStatusClass($status)
{
    $status = strtolower(trim((string)$status));
    if ($status === "scheduled" || $status === "pending") return "status-pending";
    if ($status === "completed") return "status-completed";
    if ($status === "cancelled" || $status === "canceled") return "status-cancelled";
    return "status-default";
}

function getStatusIcon($status)
{
    $status = strtolower(trim((string)$status));
    if ($status === "scheduled" || $status === "pending") return "⏳";
    if ($status === "completed") return "✅";
    if ($status === "cancelled" || $status === "canceled") return "❌";
    return "📌";
}

function formatAppointmentDate($date)
{
    if (empty($date)) return "Not specified";
    $timestamp = strtotime($date);
    return $timestamp === false ? e($date) : date("d M Y", $timestamp);
}

function formatAppointmentTime($time)
{
    if (empty($time)) return "Not specified";
    $timestamp = strtotime($time);
    return $timestamp === false ? e($time) : date("h:i A", $timestamp);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments | PrimeNest Realty</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { font-size: 15.5px; }
        body {
            font-family: 'Segoe UI', system-ui, Arial, Helvetica, sans-serif;
            background: #faf9f6;
            color: #0f172a;
            font-size: 0.94rem;
            font-weight: 400;
            line-height: 1.5;
        }
        a { text-decoration: none; color: inherit; }

        /* Headlines & Titles Normal Weight (400) */
        h1, h2, h3, h4, .logo h2, .property-title, .detail-value, .broker-info strong, .partner-card strong {
            font-weight: 400 !important;
            letter-spacing: -0.01em;
        }

        .header {
            width: 100%;
            background: linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
            color: white;
            padding: 10px clamp(16px, 3vw, 40px);
            border-bottom: 3px solid #c59b27;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .header-left { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .back-history-btn {
            color: white;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(224, 186, 76, 0.45);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 400;
            cursor: pointer;
        }
        .back-history-btn:hover { background: #c59b27; color: #071a3d; }

        .logo h2 { margin: 0; font-size: 19px; line-height: 1.05; }
        .logo span { display: block; font-size: 9px; letter-spacing: 1.8px; color: #fde68a; }

        .header-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .back-btn {
            color: #071a3d;
            background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%);
            padding: 6px 13px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 400;
        }

        .container { width: 100%; max-width: 100%; padding: 20px clamp(16px, 3vw, 40px) 40px; }
        .welcome { margin-bottom: 16px; }
        .welcome h1 { margin: 0 0 4px; font-size: clamp(20px, 2.2vw, 25px); color: #0b192c; }
        .welcome p { margin: 0; color: #475569; font-size: 0.86rem; }

        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 14px;
            box-shadow: 0 6px 18px rgba(11, 25, 44, .05);
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-left: 4px solid #c59b27;
        }
        .summary-icon {
            width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;
            border-radius: 10px; background: rgba(197, 155, 39, 0.14); font-size: 18px; margin-bottom: 6px;
        }
        .summary-card h3 { margin: 0 0 3px; font-size: 0.8rem; color: #475569; }
        .summary-number { font-size: 1.35rem; color: #0b192c; }

        .section-header {
            display: flex; justify-content: space-between; align-items: center;
            gap: 10px; flex-wrap: wrap; margin-bottom: 12px;
        }
        .section-header h2 { margin: 0; font-size: 1.12rem; color: #0b192c; }

        .appointments { display: grid; gap: 14px; }
        .appointment-card {
            background: white;
            border-radius: 14px;
            padding: 17px;
            box-shadow: 0 6px 20px rgba(11, 25, 44, .05);
            border: 1px solid rgba(15, 23, 42, 0.1);
        }
        .appointment-top {
            display: flex; justify-content: space-between; align-items: flex-start;
            gap: 10px; margin-bottom: 12px; flex-wrap: wrap;
        }
        .property-title { margin: 0 0 3px; font-size: 1.05rem; color: #0b192c; }
        .property-location { color: #475569; font-size: 0.82rem; }

        .status {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 11px; border-radius: 20px; font-size: 0.76rem;
            white-space: nowrap; text-transform: capitalize;
        }
        .status-pending { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .status-completed { background: #ecfdf5; color: #166534; border: 1px solid #86efac; }
        .status-cancelled { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; }
        .status-default { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }

        .details {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 9px; margin-bottom: 12px;
        }
        .detail { background: #faf9f6; border: 1px solid rgba(197, 155, 39, 0.22); border-radius: 10px; padding: 10px; }
        .detail-label { color: #475569; font-size: 0.7rem; text-transform: uppercase; margin-bottom: 2px; }
        .detail-value { color: #0b192c; font-size: 0.84rem; }

        .purpose-box { border-top: 1px solid #e2e8f0; padding-top: 10px; margin-top: 5px; }
        .purpose-label { font-size: 0.78rem; color: #475569; margin-bottom: 2px; }
        .purpose-text { color: #1e293b; font-size: 0.84rem; }

        .notes {
            margin-top: 10px; padding: 10px 12px; background: #faf9f6;
            border-left: 4px solid #c59b27; border-radius: 8px; color: #334155; font-size: 0.82rem;
        }

        .broker-box {
            margin-top: 12px; padding-top: 12px; border-top: 1px solid #e2e8f0;
            display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;
        }
        .broker-left { display: flex; align-items: center; gap: 9px; }
        .broker-icon {
            width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;
            background: #0b192c; color: #fde68a; border-radius: 50%; font-size: 16px; flex-shrink: 0;
        }
        .broker-info strong { display: block; color: #0b192c; font-size: 0.86rem; }
        .broker-info span { display: block; color: #475569; font-size: 0.78rem; }

        .card-actions-row { display: flex; gap: 7px; flex-wrap: wrap; }
        .property-btn {
            display: inline-block; color: #0b192c; background: rgba(197, 155, 39, 0.16);
            border: 1px solid rgba(197, 155, 39, 0.35); padding: 7px 12px; border-radius: 8px;
            font-size: 0.78rem;
        }
        .wa-btn {
            display: inline-block; color: #fff; background: #16a34a;
            padding: 7px 12px; border-radius: 8px; font-size: 0.78rem;
        }

        .partners-box {
            margin-top: 20px; background: white; border: 1px solid rgba(197, 155, 39, 0.28);
            border-radius: 14px; padding: 15px; display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;
        }
        .partner-card strong { display: block; color: #0b192c; font-size: 0.88rem; }
        .partner-card small { display: block; color: #475569; margin: 2px 0 4px; font-size: 0.78rem; }
        .partner-card a { color: #9a7414; font-size: 0.82rem; }

        .empty {
            background: white; border: 1px solid rgba(197, 155, 39, 0.25);
            border-radius: 14px; padding: 34px 18px; text-align: center;
        }
        .empty-icon { font-size: 40px; margin-bottom: 6px; }
        .empty h2 { margin: 0 0 5px; font-size: 1.2rem; color: #0b192c; }
        .empty p { margin: 0 auto 14px; max-width: 520px; color: #475569; font-size: 0.84rem; }

        .browse-btn {
            display: inline-block; background: #0b192c; border: 1px solid rgba(224, 186, 76, 0.45);
            color: white; padding: 8px 16px; border-radius: 9px; font-size: 0.8rem;
        }
    </style>
</head>
<body>

<header class="header">
    <div class="header-left">
        <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='dashboard.php';}">← Back</button>
        <a href="dashboard.php" class="logo">
            <h2>PrimeNest</h2>
            <span>REALTY</span>
        </a>
    </div>

    <div class="header-actions">
        <a href="dashboard.php" class="back-btn">← Dashboard</a>
        <a href="properties.php" class="back-btn">Properties</a>
        <a href="../index.php" class="back-btn">Home</a>
    </div>
</header>

<main class="container">
    <div class="welcome">
        <h1>My Appointments</h1>
        <p>Hello <?= e($clientName) ?>, here you can view your property enquiries and appointment requests.</p>
    </div>

    <?php
    $totalAppointments = count($appointments);
    $pendingAppointments = 0;
    $completedAppointments = 0;
    $cancelledAppointments = 0;

    foreach ($appointments as $appointment) {
        $status = strtolower(trim((string)($appointment["status"] ?? "")));
        if ($status === "pending" || $status === "scheduled") {
            $pendingAppointments++;
        } elseif ($status === "completed") {
            $completedAppointments++;
        } elseif ($status === "cancelled" || $status === "canceled") {
            $cancelledAppointments++;
        }
    }
    ?>

    <div class="summary">
        <div class="summary-card">
            <div class="summary-icon">📅</div>
            <h3>Total Appointments</h3>
            <div class="summary-number"><?= (int)$totalAppointments ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">⏳</div>
            <h3>Pending / Scheduled</h3>
            <div class="summary-number"><?= (int)$pendingAppointments ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">✅</div>
            <h3>Completed</h3>
            <div class="summary-number"><?= (int)$completedAppointments ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-icon">❌</div>
            <h3>Cancelled</h3>
            <div class="summary-number"><?= (int)$cancelledAppointments ?></div>
        </div>
    </div>

    <div class="section-header">
        <h2>📋 Appointment History</h2>
        <a href="properties.php" class="browse-btn">+ New Property Enquiry</a>
    </div>

    <?php if ($totalAppointments > 0): ?>
        <div class="appointments">
            <?php foreach ($appointments as $appointment): ?>
                <?php
                $status = $appointment["status"] ?? "Pending";
                $statusClass = getStatusClass($status);
                $statusIcon = getStatusIcon($status);
                $propTitle = $appointment["property_title"] ?? "Property";
                $locText = trim(($appointment["property_location"] ?? "") . (!empty($appointment["property_location"]) && !empty($appointment["property_city"]) ? ", " : "") . ($appointment["property_city"] ?? ""));
                $waMsg = urlencode("Hi PrimeNest Realty, follow-up on appointment #" . (int)$appointment["id"] . " for " . $propTitle);
                ?>
                <div class="appointment-card">
                    <div class="appointment-top">
                        <div>
                            <h2 class="property-title"><?= e($propTitle) ?></h2>
                            <div class="property-location">📍 <?= e($locText !== "" ? $locText : "Location not available") ?></div>
                        </div>
                        <div class="status <?= e($statusClass) ?>"><?= $statusIcon ?> <?= e($status) ?></div>
                    </div>

                    <div class="details">
                        <div class="detail">
                            <div class="detail-label">Appointment Date</div>
                            <div class="detail-value">📅 <?= e(formatAppointmentDate($appointment["appointment_date"] ?? "")) ?></div>
                        </div>
                        <div class="detail">
                            <div class="detail-label">Appointment Time</div>
                            <div class="detail-value">🕐 <?= e(formatAppointmentTime($appointment["appointment_time"] ?? "")) ?></div>
                        </div>
                        <div class="detail">
                            <div class="detail-label">Appointment ID</div>
                            <div class="detail-value">#<?= (int)($appointment["id"] ?? 0) ?></div>
                        </div>
                        <div class="detail">
                            <div class="detail-label">Purpose</div>
                            <div class="detail-value"><?= e($appointment["purpose"] ?? "General enquiry") ?></div>
                        </div>
                    </div>

                    <?php if (!empty($appointment["purpose"])): ?>
                        <div class="purpose-box">
                            <div class="purpose-label">Enquiry Purpose</div>
                            <div class="purpose-text"><?= nl2br(e($appointment["purpose"])) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty(trim((string)($appointment["notes"] ?? "")))): ?>
                        <div class="notes">
                            <span>💬 Your Notes:</span><br>
                            <?= nl2br(e($appointment["notes"])) ?>
                        </div>
                    <?php endif; ?>

                    <div class="broker-box">
                        <div class="broker-left">
                            <div class="broker-icon">👤</div>
                            <div class="broker-info">
                                <strong>Broker</strong>
                                <span><?= e($appointment["broker_name"] ?? "PrimeNest Realty Team") ?></span>
                                <?php if (!empty($appointment["broker_email"])): ?>
                                    <span>✉️ <?= e($appointment["broker_email"]) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($appointment["broker_phone"])): ?>
                                    <span>📞 <?= e($appointment["broker_phone"]) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card-actions-row">
                            <?php if (!empty($appointment["property_id"])): ?>
                                <a href="properties-details.php?id=<?= (int)$appointment["property_id"] ?>" class="property-btn">🏠 View Property</a>
                            <?php endif; ?>
                            <a href="tel:919638350798" class="property-btn">📞 Call Atul</a>
                            <a href="https://wa.me/919638350798?text=<?= e($waMsg) ?>" target="_blank" class="wa-btn">💬 WhatsApp</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty">
            <div class="empty-icon">📅</div>
            <h2>No Appointments Yet</h2>
            <p>You haven't sent any property enquiries or appointment requests yet. Browse available properties and send an enquiry to connect with a broker.</p>
            <a href="properties.php" class="browse-btn">🏠 Browse Properties</a>
        </div>
    <?php endif; ?>

    <div class="partners-box">
        <?php foreach ($partners as $p): ?>
            <?php $rawPhone = $p["raw"] ?? preg_replace('/\D+/', '', (string)($p["phone"] ?? "")); ?>
            <div class="partner-card">
                <strong><?= e($p["name"] ?? "") ?></strong>
                <small><?= e($p["role"] ?? "") ?></small>
                <a href="tel:<?= e($rawPhone) ?>">📞 <?= e($p["phone"] ?? "") ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</main>

</body>
</html>
<?php
if ($conn) {
    $conn->close();
}
?>