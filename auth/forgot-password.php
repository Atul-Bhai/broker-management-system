<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}
if (file_exists(__DIR__ . '/../includes/pn_layout.php')) {
    require_once __DIR__ . '/../includes/pn_layout.php';
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';

$msg = '';
$err = '';
$resetLink = '';
$emailInput = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($emailInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid registered email address.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } else {
        $stmt = @$conn->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $emailInput);
            $stmt->execute();
            $res = $stmt->get_result();
            $user = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            if ($user) {
                $token   = bin2hex(random_bytes(24));
                $expires = date('Y-m-d H:i:s', time() + 3600);

                $colCheck = @$conn->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
                if ($colCheck && $colCheck->num_rows > 0) {
                    $upd = @$conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ? LIMIT 1");
                    if ($upd) {
                        $uid = (int)$user['id'];
                        $upd->bind_param("ssi", $token, $expires, $uid);
                        $upd->execute();
                        $upd->close();
                    }
                } else {
                    if (!isset($_SESSION['pn_pwd_resets']) || !is_array($_SESSION['pn_pwd_resets'])) {
                        $_SESSION['pn_pwd_resets'] = [];
                    }
                    $_SESSION['pn_pwd_resets'][$token] = [
                        'email'   => $user['email'],
                        'expires' => time() + 3600,
                    ];
                }

                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/broker-management-system/auth/forgot-password.php')), '/\\');
                $resetLink = $protocol . '://' . $host . $basePath . '/auth/reset-password.php?token=' . urlencode($token);

                $msg = 'Password reset link generated for ' . (string)$user['email'] . '. Use the link below to set a new password.';
            } else {
                $err = 'No account found with this email address.';
            }
        } else {
            $err = 'Unable to process password reset request right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Forgot Password | PrimeNest Realty</title>
  <?php if (function_exists('pn_render_head_assets')) { pn_render_head_assets(); } ?>
  <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
  <style>
    html {
      font-size: 18px;
    }
    body {
      font-size: 1.05rem;
      line-height: 1.65;
      background: #faf9f6;
      color: #0f172a;
    }
    .auth-wrap {
      min-height: calc(100vh - 150px);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px clamp(18px, 3.5vw, 48px);
    }
    .auth-card {
      width: 100%;
      max-width: 500px;
      background: #ffffff;
      border: 1px solid rgba(197, 155, 39, 0.3);
      border-top: 4px solid #c59b27;
      border-radius: 18px;
      padding: clamp(26px, 3.5vw, 38px);
      box-shadow: 0 18px 44px rgba(11, 25, 44, 0.09);
    }
    .auth-badge {
      display: inline-block;
      background: rgba(197, 155, 39, 0.14);
      color: #9a7414;
      border: 1px solid rgba(197, 155, 39, 0.35);
      font-size: 0.86rem;
      font-weight: 800;
      padding: 6px 14px;
      border-radius: 999px;
      margin-bottom: 14px;
      text-transform: uppercase;
      letter-spacing: 0.8px;
    }
    .auth-card h1 {
      font-family: 'Cormorant Garamond', Georgia, serif;
      font-size: 2.2rem;
      font-weight: 800;
      color: #0b192c;
      margin-bottom: 6px;
    }
    .auth-card p.sub {
      color: #475569;
      font-size: 1.02rem;
      margin-bottom: 24px;
    }
    .reset-box {
      background: #faf9f6;
      border: 1px dashed #c59b27;
      border-radius: 12px;
      padding: 16px;
      margin-bottom: 20px;
      font-size: 0.96rem;
      word-break: break-all;
    }
    .reset-box a {
      color: #0b192c;
      font-weight: 700;
      text-decoration: underline;
    }
    .auth-links {
      margin-top: 20px;
      padding-top: 16px;
      border-top: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      font-size: 0.98rem;
      color: #475569;
    }
    .auth-links a {
      color: #0b192c;
      font-weight: 700;
    }
    .auth-links a:hover {
      color: #9a7414;
    }
  </style>
</head>
<body>
  <?php if (function_exists('pn_render_header')) { pn_render_header('login'); } ?>

  <main class="auth-wrap">
    <div class="auth-card">
      <div class="auth-badge">Account Recovery</div>
      <h1>Forgot Password</h1>
      <p class="sub">Enter your registered email to reset your PrimeNest Realty account password.</p>

      <?php if ($msg !== ''): ?>
        <div class="pn-alert-ok">✓ <?= e($msg) ?></div>
      <?php endif; ?>

      <?php if ($err !== ''): ?>
        <div class="pn-alert-err">⚠ <?= e($err) ?></div>
      <?php endif; ?>

      <?php if ($resetLink !== ''): ?>
        <div class="reset-box">
          <strong>Reset Link (Valid 1 Hour):</strong><br>
          <a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a>
        </div>
      <?php endif; ?>

      <form method="POST" action="forgot-password.php">
        <div class="pn-field">
          <label for="email">Registered Email Address</label>
          <input
            type="email"
            id="email"
            name="email"
            value="<?= e($emailInput) ?>"
            placeholder="name@example.com"
            required
          />
        </div>

        <button type="submit" class="pn-btn pn-btn-primary" style="width:100%;">Send Reset Link →</button>
      </form>

      <div class="auth-links">
        <a href="login.php">← Back to Login</a>
        <a href="signup.php">Create New Account</a>
      </div>
    </div>
  </main>

  <?php if (function_exists('pn_render_footer')) { pn_render_footer(); } ?>
</body>
</html>