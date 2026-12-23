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

$existingRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if (!empty($_SESSION['admin_id']) || (!empty($_SESSION['user_id']) && in_array($existingRole, ['broker', 'admin'], true))) {
    header('Location: dashboard.php');
    exit;
}

$err = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $err = 'Please enter both email and password.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } else {
        $stmt = @$conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();
            $user = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            $role = strtolower(trim((string)($user['role'] ?? '')));
            if (
                $user &&
                in_array($role, ['broker', 'admin'], true) &&
                (password_verify($password, (string)$user['password']) || hash_equals((string)$user['password'], $password))
            ) {
                session_regenerate_id(true);
                $_SESSION['user_id']   = (int)$user['id'];
                $_SESSION['user_name'] = (string)($user['name'] ?? 'Broker');
                $_SESSION['user_role'] = $role;
                if ($role === 'admin') {
                    $_SESSION['admin_id'] = (int)$user['id'];
                }
                header('Location: dashboard.php');
                exit;
            } else {
                $err = 'Invalid broker credentials.';
            }
        } else {
            $err = 'Unable to verify credentials right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Broker Login | PrimeNest Realty</title>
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
      font-size: 0.84rem;
      font-weight: 500;
      cursor: pointer;
    }
    .back-btn:hover { background: #0b192c; color: #ffffff; }
    .brand-logo { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 22px; font-weight: 800; color: #0b192c; line-height: 1.05; letter-spacing: -0.2px; }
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

    .nav-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 0.84rem; font-weight: 500; }
    .menu-wrap { position: relative; }
    .menu-toggle {
      display: inline-flex;
      flex-direction: column;
      justify-content: center;
      gap: 4px;
      width: 38px;
      height: 34px;
      padding: 0 8px;
      border-radius: 8px;
      border: 1px solid rgba(224, 186, 76, 0.45);
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      cursor: pointer;
    }
    .menu-toggle span {
      display: block;
      width: 100%;
      height: 2.2px;
      background: #ffffff;
      border-radius: 2px;
    }
    .menu-dropdown {
      display: none;
      position: absolute;
      right: 0;
      top: calc(100% + 8px);
      min-width: 210px;
      background: #ffffff;
      color: #0f172a;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      box-shadow: 0 12px 26px rgba(11, 25, 44, 0.16);
      padding: 6px;
      z-index: 200;
    }
    .menu-dropdown.open { display: block; }
    .menu-dropdown a {
      display: block;
      padding: 8px 12px;
      border-radius: 7px;
      font-size: 0.86rem;
      font-weight: 600;
      color: #0f172a;
    }
    .menu-dropdown a:hover { background: #faf9f6; color: #9a7414; }

    .auth-main {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px clamp(16px, 3vw, 40px);
    }
    .auth-card {
      width: 100%;
      max-width: 440px;
      background: #ffffff;
      border: 1px solid rgba(197, 155, 39, 0.3);
      border-top: 4px solid #c59b27;
      border-radius: 14px;
      padding: 24px 26px;
      box-shadow: 0 10px 26px rgba(11, 25, 44, 0.07);
    }
    .auth-badge {
      display: inline-block;
      background: rgba(197, 155, 39, 0.14);
      color: #9a7414;
      border: 1px solid rgba(197, 155, 39, 0.35);
      font-size: 0.74rem;
      font-weight: 700;
      padding: 4px 11px;
      border-radius: 999px;
      margin-bottom: 10px;
      text-transform: uppercase;
      letter-spacing: 0.8px;
    }
    .auth-card h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 1.6rem; font-weight: 800; color: #0b192c; margin-bottom: 4px; letter-spacing: -0.2px; }
    .auth-card p.sub { font-size: 0.9rem; font-weight: 400; color: #475569; margin-bottom: 18px; }

    .field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
    .field label { font-size: 0.84rem; font-weight: 600; color: #1e293b; }
    .field input {
      width: 100%;
      padding: 10px 13px;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      font-size: 0.92rem;
      font-weight: 400;
      color: #0f172a;
      background: #fdfcfb;
    }
    .field input:focus {
      outline: none;
      border-color: #c59b27;
      background: #ffffff;
      box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
    }

    .submit-btn {
      width: 100%;
      padding: 10px 18px;
      border: 1px solid rgba(224, 186, 76, 0.45);
      border-radius: 9px;
      background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
      color: #ffffff;
      font-size: 0.94rem;
      font-weight: 600;
      cursor: pointer;
    }
    .submit-btn:hover { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); }

    .alert-err {
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #fca5a5;
      padding: 10px 14px;
      border-radius: 9px;
      margin-bottom: 14px;
      font-weight: 600;
      font-size: 0.86rem;
    }

    .auth-foot {
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
      font-size: 0.84rem;
      color: #475569;
    }
    .auth-foot a { color: #0b192c; font-weight: 600; }
    .auth-foot a:hover { color: #9a7414; }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
        <a href="../index.php" class="brand-logo" title="Go to Home Page">PrimeNest<span>REALTY</span></a>
      </div>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="../index.php">Home</a>
        <a href="../properties.php">Properties</a>
        <a href="../blogs.php">Blogs</a>
        <a href="../about.php">About</a>
        <a href="../contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <div class="menu-wrap">
          <button type="button" class="menu-toggle" id="brokerLoginMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
          </button>
          <div class="menu-dropdown" id="brokerLoginMenuDropdown">
            <a href="../index.php">Home Page</a>
            <a href="dashboard.php">Broker Desk</a>
            <a href="../broker-panel/properties.php">Listings</a>
            <a href="../broker-panel/enquires.php">Leads</a>
            <a href="../broker-panel/appointment.php">Site Visits</a>
            <a href="../auth/login.php">General Login</a>
          </div>
        </div>
      </div>
    </div>
  </header>

  <main class="auth-main">
    <div class="auth-card">
      <div class="auth-badge">Broker Portal</div>
      <h1>Broker Sign In</h1>
      <p class="sub">Access your PrimeNest Realty broker desk, listings, and client leads.</p>

      <?php if ($err !== ''): ?>
        <div class="alert-err">⚠ <?= e($err) ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="field">
          <label for="email">Email Address *</label>
          <input id="email" type="email" name="email" value="<?= e($email) ?>" placeholder="broker@primenestrealty.in" required />
        </div>

        <div class="field">
          <label for="password">Password *</label>
          <input id="password" type="password" name="password" placeholder="Enter your password" required />
        </div>

        <button type="submit" class="submit-btn">Sign In to Broker Desk →</button>
      </form>

      <div class="auth-foot">
        <a href="../index.php">← Back to Home</a>
        <a href="../auth/login.php">Standard Login</a>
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

  <script>
    (function () {
      var btn = document.getElementById('brokerLoginMenuBtn');
      var menu = document.getElementById('brokerLoginMenuDropdown');
      if (!btn || !menu) return;
      btn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        var open = menu.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      document.addEventListener('click', function () {
        menu.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
      });
    })();
  </script>
</body>
</html>