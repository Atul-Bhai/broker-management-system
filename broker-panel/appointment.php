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

function pnApptHasTable($conn, string $table): bool {
    if (!$conn) return false;
    $safe = $conn->real_escape_string($table);
    try {
        $res = @$conn->query("SHOW TABLES LIKE '{$safe}'");
        return (bool)($res && $res->num_rows > 0);
    } catch (Throwable $ex) {
        return false;
    }
}

function pnApptHasCol($conn, string $table, string $col): bool {
    if (!$conn) return false;
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeCol   = $conn->real_escape_string($col);
    try {
        $res = @$conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
        return (bool)($res && $res->num_rows > 0);
    } catch (Throwable $ex) {
        return false;
    }
}

function pnApptFirstCol($conn, string $table, array $candidates): ?string {
    foreach ($candidates as $c) {
        if (pnApptHasCol($conn, $table, $c)) {
            return $c;
        }
    }
    return null;
}

if (empty($_SESSION['user_id']) && empty($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$sessRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if ($sessRole !== '' && $sessRole !== 'broker' && $sessRole !== 'admin') {
    header('Location: ../user/dashboard.php');
    exit;
}

$msg = '';
$err = '';

$clientName = trim($_POST['client_name'] ?? '');
$phone      = trim($_POST['phone'] ?? '');
$propTitle  = trim($_POST['property_title'] ?? '');
$visitDate  = trim($_POST['visit_date'] ?? date('Y-m-d'));
$visitTime  = trim($_POST['visit_time'] ?? '11:00');
$notes      = trim($_POST['notes'] ?? '');

$hasApptTable = pnApptHasTable($conn, 'appointments');
$nameCol      = $hasApptTable ? pnApptFirstCol($conn, 'appointments', ['client_name', 'name']) : null;
$phoneCol     = $hasApptTable ? pnApptFirstCol($conn, 'appointments', ['phone', 'client_phone']) : null;
$propCol      = $hasApptTable ? pnApptFirstCol($conn, 'appointments', ['property_title', 'purpose']) : null;
$dateCol      = $hasApptTable ? pnApptFirstCol($conn, 'appointments', ['visit_date', 'appointment_date', 'date']) : null;
$timeCol      = $hasApptTable ? pnApptFirstCol($conn, 'appointments', ['visit_time', 'appointment_time', 'time']) : null;
$notesCol     = $hasApptTable ? pnApptFirstCol($conn, 'appointments', ['notes', 'purpose', 'remarks']) : null;
$statusCol    = $hasApptTable ? pnApptFirstCol($conn, 'appointments', ['status']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($clientName === '' || $phone === '' || $propTitle === '') {
        $err = 'Please enter Client Name, Phone Number, and Property.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } elseif (!$hasApptTable) {
        $_SESSION['appt_flash_ok'] = 'Appointment details noted for ' . $clientName . ' (' . $visitDate . ' at ' . $visitTime . '). Create an `appointments` table to persist records in MySQL.';
        header('Location: appointment.php?saved=1');
        exit;
    } else {
        $cols = [];
        $placeholders = [];
        $types = '';
        $vals = [];

        $addField = static function (?string $colName, string $bindType, $val) use (&$cols, &$placeholders, &$types, &$vals): void {
            if ($colName !== null && !in_array($colName, $cols, true)) {
                $cols[] = $colName;
                $placeholders[] = '?';
                $types .= $bindType;
                $vals[] = $val;
            }
        };

        $purposeSummary = "Site Visit: {$propTitle} ({$clientName} · {$phone})";

        $addField($nameCol, 's', $clientName);
        $addField($phoneCol, 's', $phone);
        if ($propCol !== null) {
            $addField($propCol, 's', $propCol === 'purpose' ? $purposeSummary : $propTitle);
        }
        $addField($dateCol, 's', $visitDate !== '' ? $visitDate : date('Y-m-d'));
        $addField($timeCol, 's', $visitTime);
        if ($notesCol !== null) {
            $combinedNote = $notes !== '' ? $notes : $purposeSummary;
            $addField($notesCol, 's', $combinedNote);
        }

        // If table has relational NOT NULL foreign keys without defaults, resolve safe IDs
        if (pnApptHasCol($conn, 'appointments', 'client_id')) {
            $clientId = 0;
            if (pnApptHasTable($conn, 'clients')) {
                $cPhoneCol = pnApptFirstCol($conn, 'clients', ['phone', 'mobile', 'contact']);
                if ($cPhoneCol !== null) {
                    $cStmt = @$conn->prepare("SELECT id FROM clients WHERE `{$cPhoneCol}` = ? LIMIT 1");
                    if ($cStmt) {
                        $cStmt->bind_param("s", $phone);
                        $cStmt->execute();
                        $cRes = $cStmt->get_result();
                        if ($cRes && $cRow = $cRes->fetch_assoc()) {
                            $clientId = (int)$cRow['id'];
                        }
                        $cStmt->close();
                    }
                }
                if ($clientId <= 0) {
                    $fC = @$conn->query("SELECT id FROM clients ORDER BY id ASC LIMIT 1");
                    if ($fC && $rC = $fC->fetch_assoc()) {
                        $clientId = (int)$rC['id'];
                    }
                }
            }
            if ($clientId > 0) {
                $addField('client_id', 'i', $clientId);
            }
        }

        if (pnApptHasCol($conn, 'appointments', 'property_id')) {
            $propId = 0;
            if (pnApptHasTable($conn, 'properties')) {
                $pStmt = @$conn->prepare("SELECT id FROM properties WHERE title LIKE ? LIMIT 1");
                if ($pStmt) {
                    $like = '%' . $propTitle . '%';
                    $pStmt->bind_param("s", $like);
                    $pStmt->execute();
                    $pRes = $pStmt->get_result();
                    if ($pRes && $pRow = $pRes->fetch_assoc()) {
                        $propId = (int)$pRow['id'];
                    }
                    $pStmt->close();
                }
                if ($propId <= 0) {
                    $fP = @$conn->query("SELECT id FROM properties ORDER BY id DESC LIMIT 1");
                    if ($fP && $rP = $fP->fetch_assoc()) {
                        $propId = (int)$rP['id'];
                    }
                }
            }
            if ($propId > 0) {
                $addField('property_id', 'i', $propId);
            }
        }

        if (pnApptHasCol($conn, 'appointments', 'broker_id')) {
            $brokerId = 0;
            if (pnApptHasTable($conn, 'brokers')) {
                $fB = @$conn->query("SELECT id FROM brokers ORDER BY id ASC LIMIT 1");
                if ($fB && $rB = $fB->fetch_assoc()) {
                    $brokerId = (int)$rB['id'];
                }
            }
            if ($brokerId > 0) {
                $addField('broker_id', 'i', $brokerId);
            }
        }

        if ($statusCol !== null && !in_array($statusCol, $cols, true)) {
            $cols[] = $statusCol;
            $placeholders[] = "'Scheduled'";
        }

        if (!empty($cols)) {
            $colSql = implode(', ', array_map(static fn($c) => "`{$c}`", $cols));
            $valSql = implode(', ', $placeholders);
            $stmt = @$conn->prepare("INSERT INTO appointments ({$colSql}) VALUES ({$valSql})");
            if ($stmt) {
                if ($types !== '') {
                    $stmt->bind_param($types, ...$vals);
                }
                if ($stmt->execute()) {
                    $stmt->close();
                    $_SESSION['appt_flash_ok'] = 'Site-visit appointment scheduled successfully!';
                    header('Location: appointment.php?saved=1');
                    exit;
                } else {
                    $err = 'Unable to save appointment: ' . (string)$stmt->error;
                }
                $stmt->close();
            } else {
                $err = 'Unable to prepare appointment query: ' . (string)$conn->error;
            }
        } else {
            $err = 'No matching columns found in `appointments` table.';
        }
    }
}

if (isset($_GET['saved']) && !empty($_SESSION['appt_flash_ok'])) {
    $msg = (string)$_SESSION['appt_flash_ok'];
    unset($_SESSION['appt_flash_ok']);
}

$appointments = [];
if ($conn && $hasApptTable) {
    $pkCol = pnApptFirstCol($conn, 'appointments', ['id', 'appointment_id']);
    $orderSql = $pkCol !== null ? " ORDER BY `{$pkCol}` DESC" : "";
    $res = @$conn->query("SELECT * FROM appointments{$orderSql} LIMIT 15");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $appointments[] = [
                'client_name'    => $row['client_name'] ?? ($row['name'] ?? 'Client'),
                'phone'          => $row['phone'] ?? ($row['client_phone'] ?? ''),
                'property_title' => $row['property_title'] ?? ($row['purpose'] ?? ''),
                'visit_date'     => $row['visit_date'] ?? ($row['appointment_date'] ?? ($row['date'] ?? '')),
                'visit_time'     => $row['visit_time'] ?? ($row['appointment_time'] ?? ($row['time'] ?? '')),
                'status'         => $row['status'] ?? 'Scheduled',
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Appointments | PrimeNest Realty</title>
  <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    body {
      font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #faf9f6;
      color: #0f172a;
      font-size: 0.94rem;
      font-weight: 400;
      line-height: 1.5;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .banner h1, .panel h2, th {
      font-weight: 400 !important;
      letter-spacing: -0.01em;
    }

    a { text-decoration: none; color: inherit; }
    button, input, select, textarea { font-family: inherit; }

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid rgba(197, 155, 39, 0.25);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .topbar-inner {
      width: 100%;
      padding: 9px clamp(16px, 3vw, 40px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }
    .brand-left { display: flex; align-items: center; gap: 8px; }
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 11px;
      border-radius: 999px;
      border: 1px solid rgba(197, 155, 39, 0.35);
      background: #faf9f6;
      color: #0b192c;
      font-size: 0.78rem;
      font-weight: 400;
      cursor: pointer;
    }
    .back-btn:hover { background: #0b192c; color: #ffffff; }
    .brand-logo { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 20px; color: #0b192c; line-height: 1.05; }
    .brand-logo span { display: block; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 8.5px; letter-spacing: 1.8px; color: #9a7414; }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      font-size: 0.82rem;
      font-weight: 400;
      color: #13294b;
    }
    .nav-links a { padding: 4px 9px; border-radius: 8px; }
    .nav-links a:hover, .nav-links a.active { color: #9a7414; background: rgba(197, 155, 39, 0.14); }

    .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 0.78rem; font-weight: 400; }
    .btn-logout { background: #fee2e2; color: #991b1b; padding: 6px 12px; border-radius: 8px; font-weight: 400; }

    .banner {
      background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                  linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
      color: #ffffff;
      padding: 18px clamp(16px, 3vw, 40px);
      border-bottom: 3px solid #c59b27;
    }
    .banner h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: clamp(20px, 2.2vw, 25px); margin-bottom: 3px; }
    .banner p { color: #e2e8f0; font-size: 0.84rem; font-weight: 400; }

    .wrap { flex: 1; width: 100%; padding: 18px clamp(16px, 3vw, 40px) 32px; }

    .split {
      display: grid;
      grid-template-columns: 1fr 1.3fr;
      gap: 18px;
      align-items: start;
    }
    .panel {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px;
      padding: 16px 18px;
      box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
    }
    .panel h2 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.15rem; color: #0b192c; margin-bottom: 12px; }
    .field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 11px; }
    .field label { font-size: 0.78rem; color: #1e293b; }
    .field input, .field textarea {
      width: 100%;
      padding: 8px 11px;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      font-size: 0.82rem;
      font-weight: 400;
      background: #fdfcfb;
      color: #0f172a;
    }
    .field input:focus, .field textarea:focus {
      outline: none;
      border-color: #c59b27;
      background: #ffffff;
      box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
    }
    .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 11px; }
    .submit-btn {
      width: 100%;
      padding: 9px 16px;
      border: 1px solid rgba(224, 186, 76, 0.45);
      border-radius: 9px;
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      color: #ffffff;
      font-size: 0.82rem;
      font-weight: 400;
      cursor: pointer;
    }
    .submit-btn:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); }

    .alert-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; }
    .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; }

    table { width: 100%; border-collapse: collapse; font-size: 0.82rem; font-weight: 400; }
    th, td { padding: 9px 11px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    th { background: #0b192c; color: #ffffff; font-size: 0.78rem; }
    tbody tr:hover { background: #faf9f6; }

    @media (max-width: 900px) { .split { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
        <a href="../index.php" class="back-btn">🏠 Home</a>
        <a href="../index.php" class="brand-logo" title="Go to Home Page">PrimeNest<span>BROKER PORTAL</span></a>
      </div>

      <nav class="nav-links">
        <a href="../broker/dashboard.php">Dashboard</a>
        <a href="properties.php">Listings</a>
        <a href="enquires.php">Leads</a>
        <a href="appointment.php" class="active">Site Visits</a>
        <a href="../broker/dashboard.php?tab=property">+ Post Property</a>
        <a href="../broker/dashboard.php?tab=blog">+ Add Blog</a>
      </nav>

      <div class="nav-right">
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Site-Visit Appointments</h1>
    <p>Schedule and track property visits for clients and prospective buyers.</p>
  </section>

  <main class="wrap">
    <?php if ($msg !== ''): ?><div class="alert-ok">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert-err">⚠ <?= e($err) ?></div><?php endif; ?>

    <div class="split">
      <div class="panel">
        <h2>Schedule Appointment</h2>
        <form method="POST">
          <div class="field">
            <label>Client Name *</label>
            <input type="text" name="client_name" value="<?= e($clientName) ?>" placeholder="Client full name" required />
          </div>
          <div class="field">
            <label>Phone Number *</label>
            <input type="text" name="phone" value="<?= e($phone) ?>" placeholder="+91 96383 50798" required />
          </div>
          <div class="field">
            <label>Property / Project *</label>
            <input type="text" name="property_title" value="<?= e($propTitle) ?>" placeholder="e.g. 3 BHK Villa in Vesu" required />
          </div>
          <div class="row-2">
            <div class="field">
              <label>Visit Date</label>
              <input type="date" name="visit_date" value="<?= e($visitDate) ?>" />
            </div>
            <div class="field">
              <label>Visit Time</label>
              <input type="time" name="visit_time" value="<?= e($visitTime) ?>" />
            </div>
          </div>
          <div class="field">
            <label>Notes</label>
            <textarea name="notes" rows="3" placeholder="Meeting point or client preference..."><?= e($notes) ?></textarea>
          </div>
          <button type="submit" class="submit-btn">Save Appointment →</button>
        </form>
      </div>

      <div class="panel">
        <h2>Scheduled Appointments</h2>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr>
                <th>Client</th>
                <th>Phone</th>
                <th>Property</th>
                <th>Date &amp; Time</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($appointments) > 0): ?>
                <?php foreach ($appointments as $a): ?>
                  <tr>
                    <td><?= e($a['client_name'] ?? '') ?></td>
                    <td><?= e($a['phone'] ?? '') ?></td>
                    <td><?= e($a['property_title'] ?? '') ?></td>
                    <td><?= e($a['visit_date'] ?? '') ?> <?= e($a['visit_time'] ?? '') ?></td>
                    <td><?= e(ucfirst((string)($a['status'] ?? 'Scheduled'))) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5">No appointments listed yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

  <?php
  $showConnectBanner = false;
  if (file_exists(__DIR__ . '/../includes/footer.php')) {
      include __DIR__ . '/../includes/footer.php';
  } elseif (file_exists(__DIR__ . '/../components/footer.php')) {
      include __DIR__ . '/../components/footer.php';
  }
  ?>
</body>
</html>