<?php
session_start();
require_once __DIR__ . '/config/database.php';
if (file_exists(__DIR__ . '/config/helpers.php')) {
    require_once __DIR__ . '/config/helpers.php';
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$cssPath = __DIR__ . '/assets/css/primenest-style.css';
$cssVer  = file_exists($cssPath) ? (string)filemtime($cssPath) : '20261202';

$msg = '';
$err = '';
$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$interest = trim($_POST['property_interest'] ?? '');
$subject  = trim($_POST['subject'] ?? '');
$message  = trim($_POST['message'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($fullName === '' || $phone === '' || $message === '') {
        $err = 'Please enter Full Name, Phone Number, and Message.';
    } else {
        $saved = false;
        if ($conn) {
            try {
                $chk = @$conn->query("SHOW TABLES LIKE 'enquiries'");
                if ($chk && $chk->num_rows > 0) {
                    $combinedNotes = ($subject !== '' ? "Subject: {$subject} | " : '') . $message;
                    $stmt = @$conn->prepare("INSERT INTO enquiries (client_name, phone, email, interest, notes, status) VALUES (?, ?, ?, ?, ?, 'Open')");
                    if ($stmt) {
                        $stmt->bind_param("sssss", $fullName, $phone, $email, $interest, $combinedNotes);
                        $saved = (bool)$stmt->execute();
                        $stmt->close();
                    }
                }
            } catch (Throwable $ex) {
                $saved = false;
            }
        }
        $_SESSION['contact_flash_ok'] = $saved
            ? 'Thank you! Your inquiry has been received and saved. Our team will contact you soon.'
            : 'Thank you! Your inquiry has been received. Our team will contact you soon.';
        header('Location: contact.php?sent=1');
        exit;
    }
}

if (isset($_GET['sent']) && !empty($_SESSION['contact_flash_ok'])) {
    $msg = (string)$_SESSION['contact_flash_ok'];
    unset($_SESSION['contact_flash_ok']);
}

$role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
$loggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
if (!empty($_SESSION['admin_id']) || $role === 'admin') {
    $dashUrl = 'admin/dashboard.php';
    $dashLabel = 'Admin Dashboard';
} elseif ($role === 'broker') {
    $dashUrl = 'broker/dashboard.php';
    $dashLabel = 'Broker Dashboard';
} else {
    $dashUrl = 'user/dashboard.php';
    $dashLabel = 'User Dashboard';
}
$mapsUrl  = 'https://www.google.com/maps/search/?api=1&query=Vesu+Dindoli+Surat+Gujarat+395007';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us | PrimeNest Realty</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #eef2f6;
      color: #0f172a;
      font-size: 0.94rem;
      font-weight: 400;
      line-height: 1.5;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    a { text-decoration: none; color: inherit; }
    button, input, select, textarea { font-family: inherit; }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .f-brand, .c-card h3, .box h2 {
      font-weight: 400 !important;
      letter-spacing: -0.01em;
    }

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .topbar-inner {
      width: 100%;
      padding: 9px clamp(14px, 2.5vw, 36px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: nowrap;
    }
    .brand-left { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 11px;
      border-radius: 999px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #0f172a;
      font-size: 0.78rem;
      font-weight: 400;
      cursor: pointer;
    }
    .back-btn:hover { background: #163a6d; color: #ffffff; border-color: #163a6d; }
    .brand-logo { font-size: 17px; font-weight: 400; color: #163a6d; line-height: 1.06; }
    .brand-logo span { display: block; font-size: 8.5px; letter-spacing: 1.5px; color: #b45309; font-weight: 400; }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 15px;
      font-size: 0.85rem;
      font-weight: 400;
      color: #334155;
    }
    .nav-links a { padding: 3px 2px; border-bottom: 2px solid transparent; white-space: nowrap; }
    .nav-links a:hover { color: #163a6d; }
    .nav-links a.active { color: #163a6d; font-weight: 400; border-bottom-color: #163a6d; }

    .nav-right { display: flex; align-items: center; gap: 8px; font-size: 0.78rem; flex-shrink: 0; white-space: nowrap; }
    .login-pill { background: #163a6d; color: #ffffff; padding: 5px 11px; border-radius: 6px; font-weight: 400; }
    .logout-pill { background: #dc2626; color: #ffffff; padding: 5px 10px; border-radius: 6px; font-weight: 400; }

    .menu-wrap { position: relative; }
    .menu-toggle {
      display: inline-flex;
      flex-direction: column;
      justify-content: center;
      gap: 4px;
      width: 36px;
      height: 32px;
      padding: 0 8px;
      border-radius: 6px;
      border: 1px solid #163a6d;
      background: #163a6d;
      cursor: pointer;
    }
    .menu-toggle span {
      display: block;
      width: 100%;
      height: 2px;
      background: #ffffff;
      border-radius: 2px;
    }
    .menu-toggle:hover { background: #1d324c; }

    .menu-dropdown {
      display: none;
      position: absolute;
      right: 0;
      top: calc(100% + 8px);
      min-width: 210px;
      background: #ffffff;
      color: #0f172a;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16);
      padding: 6px;
      z-index: 200;
    }
    .menu-dropdown.open { display: block; }
    .menu-dropdown a {
      display: block;
      padding: 7px 11px;
      border-radius: 6px;
      font-size: 0.82rem;
      font-weight: 400;
      color: #0f172a;
    }
    .menu-dropdown a:hover {
      background: #f1f5f9;
      color: #163a6d;
    }

    .banner {
      background: #163a6d;
      color: #ffffff;
      padding: 22px clamp(16px, 2.5vw, 36px);
      text-align: center;
      border-bottom: 3px solid #c59b27;
    }
    .banner h1 { font-size: clamp(18px, 1.8vw, 22px); font-weight: 400; margin-bottom: 4px; }
    .banner p { color: #dbeafe; font-size: 0.82rem; }

    .wrap { flex: 1; width: 100%; padding: 20px clamp(16px, 2.5vw, 36px) 40px; }

    .cards-4 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
      gap: 13px;
      margin-bottom: 18px;
    }
    .c-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 15px 13px;
      text-align: center;
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
      display: block;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    a.c-card:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(22, 58, 109, 0.09); border-color: #93c5fd; }
    .c-icon {
      width: 34px; height: 34px; margin: 0 auto 7px; border-radius: 50%;
      background: #eff6ff; color: #163a6d; display: grid; place-items: center; font-size: 14px;
    }
    .c-card h3 { font-size: 0.86rem; font-weight: 400; margin-bottom: 5px; color: #0f172a; }
    .c-lines { display: flex; flex-direction: column; gap: 3px; font-size: 0.77rem; color: #334155; margin-bottom: 5px; }
    .c-note { font-size: 0.7rem; color: #64748b; }

    .split {
      display: grid;
      grid-template-columns: 1.25fr 0.95fr;
      gap: 16px;
      align-items: start;
      margin-bottom: 16px;
    }
    .box {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 18px;
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
    }
    .box h2 { font-size: 0.96rem; font-weight: 400; margin-bottom: 12px; color: #163a6d; }
    .row-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 11px; }
    .field { display: flex; flex-direction: column; gap: 4px; margin-bottom: 11px; }
    .field label { font-size: 0.76rem; font-weight: 400; color: #1e293b; }
    .field input, .field select, .field textarea {
      width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.82rem;
    }
    .field textarea { min-height: 92px; resize: vertical; }
    .send-btn {
      width: 100%; padding: 9px; border: none; border-radius: 6px;
      background: #163a6d; color: #ffffff; font-size: 0.82rem; font-weight: 400; cursor: pointer;
    }
    .send-btn:hover { background: #0f294d; }

    .right-col { display: flex; flex-direction: column; gap: 13px; }
    .map-frame { width: 100%; height: 180px; border: 0; display: block; }
    .office-link { font-size: 0.8rem; color: #163a6d; font-weight: 400; text-decoration: underline; display: inline-block; }
    .office-link:hover { color: #b45309; }
    .q-btn {
      width: 100%; padding: 8px 11px; border-radius: 6px; font-size: 0.78rem; font-weight: 400;
      display: flex; align-items: center; justify-content: center; gap: 6px; margin-bottom: 7px;
    }
    .q-call { background: #163a6d; color: #ffffff; }
    .q-wa { background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; }

    .alert-ok { background: #dcfce7; color: #166534; padding: 9px 13px; border-radius: 7px; margin-bottom: 12px; font-weight: 400; font-size: 0.8rem; }
    .alert-err { background: #fee2e2; color: #991b1b; padding: 9px 13px; border-radius: 7px; margin-bottom: 12px; font-weight: 400; font-size: 0.8rem; }

    .connect-banner {
      width: 100%;
      background: #1e2022;
      color: #ffffff;
      text-align: center;
      padding: 30px clamp(16px, 2.5vw, 36px);
    }
    .connect-banner h2 { font-size: 1.08rem; font-weight: 400; margin-bottom: 6px; }
    .connect-banner p { color: #cbd5e1; font-size: 0.8rem; max-width: 700px; margin: 0 auto 12px; }
    .connect-btn {
      display: inline-block;
      background: #163a6d;
      color: #ffffff;
      border: 1px solid #3b82f6;
      padding: 7px 15px;
      border-radius: 7px;
      font-weight: 400;
      font-size: 0.78rem;
    }

    .rich-footer {
      width: 100%;
      background: #1a497d;
      color: #e2e8f0;
      padding: 28px clamp(16px, 3vw, 48px) 16px;
    }
    .footer-top {
      display: grid;
      grid-template-columns: 1.4fr 1fr;
      gap: 20px;
      padding-bottom: 16px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    }
    .f-brand { font-size: 17px; font-weight: 400; color: #ffffff; line-height: 1.08; }
    .f-brand span { display: block; font-size: 8.5px; letter-spacing: 1.6px; color: #facc15; font-weight: 400; margin-top: 2px; }
    .f-est { font-size: 0.66rem; color: #cbd5e1; margin: 6px 0 5px; letter-spacing: 1px; font-weight: 400; }
    .f-desc { font-size: 0.78rem; color: #e2e8f0; max-width: 450px; margin-bottom: 6px; }
    .f-addr { font-size: 0.76rem; color: #cbd5e1; }

    .f-contact h4 { font-size: 0.84rem; font-weight: 400; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
    .f-contact-list { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.78rem; }
    .f-contact-list a:hover { color: #facc15; }

    .footer-socials {
      display: flex;
      justify-content: center;
      gap: 18px;
      flex-wrap: wrap;
      padding: 12px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
      font-size: 0.76rem;
      font-weight: 400;
    }
    .footer-socials a:hover { color: #facc15; }

    .footer-cols {
      display: grid;
      grid-template-columns: repeat(3, minmax(150px, 1fr));
      gap: 18px;
      padding: 17px 0 14px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    }
    .footer-col h4 { font-size: 0.84rem; font-weight: 400; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
    .footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.76rem; color: #dbeafe; }
    .footer-col a:hover { color: #facc15; }

    .footer-copy {
      padding-top: 12px;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
      font-size: 0.74rem;
      color: #cbd5e1;
    }

    @media (max-width: 1024px) {
      .topbar-inner { flex-wrap: wrap; }
      .footer-top { grid-template-columns: 1fr; }
    }
    @media (max-width: 900px) { .split { grid-template-columns: 1fr; } }
    @media (max-width: 768px) {
      .footer-cols { grid-template-columns: 1fr; }
    }
  </style>
  <link rel="stylesheet" href="assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
        <a href="index.php" class="brand-logo" title="Go to Home Page">PrimeNest<span>REALTY</span></a>
      </div>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="index.php">Home</a>
        <a href="properties.php">Properties</a>
        <a href="blogs.php">Blogs</a>
        <a href="about.php">About</a>
        <a href="contact.php" class="active">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="tel:919638350798">📞 +91 96383 50798</a>
        <?php if ($loggedIn): ?>
          <div class="menu-wrap">
            <button type="button" class="menu-toggle" id="contactMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
              <span></span>
              <span></span>
              <span></span>
            </button>
            <div class="menu-dropdown" id="contactMenuDropdown">
              <a href="<?= e($dashUrl) ?>"><?= e($dashLabel) ?></a>
              <a href="user/properties.php">Client Properties</a>
              <a href="user/appointments.php">My Appointments</a>
              <a href="auth/logout.php">Logout</a>
            </div>
          </div>
          <a href="auth/logout.php" class="logout-pill">Logout</a>
        <?php else: ?>
          <a href="auth/login.php" class="login-pill">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <section class="banner">
    <h1>Contact Us</h1>
    <p>Get in touch with our real estate experts. We're here to help you find your perfect property.</p>
  </section>

  <main class="wrap">
    <?php if ($msg !== ''): ?><div class="alert-ok">✓ <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert-err">⚠ <?= e($err) ?></div><?php endif; ?>

    <div class="cards-4">
      <div class="c-card">
        <div class="c-icon">📞</div>
        <h3>Call Us</h3>
        <div class="c-lines">
          <a href="tel:919638350798">+91 9638350798 (Atul Baghel)</a>
          <a href="tel:918140189202">+91 8140189202 (Sumit Sharma)</a>
          <a href="tel:918866257719">+91 88662 57719 (Kanhaiya Patel)</a>
        </div>
        <div class="c-note">Available For Your Queries</div>
      </div>

      <div class="c-card">
        <div class="c-icon">✉</div>
        <h3>Email Us</h3>
        <div class="c-lines">
          <a href="mailto:contact@primenestrealty.in">contact@primenestrealty.in</a>
        </div>
        <div class="c-note">For Sales And General Inquiry</div>
      </div>

      <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener" class="c-card">
        <div class="c-icon">📍</div>
        <h3>Visit Us</h3>
        <div class="c-lines">
          <span>Vesu &amp; Dindoli, Surat</span>
          <span>Gujarat 395007</span>
        </div>
        <div class="c-note" style="color:#163a6d;">Open in Google Maps →</div>
      </a>

      <div class="c-card">
        <div class="c-icon">🕒</div>
        <h3>Office Hours</h3>
        <div class="c-lines">
          <span>Mon - Sat: 10:00 AM - 7:00 PM</span>
        </div>
        <div class="c-note">Always Here To Help</div>
      </div>
    </div>

    <div class="split">
      <div class="box">
        <h2>Send us a Message</h2>
        <form method="POST" action="contact.php">
          <div class="row-2">
            <div class="field">
              <label>Full Name *</label>
              <input type="text" name="full_name" value="<?= e($fullName) ?>" placeholder="Your full name" required />
            </div>
            <div class="field">
              <label>Email Address</label>
              <input type="email" name="email" value="<?= e($email) ?>" placeholder="your.email@example.com" />
            </div>
          </div>

          <div class="row-2">
            <div class="field">
              <label>Phone Number *</label>
              <input type="text" name="phone" value="<?= e($phone) ?>" placeholder="+91 96383 50798" required />
            </div>
            <div class="field">
              <label>Property Interest</label>
              <select name="property_interest">
                <option value="" <?= $interest === '' ? 'selected' : '' ?>>Select property type</option>
                <option value="Residential" <?= $interest === 'Residential' ? 'selected' : '' ?>>Residential</option>
                <option value="Commercial" <?= $interest === 'Commercial' ? 'selected' : '' ?>>Commercial</option>
                <option value="Plot / Land" <?= $interest === 'Plot / Land' ? 'selected' : '' ?>>Plot / Land</option>
                <option value="Rent / Lease" <?= $interest === 'Rent / Lease' ? 'selected' : '' ?>>Rent / Lease</option>
              </select>
            </div>
          </div>

          <div class="field">
            <label>Subject</label>
            <input type="text" name="subject" value="<?= e($subject) ?>" placeholder="What is this regarding?" />
          </div>

          <div class="field">
            <label>Message *</label>
            <textarea name="message" placeholder="Please provide details about your property requirements, budget, preferred locations, etc." required><?= e($message) ?></textarea>
          </div>

          <button type="submit" class="send-btn">✈ Send Message</button>
        </form>
      </div>

      <div class="right-col">
        <div class="box" style="padding:0; overflow:hidden;">
          <iframe
            class="map-frame"
            src="https://www.openstreetmap.org/export/embed.html?bbox=72.75%2C21.12%2C72.89%2C21.21&amp;layer=mapnik"
            loading="lazy"
            title="Surat Map">
          </iframe>
          <div style="padding:13px 16px;">
            <h3 style="font-size:0.86rem; font-weight:400; margin-bottom:3px; color:#0f172a;">Visit Our Office</h3>
            <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener" class="office-link">
              Vesu &amp; Dindoli, Surat, Gujarat — 395007 →
            </a>
          </div>
        </div>

        <div class="box">
          <h3 style="font-size:0.86rem; font-weight:400; margin-bottom:9px; color:#0f172a;">Quick Actions</h3>
          <a href="tel:919638350798" class="q-btn q-call">📞 Call Now: +91 96383 50798</a>
          <a href="https://wa.me/919638350798?text=Hi%20PrimeNest%20Realty%2C%20I%20want%20property%20details." target="_blank" rel="noopener" class="q-btn q-wa">💬 WhatsApp Chat</a>
        </div>
      </div>
    </div>
  </main>

  <section class="connect-banner">
    <h2>Connect With Us</h2>
    <p>If you're looking for trusted, high-value, well-managed real estate opportunities or want to collaborate for leasing &amp; property solutions — feel free to connect.</p>
    <a href="properties.php" class="connect-btn">Explore Properties →</a>
  </section>

  <footer class="rich-footer">
    <div class="footer-top">
      <div>
        <div class="f-brand">PrimeNest Realty<span>PROPERTY MANAGEMENT</span></div>
        <div class="f-est">SURAT · GUJARAT</div>
        <p class="f-desc">Premium residential and commercial real estate across Vesu, Adajan, Dindoli, and Piplod — guided by local market expertise.</p>
        <div class="f-addr">📍 <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener" style="text-decoration:underline;">Vesu &amp; Dindoli, Surat, Gujarat 395007</a></div>
      </div>

      <div class="f-contact">
        <h4>Contact</h4>
        <ul class="f-contact-list">
          <li><a href="tel:919638350798">📞 Atul Baghel: +91 96383 50798</a></li>
          <li><a href="tel:918140189202">📞 Sumit Sharma: +91 81401 89202</a></li>
          <li><a href="tel:918866257719">📞 Kanhaiya Patel: +91 88662 57719</a></li>
          <li><a href="mailto:contact@primenestrealty.in">✉ contact@primenestrealty.in</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-socials">
      <a href="contact.php">Facebook</a>
      <a href="contact.php">Instagram</a>
      <a href="contact.php">LinkedIn</a>
      <a href="contact.php">YouTube</a>
      <a href="https://wa.me/919638350798" target="_blank" rel="noopener">WhatsApp</a>
    </div>

    <div class="footer-cols">
      <div class="footer-col">
        <h4>Explore</h4>
        <ul>
          <li><a href="properties.php">2 BHK &amp; 3 BHK Apartments</a></li>
          <li><a href="properties.php">Villas &amp; Row Houses</a></li>
          <li><a href="properties.php">Office &amp; Commercial Spaces</a></li>
          <li><a href="properties.php">Buy Property in Surat</a></li>
          <li><a href="properties.php">Rent &amp; Lease in Surat</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Company</h4>
        <ul>
          <li><a href="about.php">About Us</a></li>
          <li><a href="properties.php">Projects</a></li>
          <li><a href="blogs.php">Blogs &amp; Market Guides</a></li>
          <li><a href="contact.php">Contact Us</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Resources</h4>
        <ul>
          <li><a href="properties.php?location=Vesu">Vesu Properties</a></li>
          <li><a href="properties.php?location=Adajan">Adajan Properties</a></li>
          <li><a href="properties.php?location=Dindoli">Dindoli Plots &amp; Homes</a></li>
          <li><a href="properties.php?location=Piplod">Piplod Commercial</a></li>
          <li><a href="auth/login.php">Broker / Admin Login</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-copy">
      <div>© <?= date('Y') ?> PrimeNest Realty, Surat. All rights reserved.</div>
      <div>Atul Baghel · Sumit Sharma · Kanhaiya Patel</div>
    </div>
  </footer>

  <script>
    (function () {
      var cBtn = document.getElementById('contactMenuBtn');
      var cMenu = document.getElementById('contactMenuDropdown');
      if (cBtn && cMenu) {
        cBtn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          var open = cMenu.classList.toggle('open');
          cBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function () {
          cMenu.classList.remove('open');
          cBtn.setAttribute('aria-expanded', 'false');
        });
      }

      document.querySelectorAll('a').forEach(function (link) {
        var txt = (link.textContent || '').trim().toLowerCase();
        var href = (link.getAttribute('href') || '').trim().toLowerCase();
        if (txt === 'about' || href === 'index.php#about' || href.endsWith('#about')) {
          link.setAttribute('href', 'about.php');
          link.addEventListener('click', function (ev) {
            ev.preventDefault();
            window.location.href = 'about.php';
          });
        }
      });
    })();
  </script>
</body>
</html>