<?php
session_start();

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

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

function pnEditRedirect(string $url): never
{
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    }

    echo '<meta http-equiv="refresh" content="0;url=' . e($url) . '" />';
    echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
    exit;
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';

$error = "";

/* =========================================================
   GET APPOINTMENT ID
========================================================= */

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    pnEditRedirect("index.php?error=invalid_id");
}

$id = (int) $_GET["id"];

if ($id <= 0 || !$conn) {
    pnEditRedirect("index.php?error=invalid_id");
}

/* =========================================================
   FETCH APPOINTMENT
========================================================= */

$stmt = @$conn->prepare("
    SELECT
        id,
        client_id,
        broker_id,
        property_id,
        appointment_date,
        appointment_time,
        purpose,
        status,
        notes
    FROM appointments
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    die("Database Error: " . e($conn->error));
}

$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    die("
        <div style='font-family:Arial;padding:50px;text-align:center;'>
            <h2>Appointment not found.</h2>
            <br>
            <a href='index.php'>← Back to Appointments</a>
        </div>
    ");
}

$stmt->bind_result(
    $appointment_id,
    $appointment_client_id,
    $appointment_broker_id,
    $appointment_property_id,
    $appointment_date,
    $appointment_time,
    $appointment_purpose,
    $appointment_status,
    $appointment_notes
);

$stmt->fetch();
$stmt->close();

$appointment = [
    "id"               => $appointment_id,
    "client_id"        => $appointment_client_id,
    "broker_id"        => $appointment_broker_id,
    "property_id"      => $appointment_property_id,
    "appointment_date" => $appointment_date,
    "appointment_time" => $appointment_time,
    "purpose"          => $appointment_purpose,
    "status"           => strtolower((string)$appointment_status),
    "notes"            => $appointment_notes
];

/* =========================================================
   LOAD CLIENTS, BROKERS & PROPERTIES
========================================================= */

$clients = [];
$clientRes = @$conn->query("
    SELECT
        c.id,
        u.name
    FROM clients c
    INNER JOIN users u ON c.user_id = u.id
    WHERE u.role = 'client'
    ORDER BY u.name ASC
");
if ($clientRes) {
    while ($row = $clientRes->fetch_assoc()) {
        $clients[] = $row;
    }
}

$brokers = [];
$brokerRes = @$conn->query("
    SELECT
        b.id,
        u.name
    FROM brokers b
    INNER JOIN users u ON b.user_id = u.id
    WHERE u.role = 'broker'
    ORDER BY u.name ASC
");
if ($brokerRes) {
    while ($row = $brokerRes->fetch_assoc()) {
        $brokers[] = $row;
    }
}

$properties = [];
$propRes = @$conn->query("
    SELECT
        id,
        title,
        city,
        broker_id
    FROM properties
    ORDER BY title ASC
");
if ($propRes) {
    while ($row = $propRes->fetch_assoc()) {
        $properties[] = $row;
    }
}

/* =========================================================
   UPDATE APPOINTMENT
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $client_id = (int)($_POST["client_id"] ?? 0);
    $broker_id = (int)($_POST["broker_id"] ?? 0);
    $property_id = (isset($_POST["property_id"]) && $_POST["property_id"] !== "")
        ? (int)$_POST["property_id"]
        : null;

    $appointment_date = trim($_POST["appointment_date"] ?? "");
    $appointment_time = trim($_POST["appointment_time"] ?? "");
    $purpose          = trim($_POST["purpose"] ?? "");
    $status           = strtolower(trim($_POST["status"] ?? ""));
    $notes            = trim($_POST["notes"] ?? "");

    $appointment["client_id"]        = $client_id;
    $appointment["broker_id"]        = $broker_id;
    $appointment["property_id"]      = $property_id;
    $appointment["appointment_date"] = $appointment_date;
    $appointment["appointment_time"] = $appointment_time;
    $appointment["purpose"]          = $purpose;
    $appointment["status"]           = $status;
    $appointment["notes"]            = $notes;

    $allowedStatus = ["scheduled", "completed", "cancelled"];

    if ($client_id <= 0) {
        $error = "Please select a client.";
    } elseif ($broker_id <= 0) {
        $error = "Please select a broker.";
    } elseif ($appointment_date === "") {
        $error = "Please select appointment date.";
    } elseif ($appointment_time === "") {
        $error = "Please select appointment time.";
    } elseif ($purpose === "") {
        $error = "Please enter appointment purpose.";
    } elseif (!in_array($status, $allowedStatus, true)) {
        $error = "Invalid appointment status.";
    }

    if ($error === "") {
        $check = @$conn->prepare("SELECT id FROM clients WHERE id = ? LIMIT 1");
        if (!$check) {
            $error = "Database error while checking client.";
        } else {
            $check->bind_param("i", $client_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $error = "Selected client does not exist.";
            }
            $check->close();
        }
    }

    if ($error === "") {
        $check = @$conn->prepare("SELECT id FROM brokers WHERE id = ? LIMIT 1");
        if (!$check) {
            $error = "Database error while checking broker.";
        } else {
            $check->bind_param("i", $broker_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $error = "Selected broker does not exist.";
            }
            $check->close();
        }
    }

    if ($error === "" && $property_id !== null) {
        $check = @$conn->prepare("SELECT broker_id FROM properties WHERE id = ? LIMIT 1");
        if (!$check) {
            $error = "Database error while checking property.";
        } else {
            $check->bind_param("i", $property_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $error = "Selected property does not exist.";
            } else {
                $check->bind_result($propertyBrokerId);
                $check->fetch();
                if ((int)$propertyBrokerId !== $broker_id) {
                    $error = "Selected property does not belong to selected broker.";
                }
            }
            $check->close();
        }
    }

    if ($error === "") {
        $check = @$conn->prepare("
            SELECT id
            FROM appointments
            WHERE client_id = ?
              AND broker_id = ?
              AND appointment_date = ?
              AND appointment_time = ?
              AND id != ?
            LIMIT 1
        ");
        if (!$check) {
            $error = "Database error while checking duplicate appointment.";
        } else {
            $check->bind_param("iissi", $client_id, $broker_id, $appointment_date, $appointment_time, $id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $error = "Another appointment already exists for this client, broker, date and time.";
            }
            $check->close();
        }
    }

    if ($error === "") {
        if ($property_id !== null) {
            $update = @$conn->prepare("
                UPDATE appointments
                SET
                    client_id = ?,
                    broker_id = ?,
                    property_id = ?,
                    appointment_date = ?,
                    appointment_time = ?,
                    purpose = ?,
                    status = ?,
                    notes = ?
                WHERE id = ?
            ");
            if (!$update) {
                $error = "Database error: " . $conn->error;
            } else {
                $update->bind_param(
                    "iiisssssi",
                    $client_id,
                    $broker_id,
                    $property_id,
                    $appointment_date,
                    $appointment_time,
                    $purpose,
                    $status,
                    $notes,
                    $id
                );
                if ($update->execute()) {
                    $update->close();
                    pnEditRedirect("index.php?updated=1");
                } else {
                    $error = "Unable to update appointment: " . $update->error;
                    $update->close();
                }
            }
        } else {
            $update = @$conn->prepare("
                UPDATE appointments
                SET
                    client_id = ?,
                    broker_id = ?,
                    property_id = NULL,
                    appointment_date = ?,
                    appointment_time = ?,
                    purpose = ?,
                    status = ?,
                    notes = ?
                WHERE id = ?
            ");
            if (!$update) {
                $error = "Database error: " . $conn->error;
            } else {
                $update->bind_param(
                    "iisssssi",
                    $client_id,
                    $broker_id,
                    $appointment_date,
                    $appointment_time,
                    $purpose,
                    $status,
                    $notes,
                    $id
                );
                if ($update->execute()) {
                    $update->close();
                    pnEditRedirect("index.php?updated=1");
                } else {
                    $error = "Unable to update appointment: " . $update->error;
                    $update->close();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment | PrimeNest Realty</title>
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
            background:
                radial-gradient(circle at top left, rgba(197, 155, 39, 0.14), transparent 36%),
                radial-gradient(circle at bottom right, rgba(11, 25, 44, 0.08), transparent 36%),
                #faf9f6;
            color: #0f172a;
            font-size: 1.05rem;
            line-height: 1.65;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .top-header {
            width: 100%;
            min-height: 220px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 24px clamp(18px, 3.5vw, 48px) 88px;
            position: relative;
            overflow: hidden;
            background: radial-gradient(circle at 85% 15%, rgba(197, 155, 39, 0.24) 0%, transparent 45%),
                        linear-gradient(135deg, #071a3d 0%, #0b192c 55%, #13294b 100%);
            border-bottom: 3px solid #c59b27;
            box-shadow: 0 15px 35px rgba(7, 26, 61, 0.22);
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

        .form-card {
            width: 100%;
            background: rgba(255, 255, 255, 0.99);
            border-radius: 20px;
            padding: clamp(24px, 3.4vw, 38px);
            box-shadow: 0 22px 54px rgba(11, 25, 44, 0.12);
            border: 1px solid rgba(197, 155, 39, 0.28);
        }

        .card-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }

        .card-title h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(28px, 3.5vw, 36px);
            font-weight: 800;
            color: #0b192c;
            margin-bottom: 4px;
        }

        .card-title p {
            color: #475569;
            font-size: 1.02rem;
        }

        .appointment-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.5);
            color: #e0ba4c;
            font-size: 26px;
            box-shadow: 0 10px 25px rgba(11, 25, 44, 0.22);
        }

        .appointment-id {
            display: inline-block;
            background: rgba(197, 155, 39, 0.14);
            color: #0b192c;
            border: 1px solid rgba(197, 155, 39, 0.45);
            border-radius: 10px;
            padding: 10px 16px;
            margin-bottom: 22px;
            font-size: 1rem;
            font-weight: 800;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 22px;
            font-size: 1.02rem;
            font-weight: 700;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
        }

        .required {
            color: #dc2626;
        }

        input, select, textarea {
            width: 100%;
            border: 1px solid #cbd5e1;
            background: #fdfcfb;
            border-radius: 11px;
            padding: 13px 15px;
            font-size: 1.02rem;
            color: #0f172a;
            outline: none;
            transition: all 0.2s ease;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(197, 155, 39, 0.15);
        }

        textarea {
            min-height: 125px;
            resize: vertical;
        }

        .hint {
            font-size: 0.94rem;
            color: #64748b;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #e2e8f0;
        }

        .btn {
            border: none;
            border-radius: 10px;
            padding: 13px 24px;
            font-size: 1.02rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-back {
            background: #e2e8f0;
            color: #0b192c;
        }

        .btn-back:hover {
            background: #cbd5e1;
        }

        .btn-update {
            color: #ffffff;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.4);
            box-shadow: 0 8px 20px rgba(11, 25, 44, 0.22);
        }

        .btn-update:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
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

        .partner-item strong {
            display: block;
            color: #0b192c;
            font-size: 1.12rem;
            font-weight: 800;
        }

        .partner-item small {
            display: block;
            color: #475569;
            margin: 4px 0 6px;
            font-size: 0.95rem;
        }

        .partner-item a {
            color: #9a7414;
            font-weight: 700;
            font-size: 1.02rem;
        }

        @media (max-width: 750px) {
            .btn {
                width: 100%;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
</head>
<body>

<header class="top-header">
    <div class="top-bar">
        <button type="button" class="nav-chip" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="index.php" class="nav-chip">← Appointments</a>
            <a href="../admin/dashboard.php" class="nav-chip">Dashboard</a>
        </div>
    </div>

    <div class="header-content">
        <h1>Edit Appointment</h1>
        <p>Update appointment details</p>
    </div>
</header>

<main class="container">
    <div class="form-card">
        <div class="card-title">
            <div>
                <h2>Edit Appointment</h2>
                <p>Update the appointment information below.</p>
            </div>
            <div class="appointment-icon">✏️</div>
        </div>

        <div class="appointment-id">📅 Appointment ID: #<?= (int)$appointment["id"] ?></div>

        <?php if ($error !== ""): ?>
            <div class="alert alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="edit.php?id=<?= (int)$id ?>" autocomplete="off">
            <div class="form-grid">
                <div class="form-group">
                    <label for="client_id">Client <span class="required">*</span></label>
                    <select name="client_id" id="client_id" required>
                        <option value="">Select Client</option>
                        <?php foreach ($clients as $client): ?>
                            <option
                                value="<?= (int)$client["id"] ?>"
                                <?= ((int)$appointment["client_id"] === (int)$client["id"]) ? "selected" : "" ?>
                            >
                                <?= e($client["name"] ?? "") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="broker_id">Broker <span class="required">*</span></label>
                    <select name="broker_id" id="broker_id" required>
                        <option value="">Select Broker</option>
                        <?php foreach ($brokers as $broker): ?>
                            <option
                                value="<?= (int)$broker["id"] ?>"
                                <?= ((int)$appointment["broker_id"] === (int)$broker["id"]) ? "selected" : "" ?>
                            >
                                <?= e($broker["name"] ?? "") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full">
                    <label for="property_id">Property</label>
                    <select name="property_id" id="property_id">
                        <option value="">Select Property</option>
                        <?php foreach ($properties as $property): ?>
                            <option
                                value="<?= (int)$property["id"] ?>"
                                data-broker-id="<?= (int)$property["broker_id"] ?>"
                                <?= ($appointment["property_id"] !== null && (int)$appointment["property_id"] === (int)$property["id"]) ? "selected" : "" ?>
                            >
                                <?= e($property["title"] ?? "") ?>
                                <?php if (!empty($property["city"])): ?> — <?= e($property["city"]) ?><?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="hint">Property selected broker ke according filter hogi. Property optional hai.</span>
                </div>

                <div class="form-group">
                    <label for="appointment_date">Appointment Date <span class="required">*</span></label>
                    <input
                        type="date"
                        name="appointment_date"
                        id="appointment_date"
                        value="<?= e($appointment["appointment_date"] ?? "") ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="appointment_time">Appointment Time <span class="required">*</span></label>
                    <input
                        type="time"
                        name="appointment_time"
                        id="appointment_time"
                        value="<?= e(substr((string)($appointment["appointment_time"] ?? ""), 0, 5)) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="purpose">Purpose <span class="required">*</span></label>
                    <input
                        type="text"
                        name="purpose"
                        id="purpose"
                        placeholder="Example: Property visit"
                        value="<?= e($appointment["purpose"] ?? "") ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="status">Status <span class="required">*</span></label>
                    <select name="status" id="status" required>
                        <option value="scheduled" <?= ($appointment["status"] ?? "") === "scheduled" ? "selected" : "" ?>>Scheduled</option>
                        <option value="completed" <?= ($appointment["status"] ?? "") === "completed" ? "selected" : "" ?>>Completed</option>
                        <option value="cancelled" <?= ($appointment["status"] ?? "") === "cancelled" ? "selected" : "" ?>>Cancelled</option>
                    </select>
                </div>

                <div class="form-group full">
                    <label for="notes">Notes</label>
                    <textarea
                        name="notes"
                        id="notes"
                        placeholder="Add any additional notes..."
                    ><?= e($appointment["notes"] ?? "") ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a href="index.php" class="btn btn-back">← Back</a>
                <button type="submit" class="btn btn-update">✓ Update Appointment</button>
            </div>
        </form>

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
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const broker = document.getElementById("broker_id");
    const property = document.getElementById("property_id");
    if (!broker || !property) return;

    const originalProperty = "<?= (int)($appointment["property_id"] ?? 0) ?>";
    const allProperties = Array.from(property.options).map(function (option) {
        return {
            value: option.value,
            text: option.textContent.trim(),
            brokerId: option.getAttribute("data-broker-id")
        };
    });

    function filterProperties(keepSelected) {
        const brokerId = broker.value;
        const selectedProperty = keepSelected ? (property.value || originalProperty) : "";

        property.innerHTML = "";
        const first = document.createElement("option");
        first.value = "";
        first.textContent = brokerId ? "Select Property" : "Select Broker First";
        property.appendChild(first);

        if (!brokerId) return;

        allProperties.forEach(function (item) {
            if (item.value !== "" && item.brokerId === brokerId) {
                const option = document.createElement("option");
                option.value = item.value;
                option.textContent = item.text;
                if (keepSelected && item.value === selectedProperty) {
                    option.selected = true;
                }
                property.appendChild(option);
            }
        });
    }

    broker.addEventListener("change", function () {
        filterProperties(false);
    });

    filterProperties(true);
});
</script>

</body>
</html>