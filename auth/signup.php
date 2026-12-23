<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261202';

$msg = '';
$err = '';

$name  = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$role  = strtolower(trim($_POST['role'] ?? 'client'));
if ($role === 'user') {
    $role = 'client';
}
if (!in_array($role, ['client', 'broker'], true)) {
    $role = 'client';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $err = 'Please fill in your Name, Email, and Password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $err = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $err = 'Password and Confirm Password do not match.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } else {
        $check = @$conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $exists = false;
        if ($check) {
            $check->bind_param("s", $email);
            $check->execute();
            $res = $check->get_result();
            if ($res && $res->num_rows > 0) {
                $exists = true;
            }
            $check->close();
        }

        if ($exists) {
            $err = 'An account with this email already exists. Please log in.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $hasPhoneCol = false;
            $colCheck = @$conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
            if ($colCheck && $colCheck->num_rows > 0) {
                $hasPhoneCol = true;
            }

            $created = false;
            $newUserId = 0;

            if ($hasPhoneCol) {
                $ins = @$conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
                if ($ins) {
                    $ins->bind_param("sssss", $name, $email, $phone, $hash, $role);
                    if ($ins->execute()) {
                        $created = true;
                        $newUserId = (int)$conn->insert_id;
                    } else {
                        $err = 'Unable to create account: ' . e($ins->error);
                    }
                    $ins->close();
                }
            } else {
                $ins = @$conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                if ($ins) {
                    $ins->bind_param("ssss", $name, $email, $hash, $role);
                    if ($ins->execute()) {
                        $created = true;
                        $newUserId = (int)$conn->insert_id;
                    } else {
                        $err = 'Unable to create account: ' . e($ins->error);
                    }
                    $ins->close();
                }
            }

            if ($created) {
                session_regenerate_id(true);
                $_SESSION['user_id']   = $newUserId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = $role;
                $msg = 'Account created successfully! You can now log in or go to your dashboard.';
                $name = $email = $phone = '';
                $role = 'client';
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
  <title>Register | PrimeNest Realty</title>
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
    button, input, select { font-family: inherit; }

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

    .nav-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 0.86rem; font-weight: 400; }
    .login-pill { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #ffffff; padding: 7px 16px; border-radius: 999px; font-weight: 500; }

    .auth-main {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px clamp(16px, 3vw, 40px);
    }
    .auth-card {
      width: 100%;
      max-width: 460px;
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.12);
      border-top: 4px solid #c59b27;
      border-radius: 14px;
      padding: 24px 26px;
      box-shadow: 0 10px 26px rgba(11, 25, 44, 0.07);
    }
    .auth-card h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.8rem; font-weight: 700; color: #0b192c; margin-bottom: 4px; }
    .auth-card p.sub { font-size: 0.9rem; font-weight: 400; color: #475569; margin-bottom: 18px; }

    .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
    .field label { font-size: 0.86rem; font-weight: 400; color: #1e293b; }
    .field input, .field select {
      width: 100%;
      padding: 10px 13px;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      font-size: 0.92rem;
      font-weight: 400;
      color: #0f172a;
      background: #fdfcfb;
    }
    .field input:focus, .field select:focus {
      outline: none;
      border-color: #c59b27;
      background: #ffffff;
      box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
    }

    .submit-btn {
      width: 100%;
      padding: 10px 18px;
      border: 1px solid rgba(224, 186, 76, 0.4);
      border-radius: 9px;
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      color: #ffffff;
      font-size: 0.94rem;
      font-weight: 600;
      cursor: pointer;
    }
    .submit-btn:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); }

    .alert-ok {
      background: #dcfce7;
      color: #166534;
      border: 1px solid #86efac;
      padding: 10px 14px;
      border-radius: 9px;
      margin-bottom: 14px;
      font-weight: 400;
      font-size: 0.88rem;
    }
    .alert-err {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fca5a5;
      padding: 10px 14px;
      border-radius: 9px;
      margin-bottom: 14px;
      font-weight: 400;
      font-size: 0.88rem;
    }

    .auth-footer-links {
      margin-top: 16px;
      padding-top: 14px;
      border-top: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      font-size: 0.86rem;
      font-weight: 400;
      color: #475569;
    }
    .auth-footer-links a { color: #0b192c; font-weight: 400; }
    .auth-footer-links a:hover { color: #9a7414; }

    .footer {
      background: linear-gradient(180deg, #0b192c 0%, #071a3d 100%);
      color: #e2e8f0;
      border-top: 3px solid #c59b27;
      padding: 18px clamp(16px, 3vw, 40px);
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      font-size: 0.86rem;
      font-weight: 400;
    }
    .footer strong { font-weight: 600; }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
        <a href="../index.php" class="brand-logo">PrimeNest<span>REALTY</span></a>
      </div>

      <nav class="nav-links">
        <a href="../index.php">Home</a>
        <a href="../properties.php">Properties</a>
        <a href="../post-property.php">Post Property</a>
        <a href="../blogs.php">Blogs</a>
        <a href="../about.php">About</a>
        <a href="../contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="tel:919638350798">📞 +91 96383 50798</a>
        <a href="login.php" class="login-pill">Login</a>
      </div>
    </div>
  </header>

  <main class="auth-main">
    <div class="auth-card">
      <h1>Create Account</h1>
      <p class="sub">Register on PrimeNest Realty as a client or broker.</p>

      <?php if ($msg !== ''): ?>
        <div class="alert-ok">✓ <?= e($msg) ?></div>
      <?php endif; ?>
      <?php if ($err !== ''): ?>
        <div class="alert-err">⚠ <?= e($err) ?></div>
      <?php endif; ?>

      <form method="POST" action="signup.php">
        <div class="field">
          <label for="name">Full Name *</label>
          <input type="text" id="name" name="name" value="<?= e($name) ?>" placeholder="Your full name" required />
        </div>

        <div class="field">
          <label for="email">Email Address *</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="name@example.com" required />
        </div>

        <div class="field">
          <label for="phone">Phone Number</label>
          <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" placeholder="+91 96383 50798" />
        </div>

        <div class="field">
          <label for="role">Account Type</label>
          <select id="role" name="role">
            <option value="client" <?= $role === 'client' ? 'selected' : '' ?>>Client / Buyer / Tenant</option>
            <option value="broker" <?= $role === 'broker' ? 'selected' : '' ?>>Broker / Partner</option>
          </select>
        </div>

        <div class="field">
          <label for="password">Password *</label>
          <input type="password" id="password" name="password" placeholder="Minimum 6 characters" required minlength="6" />
        </div>

        <div class="field">
          <label for="confirm_password">Confirm Password *</label>
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" required minlength="6" />
        </div>

        <button type="submit" class="submit-btn">Register →</button>
      </form>

      <div class="auth-footer-links">
        <span>Already have an account?</span>
        <a href="login.php">Login Here</a>
      </div>
    </div>
  </main>

  <footer class="footer">
    <div><strong>PrimeNest Realty</strong> — Surat, Gujarat</div>
    <div>Atul Baghel (9638350798) · Sumit Sharma (8140189202) · Kanhaiya Patel (88662 57719)</div>
  </footer>
</body>
</html>