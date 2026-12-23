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
if (!$conn) {
    die("Database connection is unavailable.");
}

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

/*
|--------------------------------------------------------------------------
| PAYMENT ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: index.php?error=invalid_id");
    exit;
}

$id = (int) $_GET["id"];

/*
|--------------------------------------------------------------------------
| LOAD PAYMENT
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        id,
        deal_id,
        client_id,
        amount,
        payment_date,
        payment_method,
        transaction_id,
        status
    FROM payments
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: index.php?error=payment_not_found");
    exit;
}

$payment = $result->fetch_assoc();
$stmt->close();

/*
|--------------------------------------------------------------------------
| LOAD DEALS
|--------------------------------------------------------------------------
*/

$deals = [];
$sql = "
    SELECT
        d.id,
        d.deal_amount,
        d.deal_date,
        d.status,
        p.title AS property_title
    FROM deals d
    LEFT JOIN properties p ON d.property_id = p.id
    ORDER BY d.id DESC
";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $deals[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| LOAD CLIENTS
|--------------------------------------------------------------------------
*/

$clients = [];
$sql = "
    SELECT
        c.id,
        u.name,
        u.email
    FROM clients c
    LEFT JOIN users u ON c.user_id = u.id
    ORDER BY u.name ASC
";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $clients[] = $row;
    }
}

$error = "";

/*
|--------------------------------------------------------------------------
| UPDATE PAYMENT
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $deal_id        = (int) ($_POST["deal_id"] ?? 0);
    $client_id      = (int) ($_POST["client_id"] ?? 0);
    $amount         = trim($_POST["amount"] ?? "");
    $payment_date   = trim($_POST["payment_date"] ?? "");
    $payment_method = trim($_POST["payment_method"] ?? "");
    $transaction_id = trim($_POST["transaction_id"] ?? "");
    $status         = trim($_POST["status"] ?? "pending");

    if ($deal_id <= 0) {
        $error = "Please select a valid deal.";
    } elseif ($client_id <= 0) {
        $error = "Please select a valid client.";
    } elseif ($amount === "" || !is_numeric($amount) || (float)$amount <= 0) {
        $error = "Please enter a valid payment amount.";
    } elseif ($payment_date === "") {
        $error = "Please select payment date.";
    } elseif ($payment_method === "") {
        $error = "Please select payment method.";
    } elseif (!in_array($status, ["paid", "pending"], true)) {
        $error = "Invalid payment status.";
    }

    if ($error === "") {
        $stmt = $conn->prepare("SELECT id FROM deals WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $deal_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $error = "Selected deal does not exist.";
        }
        $stmt->close();
    }

    if ($error === "") {
        $stmt = $conn->prepare("SELECT id FROM clients WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $client_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $error = "Selected client does not exist.";
        }
        $stmt->close();
    }

    if ($error === "") {
        $dateObject = DateTime::createFromFormat("Y-m-d", $payment_date);
        if (!$dateObject || $dateObject->format("Y-m-d") !== $payment_date) {
            $error = "Please enter a valid payment date.";
        }
    }

    if ($error === "") {
        $amountVal = (float)$amount;

        $stmt = $conn->prepare("
            UPDATE payments
            SET
                deal_id = ?,
                client_id = ?,
                amount = ?,
                payment_date = ?,
                payment_method = ?,
                transaction_id = ?,
                status = ?
            WHERE id = ?
        ");

        if (!$stmt) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param(
                "iidssssi",
                $deal_id,
                $client_id,
                $amountVal,
                $payment_date,
                $payment_method,
                $transaction_id,
                $status,
                $id
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: index.php?success=payment_updated");
                exit;
            } else {
                $error = "Payment update failed: " . $stmt->error;
                $stmt->close();
            }
        }
    }

    $payment["deal_id"]        = $deal_id;
    $payment["client_id"]      = $client_id;
    $payment["amount"]         = $amount;
    $payment["payment_date"]   = $payment_date;
    $payment["payment_method"] = $payment_method;
    $payment["transaction_id"] = $transaction_id;
    $payment["status"]         = $status;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Payment | PrimeNest Realty</title>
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
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, Arial, Helvetica, sans-serif;
            background: #faf9f6;
            color: #0f172a;
            font-size: 1.05rem;
            line-height: 1.65;
            min-height: 100vh;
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
            gap: 18px;
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .back-history-btn {
            display: inline-block;
            padding: 9px 16px;
            border-radius: 9px;
            background: rgba(255, 255, 255, .14);
            color: white;
            font-size: 0.96rem;
            font-weight: 700;
            border: 1px solid rgba(224, 186, 76, 0.45);
            cursor: pointer;
        }

        .back-history-btn:hover {
            background: #c59b27;
            color: #071a3d;
        }

        .brand h1 {
            margin: 0;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(30px, 3.8vw, 42px);
            font-weight: 800;
            line-height: 1.1;
        }

        .brand p {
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

        .back-btn {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 9px;
            background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%);
            color: #071a3d;
            font-size: 0.96rem;
            font-weight: 700;
            transition: .2s;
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
            border: 1px solid rgba(197, 155, 39, 0.25);
            box-shadow: 0 12px 35px rgba(11, 25, 44, .08);
            width: 100%;
        }

        .card-header {
            margin-bottom: 24px;
        }

        .card-header h2 {
            margin: 0 0 6px;
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(28px, 3.6vw, 38px);
            font-weight: 800;
            color: #0b192c;
        }

        .card-header p {
            margin: 0;
            color: #475569;
            font-size: 1.02rem;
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

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 7px;
            color: #1e293b;
        }

        .required {
            color: #dc2626;
        }

        input, select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #fdfcfb;
            color: #0f172a;
            font-size: 1.02rem;
            outline: none;
            transition: .2s;
        }

        input:focus, select:focus {
            border-color: #c59b27;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .help {
            margin-top: 6px;
            color: #64748b;
            font-size: 0.92rem;
        }

        .payment-info {
            background: #faf9f6;
            border: 1px solid rgba(197, 155, 39, 0.35);
            border-left: 4px solid #c59b27;
            border-radius: 13px;
            padding: 16px 20px;
            margin-bottom: 24px;
            font-size: 1rem;
            color: #334155;
            line-height: 1.65;
        }

        .payment-info strong {
            color: #0b192c;
            font-size: 1.08rem;
        }

        .notice {
            background: #fff7ed;
            color: #9a3412;
            border: 1px solid #fed7aa;
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 1rem;
            font-weight: 600;
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #e2e8f0;
        }

        .btn {
            display: inline-block;
            border: none;
            padding: 13px 24px;
            border-radius: 10px;
            font-size: 1.02rem;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .btn-save {
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            border: 1px solid rgba(224, 186, 76, 0.45);
            color: white;
        }

        .btn-save:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #e2e8f0;
            color: #0b192c;
        }

        .btn-cancel:hover {
            background: #cbd5e1;
        }

        .partners-box {
            margin-top: 26px;
            background: white;
            padding: 22px;
            border-radius: 16px;
            border: 1px solid rgba(197, 155, 39, 0.28);
            box-shadow: 0 8px 24px rgba(11, 25, 44, .05);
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
    <div class="header-inner">
        <div class="header-left">
            <button type="button" class="back-history-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
            <div class="brand">
                <h1>PrimeNest Realty</h1>
                <p>Payment Management System</p>
            </div>
        </div>

        <div class="header-actions">
            <a href="index.php" class="back-btn">← Back to Payments</a>
            <a href="../admin/dashboard.php" class="back-btn">Dashboard</a>
        </div>
    </div>
</header>

<div class="container">
    <div class="card">
        <div class="card-header">
            <h2>Edit Payment</h2>
            <p>Update the payment information for this real estate transaction.</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>

        <?php if (count($deals) === 0): ?>
            <div class="notice">⚠️ No deals are available. Please create a deal first.</div>
        <?php endif; ?>

        <?php if (count($clients) === 0): ?>
            <div class="notice">⚠️ No clients are available. Please create a client first.</div>
        <?php endif; ?>

        <div class="payment-info">
            <strong>Payment #<?= (int)$id ?></strong><br>
            You can update the deal, client, amount, payment date, payment method, transaction ID and payment status.
        </div>

        <form method="POST" action="">
            <div class="form-grid">
                <div class="form-group">
                    <label for="deal_id">Deal <span class="required">*</span></label>
                    <select name="deal_id" id="deal_id" required>
                        <option value="">-- Select Deal --</option>
                        <?php foreach ($deals as $deal): ?>
                            <?php $selected = ((int)($payment["deal_id"] ?? 0) === (int)($deal["id"] ?? 0)) ? "selected" : ""; ?>
                            <option value="<?= (int)($deal["id"] ?? 0) ?>" <?= $selected ?>>
                                <?= e($deal["property_title"] ?? "Property") ?>
- ₹<?= number_format((float)($deal["deal_amount"] ?? 0), 2) ?>
- Deal #<?= (int)($deal["id"] ?? 0) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="help">Select the deal associated with this payment.</div>
                </div>

                <div class="form-group">
                    <label for="client_id">Client <span class="required">*</span></label>
                    <select name="client_id" id="client_id" required>
                        <option value="">-- Select Client --</option>
                        <?php foreach ($clients as $client): ?>
                            <?php $selected = ((int)($payment["client_id"] ?? 0) === (int)($client["id"] ?? 0)) ? "selected" : ""; ?>
                            <option value="<?= (int)($client["id"] ?? 0) ?>" <?= $selected ?>>
                                <?= e($client["name"] ?? "Client") ?>
                                <?php if (!empty($client["email"])) { echo " - " . e($client["email"]); } ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="help">Select the client associated with this payment.</div>
                </div>

                <div class="form-group">
                    <label for="amount">Payment Amount <span class="required">*</span></label>
                    <input
                        type="number"
                        name="amount"
                        id="amount"
                        step="0.01"
                        min="0.01"
                        required
                        placeholder="Enter payment amount"
                        value="<?= e((string)($payment["amount"] ?? "")) ?>"
                    >
                    <div class="help">Enter the amount received for this payment.</div>
                </div>

                <div class="form-group">
                    <label for="payment_date">Payment Date <span class="required">*</span></label>
                    <input
                        type="date"
                        name="payment_date"
                        id="payment_date"
                        required
                        value="<?= e((string)($payment["payment_date"] ?? "")) ?>"
                    >
                    <div class="help">Date when the payment was received.</div>
                </div>

                <div class="form-group">
                    <label for="payment_method">Payment Method <span class="required">*</span></label>
                    <select name="payment_method" id="payment_method" required>
                        <option value="">-- Select Method --</option>
                        <?php
                        $methods = ["Cash", "Bank Transfer", "UPI", "Cheque", "Credit Card", "Debit Card", "Other"];
                        foreach ($methods as $method):
                        ?>
                            <option value="<?= e($method) ?>" <?= (($payment["payment_method"] ?? "") === $method) ? "selected" : "" ?>>
                                <?= e($method) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="help">Select how the payment was received.</div>
                </div>

                <div class="form-group">
                    <label for="transaction_id">Transaction ID</label>
                    <input
                        type="text"
                        name="transaction_id"
                        id="transaction_id"
                        maxlength="100"
                        placeholder="Optional transaction/reference ID"
                        value="<?= e((string)($payment["transaction_id"] ?? "")) ?>"
                    >
                    <div class="help">Optional for cash payments.</div>
                </div>

                <div class="form-group full">
                    <label for="status">Payment Status <span class="required">*</span></label>
                    <select name="status" id="status" required>
                        <option value="pending" <?= (($payment["status"] ?? "pending") === "pending") ? "selected" : "" ?>>Pending</option>
                        <option value="paid" <?= (($payment["status"] ?? "") === "paid") ? "selected" : "" ?>>Paid</option>
                    </select>
                    <div class="help">Choose whether this payment is pending or already paid.</div>
                </div>
            </div>

            <div class="actions">
                <a href="index.php" class="btn btn-cancel">Cancel</a>
                <button type="submit" class="btn btn-save">💾 Update Payment</button>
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