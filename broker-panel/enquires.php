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
$email      = trim($_POST['email'] ?? '');
$interest   = trim($_POST['interest'] ?? 'Residential');
$notes      = trim($_POST['notes'] ?? '');

$hasEnqTable = false;
if ($conn) {
    $chk = @$conn->query("SHOW TABLES LIKE 'enquiries'");
    if ($chk && $chk->num_rows > 0) {
        $hasEnqTable = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($clientName === '' || $phone === '') {
        $err = 'Please enter Client Name and Phone Number.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } elseif (!$hasEnqTable) {
        $_SESSION['enq_flash_ok'] = 'Enquiry noted for ' . $clientName . ' (' . $phone . '). Create an `enquiries` table to store enquiries permanently in MySQL.';
        header('Location: enquires.php?saved=1');
        exit;
    } else {
        $stmt = @$conn->prepare("INSERT INTO enquiries (client_name, phone, email, interest, notes, status) VALUES (?, ?, ?, ?, ?, 'Open')");
        if ($stmt) {
            $stmt->bind_param("sssss", $clientName, $phone, $email, $interest, $notes);
            if ($stmt->execute()) {
                $stmt->close();
                $_SESSION['enq_flash_ok'] = 'Enquiry logged successfully!';
                header('Location: enquires.php?saved=1');
                exit;
            } else {
                $err = 'Unable to save enquiry: ' . (string)$stmt->error;
            }
            $stmt->close();
        }
    }
}

if (isset($_GET['saved']) && !empty($_SESSION['enq_flash_ok'])) {
    $msg = (string)$_SESSION['enq_flash_ok'];
    unset($_SESSION['enq_flash_ok']);
}

$enquiries = [];
if ($conn && $hasEnqTable) {
    $res = @$conn->query("SELECT * FROM enquiries ORDER BY id DESC LIMIT 15");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $enquiries[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Enquiries | PrimeNest Realty</title>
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
    .field input, .field select, .field textarea {
      width: 100%;
      padding: 8px 11px;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      font-size: 0.82rem;
      font-weight: 400;
      background: #fdfcfb;
      color: #0f172a;
    }
    .field input:focus, .field select:focus, .field textarea:focus {
      outline: none;
      border-color: #c59b27;
      background: #ffffff;
      box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
    }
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
        <a href="enquires.php" class="active">Leads</a>
        <a href="appointment.php">Site Visits</a>
        <a href="../broker/dashboard.php?tab=property">+ Post Property</a>
        <a href="../broker/dashboard.php?tab=blog">+ Add Blog</a>
      </nav>

      <div class="nav-right">
        <a href="../auth/logout.php" class="btn-logout">Logout</a>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Client Enquiries</h1>
    <p>Track incoming buyer, seller, tenant, and lease enquiries.</p>
  </section>

  <main class="wrap">
    <?php if ($msg !== ''): ?><div class="alert-ok">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert-err">⚠ <?= e($err) ?></div><?php endif; ?>

    <div class="split">
      <div class="panel">
        <h2>Log New Enquiry</h2>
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
            <label>Email Address</label>
            <input type="email" name="email" value="<?= e($email) ?>" placeholder="client@example.com" />
          </div>
          <div class="field">
            <label>Property Interest</label>
            <select name="interest">
              <option value="Residential" <?= $interest === 'Residential' ? 'selected' : '' ?>>Residential</option>
              <option value="Commercial" <?= $interest === 'Commercial' ? 'selected' : '' ?>>Commercial</option>
              <option value="Plot / Land" <?= $interest === 'Plot / Land' ? 'selected' : '' ?>>Plot / Land</option>
              <option value="Rent / Lease" <?= $interest === 'Rent / Lease' ? 'selected' : '' ?>>Rent / Lease</option>
            </select>
          </div>
          <div class="field">
            <label>Requirement Notes</label>
            <textarea name="notes" rows="3" placeholder="Budget, preferred locality, BHK, or lease duration..."><?= e($notes) ?></textarea>
          </div>
          <button type="submit" class="submit-btn">Save Enquiry →</button>
        </form>
      </div>

      <div class="panel">
        <h2>Recent Enquiries</h2>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr>
                <th>Client</th>
                <th>Phone</th>
                <th>Interest</th>
                <th>Notes</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($enquiries) > 0): ?>
                <?php foreach ($enquiries as $enq): ?>
                  <tr>
                    <td><?= e($enq['client_name'] ?? '') ?></td>
                    <td><?= e($enq['phone'] ?? '') ?></td>
                    <td><?= e($enq['interest'] ?? '') ?></td>
                    <td><?= e($enq['notes'] ?? '') ?></td>
                    <td><?= e($enq['status'] ?? 'Open') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5">No enquiries listed yet.</td>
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