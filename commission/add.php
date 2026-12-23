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
| LOAD DEALS
|--------------------------------------------------------------------------
*/

$deals = [];
$dealRes = $conn ? @$conn->query("
    SELECT id, deal_amount
    FROM deals
    ORDER BY id DESC
") : false;

if ($dealRes) {
    while ($row = $dealRes->fetch_assoc()) {
        $deals[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| LOAD BROKERS
|--------------------------------------------------------------------------
*/

$brokers = [];
$brokerRes = $conn ? @$conn->query("
    SELECT
        b.id,
        u.name AS broker_name
    FROM brokers b
    LEFT JOIN users u ON b.user_id = u.id
    ORDER BY u.name ASC
") : false;

if ($brokerRes) {
    while ($row = $brokerRes->fetch_assoc()) {
        $brokers[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| ADD COMMISSION
|--------------------------------------------------------------------------
*/

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $deal_id           = (int)($_POST["deal_id"] ?? 0);
    $broker_id         = (int)($_POST["broker_id"] ?? 0);
    $commission_rate   = (float)($_POST["commission_rate"] ?? 0);
    $commission_amount = (float)($_POST["commission_amount"] ?? 0);
    $paid_amount       = (float)($_POST["paid_amount"] ?? 0);

    if ($deal_id <= 0) {
        $error = "Please select a deal.";
    } elseif ($broker_id <= 0) {
        $error = "Please select a broker.";
    } elseif ($commission_rate < 0) {
        $error = "Commission rate cannot be negative.";
    } elseif ($commission_amount <= 0) {
        $error = "Commission amount must be greater than 0.";
    } elseif ($paid_amount < 0) {
        $error = "Paid amount cannot be negative.";
    } elseif ($paid_amount > $commission_amount + 0.0001) {
        $error = "Paid amount cannot be greater than commission amount.";
    } elseif (!$conn) {
        $error = "Database connection unavailable.";
    } else {
        $chkDeal = $conn->prepare("SELECT id FROM deals WHERE id = ? LIMIT 1");
        if ($chkDeal) {
            $chkDeal->bind_param("i", $deal_id);
            $chkDeal->execute();
            if ($chkDeal->get_result()->num_rows === 0) {
                $error = "Selected deal does not exist.";
            }
            $chkDeal->close();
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
        $pending_amount = max(0, $commission_amount - $paid_amount);

        if ($paid_amount <= 0) {
            $status = "pending";
        } elseif ($pending_amount > 0.0001) {
            $status = "partial";
        } else {
            $status = "paid";
        }

        $stmt = $conn->prepare("
            INSERT INTO commissions
            (
                deal_id,
                broker_id,
                commission_rate,
                commission_amount,
                paid_amount,
                pending_amount,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        if ($stmt) {
            $stmt->bind_param(
                "iidddds",
                $deal_id,
                $broker_id,
                $commission_rate,
                $commission_amount,
                $paid_amount,
                $pending_amount,
                $status
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: index.php?success=commission_added");
                exit;
            } else {
                $error = "Failed to add commission: " . $stmt->error;
            }

            $stmt->close();
        } else {
            $error = "Database error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Commission | PrimeNest Realty</title>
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

        .header {
            width: 100%;
            background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                        linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
            color: white;
            padding: 24px clamp(18px, 3.5vw, 48px);
            border-bottom: 3px solid #c59b27;
            box-shadow: 0 10px 28px rgba(7, 26, 61, 0.2);
        }

        .header-content {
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
            border-radius: 20px;
            box-shadow: 0 12px 35px rgba(11, 25, 44, .08);
            border: 1px solid rgba(197, 155, 39, 0.25);
            width: 100%;
        }

        .card h2 {
            margin-top: 0;
            margin-bottom: 22px;
            font-family: 'Cormorant Garamond', Georgia, serif;
            color: #0b192c;
            font-size: clamp(28px, 3.6vw, 38px);
            font-weight: 800;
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
            font-weight: 700;
            margin-bottom: 7px;
            color: #1e293b;
            font-size: 1rem;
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

        .help {
            font-size: 0.92rem;
            color: #64748b;
            margin-top: 5px;
        }

        .buttons {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .btn {
            display: inline-block;
            padding: 13px 24px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 1.02rem;
            font-weight: 700;
        }

        .btn-primary {
            color: white;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
            transform: translateY(-1px);
        }

        .btn-secondary {
            color: #0b192c;
            background: #e2e8f0;
        }

        .btn-secondary:hover {
            background: #cbd5e1;
        }

        .summary {
            margin-top: 24px;
            padding: 22px;
            background: #faf9f6;
            border-radius: 14px;
            border: 1px solid rgba(197, 155, 39, 0.35);
            border-left: 4px solid #c59b27;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        .summary-box span {
            display: block;
            font-size: 0.94rem;
            font-weight: 700;
            color: #475569;
            margin-bottom: 4px;
        }

        .summary-box strong {
            font-size: 1.45rem;
            font-weight: 800;
            color: #0b192c;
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

<header class="header">
    <div class="header-content">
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
</header>

<div class="container">
    <div class="card">
        <h2>Add Commission</h2>

        <?php if ($error !== ""): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group">
                    <label>Deal</label>
                    <select name="deal_id" id="deal_id" required>
                        <option value="" data-amount="0">Select Deal</option>
                        <?php foreach ($deals as $deal): ?>
                            <option
                                value="<?= (int)($deal["id"] ?? 0) ?>"
                                data-amount="<?= (float)($deal["deal_amount"] ?? 0) ?>"
                                <?= ((int)($_POST["deal_id"] ?? 0) === (int)($deal["id"] ?? 0)) ? "selected" : "" ?>
                            >
                                Deal #<?= (int)($deal["id"] ?? 0) ?>
                                <?php if (isset($deal["deal_amount"])): ?>
- <?= e(formatInr($deal["deal_amount"])) ?>
                                <?php endif; ?>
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
                                value="<?= (int)($broker["id"] ?? 0) ?>"
                                <?= ((int)($_POST["broker_id"] ?? 0) === (int)($broker["id"] ?? 0)) ? "selected" : "" ?>
                            >
                                <?= e($broker["broker_name"] ?? ("Broker #" . ($broker["id"] ?? 0))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Commission Rate (%)</label>
                    <input
                        type="number"
                        name="commission_rate"
                        id="commission_rate"
                        step="0.01"
                        min="0"
                        placeholder="Example: 2.50"
                        value="<?= e($_POST["commission_rate"] ?? "") ?>"
                        required
                    >
                    <div class="help">Enter broker commission percentage.</div>
                </div>

                <div class="form-group">
                    <label>Commission Amount (₹)</label>
                    <input
                        type="number"
                        name="commission_amount"
                        id="commission_amount"
                        step="0.01"
                        min="0"
                        placeholder="Example: 50000"
                        value="<?= e($_POST["commission_amount"] ?? "") ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Paid Amount (₹)</label>
                    <input
                        type="number"
                        name="paid_amount"
                        id="paid_amount"
                        step="0.01"
                        min="0"
                        value="<?= e($_POST["paid_amount"] ?? "0") ?>"
                        required
                    >
                    <div class="help">Amount already paid to broker.</div>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="status">
                        <option value="pending" <?= (($_POST["status"] ?? "pending") === "pending") ? "selected" : "" ?>>Pending</option>
                        <option value="partial" <?= (($_POST["status"] ?? "") === "partial") ? "selected" : "" ?>>Partial</option>
                        <option value="paid" <?= (($_POST["status"] ?? "") === "paid") ? "selected" : "" ?>>Paid</option>
                    </select>
                    <div class="help">Status is automatically calculated after saving.</div>
                </div>
            </div>

            <div class="summary">
                <div class="summary-box">
                    <span>Commission</span>
                    <strong id="summaryCommission">₹0.00</strong>
                </div>

                <div class="summary-box">
                    <span>Paid</span>
                    <strong id="summaryPaid">₹0.00</strong>
                </div>

                <div class="summary-box">
                    <span>Pending</span>
                    <strong id="summaryPending">₹0.00</strong>
                </div>
            </div>

            <div class="buttons">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Add Commission</button>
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

<script>
function autoCalcCommission() {
    const dealSelect = document.getElementById("deal_id");
    const rateInput  = document.getElementById("commission_rate");
    const amtInput   = document.getElementById("commission_amount");
    const selected   = dealSelect.options[dealSelect.selectedIndex];
    const dealAmount = selected ? (parseFloat(selected.getAttribute("data-amount")) || 0) : 0;
    const rate       = parseFloat(rateInput.value) || 0;

    if (dealAmount > 0 && rate > 0) {
        amtInput.value = ((dealAmount * rate) / 100).toFixed(2);
    }
    updateSummary();
}

function updateSummary() {
    const commission = parseFloat(document.getElementById("commission_amount").value) || 0;
    const paid = parseFloat(document.getElementById("paid_amount").value) || 0;
    const pending = Math.max(commission - paid, 0);

    document.getElementById("summaryCommission").textContent =
        "₹" + commission.toLocaleString("en-IN", { minimumFractionDigits: 2 });

    document.getElementById("summaryPaid").textContent =
        "₹" + paid.toLocaleString("en-IN", { minimumFractionDigits: 2 });

    document.getElementById("summaryPending").textContent =
        "₹" + pending.toLocaleString("en-IN", { minimumFractionDigits: 2 });
}

document.getElementById("deal_id").addEventListener("change", autoCalcCommission);
document.getElementById("commission_rate").addEventListener("input", autoCalcCommission);
document.getElementById("commission_amount").addEventListener("input", updateSummary);
document.getElementById("paid_amount").addEventListener("input", updateSummary);
updateSummary();
</script>

</body>
</html>