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

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$msg = '';
$err = '';
$targetEmail = '';

$hasDbTokenCols = false;
if ($conn) {
    $colCheck = @$conn->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
    if ($colCheck && $colCheck->num_rows > 0) {
        $hasDbTokenCols = true;
    }
}

if ($token === '') {
    $err = 'Invalid or missing password reset token.';
} elseif ($hasDbTokenCols && $conn) {
    $stmt = @$conn->prepare("SELECT id, email, reset_expires FROM users WHERE reset_token = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            $err = 'Reset token is invalid or already used.';
        } elseif (!empty($row['reset_expires']) && strtotime((string)$row['reset_expires']) < time()) {
            $err = 'This reset link has expired. Please request a new one.';
        } else {
            $targetEmail = (string)$row['email'];
        }
    }
} else {
    $sessionTokens = $_SESSION['pn_pwd_resets'] ?? [];
    if (!isset($sessionTokens[$token]) || (int)($sessionTokens[$token]['expires'] ?? 0) < time()) {
        $err = 'Reset session is missing or expired. Please request a new reset link.';
    } else {
        $targetEmail = (string)$sessionTokens[$token]['email'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err === '' && $targetEmail !== '') {
    $newPass     = (string)($_POST['password'] ?? '');
    $confirmPass = (string)($_POST['confirm_password'] ?? '');

    if (strlen($newPass) < 6) {
        $err = 'Password must be at least 6 characters long.';
    } elseif ($newPass !== $confirmPass) {
        $err = 'New password and confirm password do not match.';
    } elseif (!$conn) {
        $err = 'Database connection is unavailable.';
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        if ($hasDbTokenCols) {
            $upd = @$conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE email = ? LIMIT 1");
            if ($upd) {
                $upd->bind_param("ss", $hash, $targetEmail);
                if ($upd->execute()) {
                    $msg = 'Password updated successfully! You can now log in with your new password.';
                } else {
                    $err = 'Unable to update password.';
                }
                $upd->close();
            }
        } else {
            $upd = @$conn->prepare("UPDATE users SET password = ? WHERE email = ? LIMIT 1");
            if ($upd) {
                $upd->bind_param("ss", $hash, $targetEmail);
                if ($upd->execute()) {
                    unset($_SESSION['pn_pwd_resets'][$token]);
                    $msg = 'Password updated successfully! You can now log in with your new password.';
                } else {
                    $err = 'Unable to update password.';
                }
                $upd->close();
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
  <title>Reset Password | PrimeNest Realty</title>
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
    .auth-links {
      margin-top: 20px;
      padding-top: 16px;
      border-top: 1px solid #e2e8f0;
      font-size: 0.98rem;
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
      <h1>Set New Password</h1>
      <p class="sub"><?= $targetEmail !== '' ? 'Resetting password for ' . e($targetEmail) : 'Enter your new account password below.' ?></p>

      <?php if ($msg !== ''): ?>
        <div class="pn-alert-ok">✓ <?= e($msg) ?></div>
        <a href="login.php" class="pn-btn pn-btn-primary" style="width:100%;">Go to Login →</a>
      <?php endif; ?>

      <?php if ($err !== ''): ?>
        <div class="pn-alert-err">⚠ <?= e($err) ?></div>
        <div class="auth-links"><a href="forgot-password.php">← Request a New Reset Link</a></div>
      <?php elseif ($msg === ''): ?>
        <form method="POST" action="reset-password.php?token=<?= e(urlencode($token)) ?>">
          <input type="hidden" name="token" value="<?= e($token) ?>" />

          <div class="pn-field">
            <label for="password">New Password</label>
            <input type="password" id="password" name="password" placeholder="Minimum 6 characters" required minlength="6" />
          </div>

          <div class="pn-field">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" required minlength="6" />
          </div>

          <button type="submit" class="pn-btn pn-btn-primary" style="width:100%;">Update Password ✓</button>
        </form>

        <div class="auth-links">
          <a href="login.php">← Back to Login</a>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <?php if (function_exists('pn_render_footer')) { pn_render_footer(); } ?>
</body>
</html>