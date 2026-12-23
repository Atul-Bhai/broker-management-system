<?php
session_start();
if (file_exists(__DIR__ . '/config/helpers.php')) {
    require_once __DIR__ . '/config/helpers.php';
}

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$cssPath = __DIR__ . '/assets/css/primenest-style.css';
$cssVer  = file_exists($cssPath) ? (string)filemtime($cssPath) : '20261202';

function pnFindLocalAsset(array $keywords): ?string {
    $dirs = ['assets', 'assets/images'];
    $normalizedKeywords = array_map(
        static fn(string $k): string => preg_replace('/[^a-z0-9]/', '', strtolower($k)),
        $keywords
    );

    foreach ($dirs as $dir) {
        $fullDir = __DIR__ . '/' . str_replace('/', DIRECTORY_SEPARATOR, $dir);
        if (!is_dir($fullDir)) {
            continue;
        }
        $entries = @scandir($fullDir);
        if (!is_array($entries)) {
            continue;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $fullPath = $fullDir . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($fullPath)) {
                continue;
            }
            $cleanEntry = preg_replace('/[^a-z0-9]/', '', strtolower($entry));
            foreach ($normalizedKeywords as $kw) {
                if ($kw !== '' && strpos($cleanEntry, $kw) !== false) {
                    return $dir . '/' . rawurlencode($entry);
                }
            }
        }
    }
    return null;
}

$atulPhoto = pnFindLocalAsset(['atulbhai', 'atulbaghel', 'atul']);
$sumitPhoto = pnFindLocalAsset(['sumitsharma', 'sumitbhai', 'sumit']);
$kanhaiyaPhoto = pnFindLocalAsset(['kanhaiyapatel', 'kanhiyapatel', 'kanhaiyabhai', 'kanhaiya', 'kanhiya']);

$storyImgSrc = pnFindLocalAsset(['atulstory', 'ourstory', 'story', 'office', 'primenest'])
    ?? 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=85';

$teamMembers = [
    [
        'name'  => 'Atul Baghel',
        'role'  => 'Founder & Managing Partner',
        'phone' => '+91 96383 50798',
        'tel'   => '919638350798',
        'bio'   => 'Leading PrimeNest Realty in Surat with focus on transparent deals, client advisory, and property management.',
        'img'   => $atulPhoto,
    ],
    [
        'name'  => 'Sumit Sharma',
        'role'  => 'Partner',
        'phone' => '+91 81401 89202',
        'tel'   => '918140189202',
        'bio'   => 'Handling property sourcing, site visits, and buyer-seller coordination across key Surat localities.',
        'img'   => $sumitPhoto,
    ],
    [
        'name'  => 'Kanhaiya Patel',
        'role'  => 'Partner',
        'phone' => '+91 88662 57719',
        'tel'   => '918866257719',
        'bio'   => 'Supporting residential, commercial, and plot inquiries with clear communication and end-to-end follow-up.',
        'img'   => $kanhaiyaPhoto,
    ],
];

$stats = [
    ['icon' => 'award', 'num' => '5+',    'label' => 'Years of Excellence'],
    ['icon' => 'users', 'num' => '1000+', 'label' => 'Happy Clients'],
    ['icon' => 'trend', 'num' => '500+',  'label' => 'Properties Sold'],
    ['icon' => 'star',  'num' => '100%',  'label' => 'Client Satisfaction'],
];

function pnStatIcon(string $type): string {
    return match ($type) {
        'award' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M8.5 13.5 7 22l5-3 5 3-1.5-8.5"/></svg>',
        'users' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'trend' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>',
        default => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
    };
}

function pnWhyIcon(string $type): string {
    return match ($type) {
        'shield' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
        'doc'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>',
        'chart'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>',
        default  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
    };
}

function pnApproachIcon(string $code): string {
    return match ($code) {
        '01' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M10 21v-4h4v4"/></svg>',
        '02' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>',
        '03' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/></svg>',
        '04' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
        '05' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>',
        '06' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>',
        '07' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
        default => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
    };
}

$whyUs = [
    ['icon' => 'shield', 'title' => 'Trusted Expertise', 'desc' => '5+ years in Surat Real Estate with deep market understanding and proven track record.'],
    ['icon' => 'doc', 'title' => 'Legal Documentation', 'desc' => '100% Legal Documentation Support ensuring smooth and compliant transactions.'],
    ['icon' => 'chart', 'title' => 'Proven Track Record', 'desc' => '₹100 Cr+ Sales Vision with exclusive investment opportunities and pre-launch discounts.'],
    ['icon' => 'heart', 'title' => 'Transparent Advice', 'desc' => 'Zero Hidden Costs with personalized consulting and long-term relationship focus.'],
];

$solutions = [
    ['code' => '01', 'title' => 'Sole Selling', 'sub' => 'Premium Residential & Commercial Projects', 'gold' => false],
    ['code' => '02', 'title' => 'Commercial Properties', 'sub' => 'Assured Rental Yield', 'gold' => true],
    ['code' => '03', 'title' => 'Land Investments', 'sub' => 'Industrial, Farmhouse & Land', 'gold' => false],
    ['code' => '04', 'title' => 'Pre-Launch Booking', 'sub' => 'Exclusive Discounts', 'gold' => false],
    ['code' => '05', 'title' => 'Property Resale', 'sub' => 'Rental Management & Documentation', 'gold' => false],
    ['code' => '06', 'title' => 'Corporate Leasing', 'sub' => 'Office & Retail Spaces', 'gold' => false],
    ['code' => '07', 'title' => 'NRI Assistance', 'sub' => 'End-to-End Remote Support', 'gold' => false],
    ['code' => '08', 'title' => 'Property Management', 'sub' => 'Complete Care & Maintenance', 'gold' => false],
];

$regions = [
    ['code' => 'IN', 'country' => 'India', 'sub' => 'Local & National', 'bg' => '#2563eb'],
    ['code' => 'US', 'country' => 'USA', 'sub' => 'NRI Clients', 'bg' => '#3b82f6'],
    ['code' => 'GB', 'country' => 'UK', 'sub' => 'NRI Clients', 'bg' => '#e11d48'],
    ['code' => 'AE', 'country' => 'UAE', 'sub' => 'NRI Clients', 'bg' => '#10b981'],
    ['code' => 'AU', 'country' => 'Australia', 'sub' => 'NRI Clients', 'bg' => '#f59e0b'],
    ['code' => 'ZA', 'country' => 'South Africa', 'sub' => 'NRI Clients', 'bg' => '#2563eb'],
    ['code' => 'SG', 'country' => 'Singapore', 'sub' => 'NRI Clients', 'bg' => '#0284c7'],
    ['code' => 'CA', 'country' => 'Canada', 'sub' => 'NRI Clients', 'bg' => '#dc2626'],
];

$missionPoints = [
    'To make every real estate transaction simple, transparent and professionally managed.',
    'To help clients find the right residential, commercial, leasing and investment opportunities based on their actual requirements.',
    'To provide end-to-end real estate services including buying, selling, leasing, corporate leasing, pre-leased investments, NRI property assistance and property management.',
    'To offer clients verified property options, local market expertise and clear guidance throughout their real estate journey.',
    'To build long-term relationships through trust, transparency, professionalism and consistent service.',
];

$visionPoints = [
    "To become one of Surat's most trusted and professionally managed real estate advisory and property management firms.",
    'To be the preferred real estate partner for families, investors, NRIs, business owners and corporates looking for quality property solutions in Surat.',
    'To build a strong real estate platform where clients can access verified properties, professional advice and end-to-end support under one roof.',
    'To create long-term value for our clients through market knowledge, transparency and responsible real estate guidance.',
];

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
  <title>About Us | PrimeNest Realty</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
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
    button { font-family: inherit; }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .team-name, .stat-num, .f-brand, .approach-title, .orbit-hub strong, .reg-item strong {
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

    .nav-right { display: flex; align-items: center; gap: 8px; font-size: 0.78rem; font-weight: 400; color: #334155; flex-shrink: 0; white-space: nowrap; }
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

    .hero-banner {
      width: 100%;
      background: #1d324c;
      color: #ffffff;
      text-align: center;
      padding: 24px clamp(16px, 2.5vw, 36px);
      border-bottom: 3px solid #c59b27;
    }
    .hero-banner h1 { font-size: clamp(18px, 1.8vw, 22px); margin-bottom: 5px; }
    .hero-banner p { color: #cbd5e1; font-size: 0.82rem; max-width: 780px; margin: 0 auto; }

    .stats-strip {
      width: 100%;
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
      padding: 22px clamp(16px, 2.5vw, 36px);
    }
    .stats-grid {
      width: 100%;
      display: grid;
      grid-template-columns: repeat(4, minmax(140px, 1fr));
      gap: 16px;
      text-align: center;
    }
    .stat-icon {
      width: 36px;
      height: 36px;
      margin: 0 auto 6px;
      border-radius: 50%;
      background: #fef3c7;
      color: #b45309;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .stat-num { font-size: 1.15rem; color: #0f172a; line-height: 1.15; }
    .stat-label { font-size: 0.78rem; color: #64748b; margin-top: 2px; }

    .story-section {
      width: 100%;
      background: #f1f5f9;
      padding: 32px clamp(16px, 2.5vw, 36px);
    }
    .story-inner {
      width: 100%;
      display: grid;
      grid-template-columns: 1.45fr 0.85fr;
      gap: 24px;
      align-items: center;
    }
    .story-inner h2 { font-size: 1.04rem; color: #163a6d; margin-bottom: 8px; }
    .story-inner p { color: #475569; font-size: 0.84rem; margin-bottom: 8px; }
    .story-photo-wrap {
      display: flex;
      justify-content: center;
      padding: 7px;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-bottom: 3px solid #c59b27;
      border-radius: 12px;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
      max-width: 330px;
      margin: 0 auto;
      overflow: hidden;
      cursor: pointer;
    }
    .story-photo {
      width: 100%;
      max-width: 316px;
      aspect-ratio: 4 / 3;
      object-fit: cover;
      border-radius: 9px;
      display: block;
    }

    .avatar-fallback {
      width: 100%;
      height: 100%;
      min-height: 210px;
      background: linear-gradient(135deg, #163a6d 0%, #255496 100%);
      color: #ffffff;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 4px;
      font-size: 1.55rem;
    }
    .avatar-fallback small { font-size: 0.66rem; letter-spacing: 0.5px; color: #fde68a; }

    .team-section {
      width: 100%;
      background: #ffffff;
      padding: 34px clamp(16px, 2.5vw, 36px);
      border-top: 1px solid #e2e8f0;
      border-bottom: 1px solid #e2e8f0;
    }
    .team-grid {
      width: 100%;
      margin: 18px auto 0;
      display: grid;
      grid-template-columns: repeat(3, minmax(210px, 1fr));
      gap: 16px;
    }
    .team-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-bottom: 3px solid #163a6d;
      border-radius: 11px;
      overflow: hidden;
      box-shadow: 0 5px 16px rgba(15, 23, 42, 0.04);
      display: flex;
      flex-direction: column;
    }
    .team-img-box { width: 100%; height: 215px; overflow: hidden; background: #e2e8f0; cursor: pointer; }
    .team-img { width: 100%; height: 100%; object-fit: cover; object-position: center 15%; display: block; }
    .team-body { padding: 14px; text-align: center; flex: 1; display: flex; flex-direction: column; justify-content: space-between; gap: 7px; }
    .team-name { font-size: 0.92rem; color: #163a6d; }
    .team-role { font-size: 0.68rem; color: #b45309; text-transform: uppercase; letter-spacing: 0.4px; }
    .team-bio { font-size: 0.78rem; color: #475569; }
    .team-phone { font-size: 0.78rem; color: #163a6d; padding-top: 6px; border-top: 1px solid #e2e8f0; display: block; }

    .photo-modal {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.72);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      z-index: 9999;
    }
    .photo-modal.open { display: flex; }
    .photo-modal-card {
      background: #ffffff;
      border-radius: 14px;
      max-width: 390px;
      width: 100%;
      overflow: hidden;
      box-shadow: 0 20px 44px rgba(15, 23, 42, 0.3);
      position: relative;
    }
    .photo-modal-close {
      position: absolute;
      top: 10px;
      right: 10px;
      width: 28px;
      height: 28px;
      border-radius: 50%;
      border: none;
      background: rgba(255, 255, 255, 0.94);
      color: #0f172a;
      font-size: 1rem;
      cursor: pointer;
      z-index: 4;
    }
    .photo-modal-img-wrap { width: 100%; height: 265px; background: #e2e8f0; }
    .photo-modal-img { width: 100%; height: 100%; object-fit: cover; object-position: center 15%; display: block; }
    .photo-modal-body { padding: 13px 16px 16px; text-align: center; }

    .why-section {
      width: 100%;
      background: #ffffff;
      padding: 34px clamp(16px, 2.5vw, 36px);
    }
    .sec-center { text-align: center; width: 100%; margin: 0 auto 18px; }
    .sec-center h2 { font-size: 1.04rem; color: #163a6d; margin-bottom: 3px; }
    .sec-center p { color: #64748b; font-size: 0.8rem; }

    .why-grid {
      width: 100%;
      display: grid;
      grid-template-columns: repeat(4, minmax(180px, 1fr));
      gap: 14px;
    }
    .why-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 16px 13px;
      text-align: center;
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
    }
    .why-badge {
      width: 36px;
      height: 36px;
      margin: 0 auto 8px;
      border-radius: 50%;
      background: #fef3c7;
      color: #b45309;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .why-card h3 { font-size: 0.84rem; color: #0f172a; margin-bottom: 5px; }
    .why-card p { font-size: 0.76rem; color: #64748b; }

    .approach-section {
      width: 100%;
      background: #f8fafc;
      padding: 36px clamp(16px, 2.5vw, 36px);
      border-top: 1px solid #e2e8f0;
      border-bottom: 1px solid #e2e8f0;
    }
    .approach-title { text-align: center; font-size: 1.06rem; color: #163a6d; margin-bottom: 3px; }
    .approach-title span { color: #d97706; }
    .approach-sub { text-align: center; color: #64748b; font-size: 0.8rem; margin-bottom: 22px; }

    .circle-orbit {
      width: 100%;
      display: grid;
      grid-template-columns: repeat(4, minmax(150px, 1fr));
      gap: 16px;
      align-items: center;
    }
    .orbit-col { display: flex; flex-direction: column; gap: 16px; align-items: center; }
    .orbit-center-col { grid-column: span 2; display: flex; justify-content: center; align-items: center; padding: 5px; }
    .orbit-hub {
      width: 140px;
      height: 140px;
      border-radius: 50%;
      background: #ffffff;
      border: 5px solid #e2e8f0;
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 10px;
    }
    .orbit-hub strong { font-size: 1.35rem; color: #0f172a; line-height: 1.05; }
    .orbit-hub span { font-size: 0.62rem; letter-spacing: 0.8px; color: #64748b; margin-top: 3px; }

    .circle-node { display: flex; flex-direction: column; align-items: center; text-align: center; width: 100%; }
    .node-wrap { position: relative; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 6px; }
    .node-circle {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: #1d324c;
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 6px 14px rgba(29, 50, 76, 0.15);
    }
    .circle-node.gold .node-circle { background: #eab308; color: #0f172a; }
    .node-num {
      position: absolute;
      top: -4px;
      right: -6px;
      background: #ffffff;
      color: #334155;
      border: 1px solid #cbd5e1;
      border-radius: 999px;
      padding: 1px 5px;
      font-size: 0.6rem;
    }
    .circle-node h3 { font-size: 0.82rem; color: #0f172a; margin-bottom: 2px; }
    .circle-node p { font-size: 0.72rem; color: #64748b; max-width: 185px; }

    .world-section {
      width: 100%;
      background: #f1f5f9;
      padding: 32px clamp(16px, 2.5vw, 36px);
    }
    .regions-grid {
      width: 100%;
      margin: 16px auto 0;
      display: grid;
      grid-template-columns: repeat(8, minmax(90px, 1fr));
      gap: 10px;
      text-align: center;
    }
    .reg-badge {
      width: 42px;
      height: 42px;
      margin: 0 auto 5px;
      border-radius: 50%;
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.76rem;
    }
    .reg-item strong { display: block; font-size: 0.76rem; color: #0f172a; }
    .reg-item span { display: block; font-size: 0.66rem; color: #64748b; }

    .mv-section {
      width: 100%;
      background: #ffffff;
      padding: 34px clamp(16px, 2.5vw, 36px);
    }
    .mv-grid {
      width: 100%;
      display: grid;
      grid-template-columns: repeat(2, minmax(250px, 1fr));
      gap: 16px;
    }
    .mv-box {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 18px;
      box-shadow: 0 3px 12px rgba(15, 23, 42, 0.03);
    }
    .mv-box h2 { font-size: 0.96rem; color: #163a6d; margin-bottom: 10px; }
    .mv-list { list-style: none; display: flex; flex-direction: column; gap: 8px; }
    .mv-list li { display: flex; align-items: flex-start; gap: 7px; font-size: 0.78rem; color: #475569; }
    .chk {
      flex: 0 0 16px;
      width: 16px;
      height: 16px;
      border-radius: 50%;
      background: #1d324c;
      color: #ffffff;
      font-size: 0.64rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-top: 2px;
    }

    .connect-banner {
      width: 100%;
      background: #1e2022;
      color: #ffffff;
      text-align: center;
      padding: 30px clamp(16px, 2.5vw, 36px);
    }
    .connect-banner h2 { font-size: 1.08rem; margin-bottom: 6px; }
    .connect-banner p { color: #cbd5e1; font-size: 0.8rem; max-width: 700px; margin: 0 auto 12px; }
    .connect-btn {
      display: inline-block;
      background: #163a6d;
      color: #ffffff;
      border: 1px solid #3b82f6;
      padding: 7px 15px;
      border-radius: 7px;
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
      .stats-grid, .why-grid { grid-template-columns: repeat(2, minmax(160px, 1fr)); }
      .regions-grid { grid-template-columns: repeat(4, minmax(95px, 1fr)); }
      .circle-orbit { grid-template-columns: repeat(2, minmax(170px, 1fr)); }
      .orbit-center-col { grid-column: span 2; }
      .footer-top { grid-template-columns: 1fr; }
    }
    @media (max-width: 860px) {
      .story-inner, .mv-grid, .team-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px) {
      .stats-grid, .why-grid, .circle-orbit { grid-template-columns: 1fr; }
      .orbit-center-col { grid-column: span 1; }
      .regions-grid { grid-template-columns: repeat(2, minmax(95px, 1fr)); }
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
        <a href="about.php" class="active">About</a>
        <a href="contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="tel:919638350798">📞 +91 96383 50798</a>
        <?php if ($loggedIn): ?>
          <div class="menu-wrap">
            <button type="button" class="menu-toggle" id="aboutMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
              <span></span>
              <span></span>
              <span></span>
            </button>
            <div class="menu-dropdown" id="aboutMenuDropdown">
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

  <section class="hero-banner" id="about">
    <h1>About PrimeNest Realty</h1>
    <p>Building dreams and creating lasting relationships through exceptional real estate services in Surat, Gujarat.</p>
  </section>

  <section class="stats-strip">
    <div class="stats-grid">
      <?php foreach ($stats as $st): ?>
        <div>
          <div class="stat-icon"><?= pnStatIcon($st['icon']) ?></div>
          <div class="stat-num"><?= e($st['num']) ?></div>
          <div class="stat-label"><?= e($st['label']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="story-section">
    <div class="story-inner">
      <div>
        <h2>Our Story</h2>
        <p>I am Atul Baghel, Founder &amp; Managing Partner of PrimeNest Realty, Surat. Along with Sumit Sharma and Kanhaiya Patel, I have built our practice around one simple principle — helping clients make informed property decisions with transparency, local market knowledge, and long-term support.</p>
        <p>Today, PrimeNest Realty serves individuals, families, investors, NRIs, and corporates across residential and commercial real estate in Surat. Our expertise includes property buying, selling, and leasing, commercial and corporate leasing, plots and land options, NRI property assistance, and end-to-end property management services.</p>
        <p>Working closely across Surat's growing localities and business community helps us stay connected with the city's evolving real estate ecosystem and guide clients with clarity at every step.</p>
      </div>
      <div
        class="story-photo-wrap clickable-photo"
        data-name="PrimeNest Realty · Surat"
        data-role="Residential & Commercial Real Estate Advisory"
        data-img="<?= e($storyImgSrc) ?>"
        data-phone="+91 96383 50798"
        data-tel="919638350798"
        title="Click to view photo"
      >
        <figure style="width:100%; margin:0;">
          <img
            src="<?= e($storyImgSrc) ?>"
            alt="PrimeNest Realty Surat"
            class="story-photo"
          />
          <figcaption style="margin-top:7px; text-align:center; font-size:0.78rem; color:#163a6d;">
            PrimeNest Realty <span style="display:block; font-size:0.68rem; color:#b45309;">Trusted Real Estate Advisory · Surat, Gujarat</span>
          </figcaption>
        </figure>
      </div>
    </div>
  </section>

  <section class="team-section" id="team">
    <div class="sec-center">
      <h2>Leadership &amp; Partners</h2>
      <p>Meet Atul Baghel, Sumit Sharma, and Kanhaiya Patel — guiding PrimeNest Realty in Surat</p>
    </div>

    <div class="team-grid">
      <?php foreach ($teamMembers as $tm): ?>
        <?php
          $parts = preg_split('/\s+/', trim($tm['name']));
          $initials = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[count($parts) - 1] ?? 'N', 0, 1));
        ?>
        <article class="team-card">
          <div
            class="team-img-box clickable-photo"
            data-name="<?= e($tm['name']) ?>"
            data-role="<?= e($tm['role']) ?>"
            data-img="<?= e($tm['img'] ?? '') ?>"
            data-phone="<?= e($tm['phone']) ?>"
            data-tel="<?= e($tm['tel']) ?>"
            title="Click to view photo"
          >
            <?php if (!empty($tm['img'])): ?>
              <img src="<?= e($tm['img']) ?>" alt="<?= e($tm['name']) ?> - PrimeNest Realty" class="team-img" />
            <?php else: ?>
              <div class="avatar-fallback">
                <span><?= e($initials) ?></span>
                <small><?= e(strtoupper($tm['name'])) ?></small>
              </div>
            <?php endif; ?>
          </div>
          <div class="team-body">
            <div>
              <div class="team-name"><?= e($tm['name']) ?></div>
              <div class="team-role"><?= e($tm['role']) ?></div>
              <p class="team-bio" style="margin-top:5px;"><?= e($tm['bio']) ?></p>
            </div>
            <a href="tel:<?= e($tm['tel']) ?>" class="team-phone">📞 <?= e($tm['phone']) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="photo-modal" id="photoModal" role="dialog" aria-modal="true">
    <div class="photo-modal-card">
      <button type="button" class="photo-modal-close" id="photoModalClose" aria-label="Close">×</button>
      <div class="photo-modal-img-wrap">
        <img src="" alt="" class="photo-modal-img" id="modalPhotoImg" />
      </div>
      <div class="photo-modal-body">
        <div class="team-name" id="modalPhotoName"></div>
        <div class="team-role" id="modalPhotoRole" style="margin-top:3px;"></div>
        <a href="#" id="modalPhotoPhone" class="team-phone" style="margin-top:8px;"></a>
      </div>
    </div>
  </div>

  <section class="why-section">
    <div class="sec-center">
      <h2>Why Clients Work With Us</h2>
      <p>We simplify complex property deals into smooth transactions</p>
    </div>
    <div class="why-grid">
      <?php foreach ($whyUs as $w): ?>
        <div class="why-card">
          <div class="why-badge"><?= pnWhyIcon($w['icon']) ?></div>
          <h3><?= e($w['title']) ?></h3>
          <p><?= e($w['desc']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="approach-section">
    <h2 class="approach-title">Our Strategic <span>Approach</span></h2>
    <p class="approach-sub">At PrimeNest Realty, we streamline the real estate journey through a structured, excellence-driven methodology.</p>

    <div class="circle-orbit">
      <div class="orbit-col">
        <?php foreach ([$solutions[0], $solutions[4]] as $s): ?>
          <div class="circle-node <?= $s['gold'] ? 'gold' : '' ?>">
            <div class="node-wrap">
              <div class="node-circle"><?= pnApproachIcon($s['code']) ?></div>
              <span class="node-num"><?= e($s['code']) ?></span>
            </div>
            <h3><?= e($s['title']) ?></h3>
            <p><?= e($s['sub']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="orbit-center-col">
        <div style="display:flex; flex-direction:column; align-items:center; gap:14px; width:100%;">
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; width:100%;">
            <?php foreach ([$solutions[1], $solutions[2]] as $s): ?>
              <div class="circle-node <?= $s['gold'] ? 'gold' : '' ?>">
                <div class="node-wrap">
                  <div class="node-circle"><?= pnApproachIcon($s['code']) ?></div>
                  <span class="node-num"><?= e($s['code']) ?></span>
                </div>
                <h3><?= e($s['title']) ?></h3>
                <p><?= e($s['sub']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="orbit-hub">
            <strong>08</strong>
            <span>ELITE SOLUTIONS</span>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; width:100%;">
            <?php foreach ([$solutions[5], $solutions[6]] as $s): ?>
              <div class="circle-node <?= $s['gold'] ? 'gold' : '' ?>">
                <div class="node-wrap">
                  <div class="node-circle"><?= pnApproachIcon($s['code']) ?></div>
                  <span class="node-num"><?= e($s['code']) ?></span>
                </div>
                <h3><?= e($s['title']) ?></h3>
                <p><?= e($s['sub']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="orbit-col">
        <?php foreach ([$solutions[3], $solutions[7]] as $s): ?>
          <div class="circle-node <?= $s['gold'] ? 'gold' : '' ?>">
            <div class="node-wrap">
              <div class="node-circle"><?= pnApproachIcon($s['code']) ?></div>
              <span class="node-num"><?= e($s['code']) ?></span>
            </div>
            <h3><?= e($s['title']) ?></h3>
            <p><?= e($s['sub']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="world-section">
    <div class="sec-center">
      <h2 style="color:#0f172a;">Trusted by Investors Worldwide</h2>
      <p>Our growing investor base includes local, national &amp; NRI clients from around the world</p>
    </div>
    <div class="regions-grid">
      <?php foreach ($regions as $r): ?>
        <div class="reg-item">
          <div class="reg-badge" style="background:<?= e($r['bg']) ?>;"><?= e($r['code']) ?></div>
          <strong><?= e($r['country']) ?></strong>
          <span><?= e($r['sub']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="mv-section">
    <div class="mv-grid">
      <div class="mv-box">
        <h2>Our Mission</h2>
        <ul class="mv-list">
          <?php foreach ($missionPoints as $m): ?>
            <li><span class="chk">✓</span><span><?= e($m) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="mv-box">
        <h2>Our Vision</h2>
        <ul class="mv-list">
          <?php foreach ($visionPoints as $v): ?>
            <li><span class="chk">✓</span><span><?= e($v) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </section>

  <section class="connect-banner">
    <h2>Connect With Us</h2>
    <p>If you're looking for trusted, high-value, well-managed real estate opportunities or want to collaborate for leasing &amp; property solutions — feel free to connect.</p>
    <a href="contact.php" class="connect-btn">Get In Touch →</a>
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
      var aBtn = document.getElementById('aboutMenuBtn');
      var aMenu = document.getElementById('aboutMenuDropdown');
      if (aBtn && aMenu) {
        aBtn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          var open = aMenu.classList.toggle('open');
          aBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function () {
          aMenu.classList.remove('open');
          aBtn.setAttribute('aria-expanded', 'false');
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

      var pModal = document.getElementById('photoModal');
      var pClose = document.getElementById('photoModalClose');
      var pImg = document.getElementById('modalPhotoImg');
      var pName = document.getElementById('modalPhotoName');
      var pRole = document.getElementById('modalPhotoRole');
      var pPhone = document.getElementById('modalPhotoPhone');

      document.querySelectorAll('.clickable-photo').forEach(function (el) {
        el.addEventListener('click', function () {
          var src = el.getAttribute('data-img') || '';
          if (!src) return;
          pImg.src = src;
          pImg.alt = el.getAttribute('data-name') || '';
          pName.textContent = el.getAttribute('data-name') || '';
          pRole.textContent = el.getAttribute('data-role') || '';
          pPhone.textContent = '📞 ' + (el.getAttribute('data-phone') || '');
          pPhone.setAttribute('href', 'tel:' + (el.getAttribute('data-tel') || ''));
          pModal.classList.add('open');
        });
      });

      if (pClose) {
        pClose.addEventListener('click', function () { pModal.classList.remove('open'); });
      }
      if (pModal) {
        pModal.addEventListener('click', function (e) {
          if (e.target === pModal) pModal.classList.remove('open');
        });
      }
    })();
  </script>
</body>
</html>