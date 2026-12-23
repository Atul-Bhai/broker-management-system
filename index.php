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

$heroStats = [
    ['num' => '5+',    'label' => 'Years Experience'],
    ['num' => '1000+', 'label' => 'Happy Clients'],
    ['num' => '500+',  'label' => 'Properties Sold'],
];

$partners = [
    ['name' => 'PRIMENEST',    'sub' => 'ADVISORY'],
    ['name' => 'SURAT VALLEY', 'sub' => 'HOMES'],
    ['name' => 'MILESTONE',    'sub' => 'REALTY'],
    ['name' => 'RAGHUVIR',     'sub' => 'PROJECTS'],
    ['name' => 'SANGINI',      'sub' => 'GROUP'],
    ['name' => 'VESU DEVELOP', 'sub' => 'PARTNERS'],
];

$whyStats = [
    ['num' => '5+',    'label' => 'Years Experience'],
    ['num' => '1000+', 'label' => 'Happy Families'],
    ['num' => '500+',  'label' => 'Properties Sold'],
    ['num' => '50+',   'label' => 'Projects Completed'],
];

$stories = [
    [
        'name'  => 'Palak Shah',
        'role'  => 'CHARTERED ACCOUNTANT',
        'loc'   => 'VESU, SURAT',
        'quote' => 'I have known and worked with Atul Baghel and the PrimeNest Realty team for years. As a practising Chartered Accountant, I value having a dependable team to turn to for my own property needs and those of my clients across Surat.',
        'img'   => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=700&q=85',
        'badge' => 'gold',
    ],
    [
        'name'  => 'Mukund Chauhan',
        'role'  => 'ADVOCATE / GST CONSULTANT',
        'loc'   => 'VESU, SURAT',
        'quote' => 'PrimeNest Realty ke saath kaam karne ka experience bahut hi professional raha. Mujhe Vesu aur Althan side meri office property ko rent par dene aur documentation ke liye proper guidance aur transparent support mila.',
        'img'   => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=700&q=85',
        'badge' => 'navy',
    ],
    [
        'name'  => 'Nagendra Singh',
        'role'  => 'GENERAL MANAGER',
        'loc'   => 'PIPLOD, SURAT',
        'quote' => 'We were searching for a premium and spacious 4 BHK home in a prime location of Surat, and PrimeNest Realty helped us find the right property with complete site-visit coordination and smooth handover.',
        'img'   => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=700&q=85',
        'badge' => 'gold',
    ],
];

$solutions = [
    ['title' => 'Property Search',       'desc' => 'Find your dream property with our curated options and local guidance.', 'gold' => false],
    ['title' => 'Property Valuation',    'desc' => 'Get practical property valuations based on current market trends and location.', 'gold' => true],
    ['title' => 'Legal Documentation',   'desc' => 'Assistance with paperwork, agreement coordination, and documentation.', 'gold' => false],
    ['title' => 'Property Management',   'desc' => 'Organized property management support for owners, tenants, and investors.', 'gold' => false],
    ['title' => 'Investment Consulting', 'desc' => 'Clear guidance on residential, commercial, and plot investments.', 'gold' => false],
    ['title' => 'Home Loans',            'desc' => 'Support with home loan steps and connecting with lending options.', 'gold' => false],
];

$inqMsg = '';
$inqErr = '';
$fName = trim($_POST['full_name'] ?? '');
$fEmail = trim($_POST['email'] ?? '');
$fPhone = trim($_POST['phone'] ?? '');
$fInterest = trim($_POST['interest'] ?? '');
$fSubject = trim($_POST['subject'] ?? '');
$fMessage = trim($_POST['message'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['home_inquiry_submit'])) {
    if ($fName === '' || $fPhone === '' || $fMessage === '') {
        $inqErr = 'Please enter Full Name, Phone Number, and Message.';
    } else {
        $saved = false;
        if ($conn) {
            try {
                $chk = @$conn->query("SHOW TABLES LIKE 'enquiries'");
                if ($chk && $chk->num_rows > 0) {
                    $combinedNotes = ($fSubject !== '' ? "Subject: {$fSubject} | " : '') . $fMessage;
                    $stmt = @$conn->prepare("INSERT INTO enquiries (client_name, phone, email, interest, notes, status) VALUES (?, ?, ?, ?, ?, 'Open')");
                    if ($stmt) {
                        $stmt->bind_param("sssss", $fName, $fPhone, $fEmail, $fInterest, $combinedNotes);
                        $saved = (bool)$stmt->execute();
                        $stmt->close();
                    }
                }
            } catch (Throwable $ex) {
                $saved = false;
            }
        }
        if ($saved) {
            $inqMsg = 'Thank you! Your message has been submitted.';
        } else {
            $inqMsg = 'Thank you, ' . e($fName) . '! Your requirement has been received. You can also call +91 96383 50798.';
        }
        $fName = $fEmail = $fPhone = $fInterest = $fSubject = $fMessage = '';
    }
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PrimeNest Realty | Surat Real Estate &amp; Property Management</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; scroll-behavior: smooth; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #ffffff;
      color: #0f172a;
      font-size: 0.94rem;
      font-weight: 400;
      line-height: 1.5;
      min-height: 100vh;
      width: 100%;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
    }
    a { text-decoration: none; color: inherit; }
    button, input, select, textarea { font-family: inherit; }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .f-brand, .hero-title, .hero-sub, .sec-head h2, .partners-title, .why-left h2, .story-name, .info-card h3, .msg-card h3 {
      font-weight: 400 !important;
      letter-spacing: -0.01em;
    }

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      position: sticky;
      top: 0;
      z-index: 100;
      width: 100%;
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
    .brand-logo { font-size: 17px; color: #163a6d; line-height: 1.06; }
    .brand-logo span { display: block; font-size: 8.5px; letter-spacing: 1.5px; color: #b45309; }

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
    .nav-links a.active { color: #b45309; border-bottom-color: #b45309; }

    .nav-right { display: flex; align-items: center; gap: 8px; font-size: 0.78rem; color: #334155; flex-shrink: 0; white-space: nowrap; }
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

    .hero-wrap {
      width: 100%;
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
      padding: 26px clamp(16px, 2.5vw, 36px) 0;
    }
    .hero-grid {
      width: 100%;
      display: grid;
      grid-template-columns: 1.15fr 1fr;
      gap: 24px;
      align-items: center;
    }
    .hero-title {
      font-size: clamp(22px, 2.4vw, 30px);
      color: #163a6d;
      line-height: 1.16;
      margin-bottom: 8px;
    }
    .hero-sub {
      font-size: clamp(14px, 1.3vw, 17px);
      color: #c59b27;
      line-height: 1.3;
      margin-bottom: 15px;
    }
    .hero-cta {
      display: inline-block;
      background: #1d324c;
      color: #ffffff;
      padding: 8px 16px;
      border-radius: 7px;
      font-size: 0.8rem;
      margin-bottom: 18px;
      transition: transform 0.2s ease, background 0.2s ease;
    }
    .hero-cta:hover { background: #163a6d; transform: scale(1.02); }

    .hero-stats {
      display: grid;
      grid-template-columns: repeat(3, minmax(100px, 1fr));
      gap: 14px;
      padding-top: 6px;
    }
    .hero-stat-num { font-size: 1.15rem; color: #163a6d; line-height: 1.15; }
    .hero-stat-label { font-size: 0.76rem; color: #64748b; margin-top: 2px; }

    .hero-media {
      display: flex;
      justify-content: center;
      overflow: hidden;
      border-radius: 12px;
      box-shadow: 0 10px 26px rgba(15, 23, 42, 0.12);
      cursor: pointer;
      position: relative;
    }
    .hero-img {
      width: 100%;
      height: 280px;
      object-fit: cover;
      object-position: center;
      display: block;
      transition: transform 0.35s ease;
    }
    .hero-media:hover .hero-img { transform: scale(1.04); }
    .img-zoom-badge {
      position: absolute;
      bottom: 10px;
      right: 10px;
      background: rgba(15, 23, 42, 0.78);
      color: #ffffff;
      font-size: 0.68rem;
      padding: 3px 9px;
      border-radius: 999px;
      pointer-events: none;
    }

    .serving-strip {
      width: 100%;
      margin: 20px auto 0;
      padding: 10px 0 14px;
      border-top: 1px solid #e2e8f0;
      text-align: center;
      font-size: 0.8rem;
      color: #475569;
    }

    .sec-head { text-align: center; width: 100%; margin: 0 auto 18px; }
    .sec-head h2 {
      font-size: clamp(18px, 1.8vw, 22px);
      color: #163a6d;
      line-height: 1.22;
      margin-bottom: 4px;
    }
    .sec-head .gold-sub { font-size: 0.88rem; color: #c59b27; margin-bottom: 3px; }
    .sec-head p { font-size: 0.8rem; color: #64748b; }

    .req-section {
      width: 100%;
      background: #ffffff;
      padding: 32px clamp(16px, 2.5vw, 36px);
      border-bottom: 1px solid #e2e8f0;
    }
    .req-card {
      width: 100%;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 18px 18px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
    }

    .req-tabs {
      display: flex;
      justify-content: center;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 14px;
    }
    .req-tab {
      padding: 5px 13px;
      border-radius: 6px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #334155;
      font-size: 0.78rem;
      cursor: pointer;
    }
    .req-tab.active {
      background: #1d324c;
      color: #ffffff;
      border-color: #1d324c;
    }

    .req-form {
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr auto;
      gap: 9px;
      align-items: center;
    }
    .req-form input, .req-form select {
      width: 100%;
      padding: 8px 11px;
      border: 1px solid #cbd5e1;
      border-radius: 7px;
      font-size: 0.8rem;
      color: #0f172a;
      background: #ffffff;
    }
    .req-btn {
      background: #1d324c;
      color: #ffffff;
      border: none;
      padding: 8px 16px;
      border-radius: 7px;
      font-size: 0.8rem;
      cursor: pointer;
      white-space: nowrap;
    }
    .req-btn:hover { background: #163a6d; }
    .req-help {
      text-align: center;
      margin-top: 10px;
      font-size: 0.78rem;
      color: #475569;
    }
    .req-help a { color: #163a6d; }

    .partners-section {
      width: 100%;
      background: #f1f5f9;
      padding: 28px clamp(16px, 2.5vw, 36px);
      border-bottom: 1px solid #e2e8f0;
    }
    .partners-title {
      text-align: center;
      font-size: clamp(16px, 1.6vw, 20px);
      color: #163a6d;
      margin-bottom: 15px;
    }
    .partners-row {
      width: 100%;
      display: grid;
      grid-template-columns: repeat(6, minmax(120px, 1fr));
      gap: 11px;
    }
    .partner-pill {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 11px 9px;
      text-align: center;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .partner-pill strong { display: block; font-size: 0.8rem; color: #0f172a; letter-spacing: 0.4px; }
    .partner-pill span { display: block; font-size: 0.65rem; color: #64748b; margin-top: 2px; }

    .why-section {
      width: 100%;
      background: #ffffff;
      padding: 34px clamp(16px, 2.5vw, 36px);
      border-bottom: 1px solid #e2e8f0;
    }
    .why-grid {
      width: 100%;
      display: grid;
      grid-template-columns: 1.05fr 1fr;
      gap: 22px;
      align-items: start;
    }
    .why-left h2 {
      font-size: clamp(18px, 1.8vw, 22px);
      color: #163a6d;
      line-height: 1.22;
      margin-bottom: 8px;
    }
    .why-left p { color: #475569; font-size: 0.82rem; margin-bottom: 15px; }

    .mini-stats {
      display: grid;
      grid-template-columns: repeat(2, minmax(130px, 1fr));
      gap: 11px;
    }
    .mini-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 13px 11px;
      text-align: center;
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
    }
    .mini-card.dark { background: #1d324c; color: #ffffff; border-color: #1d324c; }
    .mini-icon {
      width: 28px;
      height: 28px;
      margin: 0 auto 5px;
      border-radius: 50%;
      background: #fef3c7;
      color: #b45309;
      font-size: 0.76rem;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .mini-card.dark .mini-icon { background: rgba(255,255,255,0.16); color: #ffffff; }
    .mini-num { font-size: 1.1rem; color: #163a6d; line-height: 1.15; }
    .mini-card.dark .mini-num { color: #ffffff; }
    .mini-lbl { font-size: 0.74rem; color: #64748b; margin-top: 2px; }
    .mini-card.dark .mini-lbl { color: #e2e8f0; }

    .why-right-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 6px 18px rgba(15, 23, 42, 0.05);
      cursor: pointer;
    }
    .why-photo-wrap { position: relative; overflow: hidden; }
    .why-photo { width: 100%; height: 210px; object-fit: cover; object-position: center; display: block; transition: transform 0.35s ease; }
    .why-right-card:hover .why-photo { transform: scale(1.03); }
    .why-callout {
      background: #eab308;
      color: #0f172a;
      padding: 10px 14px;
    }
    .why-callout strong { display: block; font-size: 0.9rem; }
    .why-callout span { font-size: 0.74rem; }
    .why-foot-note { padding: 10px 14px; font-size: 0.8rem; color: #334155; }

    .stories-section {
      width: 100%;
      background: #f8fafc;
      padding: 34px clamp(16px, 2.5vw, 36px);
      border-bottom: 1px solid #e2e8f0;
    }
    .stories-grid {
      width: 100%;
      margin: 18px auto 0;
      display: grid;
      grid-template-columns: repeat(3, minmax(230px, 1fr));
      gap: 16px;
    }
    .story-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 5px 16px rgba(15, 23, 42, 0.04);
      display: flex;
      flex-direction: column;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .story-card:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(15, 23, 42, 0.09); }
    .story-top {
      width: 100%;
      height: 185px;
      overflow: hidden;
      background: #e2e8f0;
    }
    .story-avatar {
      width: 100%;
      height: 100%;
      object-fit: cover;
      object-position: center 15%;
      display: block;
    }
    .quote-badge {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      background: #1d324c;
      color: #ffffff;
      font-size: 0.76rem;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: -14px auto 7px;
      position: relative;
      z-index: 2;
      box-shadow: 0 3px 8px rgba(15, 23, 42, 0.12);
    }
    .quote-badge.gold {
      background: #fef3c7;
      color: #b45309;
      border: 1px solid #fde68a;
    }
    .story-body { padding: 0 14px 16px; text-align: center; }
    .story-name { font-size: 0.9rem; color: #163a6d; margin-bottom: 2px; }
    .story-meta { font-size: 0.66rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 8px; }
    .story-quote { font-size: 0.78rem; color: #475569; font-style: italic; line-height: 1.44; }
    .story-tap-hint { display: inline-block; margin-top: 7px; font-size: 0.7rem; color: #b45309; }

    .story-modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.68);
      backdrop-filter: blur(4px);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      z-index: 9999;
    }
    .story-modal-backdrop.open { display: flex; }
    .story-modal-box {
      background: #ffffff;
      border-radius: 14px;
      max-width: 500px;
      width: 100%;
      overflow: hidden;
      box-shadow: 0 20px 44px rgba(15, 23, 42, 0.28);
      position: relative;
    }
    .story-modal-close {
      position: absolute;
      top: 10px;
      right: 10px;
      width: 28px;
      height: 28px;
      border-radius: 50%;
      border: none;
      background: rgba(255, 255, 255, 0.95);
      color: #0f172a;
      font-size: 1rem;
      cursor: pointer;
      z-index: 5;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.16);
    }
    .story-modal-img-wrap { width: 100%; height: 255px; background: #e2e8f0; }
    .story-modal-img { width: 100%; height: 100%; object-fit: cover; object-position: center 20%; display: block; }
    .story-modal-body { padding: 12px 20px 20px; text-align: center; }
    .modal-action-btn {
      display: inline-block;
      margin-top: 10px;
      background: #163a6d;
      color: #ffffff;
      padding: 7px 14px;
      border-radius: 7px;
      font-size: 0.76rem;
    }

    .sol-section {
      width: 100%;
      background: #f1f5f9;
      padding: 34px clamp(16px, 2.5vw, 36px);
      border-bottom: 1px solid #e2e8f0;
    }
    .sol-grid {
      width: 100%;
      margin: 18px auto 0;
      display: grid;
      grid-template-columns: repeat(3, minmax(220px, 1fr));
      gap: 15px;
    }
    .sol-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 16px 14px;
      text-align: center;
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
    }
    .sol-icon {
      width: 34px;
      height: 34px;
      margin: 0 auto 8px;
      border-radius: 50%;
      background: #fef3c7;
      color: #b45309;
      font-size: 0.8rem;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .sol-card.blue-icon .sol-icon { background: #1d324c; color: #ffffff; }
    .sol-card h3 { font-size: 0.88rem; color: #163a6d; margin-bottom: 5px; }
    .sol-card p { font-size: 0.78rem; color: #64748b; }

    .contact-section {
      width: 100%;
      background: #ffffff;
      padding: 34px clamp(16px, 2.5vw, 36px);
    }
    .contact-grid {
      width: 100%;
      margin: 18px auto 0;
      display: grid;
      grid-template-columns: 0.95fr 1.25fr;
      gap: 18px;
      align-items: start;
    }
    .info-card, .msg-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 18px;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    .info-card h3, .msg-card h3 { font-size: 0.94rem; color: #163a6d; margin-bottom: 12px; }
    .info-item { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; }
    .info-badge {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background: #1d324c;
      color: #ffffff;
      font-size: 0.74rem;
      display: flex;
      align-items: center;
      justify-content: center;
      flex: 0 0 30px;
    }
    .info-item strong { display: block; font-size: 0.8rem; color: #0f172a; }
    .info-item span, .info-item a { font-size: 0.78rem; color: #475569; }

    .form-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .f-group { margin-bottom: 10px; }
    .f-group label { display: block; font-size: 0.74rem; color: #334155; margin-bottom: 4px; }
    .f-group input, .f-group select, .f-group textarea {
      width: 100%;
      padding: 8px 11px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      font-size: 0.8rem;
      color: #0f172a;
      background: #ffffff;
    }
    .send-btn {
      width: 100%;
      background: #1d324c;
      color: #ffffff;
      border: none;
      padding: 9px 15px;
      border-radius: 7px;
      font-size: 0.8rem;
      cursor: pointer;
    }
    .send-btn:hover { background: #163a6d; }
    .alert-ok { background: #dcfce7; color: #166534; padding: 9px 12px; border-radius: 7px; margin-bottom: 10px; font-size: 0.78rem; }
    .alert-err { background: #fee2e2; color: #991b1b; padding: 9px 12px; border-radius: 7px; margin-bottom: 10px; font-size: 0.78rem; }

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
    .f-brand { font-size: 17px; color: #ffffff; line-height: 1.08; }
    .f-brand span { display: block; font-size: 8.5px; letter-spacing: 1.6px; color: #facc15; margin-top: 2px; }
    .f-est { font-size: 0.66rem; color: #cbd5e1; margin: 6px 0 5px; letter-spacing: 1px; }
    .f-desc { font-size: 0.78rem; color: #e2e8f0; max-width: 450px; margin-bottom: 6px; }
    .f-addr { font-size: 0.76rem; color: #cbd5e1; }

    .f-contact h4 { font-size: 0.84rem; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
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
    }
    .footer-socials a:hover { color: #facc15; }

    .footer-cols {
      display: grid;
      grid-template-columns: repeat(3, minmax(150px, 1fr));
      gap: 18px;
      padding: 17px 0 14px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    }
    .footer-col h4 { font-size: 0.84rem; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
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
      .hero-grid, .why-grid, .contact-grid, .footer-top { grid-template-columns: 1fr; }
      .partners-row { grid-template-columns: repeat(3, minmax(120px, 1fr)); }
      .req-form { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 768px) {
      .stories-grid, .sol-grid, .footer-cols { grid-template-columns: 1fr; }
      .req-form, .form-2 { grid-template-columns: 1fr; }
      .partners-row { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
    }
  </style>
  <link rel="stylesheet" href="assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
        <a href="index.php" class="brand-logo">PrimeNest<span>REALTY</span></a>
      </div>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="index.php" class="active">Home</a>
        <a href="properties.php">Properties</a>
        <a href="blogs.php">Blogs</a>
        <a href="about.php">About</a>
        <a href="contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="tel:919638350798">📞 +91 96383 50798</a>
        <?php if ($loggedIn): ?>
          <div class="menu-wrap">
            <button type="button" class="menu-toggle" id="homeMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
              <span></span>
              <span></span>
              <span></span>
            </button>
            <div class="menu-dropdown" id="homeMenuDropdown">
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

  <section class="hero-wrap">
    <div class="hero-grid">
      <div>
        <h1 class="hero-title">Premium Properties<br />in Surat</h1>
        <div class="hero-sub">Buy, Sell &amp; Lease with<br />Trusted Experts</div>
        <a href="properties.php" class="hero-cta">Explore Properties →</a>

        <div class="hero-stats">
          <?php foreach ($heroStats as $hs): ?>
            <div>
              <div class="hero-stat-num"><?= e($hs['num']) ?></div>
              <div class="hero-stat-label"><?= e($hs['label']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div
        class="hero-media pn-preview-trigger"
        data-title="Luxury Villas &amp; Premium Properties in Surat"
        data-meta="VESU · ADAJAN · PIPLOD · DINDOLI"
        data-desc="Explore verified 3 BHK, 4 BHK villas, apartments, and commercial spaces in Surat's prime residential &amp; business locations."
        data-img="https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=85"
        data-link="properties.php"
        data-link-text="Explore Properties →"
        data-badge="gold"
        title="Click to enlarge"
      >
        <img
          src="https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=85"
          alt="Luxury Villa &amp; Premium Properties in Surat"
          class="hero-img"
        />
        <span class="img-zoom-badge">🔍 Click to view</span>
      </div>
    </div>

    <div class="serving-strip">
      Serving Vesu, Adajan, Dindoli, Piplod &amp; across Surat — homes, offices, plots &amp; investment deals
    </div>
  </section>

  <section class="req-section">
    <div class="sec-head">
      <h2>Tell us your requirement</h2>
      <div class="gold-sub">We will find the best property for you</div>
      <p>Search from verified properties in Surat and surrounding areas</p>
    </div>

    <div class="req-card">
      <div class="req-tabs" id="reqTabs">
        <button type="button" class="req-tab active" data-type="Sale">Buy</button>
        <button type="button" class="req-tab" data-type="Rent">Rent</button>
        <button type="button" class="req-tab" data-type="Lease">Projects</button>
        <button type="button" class="req-tab" data-type="Sale">Land</button>
      </div>

      <form action="properties.php" method="GET" class="req-form">
        <input type="hidden" name="listing_type" id="reqListingType" value="Sale" />
        <input type="text" name="location" placeholder="Location (e.g. Vesu, Adajan, Dindoli)" />
        <select name="property_type">
          <option value="">Category</option>
          <option value="Residential">Residential</option>
          <option value="Commercial">Commercial</option>
          <option value="Plot/Land">Plot/Land</option>
        </select>
        <select name="budget">
          <option value="">₹ Budget</option>
          <option value="under-50l">Up to ₹50 Lac</option>
          <option value="50l-1cr">₹50 Lac – ₹1 Cr</option>
          <option value="1cr-plus">₹1 Cr+</option>
        </select>
        <button type="submit" class="req-btn">🔍 Search</button>
      </form>

      <div class="req-help">
        Need Help? Call Now <a href="tel:919638350798">+91 96383 50798</a>
      </div>
    </div>
  </section>

  <section class="partners-section">
    <div class="partners-title">Our Trusted Partners</div>
    <div class="partners-row">
      <?php foreach ($partners as $pt): ?>
        <div class="partner-pill">
          <strong><?= e($pt['name']) ?></strong>
          <span><?= e($pt['sub']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="why-section">
    <div class="why-grid">
      <div class="why-left">
        <h2>Why Choose<br />PrimeNest Realty?</h2>
        <p>With hands-on experience in the Surat real estate market, we build trust through transparency, local market understanding, and clear guidance.</p>

        <div class="mini-stats">
          <?php foreach ($whyStats as $idx => $ws): ?>
            <div class="mini-card <?= $idx === 3 ? 'dark' : '' ?>">
              <div class="mini-icon">★</div>
              <div class="mini-num"><?= e($ws['num']) ?></div>
              <div class="mini-lbl"><?= e($ws['label']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div
        class="why-right-card pn-preview-trigger"
        data-title="Trusted by 1000+ Families in Surat"
        data-meta="PRIMENEST REALTY · SURAT, GUJARAT"
        data-desc="With 5+ years of experience and 500+ properties sold, PrimeNest Realty helps families, tenants, and investors find verified homes and commercial spaces."
        data-img="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=85"
        data-link="about.php"
        data-link-text="Know More About Us →"
        data-badge="navy"
        title="Click to enlarge"
      >
        <div class="why-photo-wrap">
          <img
            src="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=85"
            alt="Modern Luxury Residence Surat"
            class="why-photo"
          />
          <span class="img-zoom-badge">🔍 Click to view</span>
        </div>
        <div class="why-callout">
          <strong>Trusted by 1000+ Families</strong>
          <span>In our city</span>
        </div>
        <div class="why-foot-note">
          Surat's Trusted Real Estate Partner for Buyers, Tenants &amp; Investors
        </div>
      </div>
    </div>
  </section>

  <section class="stories-section">
    <div class="sec-head">
      <h2>Client <span style="color:#c59b27;">Stories</span></h2>
      <p>Hear directly from clients and partners about their experience with PrimeNest Realty</p>
    </div>

    <div class="stories-grid">
      <?php foreach ($stories as $st): ?>
        <article
          class="story-card pn-preview-trigger"
          data-title="<?= e($st['name']) ?>"
          data-meta="<?= e($st['role']) ?> · <?= e($st['loc']) ?>"
          data-desc="<?= e('"' . $st['quote'] . '"') ?>"
          data-img="<?= e($st['img']) ?>"
          data-badge="<?= e($st['badge']) ?>"
        >
          <div class="story-top">
            <img src="<?= e($st['img']) ?>" alt="<?= e($st['name']) ?>" class="story-avatar" />
          </div>
          <div class="quote-badge <?= $st['badge'] === 'gold' ? 'gold' : '' ?>">“</div>
          <div class="story-body">
            <div class="story-name"><?= e($st['name']) ?></div>
            <div class="story-meta"><?= e($st['role']) ?> · <?= e($st['loc']) ?></div>
            <p class="story-quote">"<?= e($st['quote']) ?>"</p>
            <span class="story-tap-hint">Click to read full story →</span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="story-modal-backdrop" id="storyModal" role="dialog" aria-modal="true">
    <div class="story-modal-box">
      <button type="button" class="story-modal-close" id="storyModalClose" aria-label="Close">×</button>
      <div class="story-modal-img-wrap">
        <img src="" alt="" class="story-modal-img" id="modalStoryImg" />
      </div>
      <div class="quote-badge gold" id="modalStoryBadge">“</div>
      <div class="story-modal-body">
        <div class="story-name" id="modalStoryName"></div>
        <div class="story-meta" id="modalStoryMeta"></div>
        <p class="story-quote" id="modalStoryQuote"></p>
        <a href="properties.php" class="modal-action-btn" id="modalActionBtn" style="display:none;"></a>
      </div>
    </div>
  </div>

  <section class="sol-section">
    <div class="sec-head">
      <h2>Complete Real Estate Solutions Under One Roof</h2>
      <p>From property search to final handover, we provide end-to-end real estate services</p>
    </div>

    <div class="sol-grid">
      <?php foreach ($solutions as $sl): ?>
        <div class="sol-card <?= $sl['gold'] ? 'blue-icon' : '' ?>">
          <div class="sol-icon">◆</div>
          <h3><?= e($sl['title']) ?></h3>
          <p><?= e($sl['desc']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="contact-section" id="home-contact">
    <div class="sec-head">
      <h2>Get In Touch</h2>
      <p>Ready to find your dream property? Contact our team today for assistance</p>
    </div>

    <div class="contact-grid">
      <div class="info-card">
        <h3>Contact Information</h3>

        <div class="info-item">
          <div class="info-badge">📞</div>
          <div>
            <strong>Phone</strong>
            <a href="tel:919638350798">+91 96383 50798</a> · <a href="tel:918140189202">+91 81401 89202</a>
          </div>
        </div>

        <div class="info-item">
          <div class="info-badge">✉</div>
          <div>
            <strong>Email</strong>
            <span>contact@primenestrealty.in</span>
          </div>
        </div>

        <div class="info-item">
          <div class="info-badge">📍</div>
          <div>
            <strong>Office Address</strong>
            <span>Vesu &amp; Dindoli, Surat, Gujarat</span>
          </div>
        </div>

        <div class="info-item">
          <div class="info-badge">🕒</div>
          <div>
            <strong>Business Hours</strong>
            <span>Mon – Sat: 9:30 AM – 7:30 PM (Sun: By Appointment)</span>
          </div>
        </div>
      </div>

      <div class="msg-card">
        <h3>Send us a Message</h3>

        <?php if ($inqMsg !== ''): ?><div class="alert-ok">✓ <?= e($inqMsg) ?></div><?php endif; ?>
        <?php if ($inqErr !== ''): ?><div class="alert-err">⚠ <?= e($inqErr) ?></div><?php endif; ?>

        <form method="POST" action="#home-contact">
          <div class="form-2">
            <div class="f-group">
              <label>Full Name *</label>
              <input type="text" name="full_name" value="<?= e($fName) ?>" placeholder="Your full name" required />
            </div>
            <div class="f-group">
              <label>Email Address</label>
              <input type="email" name="email" value="<?= e($fEmail) ?>" placeholder="your.email@example.com" />
            </div>
          </div>

          <div class="form-2">
            <div class="f-group">
              <label>Phone Number *</label>
              <input type="text" name="phone" value="<?= e($fPhone) ?>" placeholder="+91 96383 50798" required />
            </div>
            <div class="f-group">
              <label>Property Interest</label>
              <select name="interest">
                <option value="">Select property type</option>
                <option value="Residential">Residential</option>
                <option value="Commercial">Commercial</option>
                <option value="Plot/Land">Plot/Land</option>
                <option value="Rent/Lease">Rent/Lease</option>
              </select>
            </div>
          </div>

          <div class="f-group">
            <label>Subject</label>
            <input type="text" name="subject" value="<?= e($fSubject) ?>" placeholder="What is this regarding?" />
          </div>

          <div class="f-group">
            <label>Message *</label>
            <textarea name="message" rows="3" placeholder="Please provide details about your property requirements, budget, preferred locations, etc." required><?= e($fMessage) ?></textarea>
          </div>

          <button type="submit" name="home_inquiry_submit" class="send-btn">✈ Send Message</button>
        </form>
      </div>
    </div>
  </section>

  <footer class="rich-footer">
    <div class="footer-top">
      <div>
        <div class="f-brand">PrimeNest Realty<span>PROPERTY MANAGEMENT</span></div>
        <div class="f-est">SURAT · GUJARAT</div>
        <p class="f-desc">Premium residential and commercial real estate across Vesu, Adajan, Dindoli, and Piplod — guided by local market expertise.</p>
        <div class="f-addr">📍 Vesu &amp; Dindoli, Surat, Gujarat 395007</div>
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
      <a href="#home-contact">Facebook</a>
      <a href="#home-contact">Instagram</a>
      <a href="#home-contact">LinkedIn</a>
      <a href="#home-contact">YouTube</a>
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
      var hBtn = document.getElementById('homeMenuBtn');
      var hMenu = document.getElementById('homeMenuDropdown');
      if (hBtn && hMenu) {
        hBtn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          var open = hMenu.classList.toggle('open');
          hBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function () {
          hMenu.classList.remove('open');
          hBtn.setAttribute('aria-expanded', 'false');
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

      var tabs = document.querySelectorAll('#reqTabs .req-tab');
      var hiddenInput = document.getElementById('reqListingType');
      tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
          tabs.forEach(function (t) { t.classList.remove('active'); });
          tab.classList.add('active');
          if (hiddenInput) {
            hiddenInput.value = tab.getAttribute('data-type') || 'Sale';
          }
        });
      });

      var modal = document.getElementById('storyModal');
      var closeBtn = document.getElementById('storyModalClose');
      var mImg = document.getElementById('modalStoryImg');
      var mName = document.getElementById('modalStoryName');
      var mMeta = document.getElementById('modalStoryMeta');
      var mQuote = document.getElementById('modalStoryQuote');
      var mBadge = document.getElementById('modalStoryBadge');
      var mAction = document.getElementById('modalActionBtn');

      function openPreviewModal(trigger) {
        if (!trigger || !modal) return;
        mImg.src = trigger.getAttribute('data-img') || '';
        mImg.alt = trigger.getAttribute('data-title') || '';
        mName.textContent = trigger.getAttribute('data-title') || '';
        mMeta.textContent = trigger.getAttribute('data-meta') || '';
        mQuote.textContent = trigger.getAttribute('data-desc') || '';

        if (trigger.getAttribute('data-badge') === 'gold') {
          mBadge.classList.add('gold');
        } else {
          mBadge.classList.remove('gold');
        }

        var linkHref = trigger.getAttribute('data-link') || '';
        var linkText = trigger.getAttribute('data-link-text') || '';
        if (mAction) {
          if (linkHref && linkText) {
            mAction.href = linkHref;
            mAction.textContent = linkText;
            mAction.style.display = 'inline-block';
          } else {
            mAction.style.display = 'none';
          }
        }
        modal.classList.add('open');
      }

      document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.pn-preview-trigger');
        if (trigger) {
          e.preventDefault();
          openPreviewModal(trigger);
        }
      });

      if (closeBtn) {
        closeBtn.addEventListener('click', function () { modal.classList.remove('open'); });
      }
      if (modal) {
        modal.addEventListener('click', function (e) {
          if (e.target === modal) modal.classList.remove('open');
        });
      }
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && modal.classList.contains('open')) {
          modal.classList.remove('open');
        }
      });
    })();
  </script>
</body>
</html>