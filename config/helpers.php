<?php
/*
|--------------------------------------------------------------------------
| PRIMENEST REALTY - COMMON HELPERS
|--------------------------------------------------------------------------
| File: config/helpers.php
|--------------------------------------------------------------------------
*/

if (!function_exists('pn_partners')) {
    function pn_partners(): array
    {
        return [
            [
                "name"  => "Atul Baghel",
                "role"  => "Founder & Managing Partner",
                "phone" => "9638350798",
                "raw"   => "919638350798",
            ],
            [
                "name"  => "Sumit Sharma",
                "role"  => "Partner",
                "phone" => "8140189202",
                "raw"   => "918140189202",
            ],
            [
                "name"  => "Kanhaiya Patel",
                "role"  => "Partner",
                "phone" => "88662 57719",
                "raw"   => "918866257719",
            ],
        ];
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists('formatInr')) {
    function formatInr($amount, int $decimals = 2): string
    {
        if ($amount === null || $amount === '') {
            return '₹0.00';
        }
        if (!is_numeric($amount)) {
            return e((string)$amount);
        }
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

if (!function_exists('pn_render_partners')) {
    function pn_render_partners(?array $partners = null): void
    {
        $list = $partners ?? pn_partners();
        echo '<div class="partners-strip">';
        foreach ($list as $p) {
            $name  = e($p['name'] ?? '');
            $role  = e($p['role'] ?? '');
            $phone = e($p['phone'] ?? '');
            $raw   = e($p['raw'] ?? preg_replace('/\D+/', '', (string)($p['phone'] ?? '')));
            echo '<div class="partner-item">';
            echo '<strong>' . $name . '</strong>';
            echo '<small>' . $role . '</small>';
            echo '<a href="tel:' . $raw . '">📞 ' . $phone . '</a>';
            echo '</div>';
        }
        echo '</div>';
    }
}

if (!function_exists('pn_css_version')) {
    function pn_css_version(): string
    {
        $cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
        return file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';
    }
}

if (!function_exists('pn_asset_prefix')) {
    function pn_asset_prefix(): string
    {
        $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
        $scriptDir   = str_replace('\\', '/', realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));

        if ($scriptDir !== '' && strpos($scriptDir, $projectRoot) === 0) {
            $rel = trim(substr($scriptDir, strlen($projectRoot)), '/');
            if ($rel !== '') {
                $depth = count(explode('/', $rel));
                return str_repeat('../', $depth);
            }
        }
        return '';
    }
}

if (!function_exists('pn_inject_nav_theme')) {
    function pn_inject_nav_theme(): void
    {
        if (PHP_SAPI === 'cli' || defined('PN_NAV_THEME_INJECTED')) {
            return;
        }
        define('PN_NAV_THEME_INJECTED', true);
        $ver    = e(pn_css_version());
        $prefix = e(pn_asset_prefix());
        ?>
        <link rel="stylesheet" href="<?= $prefix ?>assets/css/primenest-style.css?v=<?= $ver ?>" />
        <style id="pn-global-golden-nav">
            .nav-links,
            .pn-nav-links {
                gap: 16px !important;
            }
            .nav-links a,
            .pn-nav-links a {
                display: inline-block !important;
                padding: 8px 13px !important;
                border-radius: 8px !important;
                color: #13294b !important;
                font-weight: 600 !important;
                border-bottom: 3px solid transparent !important;
                transition: transform 0.2s ease, color 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease !important;
            }
            .nav-links a:hover,
            .pn-nav-links a:hover {
                color: #9a7414 !important;
                background-color: rgba(197, 155, 39, 0.14) !important;
                border-bottom-color: #c59b27 !important;
                transform: scale(1.06) !important;
            }
            .nav-links a.active,
            .nav-links a.pn-nav-clicked,
            .nav-links a:active,
            .pn-nav-links a.active,
            .pn-nav-links a.pn-nav-clicked,
            .pn-nav-links a:active {
                color: #9a7414 !important;
                font-weight: 800 !important;
                background-color: rgba(197, 155, 39, 0.18) !important;
                border-bottom-color: #c59b27 !important;
                box-shadow: 0 4px 12px rgba(197, 155, 39, 0.24) !important;
                transform: scale(1.08) !important;
            }
        </style>
        <script id="pn-global-golden-nav-js">
            document.addEventListener('DOMContentLoaded', function () {
                var currentPage = (window.location.pathname.split('/').pop() || 'index.php').toLowerCase();
                var navLinks = document.querySelectorAll('.nav-links a, .pn-nav-links a');
                var prefix = <?= json_encode(pn_asset_prefix()) ?>;

                navLinks.forEach(function (link) {
                    var txt = (link.textContent || '').trim().toLowerCase();
                    var href = (link.getAttribute('href') || '').trim();

                    if (txt === 'about' || href.toLowerCase() === 'index.php#about' || href.toLowerCase().endsWith('#about')) {
                        var aboutTarget = prefix + 'about.php';
                        link.setAttribute('href', aboutTarget);
                        href = aboutTarget;
                    }

                    var targetPage = href.split('?')[0].split('#')[0].split('/').pop().toLowerCase();
                    if (targetPage && targetPage === currentPage) {
                        link.classList.add('active');
                    }

                    link.addEventListener('click', function () {
                        navLinks.forEach(function (el) {
                            el.classList.remove('active', 'pn-nav-clicked');
                        });
                        link.classList.add('active', 'pn-nav-clicked');
                    });
                });
            });
        </script>
        <?php
    }
}

pn_inject_nav_theme();