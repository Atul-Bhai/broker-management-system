<?php
/*
|--------------------------------------------------------------------------
| CLIENT EDIT
|--------------------------------------------------------------------------
| File: client/edit.php
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| ADMIN LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION & HELPERS
|--------------------------------------------------------------------------
*/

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

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

/*
|--------------------------------------------------------------------------
| CLIENT ID CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php?error=invalid_client_id");
    exit;
}

$client_id = (int) $_GET['id'];

if ($client_id <= 0 || !$conn) {
    header("Location: index.php?error=invalid_client_id");
    exit;
}

$message = '';
$message_type = '';

/*
|--------------------------------------------------------------------------
| FETCH CLIENT
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        c.id,
        c.user_id,
        c.phone,
        c.address,
        c.city,
        c.assigned_broker_id,

        u.name AS client_name,
        u.email AS client_email

    FROM clients c

    LEFT JOIN users u
        ON c.user_id = u.id

    WHERE c.id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database Error: " . e(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmt, "i", $client_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$client = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$client) {
    header("Location: index.php?error=client_not_found");
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH BROKERS
|--------------------------------------------------------------------------
*/

$brokers = [];
$broker_sql = "
    SELECT
        b.id,
        u.name AS broker_name

    FROM brokers b

    INNER JOIN users u
        ON b.user_id = u.id

    WHERE u.role = 'broker'
      AND u.status = 'active'

    ORDER BY u.name ASC
";

$broker_result = @mysqli_query($conn, $broker_sql);

if ($broker_result) {
    while ($bRow = mysqli_fetch_assoc($broker_result)) {
        $brokers[] = $bRow;
    }
}

/*
|--------------------------------------------------------------------------
| UPDATE CLIENT
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone              = trim($_POST['phone'] ?? '');
    $address            = trim($_POST['address'] ?? '');
    $city               = trim($_POST['city'] ?? '');
    $assigned_broker_id = $_POST['assigned_broker_id'] ?? '';

    if ($phone === '') {
        $message = "Phone number is required.";
        $message_type = "error";
    } elseif ($address === '') {
        $message = "Address is required.";
        $message_type = "error";
    } elseif ($city === '') {
        $message = "City is required.";
        $message_type = "error";
    } else {
        $brokerVal = ($assigned_broker_id === '' || $assigned_broker_id === '0')
            ? null
            : (int) $assigned_broker_id;

        $update_sql = "
            UPDATE clients
            SET
                phone = ?,
                address = ?,
                city = ?,
                assigned_broker_id = ?
            WHERE id = ?
        ";

        $update_stmt = mysqli_prepare($conn, $update_sql);

        if (!$update_stmt) {
            $message = "Database Error: " . e(mysqli_error($conn));
            $message_type = "error";
        } else {
            mysqli_stmt_bind_param(
                $update_stmt,
                "sssii",
                $phone,
                $address,
                $city,
                $brokerVal,
                $client_id
            );

            if (mysqli_stmt_execute($update_stmt)) {
                mysqli_stmt_close($update_stmt);
                header("Location: index.php?success=client_updated");
                exit;
            } else {
                $message = "Unable to update client.";
                $message_type = "error";
                mysqli_stmt_close($update_stmt);
            }
        }
    }

    $client['phone']              = $phone;
    $client['address']            = $address;
    $client['city']               = $city;
    $client['assigned_broker_id'] = ($assigned_broker_id === '' || $assigned_broker_id === '0')
        ? null
        : (int) $assigned_broker_id;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Client | PrimeNest Realty</title>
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
            font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, Helvetica, sans-serif;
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

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .top-left {
            display: flex;
            align-items: center;
            gap: 14px;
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

        .page-header h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            color: #0b192c;
        }

        .page-header p {
            margin-top: 4px;
            color: #475569;
            font-size: 1.02rem;
        }

        .top-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .card {
            width: 100%;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(11, 25, 44, .07);
            border: 1px solid rgba(197, 155, 39, 0.25);
            padding: 32px;
        }

        .client-info {
            background: #faf9f6;
            border: 1px solid rgba(197, 155, 39, 0.35);
            border-left: 4px solid #c59b27;
            border-radius: 12px;
            padding: 18px 22px;
            margin-bottom: 24px;
        }

        .client-info h3 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            color: #0b192c;
            font-size: 1.65rem;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .client-info p {
            color: #475569;
            font-size: 1rem;
            margin-top: 4px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
            gap: 20px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
        }

        input, select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 1.02rem;
            outline: none;
            background: #fdfcfb;
            color: #0f172a;
        }

        input:focus, select:focus {
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .message {
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .message.error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 26px;
        }

        .btn {
            display: inline-block;
            padding: 13px 24px;
            border: none;
            border-radius: 10px;
            font-size: 1.02rem;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-save {
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            color: white;
        }

        .btn-save:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .btn-cancel {
            background: #e2e8f0;
            color: #0b192c;
        }

        .btn-cancel:hover {
            background: #cbd5e1;
        }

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

        @media (max-width: 768px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
                border-right: none;
                border-bottom: 3px solid #c59b27;
            }

            .brand {
                margin-bottom: 14px;
            }

            .menu {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
            }

            .menu li {
                margin-bottom: 0;
            }

            .menu a {
                padding: 8px 12px;
                font-size: 0.94rem;
            }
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
        <div class="top-bar">
            <div class="top-left">
                <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
                <div class="page-header">
                    <h2>Edit Client</h2>
                    <p>Update client profile information and broker assignment.</p>
                </div>
            </div>

            <div class="top-actions">
                <a href="index.php" class="btn btn-cancel">← Clients List</a>
                <a href="../admin/dashboard.php" class="btn btn-cancel">Dashboard</a>
            </div>
        </div>

        <div class="card">
            <div class="client-info">
                <h3><?= e($client['client_name'] ?? 'Unknown Client') ?></h3>
                <p>Email: <?= e($client['client_email'] ?? '-') ?></p>
                <p>User ID: #<?= (int)($client['user_id'] ?? 0) ?></p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="message <?= e($message_type) ?>">
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="<?= e((string)($client['phone'] ?? '')) ?>"
                        placeholder="Enter phone number"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="address">Address *</label>
                    <input
                        type="text"
                        id="address"
                        name="address"
                        value="<?= e((string)($client['address'] ?? '')) ?>"
                        placeholder="Enter complete address"
                        required
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City *</label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            value="<?= e((string)($client['city'] ?? '')) ?>"
                            placeholder="Enter city"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="assigned_broker_id">Assigned Broker</label>
                        <select id="assigned_broker_id" name="assigned_broker_id">
                            <option value="">-- Not Assigned --</option>
                            <?php foreach ($brokers as $broker): ?>
                                <option
                                    value="<?= (int)($broker['id'] ?? 0) ?>"
                                    <?php
                                    if (
                                        !empty($client['assigned_broker_id']) &&
                                        (int)$client['assigned_broker_id'] === (int)($broker['id'] ?? 0)
                                    ) {
                                        echo 'selected';
                                    }
                                    ?>
                                >
                                    <?= e($broker['broker_name'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="buttons">
                    <button type="submit" class="btn btn-save">Update Client</button>
                    <a href="index.php" class="btn btn-cancel">Cancel</a>
                </div>
            </form>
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