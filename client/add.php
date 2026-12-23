<?php
/*
|--------------------------------------------------------------------------
| CLIENT PROFILE - ADD
|--------------------------------------------------------------------------
| File: client/add.php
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
| GET USER ID
|--------------------------------------------------------------------------
*/

$user_id = isset($_GET['user_id']) && is_numeric($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
$error = '';

/*
|--------------------------------------------------------------------------
| FORM SUBMISSION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    $user_id            = isset($_POST['user_id']) && is_numeric($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $phone              = trim($_POST['phone'] ?? '');
    $address            = trim($_POST['address'] ?? '');
    $city               = trim($_POST['city'] ?? '');
    $assigned_broker_id = !empty($_POST['assigned_broker_id']) ? (int) $_POST['assigned_broker_id'] : null;

    if ($user_id <= 0) {
        $error = "Invalid client user.";
    } elseif ($phone === '') {
        $error = "Please enter phone number.";
    } elseif ($address === '') {
        $error = "Please enter address.";
    } elseif ($city === '') {
        $error = "Please enter city.";
    } else {
        $check_user = mysqli_prepare(
            $conn,
            "SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($check_user, "i", $user_id);
        mysqli_stmt_execute($check_user);
        $user_result = mysqli_stmt_get_result($check_user);
        $user = mysqli_fetch_assoc($user_result);
        mysqli_stmt_close($check_user);

        if (!$user) {
            $error = "Client user not found.";
        } elseif (($user['role'] ?? '') !== 'client') {
            $error = "Selected user is not a client.";
        } else {
            $check_client = mysqli_prepare(
                $conn,
                "SELECT id FROM clients WHERE user_id = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($check_client, "i", $user_id);
            mysqli_stmt_execute($check_client);
            $client_result = mysqli_stmt_get_result($check_client);
            $existing_client = mysqli_fetch_assoc($client_result);
            mysqli_stmt_close($check_client);

            if ($existing_client) {
                $error = "Client profile already exists.";
            } else {
                if ($assigned_broker_id !== null) {
                    $check_broker = mysqli_prepare(
                        $conn,
                        "SELECT id FROM brokers WHERE id = ? LIMIT 1"
                    );
                    mysqli_stmt_bind_param($check_broker, "i", $assigned_broker_id);
                    mysqli_stmt_execute($check_broker);
                    $broker_result = mysqli_stmt_get_result($check_broker);
                    $broker_exists = mysqli_fetch_assoc($broker_result);
                    mysqli_stmt_close($check_broker);

                    if (!$broker_exists) {
                        $error = "Selected broker not found.";
                    }
                }

                if ($error === '') {
                    $insert = mysqli_prepare(
                        $conn,
                        "INSERT INTO clients
                        (
                            user_id,
                            phone,
                            address,
                            city,
                            assigned_broker_id
                        )
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $insert,
                        "isssi",
                        $user_id,
                        $phone,
                        $address,
                        $city,
                        $assigned_broker_id
                    );

                    if (mysqli_stmt_execute($insert)) {
                        mysqli_stmt_close($insert);
                        header("Location: index.php?success=client_added");
                        exit;
                    } else {
                        $error = "Database Error: " . e(mysqli_error($conn));
                        mysqli_stmt_close($insert);
                    }
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD CLIENT INFORMATION & BROKERS
|--------------------------------------------------------------------------
*/

$client = null;
if ($user_id > 0 && $conn) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $client = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

$brokers = [];
$brokers_sql = "
    SELECT
        b.id,
        u.name,
        u.email
    FROM brokers b
    INNER JOIN users u ON b.user_id = u.id
    WHERE u.role = 'broker'
    ORDER BY u.name ASC
";
$brokers_result = $conn ? @mysqli_query($conn, $brokers_sql) : false;
if ($brokers_result) {
    while ($bRow = mysqli_fetch_assoc($brokers_result)) {
        $brokers[] = $bRow;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Client Profile | PrimeNest Realty</title>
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
            color: #0b192c;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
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
            padding: 32px;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(11,25,44,.07);
            border: 1px solid rgba(197, 155, 39, 0.25);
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

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: 700;
            color: #1e293b;
            font-size: 1rem;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 1.02rem;
            outline: none;
            background: #fdfcfb;
            color: #0f172a;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        textarea {
            min-height: 115px;
            resize: vertical;
        }

        .row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
            gap: 20px;
        }

        .error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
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
            box-shadow: 0 8px 24px rgba(11,25,44,.05);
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
                    <h2>Add Client Profile</h2>
                    <p>Create a profile for the registered client.</p>
                </div>
            </div>

            <div class="top-actions">
                <a href="index.php" class="btn btn-cancel">← Clients List</a>
                <a href="../admin/dashboard.php" class="btn btn-cancel">Dashboard</a>
            </div>
        </div>

        <div class="card">
            <?php if ($error !== ''): ?>
                <div class="error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (!$client): ?>
                <div class="error">Client user not found.</div>
                <a href="index.php" class="btn btn-cancel">← Back to Clients</a>
            <?php else: ?>
                <div class="client-info">
                    <h3><?= e($client['name'] ?? '') ?></h3>
                    <p>Email: <?= e($client['email'] ?? '-') ?></p>
                    <p>User ID: #<?= (int)($client['id'] ?? 0) ?></p>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="user_id" value="<?= (int)($client['id'] ?? 0) ?>">

                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input
                            type="text"
                            name="phone"
                            placeholder="Enter phone number"
                            required
                            value="<?= e($_POST['phone'] ?? '') ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label>Address *</label>
                        <textarea
                            name="address"
                            placeholder="Enter complete address"
                            required
                        ><?= e($_POST['address'] ?? '') ?></textarea>
                    </div>

                    <div class="row">
                        <div class="form-group">
                            <label>City *</label>
                            <input
                                type="text"
                                name="city"
                                placeholder="Enter city"
                                required
                                value="<?= e($_POST['city'] ?? '') ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label>Assigned Broker</label>
                            <select name="assigned_broker_id">
                                <option value="">-- Not Assigned --</option>
                                <?php foreach ($brokers as $broker): ?>
                                    <option
                                        value="<?= (int)($broker['id'] ?? 0) ?>"
                                        <?= (isset($_POST['assigned_broker_id']) && (int)$_POST['assigned_broker_id'] === (int)($broker['id'] ?? 0)) ? 'selected' : '' ?>
                                    >
                                        <?= e($broker['name'] ?? '') ?> - <?= e($broker['email'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="buttons">
                        <button type="submit" class="btn btn-save">Save Client Profile</button>
                        <a href="index.php" class="btn btn-cancel">Cancel</a>
                    </div>
                </form>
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