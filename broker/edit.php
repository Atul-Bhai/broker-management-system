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

$id  = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$msg = '';
$err = '';
$fatalErr = false;

$name   = '';
$phone  = '';
$email  = '';
$city   = 'Surat';
$userId = 0;
$hasUserId = false;

if ($id <= 0) {
    $err = 'Invalid broker ID.';
    $fatalErr = true;
} elseif (!$conn) {
    $err = 'Database connection is unavailable.';
    $fatalErr = true;
} else {
    $chk = @$conn->query("SHOW TABLES LIKE 'brokers'");
    if (!$chk || $chk->num_rows === 0) {
        $err = 'The `brokers` table does not exist in the database yet.';
        $fatalErr = true;
    } else {
        $colChk = @$conn->query("SHOW COLUMNS FROM `brokers` LIKE 'user_id'");
        if ($colChk && $colChk->num_rows > 0) {
            $hasUserId = true;
        }

        if ($hasUserId) {
            $sel = @$conn->prepare("
                SELECT b.user_id, b.phone, b.city, u.name, u.email
                FROM brokers b
                LEFT JOIN users u ON b.user_id = u.id
                WHERE b.id = ?
                LIMIT 1
            ");
        } else {
            $sel = @$conn->prepare("SELECT name, phone, email, city FROM brokers WHERE id = ? LIMIT 1");
        }

        if ($sel) {
            $sel->bind_param("i", $id);
            $sel->execute();
            $res = $sel->get_result();
            if ($res && $row = $res->fetch_assoc()) {
                $userId = (int)($row['user_id'] ?? 0);
                $name   = (string)($row['name'] ?? '');
                $phone  = (string)($row['phone'] ?? '');
                $email  = (string)($row['email'] ?? '');
                $city   = (string)($row['city'] ?? 'Surat');
            } else {
                $err = 'Broker record not found.';
                $fatalErr = true;
            }
            $sel->close();
        }

        if (!$fatalErr && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $name  = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $city  = trim($_POST['city'] ?? 'Surat');

            if ($name === '' || $phone === '') {
                $err = 'Please enter Broker Name and Phone Number.';
            } else {
                if ($hasUserId) {
                    $conn->begin_transaction();
                    try {
                        $updB = $conn->prepare("UPDATE brokers SET phone = ?, city = ? WHERE id = ?");
                        if (!$updB) {
                            throw new Exception("Unable to prepare broker update.");
                        }
                        $updB->bind_param("ssi", $phone, $city, $id);
                        if (!$updB->execute()) {
                            $updB->close();
                            throw new Exception("Unable to update broker.");
                        }
                        $updB->close();

                        if ($userId > 0) {
                            $updU = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                            if ($updU) {
                                $updU->bind_param("ssi", $name, $email, $userId);
                                $updU->execute();
                                $updU->close();
                            }
                        }

                        $conn->commit();
                        $msg = 'Broker details updated successfully!';
                    } catch (Throwable $ex) {
                        $conn->rollback();
                        $err = $ex->getMessage();
                    }
                } else {
                    $upd = @$conn->prepare("UPDATE brokers SET name = ?, phone = ?, email = ?, city = ? WHERE id = ?");
                    if ($upd) {
                        $upd->bind_param("ssssi", $name, $phone, $email, $city, $id);
                        if ($upd->execute()) {
                            $msg = 'Broker details updated successfully!';
                        } else {
                            $err = 'Unable to update broker: ' . $upd->error;
                        }
                        $upd->close();
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Broker | PrimeNest Realty</title>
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
    button, input { font-family: inherit; }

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
      font-size: 0.85rem;
      font-weight: 400;
      cursor: pointer;
    }
    .back-btn:hover { background: #0b192c; color: #ffffff; }
    .brand-logo { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 23px; font-weight: 700; color: #0b192c; line-height: 1.05; }
    .brand-logo span { display: block; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 9.5px; letter-spacing: 2px; color: #9a7414; font-weight: 500; }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      font-size: 0.9rem;
      font-weight: 400;
      color: #13294b;
    }
    .nav-links a { padding: 5px 10px; border-radius: 8px; }
    .nav-links a:hover { color: #9a7414; background: rgba(197, 155, 39, 0.14); }

    .nav-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 0.86rem; font-weight: 400; }
    .btn-outline { background: #ffffff; color: #0b192c; border: 1px solid #cbd5e1; padding: 7px 14px; border-radius: 8px; font-weight: 400; }
    .btn-outline:hover { border-color: #c59b27; color: #9a7414; }

    .banner {
      background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                  linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
      color: #ffffff;
      padding: 22px clamp(16px, 3vw, 40px);
      border-bottom: 3px solid #c59b27;
    }
    .banner h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: clamp(22px, 2.5vw, 28px); font-weight: 800; margin-bottom: 4px; }
    .banner p { color: #e2e8f0; font-size: 0.92rem; font-weight: 400; }

    .wrap { flex: 1; width: 100%; padding: 20px clamp(16px, 3vw, 40px) 36px; }

    .form-card {
      max-width: 720px;
      background: #ffffff;
      border: 1px solid rgba(197, 155, 39, 0.28);
      border-top: 4px solid #c59b27;
      border-radius: 14px;
      padding: 24px 26px;
      box-shadow: 0 8px 24px rgba(11, 25, 44, 0.06);
    }
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
    .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
    .field label { font-size: 0.86rem; font-weight: 400; color: #1e293b; }
    .field input {
      width: 100%;
      padding: 10px 13px;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      font-size: 0.92rem;
      font-weight: 400;
      background: #fdfcfb;
      color: #0f172a;
    }
    .field input:focus {
      outline: none;
      border-color: #c59b27;
      background: #ffffff;
      box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
    }
    .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 6px; }
    .submit-btn {
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      border: 1px solid rgba(224, 186, 76, 0.45);
      color: #ffffff;
      padding: 10px 20px;
      border-radius: 9px;
      font-size: 0.94rem;
      font-weight: 600;
      cursor: pointer;
    }
    .submit-btn:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); }
    .cancel-btn {
      background: #e2e8f0;
      color: #0b192c;
      padding: 10px 18px;
      border-radius: 9px;
      font-size: 0.92rem;
      font-weight: 400;
    }
    .alert-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 11px 15px; border-radius: 9px; margin-bottom: 14px; font-weight: 400; max-width: 720px; font-size: 0.9rem; }
    .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; padding: 11px 15px; border-radius: 9px; margin-bottom: 14px; font-weight: 400; max-width: 720px; font-size: 0.9rem; }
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
        <a href="../index.php" class="btn-outline">Home Page</a>
        <a href="index.php" class="btn-outline">All Brokers</a>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Edit Broker</h1>
    <p>Update broker details for record #<?= $id ?>.</p>
  </section>

  <main class="wrap">
    <?php if ($msg !== ''): ?><div class="alert-ok">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert-err">⚠ <?= e($err) ?></div><?php endif; ?>

    <?php if (!$fatalErr): ?>
      <div class="form-card">
        <form method="POST">
          <input type="hidden" name="id" value="<?= $id ?>" />
          <div class="grid-2">
            <div class="field">
              <label>Broker Name *</label>
              <input type="text" name="name" value="<?= e($name) ?>" required />
            </div>
            <div class="field">
              <label>Phone Number *</label>
              <input type="text" name="phone" value="<?= e($phone) ?>" required />
            </div>
            <div class="field">
              <label>Email Address</label>
              <input type="email" name="email" value="<?= e($email) ?>" />
            </div>
            <div class="field">
              <label>City / Area</label>
              <input type="text" name="city" value="<?= e($city) ?>" />
            </div>
          </div>
          <div class="actions">
            <button type="submit" class="submit-btn">Update Broker →</button>
            <a href="index.php" class="cancel-btn">Cancel</a>
          </div>
        </form>
      </div>
    <?php endif; ?>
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