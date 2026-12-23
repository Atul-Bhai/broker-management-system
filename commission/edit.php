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

if (!isset($_SESSION['admin_id'])) {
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
| CHECK COMMISSION ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php?error=invalid_id");
    exit;
}

$id = (int) $_GET['id'];

if ($id <= 0 || !$conn) {
    header("Location: index.php?error=invalid_id");
    exit;
}

$error = "";

/*
|--------------------------------------------------------------------------
| FETCH COMMISSION
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT *
    FROM commissions
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    header("Location: index.php?error=database_error");
    exit;
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$commission = $result->fetch_assoc();
$stmt->close();

if (!$commission) {
    header("Location: index.php?error=commission_not_found");
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH DEALS & BROKERS
|--------------------------------------------------------------------------
*/

$deals = [];
$dealRes = @$conn->query("
    SELECT id, deal_amount
    FROM deals
    ORDER BY id DESC
");
if ($dealRes) {
    while ($row = $dealRes->fetch_assoc()) {
        $deals[] = $row;
    }
}

$brokers = [];
$brokerRes = @$conn->query("
    SELECT
        b.id,
        u.name
    FROM brokers b
    INNER JOIN users u ON b.user_id = u.id
    ORDER BY u.name ASC
");
if ($brokerRes) {
    while ($row = $brokerRes->fetch_assoc()) {
        $brokers[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| UPDATE COMMISSION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deal_id         = (int) ($_POST['deal_id'] ?? 0);
    $broker_id       = (int) ($_POST['broker_id'] ?? 0);
    $commission_rate = (float) ($_POST['commission_rate'] ?? 0);
    $paid_amount     = (float) ($_POST['paid_amount'] ?? 0);

    if ($deal_id <= 0) {
        $error = "Please select a valid deal.";
    } elseif ($broker_id <= 0) {
        $error = "Please select a valid broker.";
    } elseif ($commission_rate <= 0) {
        $error = "Commission rate must be greater than 0.";
    } elseif ($paid_amount < 0) {
        $error = "Paid amount cannot be negative.";
    } else {
        $dealStmt = $conn->prepare("
            SELECT deal_amount
            FROM deals
            WHERE id = ?
            LIMIT 1
        ");

        if (!$dealStmt) {
            $error = "Unable to verify deal.";
        } else {
            $dealStmt->bind_param("i", $deal_id);
            $dealStmt->execute();
            $dealResult = $dealStmt->get_result();
            $deal = $dealResult->fetch_assoc();
            $dealStmt->close();

            if (!$deal) {
                $error = "Selected deal not found.";
            } else {
                $deal_amount       = (float) $deal['deal_amount'];
                $commission_amount = ($deal_amount * $commission_rate) / 100;

                if ($paid_amount > $commission_amount + 0.0001) {
                    $error = "Paid amount cannot be greater than commission amount.";
                } else {
                    $pending_amount = max(0, $commission_amount - $paid_amount);

                    if ($paid_amount <= 0) {
                        $status = "pending";
                    } elseif ($pending_amount > 0.0001) {
                        $status = "partial";
                    } else {
                        $status = "paid";
                    }

                    $update = $conn->prepare("
                        UPDATE commissions
                        SET
                            deal_id = ?,
                            broker_id = ?,
                            commission_rate = ?,
                            commission_amount = ?,
                            paid_amount = ?,
                            pending_amount = ?,
                            status = ?
                        WHERE id = ?
                    ");

                    if (!$update) {
                        $error = "Unable to prepare update.";
                    } else {
                        $update->bind_param(
                            "iiddddsi",
                            $deal_id,
                            $broker_id,
                            $commission_rate,
                            $commission_amount,
                            $paid_amount,
                            $pending_amount,
                            $status,
                            $id
                        );

                        if ($update->execute()) {
                            $update->close();
                            header("Location: index.php?success=commission_updated");
                            exit;
                        } else {
                            $error = "Failed to update commission: " . $update->error;
                            $update->close();
                        }
                    }
                }
            }
        }
    }

    $commission['deal_id']         = $deal_id;
    $commission['broker_id']       = $broker_id;
    $commission['commission_rate'] = $commission_rate;
    $commission['paid_amount']     = $paid_amount;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Commission | PrimeNest Realty</title>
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
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, Arial, sans-serif;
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
            gap: 16px;
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .back-history-btn {
            background: rgba(255, 255, 255, 0.14);
            color: white;
            border: 1px solid rgba(224, 186, 76, 0.45);
            padding: 9px 16px;
            border-radius: 9px;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
        }

        .back-history-btn:hover {
            background: #c59b27;
            color: #071a3d;
        }

        .header h1 {
            margin: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            line-height: 1.1;
        }

        .header p {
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

        .nav-pill {
            background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%);
            color: #071a3d;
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

        .card {
            background: white;
            padding: 32px;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(11, 25, 44, .06);
            border: 1px solid rgba(197, 155, 39, 0.25);
            width: 100%;
        }

        h2 {
            margin-top: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            color: #0b192c;
            font-size: clamp(28px, 3.6vw, 38px);
            font-weight: 800;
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
            display: block;
            margin-bottom: 7px;
            font-weight: 700;
            color: #1e293b;
            font-size: 1rem;
        }

        input, select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 1.02rem;
            background: #fdfcfb;
            color: #0f172a;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 1rem;
            font-weight: 700;
        }

        .info {
            background: #faf9f6;
            border: 1px solid rgba(197, 155, 39, 0.35);
            border-left: 4px solid #c59b27;
            padding: 14px 18px;
            margin-bottom: 22px;
            border-radius: 8px;
            color: #334155;
            font-size: 1rem;
            font-weight: 500;
        }

        .buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .btn {
            border: none;
            padding: 13px 24px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.02rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            color: white;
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

        .partners-box {
            margin-top: 26px;
            background: white;
            padding: 22px;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(11,25,44,.05);
            border: 1px solid rgba(197, 155, 39, 0.28);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
        }

        .partner-card strong {
            display: block;
            color: #0b192c;
            font-size: 1.12rem;
            font-weight: 800;
        }

        .partner-card small {
            display: block;
            color: #475569;
            margin: 4px 0 6px;
            font-size: 0.95rem;
        }

        .partner-card a {
            color: #9a7414;
            font-weight: 700;
            font-size: 1.02rem;
        }
    </style>
</head>
<body>

<div class="header">
    <div class="header-inner">
        <div class="header-left">
            <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
            <div>
                <h1>PrimeNest Realty</h1>
                <p>Commission Management System</p>
            </div>
        </div>

        <div class="header-actions">
            <a href="index.php" class="nav-pill">← Commissions</a>
            <a href="../admin/dashboard.php" class="nav-pill">Dashboard</a>
        </div>
    </div>
</div>

<div class="container">
    <div class="card">
        <h2>Edit Commission #<?= (int)$id ?></h2>

        <div class="info">
            Commission amount and pending amount are calculated automatically from the deal amount and commission rate.
        </div>

        <?php if ($error): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Deal</label>
                    <select name="deal_id" required>
                        <option value="">Select Deal</option>
                        <?php foreach ($deals as $deal): ?>
                            <option
                                value="<?= (int)($deal['id'] ?? 0) ?>"
                                <?= ((int)($deal['id'] ?? 0) === (int)($commission['deal_id'] ?? 0)) ? 'selected' : '' ?>
                            >
                                Deal #<?= (int)($deal['id'] ?? 0) ?> - <?= e(formatInr($deal['deal_amount'] ?? 0)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Broker</label>
                    <select name="broker_id" required>
                        <option value="">Select Broker</option>
                        <?php foreach ($brokers as $broker): ?>
                            <option
                                value="<?= (int)($broker['id'] ?? 0) ?>"
                                <?= ((int)($broker['id'] ?? 0) === (int)($commission['broker_id'] ?? 0)) ? 'selected' : '' ?>
                            >
                                <?= e($broker['name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Commission Rate (%)</label>
                    <input
                        type="number"
                        name="commission_rate"
                        step="0.01"
                        min="0"
                        value="<?= e((string)($commission['commission_rate'] ?? '')) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Paid Amount (₹)</label>
                    <input
                        type="number"
                        name="paid_amount"
                        step="0.01"
                        min="0"
                        value="<?= e((string)($commission['paid_amount'] ?? '')) ?>"
                        required
                    >
                </div>
            </div>

            <div class="buttons">
                <button type="submit" class="btn btn-primary">Update Commission</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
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