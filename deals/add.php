<?php
/*
|--------------------------------------------------------------------------
| DEAL ADD
|--------------------------------------------------------------------------
| File:
| broker-management-system/deals/add.php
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
| DATABASE & HELPERS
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

/*
|--------------------------------------------------------------------------
| FETCH PROPERTIES, BROKERS & CLIENTS
|--------------------------------------------------------------------------
*/

$properties = [];
if ($conn) {
    $propertyQuery = @$conn->query("
        SELECT
            id,
            title,
            property_type,
            price,
            broker_id
        FROM properties
        ORDER BY title ASC
    ");
    if ($propertyQuery) {
        while ($row = $propertyQuery->fetch_assoc()) {
            $properties[] = $row;
        }
    }
}

$brokers = [];
if ($conn) {
    $brokerQuery = @$conn->query("
        SELECT
            b.id,
            u.name
        FROM brokers b
        INNER JOIN users u ON b.user_id = u.id
        ORDER BY u.name ASC
    ");
    if ($brokerQuery) {
        while ($row = $brokerQuery->fetch_assoc()) {
            $brokers[] = $row;
        }
    }
}

$clients = [];
if ($conn) {
    $clientQuery = @$conn->query("
        SELECT
            c.id,
            u.name
        FROM clients c
        INNER JOIN users u ON c.user_id = u.id
        ORDER BY u.name ASC
    ");
    if ($clientQuery) {
        while ($row = $clientQuery->fetch_assoc()) {
            $clients[] = $row;
        }
    }
}

/*
|--------------------------------------------------------------------------
| FORM VALUES
|--------------------------------------------------------------------------
*/

$error = "";

$property_id = "";
$broker_id   = "";
$buyer_id    = "";
$seller_name = "";
$deal_amount = "";
$deal_date   = date("Y-m-d");
$status      = "pending";

/*
|--------------------------------------------------------------------------
| ADD DEAL
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $property_id = (int) ($_POST['property_id'] ?? 0);
    $broker_id   = (int) ($_POST['broker_id'] ?? 0);
    $buyer_id    = (int) ($_POST['buyer_id'] ?? 0);
    $seller_name = trim($_POST['seller_name'] ?? '');
    $deal_amount = trim($_POST['deal_amount'] ?? '');
    $deal_date   = trim($_POST['deal_date'] ?? '');
    $status      = trim($_POST['status'] ?? 'pending');

    if (
        $property_id <= 0 ||
        $broker_id <= 0 ||
        $buyer_id <= 0 ||
        $seller_name === '' ||
        $deal_amount === '' ||
        $deal_date === ''
    ) {
        $error = "Please fill all required fields.";
    } elseif (!is_numeric($deal_amount) || (float)$deal_amount < 0) {
        $error = "Please enter a valid deal amount.";
    } elseif (!in_array($status, ['pending', 'completed', 'cancelled'], true)) {
        $error = "Invalid deal status.";
    } elseif (!$conn) {
        $error = "Database connection unavailable.";
    } else {
        $dateObject = DateTime::createFromFormat("Y-m-d", $deal_date);
        if (!$dateObject || $dateObject->format("Y-m-d") !== $deal_date) {
            $error = "Please enter a valid deal date.";
        }
    }

    if ($error === "" && $conn) {
        $chkProp = $conn->prepare("SELECT id FROM properties WHERE id = ? LIMIT 1");
        if ($chkProp) {
            $chkProp->bind_param("i", $property_id);
            $chkProp->execute();
            if ($chkProp->get_result()->num_rows === 0) {
                $error = "Selected property does not exist.";
            }
            $chkProp->close();
        }
    }

    if ($error === "" && $conn) {
        $chkBroker = $conn->prepare("SELECT id FROM brokers WHERE id = ? LIMIT 1");
        if ($chkBroker) {
            $chkBroker->bind_param("i", $broker_id);
            $chkBroker->execute();
            if ($chkBroker->get_result()->num_rows === 0) {
                $error = "Selected broker does not exist.";
            }
            $chkBroker->close();
        }
    }

    if ($error === "" && $conn) {
        $chkClient = $conn->prepare("SELECT id FROM clients WHERE id = ? LIMIT 1");
        if ($chkClient) {
            $chkClient->bind_param("i", $buyer_id);
            $chkClient->execute();
            if ($chkClient->get_result()->num_rows === 0) {
                $error = "Selected buyer does not exist.";
            }
            $chkClient->close();
        }
    }

    if ($error === "" && $conn) {
        $amountVal = (float) $deal_amount;

        $stmt = $conn->prepare("
            INSERT INTO deals
            (
                property_id,
                broker_id,
                buyer_id,
                seller_name,
                deal_amount,
                deal_date,
                status
            )
            VALUES
            (?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            $error = "Unable to prepare deal.";
        } else {
            $stmt->bind_param(
                "iiisdss",
                $property_id,
                $broker_id,
                $buyer_id,
                $seller_name,
                $amountVal,
                $deal_date,
                $status
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: index.php?success=deal_added");
                exit;
            } else {
                $error = "Unable to add deal. Please try again.";
                $stmt->close();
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
    <title>Add Deal | PrimeNest Realty</title>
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

        .page {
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

        .header h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            color: #0b192c;
            margin-bottom: 4px;
        }

        .header p {
            color: #475569;
            font-size: 1.02rem;
        }

        .top-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .card {
            background: #ffffff;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 10px 28px rgba(11, 25, 44, .06);
            border: 1px solid rgba(197, 155, 39, 0.25);
            width: 100%;
        }

        .alert {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1rem;
            font-weight: 700;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        label {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 7px;
        }

        input, select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #fdfcfb;
            color: #0f172a;
            font-size: 1.02rem;
            outline: none;
        }

        input:focus, select:focus {
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .actions {
            margin-top: 28px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            border-radius: 10px;
            padding: 13px 24px;
            font-size: 1.02rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #0b192c;
        }

        .btn-secondary:hover {
            background: #cbd5e1;
        }

        .partners-strip {
            margin-top: 26px;
            background: #ffffff;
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
    </style>
</head>
<body>

<div class="page">
    <div class="top-bar">
        <div class="top-left">
            <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
            <div class="header">
                <h1>Add Deal</h1>
                <p>Create a new property deal and transaction record.</p>
            </div>
        </div>

        <div class="top-actions">
            <a href="index.php" class="btn btn-secondary">← Deals List</a>
            <a href="../admin/dashboard.php" class="btn btn-secondary">Dashboard</a>
        </div>
    </div>

    <div class="card">
        <?php if ($error !== ''): ?>
            <div class="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group">
                    <label for="property_id">Property *</label>
                    <select id="property_id" name="property_id" required>
                        <option value="">Select Property</option>
                        <?php foreach ($properties as $property): ?>
                            <option
                                value="<?= (int) $property['id'] ?>"
                                <?= ((int)$property_id === (int)$property['id']) ? 'selected' : '' ?>
                            >
                                <?= e($property['title'] ?? 'Property') ?>
- <?= e(formatInr($property['price'] ?? 0)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="broker_id">Broker *</label>
                    <select id="broker_id" name="broker_id" required>
                        <option value="">Select Broker</option>
                        <?php foreach ($brokers as $broker): ?>
                            <option
                                value="<?= (int) $broker['id'] ?>"
                                <?= ((int)$broker_id === (int)$broker['id']) ? 'selected' : '' ?>
                            >
                                <?= e($broker['name'] ?? 'Broker') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="buyer_id">Buyer / Client *</label>
                    <select id="buyer_id" name="buyer_id" required>
                        <option value="">Select Buyer</option>
                        <?php foreach ($clients as $client): ?>
                            <option
                                value="<?= (int) $client['id'] ?>"
                                <?= ((int)$buyer_id === (int)$client['id']) ? 'selected' : '' ?>
                            >
                                <?= e($client['name'] ?? 'Client') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="seller_name">Seller Name *</label>
                    <input
                        type="text"
                        id="seller_name"
                        name="seller_name"
                        value="<?= e($seller_name) ?>"
                        placeholder="Enter seller name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="deal_amount">Deal Amount (₹) *</label>
                    <input
                        type="number"
                        id="deal_amount"
                        name="deal_amount"
                        step="0.01"
                        min="0"
                        value="<?= e($deal_amount) ?>"
                        placeholder="Enter deal amount"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="deal_date">Deal Date *</label>
                    <input
                        type="date"
                        id="deal_date"
                        name="deal_date"
                        value="<?= e($deal_date) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="status">Deal Status *</label>
                    <select id="status" name="status" required>
                        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">+ Add Deal</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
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
</div>

</body>
</html>