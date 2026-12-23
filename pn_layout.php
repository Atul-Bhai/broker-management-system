<?php
if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('formatInr')) {
    function formatInr($amount, int $decimals = 0): string
    {
        $num = (float)$amount;
        if ($num >= 10000000) {
            return '₹' . number_format($num / 10000000, 2) . ' Cr';
        }
        if ($num >= 100000) {
            return '₹' . number_format($num / 100000, 2) . ' Lac';
        }
        return '₹' . number_format($num, $decimals);
    }
}

if (!function_exists('pn_base_prefix')) {
    function pn_base_prefix(): string
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $panelDirs = ['/admin/', '/broker/', '/broker-panel/', '/user/', '/client/', '/deals/', '/commission/', '/appointments/', '/payments/', '/properties/', '/reports/', '/auth/'];
        foreach ($panelDirs as $dir) {
            if (strpos($script, $dir) !== false) {
                return '../';
            }
        }
        return '';
    }
}

if (!function_exists('pn_is_panel_page')) {
    function pn_is_panel_page(): bool
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $panelDirs = ['/admin/', '/broker/', '/broker-panel/', '/user/', '/client/', '/deals/', '/commission/', '/appointments/', '/payments/', '/reports/'];
        foreach ($panelDirs as $dir) {
            if (strpos($script, $dir) !== false) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('pn_partners_list')) {
    function pn_partners_list(): array
    {
        if (function_exists('pn_partners')) {
            $list = pn_partners();
            if (is_array($list) && count($list) > 0) {
                return $list;
            }
        }
        return [
            ['name' => 'Atul Baghel', 'role' => 'Founder & Managing Partner', 'phone' => '9638350798', 'raw' => '919638350798'],
            ['name' => 'Sumit Sharma', 'role' => 'Partner', 'phone' => '8140189202', 'raw' => '918140189202'],
            ['name' => 'Kanhaiya Patel', 'role' => 'Partner', 'phone' => '88662 57719', 'raw' => '918866257719'],
        ];
    }
}

if (!function_exists('pn_dashboard_url')) {
    function pn_dashboard_url(): string
    {
        $prefix = pn_base_prefix();
        if (!empty($_SESSION['admin_id'])) {
            return $prefix . 'admin/dashboard.php';
        }
        if (!empty($_SESSION['user_id'])) {
            $role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
            if ($role === 'broker') {
                return $prefix . 'broker/dashboard.php';
            }
            if ($role === 'admin') {
                return $prefix . 'admin/dashboard.php';
            }
            return $prefix . 'user/dashboard.php';
        }
        return $prefix . 'auth/login.php';
    }
}

if (!function_exists('pn_css_version')) {
    function pn_css_version(): string
    {
        $cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
        return file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';
    }
}

if (!function_exists('pn_render_head_assets')) {
    function pn_render_head_assets(): void
    {
        $ver = e(pn_css_version());
        $prefix = e(pn_base_prefix());
        ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="<?= $prefix ?>assets/css/primenest-style.css?v=<?= $ver ?>" />
        <style>
            :root {
                --pn-navy: #163a6d;
                --pn-navy-deep: #0f2544;
                --pn-footer-bg: #1a497d;
                --pn-blue: #1d4ed8;
                --pn-gold: #c59b27;
                --pn-bg: #f4f6f9;
                --pn-card: #ffffff;
                --pn-text: #0f172a;
                --pn-muted: #64748b;
                --pn-border: #e2e8f0;
            }

            *, *::before, *::after {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }

            html {
                font-size: 15.5px;
                scroll-behavior: smooth;
                scroll-padding-top: 76px;
            }

            body {
                font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
                background: var(--pn-bg);
                color: var(--pn-text);
                font-size: 0.94rem;
                font-weight: 400;
                line-height: 1.5;
                min-height: 100vh;
                display: flex;
                flex-direction: column;
                overflow-x: hidden;
            }

            h1, h2, h3, h4, .pn-brand-main, .pn-brand-sub, .pn-f-brand, .pn-f-brand span, .pn-f-contact h4, .pn-footer-col h4, .pn-connect-banner h2 {
                font-weight: 400 !important;
                letter-spacing: -0.01em;
            }

            a {
                text-decoration: none;
                color: inherit;
            }

            button, input, select, textarea {
                font-family: inherit;
            }

            .pn-header {
                background: #ffffff;
                border-bottom: 1px solid var(--pn-border);
                position: sticky;
                top: 0;
                z-index: 100;
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            }

            .pn-nav-wrap {
                width: 100%;
                padding: 9px clamp(14px, 3vw, 44px);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: wrap;
            }

            .pn-brand-group {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                flex-wrap: wrap;
            }

            button.pn-back-btn,
            a.pn-back-btn {
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                gap: 4px;
                padding: 5px 11px;
                border-radius: 999px;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                color: #0f172a;
                font-size: 0.78rem;
                font-weight: 400;
                cursor: pointer;
                visibility: visible !important;
                opacity: 1 !important;
            }

            button.pn-back-btn:hover,
            a.pn-back-btn:hover {
                background: #163a6d;
                color: #ffffff;
                border-color: #163a6d;
            }

            .pn-brand {
                display: flex;
                flex-direction: column;
                line-height: 1.06;
            }

            .pn-brand-main {
                font-size: 1.15rem;
                color: var(--pn-navy);
            }

            .pn-brand-sub {
                font-size: 0.62rem;
                letter-spacing: 1.6px;
                color: #b45309;
                text-transform: uppercase;
                margin-top: 2px;
            }

            .pn-nav-links {
                display: flex;
                align-items: center;
                gap: 14px;
                flex-wrap: wrap;
                font-size: 0.86rem;
                font-weight: 400;
                color: #334155;
            }

            .pn-nav-links a {
                padding: 4px 10px;
                border-radius: 7px;
                border-bottom: 2px solid transparent;
                transition: transform 0.2s ease, color 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
            }

            .pn-nav-links a:hover {
                color: #b45309;
                background-color: rgba(245, 158, 11, 0.12);
                border-bottom-color: #f59e0b;
            }

            .pn-nav-links a.active,
            .pn-nav-links a.pn-nav-clicked,
            .pn-nav-links a:active {
                color: #b45309;
                background-color: rgba(245, 158, 11, 0.15);
                border-bottom-color: #f59e0b;
            }

            .pn-nav-right {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
                font-size: 0.8rem;
            }

            .pn-phone-link {
                color: #334155;
                padding: 5px 8px;
            }

            .pn-btn-login {
                background: var(--pn-navy);
                color: #ffffff;
                padding: 6px 13px;
                border-radius: 7px;
                font-size: 0.8rem;
                display: inline-flex;
                align-items: center;
                gap: 5px;
            }

            .pn-btn-login:hover {
                background: #0f2544;
            }

            .pn-btn-logout {
                background: #dc2626;
                color: #ffffff;
                padding: 6px 12px;
                border-radius: 7px;
                font-size: 0.8rem;
                display: inline-flex;
                align-items: center;
                gap: 5px;
            }

            .pn-btn-logout:hover {
                background: #b91c1c;
            }

            .pn-btn-outline {
                background: #ffffff;
                color: var(--pn-navy);
                border: 1px solid #cbd5e1;
                padding: 6px 12px;
                border-radius: 7px;
                font-size: 0.78rem;
                display: inline-flex;
                align-items: center;
                gap: 5px;
            }

            .pn-page-banner {
                background: linear-gradient(125deg, var(--pn-navy-deep) 0%, var(--pn-navy) 60%, #163a6d 100%);
                color: #ffffff;
                padding: 22px clamp(16px, 3vw, 44px);
                border-bottom: 3px solid var(--pn-gold);
            }

            .pn-page-banner.center {
                text-align: center;
            }

            .pn-page-banner h1 {
                font-family: 'Cormorant Garamond', Georgia, serif;
                font-size: clamp(20px, 2.2vw, 26px);
                margin-bottom: 4px;
            }

            .pn-page-banner p {
                color: #dbeafe;
                font-size: 0.84rem;
                max-width: 720px;
            }

            .pn-page-banner.center p {
                margin: 0 auto;
            }

            .pn-connect-banner {
                width: 100%;
                background: #1e2022;
                color: #ffffff;
                text-align: center;
                padding: 30px clamp(16px, 3vw, 44px);
                margin-top: auto;
            }

            .pn-connect-banner h2 {
                font-size: clamp(18px, 1.9vw, 22px);
                margin-bottom: 6px;
            }

            .pn-connect-banner p {
                color: #cbd5e1;
                font-size: 0.82rem;
                max-width: 720px;
                margin: 0 auto 14px;
            }

            .pn-connect-btn {
                display: inline-block;
                background: #163a6d;
                color: #ffffff;
                border: 1px solid #3b82f6;
                padding: 8px 16px;
                border-radius: 7px;
                font-size: 0.8rem;
            }

            .pn-connect-btn:hover {
                background: #1d4ed8;
            }

            .pn-rich-footer {
                width: 100%;
                background: var(--pn-footer-bg);
                color: #e2e8f0;
                padding: 28px clamp(16px, 3vw, 48px) 16px;
            }

            .pn-footer-top {
                display: grid;
                grid-template-columns: 1.4fr 1fr;
                gap: 20px;
                padding-bottom: 16px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.16);
            }

            .pn-f-brand {
                font-size: 18px;
                color: #ffffff;
                line-height: 1.08;
            }

            .pn-f-brand span {
                display: block;
                font-size: 8.5px;
                letter-spacing: 1.6px;
                color: #facc15;
                margin-top: 2px;
            }

            .pn-f-est {
                font-size: 0.68rem;
                color: #cbd5e1;
                margin: 6px 0 5px;
                letter-spacing: 1px;
            }

            .pn-f-desc {
                font-size: 0.8rem;
                color: #e2e8f0;
                max-width: 460px;
                margin-bottom: 8px;
            }

            .pn-f-addr {
                font-size: 0.78rem;
                color: #cbd5e1;
            }

            .pn-f-contact h4 {
                font-size: 0.84rem;
                color: #ffffff;
                margin-bottom: 8px;
                text-transform: uppercase;
                letter-spacing: 0.4px;
            }

            .pn-f-contact-list {
                list-style: none;
                display: flex;
                flex-direction: column;
                gap: 5px;
                font-size: 0.8rem;
            }

            .pn-f-contact-list a:hover {
                color: #facc15;
            }

            .pn-footer-socials {
                display: flex;
                justify-content: center;
                gap: 20px;
                flex-wrap: wrap;
                padding: 12px 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.16);
                font-size: 0.78rem;
            }

            .pn-footer-socials a:hover {
                color: #facc15;
            }

            .pn-footer-cols {
                display: grid;
                grid-template-columns: repeat(3, minmax(160px, 1fr));
                gap: 18px;
                padding: 18px 0 14px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.16);
            }

            .pn-footer-col h4 {
                font-size: 0.84rem;
                color: #ffffff;
                margin-bottom: 8px;
                text-transform: uppercase;
                letter-spacing: 0.4px;
            }

            .pn-footer-col ul {
                list-style: none;
                display: flex;
                flex-direction: column;
                gap: 5px;
                font-size: 0.78rem;
                color: #dbeafe;
            }

            .pn-footer-col a:hover {
                color: #facc15;
            }

            .pn-footer-copy {
                padding-top: 12px;
                display: flex;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 10px;
                font-size: 0.76rem;
                color: #cbd5e1;
            }

            @media (max-width: 1024px) {
                .pn-footer-top {
                    grid-template-columns: 1fr;
                }
            }

            @media (max-width: 768px) {
                .pn-footer-cols {
                    grid-template-columns: 1fr;
                }
            }
        </style>
        <?php
    }
}

if (!function_exists('pn_render_header')) {
    function pn_render_header(string $activePage = 'home'): void
    {
        $loggedIn    = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
        $dashUrl     = pn_dashboard_url();
        $prefix      = pn_base_prefix();
        $isPanelPage = pn_is_panel_page();
        $partners    = pn_partners_list();
        $primaryPhone = $partners[0]['phone'] ?? '9638350798';
        $primaryRaw   = preg_replace('/\D+/', '', (string)($partners[0]['raw'] ?? $primaryPhone));
        ?>
        <header class="pn-header">
            <div class="pn-nav-wrap">
                <div class="pn-brand-group">
                    <button type="button" id="pnBackBtn" class="pn-back-btn" onclick="if(window.history.length>1){window.history.back();}else{window.location.href='<?= e($prefix) ?>index.php';}">← Back</button>
                    <a href="<?= e($prefix) ?>index.php" class="pn-brand">
                        <span class="pn-brand-main">PrimeNest</span>
                        <span class="pn-brand-sub">Realty</span>
                    </a>
                </div>

                <nav class="pn-nav-links" aria-label="Primary Navigation">
                    <?php if ($isPanelPage): ?>
                        <a href="<?= e($dashUrl) ?>" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                        <a href="<?= e($prefix) ?>properties.php" class="<?= $activePage === 'properties' ? 'active' : '' ?>">Properties</a>
                        <a href="<?= e($prefix) ?>broker/index.php" class="<?= $activePage === 'brokers' ? 'active' : '' ?>">Brokers</a>
                        <a href="<?= e($prefix) ?>appointments/index.php" class="<?= $activePage === 'appointments' ? 'active' : '' ?>">Appointments</a>
                    <?php else: ?>
                        <a href="<?= e($prefix) ?>index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
                        <a href="<?= e($prefix) ?>properties.php" class="<?= $activePage === 'properties' ? 'active' : '' ?>">Properties</a>
                        <a href="<?= e($prefix) ?>blogs.php" class="<?= $activePage === 'blogs' ? 'active' : '' ?>">Blogs</a>
                        <a href="<?= e($prefix) ?>about.php" class="<?= $activePage === 'about' ? 'active' : '' ?>">About</a>
                        <a href="<?= e($prefix) ?>contact.php" class="<?= $activePage === 'contact' ? 'active' : '' ?>">Contact</a>
                    <?php endif; ?>
                </nav>

                <div class="pn-nav-right">
                    <?php if (!$isPanelPage): ?>
                        <a href="tel:<?= e($primaryRaw) ?>" class="pn-phone-link">📞 +91 <?= e($primaryPhone) ?></a>
                    <?php endif; ?>

                    <?php if ($loggedIn): ?>
                        <a href="<?= e($dashUrl) ?>" class="pn-btn-login">Dashboard</a>
                        <a href="<?= e($prefix) ?>auth/logout.php" class="pn-btn-logout">Logout</a>
                    <?php else: ?>
                        <a href="<?= e($prefix) ?>auth/login.php" class="pn-btn-login">Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>
        <script>
            (function () {
                document.querySelectorAll('.pn-nav-links a').forEach(function (link) {
                    link.addEventListener('click', function () {
                        document.querySelectorAll('.pn-nav-links a').forEach(function (el) {
                            el.classList.remove('active', 'pn-nav-clicked');
                        });
                        link.classList.add('active', 'pn-nav-clicked');
                    });
                });
            })();
        </script>
        <?php
    }
}

if (!function_exists('pn_render_footer')) {
    function pn_render_footer(bool $showConnectBanner = true): void
    {
        $prefix = pn_base_prefix();
        $partners = pn_partners_list();
        $primaryPhone = $partners[0]['phone'] ?? '9638350798';
        $primaryRaw   = preg_replace('/\D+/', '', (string)($partners[0]['raw'] ?? $primaryPhone));
        ?>
        <?php if ($showConnectBanner): ?>
        <section class="pn-connect-banner">
            <h2>Connect With Us</h2>
            <p>If you're looking for trusted, high-value, well-managed real estate opportunities or want to collaborate for leasing &amp; property solutions — feel free to connect.</p>
            <a href="<?= e($prefix) ?>contact.php" class="pn-connect-btn">Get In Touch →</a>
        </section>
        <?php endif; ?>

        <footer class="pn-rich-footer">
            <div class="pn-footer-top">
                <div>
                    <div class="pn-f-brand">PrimeNest Realty<span>PROPERTY MANAGEMENT</span></div>
                    <div class="pn-f-est">SURAT · GUJARAT</div>
                    <p class="pn-f-desc">Premium residential and commercial real estate across Vesu, Adajan, Dindoli, and Piplod — guided by local market expertise.</p>
                    <div class="pn-f-addr">📍 Vesu &amp; Dindoli, Surat, Gujarat 395007</div>
                </div>

                <div class="pn-f-contact">
                    <h4>Contact</h4>
                    <ul class="pn-f-contact-list">
                        <?php foreach ($partners as $p): ?>
                            <?php $clean = preg_replace('/\D+/', '', (string)($p['raw'] ?? $p['phone'] ?? '')); ?>
                            <li><a href="tel:<?= e($clean) ?>">📞 <?= e($p['name'] ?? '') ?>: +91 <?= e($p['phone'] ?? '') ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="mailto:contact@primenestrealty.in">✉ contact@primenestrealty.in</a></li>
                    </ul>
                </div>
            </div>

            <div class="pn-footer-socials">
                <a href="<?= e($prefix) ?>contact.php">Facebook</a>
                <a href="<?= e($prefix) ?>contact.php">Instagram</a>
                <a href="<?= e($prefix) ?>contact.php">LinkedIn</a>
                <a href="<?= e($prefix) ?>contact.php">YouTube</a>
                <a href="https://wa.me/<?= e($primaryRaw) ?>" target="_blank" rel="noopener">WhatsApp</a>
            </div>

            <div class="pn-footer-cols">
                <div class="pn-footer-col">
                    <h4>Explore</h4>
                    <ul>
                        <li><a href="<?= e($prefix) ?>properties.php">2 BHK &amp; 3 BHK Apartments</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php">Villas &amp; Row Houses</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php">Office &amp; Commercial Spaces</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php">Buy Property in Surat</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php">Rent &amp; Lease in Surat</a></li>
                    </ul>
                </div>

                <div class="pn-footer-col">
                    <h4>Company</h4>
                    <ul>
                        <li><a href="<?= e($prefix) ?>about.php">About Us</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php">Projects</a></li>
                        <li><a href="<?= e($prefix) ?>blogs.php">Blogs &amp; Market Guides</a></li>
                        <li><a href="<?= e($prefix) ?>contact.php">Contact Us</a></li>
                    </ul>
                </div>

                <div class="pn-footer-col">
                    <h4>Resources</h4>
                    <ul>
                        <li><a href="<?= e($prefix) ?>properties.php?location=Vesu">Vesu Properties</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php?location=Adajan">Adajan Properties</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php?location=Dindoli">Dindoli Plots &amp; Homes</a></li>
                        <li><a href="<?= e($prefix) ?>properties.php?location=Piplod">Piplod Commercial</a></li>
                        <li><a href="<?= e($prefix) ?>auth/login.php">Broker / Admin Login</a></li>
                    </ul>
                </div>
            </div>

            <div class="pn-footer-copy">
                <div>© <?= e(date('Y')) ?> PrimeNest Realty, Surat. All rights reserved.</div>
                <div>Atul Baghel · Sumit Sharma · Kanhaiya Patel</div>
            </div>
        </footer>
        <?php
    }
}