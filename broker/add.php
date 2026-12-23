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

$msg = '';
$err = '';

$name  = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$city  = trim($_POST['city'] ?? 'Surat');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($name === '' || $phone === '') {
        $err = 'Please enter Broker Name and Phone Number.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } else {
        $chk = @$conn->query("SHOW TABLES LIKE 'brokers'");
        if (!$chk || $chk->num_rows === 0) {
            $err = 'The `brokers` table does not exist in the database yet.';
        } else {
            $hasUserId = false;
            $colChk = @$conn->query("SHOW COLUMNS FROM `brokers` LIKE 'user_id'");
            if ($colChk && $colChk->num_rows > 0) {
                $hasUserId = true;
            }

            if ($hasUserId) {
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $err = 'Please enter a valid Email Address for the broker account.';
                } else {
                    $conn->begin_transaction();
                    try {
                        $userId = 0;
                        $findU = $conn->prepare("SELECT id, role FROM users WHERE email = ? LIMIT 1");
                        if ($findU) {
                            $findU->bind_param("s", $email);
                            $findU->execute();
                            $uRes = $findU->get_result();
                            $existingU = $uRes ? $uRes->fetch_assoc() : null;
                            $findU->close();

                            if ($existingU) {
                                $userId = (int)$existingU['id'];
                            }
                        }

                        if ($userId <= 0) {
                            $defaultHash = password_hash('Broker@123', PASSWORD_DEFAULT);
                            $insU = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'broker', 'active')");
                            if (!$insU) {
                                throw new Exception("Unable to prepare user account.");
                            }
                            $insU->bind_param("sss", $name, $email, $defaultHash);
                            if (!$insU->execute()) {
                                $insU->close();
                                throw new Exception("Unable to create broker user account.");
                            }
                            $userId = (int)$conn->insert_id;
                            $insU->close();
                        }

                        $chkDup = $conn->prepare("SELECT id FROM brokers WHERE user_id = ? LIMIT 1");
                        if ($chkDup) {
                            $chkDup->bind_param("i", $userId);
                            $chkDup->execute();
                            if ($chkDup->get_result()->num_rows > 0) {
                                $chkDup->close();
                                throw new Exception("A broker profile with this email already exists.");
                            }
                            $chkDup->close();
                        }

                        $insB = $conn->prepare("INSERT INTO brokers (user_id, phone, city) VALUES (?, ?, ?)");
                        if (!$insB) {
                            throw new Exception("Unable to prepare broker profile.");
                        }
                        $insB->bind_param("iss", $userId, $phone, $city);
                        if (!$insB->execute()) {
                            $insB->close();
                            throw new Exception("Unable to add broker profile.");
                        }
                        $insB->close();

                        $conn->commit();
                        $msg = 'Broker added successfully! (Default login password: Broker@123)';
                        $name = $phone = $email = '';
                        $city = 'Surat';
                    } catch (Throwable $ex) {
                        $conn->rollback();
                        $err = $ex->getMessage();
                    }
                }
            } else {
                $stmt = @$conn->prepare("INSERT INTO brokers (name, phone, email, city) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("ssss", $name, $phone, $email, $city);
                    if ($stmt->execute()) {
                        $msg = 'Broker added successfully!';
                        $name = $phone = $email = '';
                        $city = 'Surat';
                    } else {
                        $err = 'Unable to add broker: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $err = 'Unable to prepare statement.';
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
  <title>Add Broker | PrimeNest Realty</title>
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
    .btn-outline { background: #ffffff; color: #0b192c; border: 1px solid #cbd5e1; padding: 7px 14px; border-radius: 8px; font-weight: 500; }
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
    <h1>Add Broker</h1>
    <p>Register a new broker or partner profile under PrimeNest Realty.</p>
  </section>

  <main class="wrap">
    <?php if ($msg !== ''): ?><div class="alert-ok">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert-err">⚠ <?= e($err) ?></div><?php endif; ?>

    <div class="form-card">
      <form method="POST">
        <div class="grid-2">
          <div class="field">
            <label>Broker Name *</label>
            <input type="text" name="name" value="<?= e($name) ?>" placeholder="Full name" required />
          </div>
          <div class="field">
            <label>Phone Number *</label>
            <input type="text" name="phone" value="<?= e($phone) ?>" placeholder="+91 96383 50798" required />
          </div>
          <div class="field">
            <label>Email Address *</label>
            <input type="email" name="email" value="<?= e($email) ?>" placeholder="broker@example.com" required />
          </div>
          <div class="field">
            <label>City / Area</label>
            <input type="text" name="city" value="<?= e($city) ?>" placeholder="Surat" />
          </div>
        </div>
        <div class="actions">
          <button type="submit" class="submit-btn">Save Broker →</button>
          <a href="index.php" class="cancel-btn">Cancel</a>
        </div>
      </form>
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