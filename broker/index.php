<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261201';

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$brokers = [];
if ($conn) {
    try {
        $chk = @$conn->query("SHOW TABLES LIKE 'brokers'");
        if ($chk && $chk->num_rows > 0) {
            $hasUserId = false;
            $colChk = @$conn->query("SHOW COLUMNS FROM `brokers` LIKE 'user_id'");
            if ($colChk && $colChk->num_rows > 0) {
                $hasUserId = true;
            }

            if ($hasUserId) {
                $sql = "
                    SELECT
                        b.*,
                        COALESCE(u.name, 'Broker') AS resolved_name,
                        COALESCE(u.email, '-') AS resolved_email
                    FROM brokers b
                    LEFT JOIN users u ON b.user_id = u.id
                    ORDER BY b.id DESC
                ";
            } else {
                $sql = "SELECT * FROM brokers ORDER BY id DESC";
            }

            $res = @$conn->query($sql);
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $brokers[] = $row;
                }
            }
        }
    } catch (Throwable $err) {
        $brokers = [];
    }
}

$loggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
$sessRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if (!empty($_SESSION['admin_id']) || $sessRole === 'admin') {
    $dashUrl = '../admin/dashboard.php';
} elseif ($sessRole === 'broker') {
    $dashUrl = 'dashboard.php';
} else {
    $dashUrl = '../index.php';
}

$alertMsg  = '';
$alertType = 'success';
if (!empty($_GET['success'])) {
    $map = [
        'broker_added'   => 'Broker added successfully.',
        'broker_updated' => 'Broker details updated successfully.',
        'broker_deleted' => 'Broker removed successfully.',
    ];
    $alertMsg = $map[$_GET['success']] ?? 'Action completed successfully.';
} elseif (!empty($_GET['error'])) {
    $alertType = 'error';
    $errMap = [
        'invalid_id'       => 'Invalid broker ID.',
        'broker_not_found' => 'Broker record not found.',
        'delete_failed'    => 'Unable to delete broker right now.',
    ];
    $alertMsg = $errMap[$_GET['error']] ?? 'Something went wrong.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Brokers | PrimeNest Realty</title>
  <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    body {
      font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #faf9f6;
      color: #0f172a;
      font-size: 0.96rem;
      font-weight: 400;
      line-height: 1.55;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    a { text-decoration: none; color: inherit; }
    button { font-family: inherit; }

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid rgba(197, 155, 39, 0.25);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .topbar-inner {
      width: 100%;
      padding: 11px clamp(16px, 3vw, 40px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .brand-left { display: flex; align-items: center; gap: 10px; }
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 6px 13px;
      border-radius: 999px;
      border: 1px solid rgba(197, 155, 39, 0.35);
      background: #faf9f6;
      color: #0b192c;
      font-size: 0.84rem;
      font-weight: 500;
      cursor: pointer;
    }
    .back-btn:hover { background: #0b192c; color: #ffffff; }
    .brand-logo { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 22px; font-weight: 800; color: #0b192c; line-height: 1.05; }
    .brand-logo span { display: block; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 9px; letter-spacing: 2px; color: #9a7414; font-weight: 700; }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 14px;
      flex-wrap: wrap;
      font-size: 0.88rem;
      font-weight: 500;
      color: #13294b;
    }
    .nav-links a { padding: 5px 10px; border-radius: 8px; }
    .nav-links a:hover { color: #9a7414; background: rgba(197, 155, 39, 0.14); }

    .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 0.84rem; font-weight: 500; }
    .btn-navy {
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      border: 1px solid rgba(224, 186, 76, 0.45);
      color: #ffffff;
      padding: 7px 13px;
      border-radius: 8px;
      font-weight: 600;
    }
    .btn-navy:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); }
    .btn-outline { background: #ffffff; color: #0b192c; border: 1px solid #cbd5e1; padding: 7px 13px; border-radius: 8px; font-weight: 500; }
    .btn-outline:hover { border-color: #c59b27; color: #9a7414; }

    .banner {
      background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                  linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
      color: #ffffff;
      padding: 20px clamp(16px, 3vw, 40px);
      border-bottom: 3px solid #c59b27;
    }
    .banner h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: clamp(21px, 2.4vw, 27px); font-weight: 800; margin-bottom: 4px; }
    .banner p { color: #e2e8f0; font-size: 0.9rem; font-weight: 400; }

    .wrap { flex: 1; width: 100%; padding: 20px clamp(16px, 3vw, 40px) 36px; }

    .alert-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 11px 15px; border-radius: 9px; margin-bottom: 14px; font-weight: 600; font-size: 0.88rem; }
    .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; padding: 11px 15px; border-radius: 9px; margin-bottom: 14px; font-weight: 600; font-size: 0.88rem; }

    .panel {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      border-radius: 12px;
      padding: 18px 20px;
      box-shadow: 0 4px 14px rgba(11, 25, 44, 0.04);
    }
    .panel-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .panel-head h2 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.24rem; font-weight: 800; color: #0b192c; }

    table { width: 100%; border-collapse: collapse; font-size: 0.88rem; font-weight: 400; }
    th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    th { background: #0b192c; font-weight: 700; color: #ffffff; font-size: 0.82rem; }
    tbody tr:hover { background: #faf9f6; }

    .act-edit {
      display: inline-block;
      padding: 5px 11px;
      border-radius: 7px;
      background: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-weight: 600;
      font-size: 0.82rem;
      margin-right: 6px;
    }
    .act-del {
      display: inline-block;
      padding: 5px 11px;
      border-radius: 7px;
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #fecaca;
      font-weight: 600;
      font-size: 0.82rem;
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
        <a href="../index.php" class="brand-logo" title="Go to Home Page">PrimeNest<span>REALTY</span></a>
      </div>

      <nav class="nav-links">
        <a href="../index.php">Home</a>
        <a href="../properties.php">Properties</a>
        <a href="../blogs.php">Blogs</a>
        <a href="../about.php">About</a>
        <a href="../contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="add.php" class="btn-navy">+ Add Broker</a>
        <?php if ($loggedIn): ?>
          <a href="<?= e($dashUrl) ?>" class="btn-outline">Dashboard</a>
        <?php else: ?>
          <a href="../auth/login.php" class="btn-outline">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Brokers Directory</h1>
    <p>Manage registered brokers and partner contacts on PrimeNest Realty.</p>
  </section>

  <main class="wrap">
    <?php if ($alertMsg !== ''): ?>
      <div class="<?= $alertType === 'success' ? 'alert-ok' : 'alert-err' ?>">
        <?= $alertType === 'success' ? '✓ ' : '⚠ ' ?><?= e($alertMsg) ?>
      </div>
    <?php endif; ?>

    <div class="panel">
      <div class="panel-head">
        <h2>All Brokers (<?= count($brokers) ?>)</h2>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <a href="../index.php" class="btn-outline">← Home Page</a>
          <a href="add.php" class="btn-navy">+ Add New Broker</a>
        </div>
      </div>

      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Phone</th>
              <th>Email</th>
              <th>City / Area</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($brokers) > 0): ?>
              <?php foreach ($brokers as $b): ?>
                <?php
                $bId    = (int)($b['id'] ?? 0);
                $bName  = $b['resolved_name'] ?? ($b['name'] ?? ($b['broker_name'] ?? 'Broker'));
                $bEmail = $b['resolved_email'] ?? ($b['email'] ?? '-');
                ?>
                <tr>
                  <td>#<?= $bId ?></td>
                  <td><?= e($bName) ?></td>
                  <td><?= e($b['phone'] ?? ($b['mobile'] ?? '-')) ?></td>
                  <td><?= e($bEmail) ?></td>
                  <td><?= e($b['city'] ?? ($b['location'] ?? 'Surat')) ?></td>
                  <td>
                    <a href="edit.php?id=<?= $bId ?>" class="act-edit">Edit</a>
                    <a href="delete.php?id=<?= $bId ?>" class="act-del" onclick="return confirm('Are you sure you want to delete this broker?');">Delete</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6">No broker records found yet. Click "+ Add Broker" to create one.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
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