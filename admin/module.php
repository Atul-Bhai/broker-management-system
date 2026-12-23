<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

if (!isset($_SESSION['admin_id']) && empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

$partners = function_exists('pn_partners_list') ? pn_partners_list() : (function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
]);

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261202';

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);
$type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'properties';

$allowed = [
    'properties'   => ['title' => 'Properties', 'table' => 'properties'],
    'blogs'        => ['title' => 'Blogs', 'table' => 'blogs'],
    'brokers'      => ['title' => 'Brokers', 'table' => 'brokers'],
    'clients'      => ['title' => 'Clients', 'table' => 'clients'],
    'appointments' => ['title' => 'Appointments', 'table' => 'appointments'],
    'deals'        => ['title' => 'Deals', 'table' => 'deals'],
    'payments'     => ['title' => 'Payments', 'table' => 'payments'],
    'commissions'  => ['title' => 'Commissions', 'table' => 'commissions'],
    'enquiries'    => ['title' => 'Enquiries', 'table' => 'enquiries'],
];

if (!array_key_exists($type, $allowed)) {
    $type = 'properties';
}

$moduleTabConfig = [
    'properties' => [
        'all_label'     => 'All Properties',
        'tab1_key'      => 'available',
        'tab1_label'    => 'Available',
        'tab2_key'      => 'sold',
        'tab2_label'    => 'Sold',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Available',
        'btn1_val'      => 'available',
        'btn2_label'    => 'Sold',
        'btn2_val'      => 'sold',
        'restore_label' => 'Restore (Available)',
        'restore_val'   => 'available',
    ],
    'blogs' => [
        'all_label'     => 'All Blogs',
        'tab1_key'      => 'approved',
        'tab1_label'    => 'Published',
        'tab2_key'      => 'pending',
        'tab2_label'    => 'Pending',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Approve',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore (Published)',
        'restore_val'   => 'approved',
    ],
    'brokers' => [
        'all_label'     => 'All Brokers',
        'tab1_key'      => 'approved',
        'tab1_label'    => 'Active',
        'tab2_key'      => 'pending',
        'tab2_label'    => 'Pending',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Approve',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore (Active)',
        'restore_val'   => 'approved',
    ],
    'clients' => [
        'all_label'     => 'All Clients',
        'tab1_key'      => 'approved',
        'tab1_label'    => 'Active',
        'tab2_key'      => 'pending',
        'tab2_label'    => 'Pending',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Approve',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore (Active)',
        'restore_val'   => 'approved',
    ],
    'appointments' => [
        'all_label'     => 'All Appointments',
        'tab1_key'      => 'pending',
        'tab1_label'    => 'Pending',
        'tab2_key'      => 'approved',
        'tab2_label'    => 'Approved',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Approve',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore',
        'restore_val'   => 'pending',
    ],
    'deals' => [
        'all_label'     => 'All Deals',
        'tab1_key'      => 'pending',
        'tab1_label'    => 'Pending',
        'tab2_key'      => 'approved',
        'tab2_label'    => 'Approved',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Approve',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore',
        'restore_val'   => 'pending',
    ],
    'payments' => [
        'all_label'     => 'All Payments',
        'tab1_key'      => 'pending',
        'tab1_label'    => 'Pending',
        'tab2_key'      => 'approved',
        'tab2_label'    => 'Paid',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Mark Paid',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore',
        'restore_val'   => 'pending',
    ],
    'commissions' => [
        'all_label'     => 'All Commissions',
        'tab1_key'      => 'pending',
        'tab1_label'    => 'Pending',
        'tab2_key'      => 'approved',
        'tab2_label'    => 'Paid',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Mark Paid',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore',
        'restore_val'   => 'pending',
    ],
    'enquiries' => [
        'all_label'     => 'All Enquiries',
        'tab1_key'      => 'pending',
        'tab1_label'    => 'Pending',
        'tab2_key'      => 'approved',
        'tab2_label'    => 'Approved',
        'del_label'     => 'Deleted',
        'btn1_label'    => 'Pending',
        'btn1_val'      => 'pending',
        'btn2_label'    => 'Approve',
        'btn2_val'      => 'approved',
        'restore_label' => 'Restore',
        'restore_val'   => 'pending',
    ],
];

$curCfg = $moduleTabConfig[$type] ?? $moduleTabConfig['enquiries'];

$recFilter = isset($_GET['filter']) ? strtolower(trim((string)$_GET['filter'])) : 'all';
$validFilters = ['all', 'available', 'sold', 'approved', 'pending', 'deleted'];
if (!in_array($recFilter, $validFilters, true)) {
    $recFilter = 'all';
}

$meta  = $allowed[$type];
$table = preg_replace('/[^a-zA-Z0-9_]/', '', $meta['table']);
$msg   = '';
$err   = '';

function pnDefaultBlogsSeedItems(): array
{
    return [
        ['title' => '3 BHK & 4 BHK Luxury Apartments in Vesu, Surat – PrimeNest Realty Listings', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'Explore spacious 3 BHK & 4 BHK gated apartments near VIP Road and University Road in Vesu, Surat.', 'content' => 'Explore spacious 3 BHK & 4 BHK gated apartments near VIP Road and University Road in Vesu, Surat with modern clubhouse amenities, covered parking, and PrimeNest Realty site-visit support.'],
        ['title' => 'SNS Arista Vesu Surat – Commercial Offices & Showrooms Available via PrimeNest', 'category' => 'Commercial Offices', 'author' => 'PrimeNest Realty', 'excerpt' => 'SNS Arista is a commercial complex located Opp. Happy Residency, Vesu, Surat.', 'content' => 'SNS Arista is a commercial complex located Opp. Happy Residency, Vesu, Surat, featuring main-road showrooms and corporate office spaces for sale and lease.'],
        ['title' => 'SNS Axis Nanpura Surat – Commercial Offices & Business Spaces Near Mahavir Hospital', 'category' => 'Retail Showrooms', 'author' => 'PrimeNest Realty', 'excerpt' => 'Located Opp. Jivan Bharti School near Mahavir Hospital in Nanpura, Surat.', 'content' => 'Located Opp. Jivan Bharti School near Mahavir Hospital in Nanpura, Surat, SNS Axis offers central-city office units and commercial spaces with convenient connectivity.'],
        ['title' => 'Dindoli Surat Properties – Budget 2 BHK Flats, Row Houses & Residential Plots', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'Discover affordable 2 BHK apartments, gated row houses, and residential plots in Dindoli, Surat.', 'content' => 'Discover affordable 2 BHK apartments, gated row houses, and residential plots in Dindoli, Surat — curated by PrimeNest Realty for families and first-time homebuyers.'],
        ['title' => 'Khatu Shyam Mandir & VIP Road Surat – Premium Flats & High-Street Retail Spaces', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'The Khatu Shyam Mandir–VIP Road–Bhimrad corridor features modern 3 & 4 BHK apartments.', 'content' => 'The Khatu Shyam Mandir–VIP Road–Bhimrad corridor features modern 3 & 4 BHK apartments and bustling commercial complexes for retail brands and offices.'],
        ['title' => 'Adajan & Pal Galaxy Circle Surat – 2 BHK, 3 BHK & 4 BHK Family Residences', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'Looking for a home near Galaxy Circle, Pal, or Gaurav Path in Adajan?', 'content' => 'Looking for a home near Galaxy Circle, Pal, or Gaurav Path in Adajan? PrimeNest Realty brings verified 2, 3 & 4 BHK flats in established family neighborhoods.'],
        ['title' => 'Piplod & Dumas Road Commercial Properties – Showrooms, Cafes & Corporate Offices', 'category' => 'Pre-Leased Investments', 'author' => 'PrimeNest Realty', 'excerpt' => 'Set up your flagship showroom, restaurant, or corporate office on Piplod and Dumas Road.', 'content' => 'Set up your flagship showroom, restaurant, or corporate office on Piplod and Dumas Road — Surat’s high-footfall commercial and lifestyle stretch.'],
        ['title' => 'Bhimrad & Althan Surat – Modern 2 BHK & 3 BHK Flats for Sale and Rent', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'Bhimrad and Althan offer newly built 2 BHK & 3 BHK apartments just minutes from VIP Road and Vesu.', 'content' => 'Bhimrad and Althan offer newly built 2 BHK & 3 BHK apartments just minutes from VIP Road and Vesu, ideal for working professionals and nuclear families.'],
        ['title' => 'Jahangirpura & Olpad Road Surat – Independent Row Houses, Villas & Plots', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'Looking for an independent row house, villa, or open residential plot in Surat?', 'content' => 'Looking for an independent row house, villa, or open residential plot in Surat? Explore peaceful gated communities in Jahangirpura and Olpad Road.'],
        ['title' => 'Saroli & Kadodara Surat – Warehouses, Textile Godowns & Industrial Spaces', 'category' => 'Industrial Properties', 'author' => 'PrimeNest Realty', 'excerpt' => 'PrimeNest Realty connects textile traders, distributors, and logistics operators with RCC godowns.', 'content' => 'PrimeNest Realty connects textile traders, distributors, and logistics operators with RCC godowns, warehouses, and industrial plots in Saroli and Kadodara.'],
        ['title' => 'Furnished & Semi-Furnished 2 BHK & 3 BHK Flats for Rent in Surat', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'Searching for a rental home in Surat? Browse ready-to-shift furnished and semi-furnished apartments.', 'content' => 'Searching for a rental home in Surat? Browse ready-to-shift furnished and semi-furnished apartments across Vesu, Adajan, Piplod, and Dindoli.'],
        ['title' => 'Retail Shops for Rent & Sale in Surat – High-Footfall Commercial Complexes', 'category' => 'Retail Showrooms', 'author' => 'PrimeNest Realty', 'excerpt' => 'Expand your retail store, salon, pharmacy, or cafe in Surat with ground-floor commercial shops.', 'content' => 'Expand your retail store, salon, pharmacy, or cafe in Surat with ground-floor commercial shops in high-footfall residential and market catchments.'],
        ['title' => 'Pre-Leased Commercial Offices & Showrooms in Surat – Steady Rental Properties', 'category' => 'Pre-Leased Investments', 'author' => 'PrimeNest Realty', 'excerpt' => 'Explore pre-leased offices and commercial units in Surat’s established business hubs.', 'content' => 'Explore pre-leased offices and commercial units in Surat’s established business hubs for investors seeking immediate monthly rental returns.'],
        ['title' => 'How to List Your Flat, Shop, Plot or Office on PrimeNest Realty Surat', 'category' => 'Commercial Offices', 'author' => 'PrimeNest Realty', 'excerpt' => 'Registered brokers and admins in Surat list residential flats, row houses, plots, shops, and offices.', 'content' => 'Registered brokers and admins in Surat list residential flats, row houses, plots, shops, and offices on PrimeNest Realty to connect with genuine buyers and tenants.'],
        ['title' => 'Book a Guided Property Site Visit in Surat with PrimeNest Realty', 'category' => 'Residential', 'author' => 'PrimeNest Realty', 'excerpt' => 'Compare multiple residential and commercial properties across Surat in one scheduled visit.', 'content' => 'Compare multiple residential and commercial properties across Surat in one scheduled visit with local guidance from Atul Baghel, Sumit Sharma, and Kanhaiya Patel.'],
    ];
}

function pnModuleRedirect(string $type, string $okMsg = '', string $errMsg = '', string $filter = ''): void
{
    if ($okMsg !== '') {
        $_SESSION['pn_mod_flash_ok'] = $okMsg;
    }
    if ($errMsg !== '') {
        $_SESSION['pn_mod_flash_err'] = $errMsg;
    }
    $url = "module.php?type=" . urlencode($type) . "&saved=1";
    if ($filter !== '' && $filter !== 'all') {
        $url .= "&filter=" . urlencode($filter);
    }
    header("Location: " . $url);
    exit;
}

if (isset($_GET['saved'])) {
    if (!empty($_SESSION['pn_mod_flash_ok'])) {
        $msg = (string)$_SESSION['pn_mod_flash_ok'];
        unset($_SESSION['pn_mod_flash_ok']);
    }
    if (!empty($_SESSION['pn_mod_flash_err'])) {
        $err = (string)$_SESSION['pn_mod_flash_err'];
        unset($_SESSION['pn_mod_flash_err']);
    }
}

function pnHasColumn($conn, string $table, string $column): bool
{
    if (!$conn) {
        return false;
    }
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeCol   = $conn->real_escape_string($column);
    try {
        $res = @$conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
        return (bool)($res && $res->num_rows > 0);
    } catch (Throwable $ex) {
        return false;
    }
}

function pnHasTable($conn, string $table): bool
{
    if (!$conn) {
        return false;
    }
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    try {
        $res = @$conn->query("SHOW TABLES LIKE '{$safeTable}'");
        return (bool)($res && $res->num_rows > 0);
    } catch (Throwable $ex) {
        return false;
    }
}

function pnFirstExistingColumn($conn, string $table, array $candidates): ?string
{
    foreach ($candidates as $col) {
        if (pnHasColumn($conn, $table, $col)) {
            return $col;
        }
    }
    return null;
}

function pnGetPrimaryKeyCol($conn, string $table): string
{
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if ($conn) {
        try {
            $res = @$conn->query("SHOW KEYS FROM `{$safeTable}` WHERE Key_name = 'PRIMARY'");
            if ($res && $row = $res->fetch_assoc()) {
                $colName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($row['Column_name'] ?? ''));
                if ($colName !== '') {
                    return $colName;
                }
            }
        } catch (Throwable $ex) {
            // fallback below
        }
    }
    $singular = rtrim($safeTable, 's');
    return pnFirstExistingColumn($conn, $table, ['id', $singular . '_id', $safeTable . '_id']) ?? 'id';
}

function pnEnsureSoftDeleteSupport($conn, string $table): void
{
    $statusCol = pnFirstExistingColumn($conn, $table, ['status', 'payout_status', 'payment_status']);
    if (!$conn || !$statusCol || !pnHasTable($conn, $table)) {
        return;
    }
    try {
        $res = @$conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$conn->real_escape_string($statusCol)}'");
        if ($res && $col = $res->fetch_assoc()) {
            $colType = strtolower((string)($col['Type'] ?? ''));
            if (strpos($colType, 'enum(') === 0 && strpos($colType, "'deleted'") === false) {
                @$conn->query("ALTER TABLE `{$table}` MODIFY COLUMN `{$statusCol}` VARCHAR(32) NOT NULL DEFAULT 'pending'");
            }
        }
    } catch (Throwable $ex) {
        // ignore if alter not allowed
    }
}

if ($conn && pnHasTable($conn, $table)) {
    pnEnsureSoftDeleteSupport($conn, $table);
}

function pnNormalizeStatusForDb($conn, string $table, string $statusCol, string $rawStatus, string $moduleType = ''): string
{
    $s = strtolower(trim($rawStatus));
    if ($s === 'approved' && $conn) {
        $colRes = @$conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$conn->real_escape_string($statusCol)}'");
        if ($colRes && $colInfo = $colRes->fetch_assoc()) {
            $colType = strtolower((string)($colInfo['Type'] ?? ''));
            if (strpos($colType, 'enum(') === 0 && strpos($colType, "'approved'") === false) {
                $preferredOrder = ($moduleType === 'appointments')
                    ? ["'confirmed'", "'approved'", "'completed'", "'active'"]
                    : ((in_array($moduleType, ['payments', 'commissions'], true))
                        ? ["'paid'", "'completed'", "'approved'"]
                        : ["'published'", "'active'", "'available'", "'completed'", "'paid'", "'confirmed'"]);
                foreach ($preferredOrder as $cand) {
                    if (strpos($colType, $cand) !== false) {
                        return trim($cand, "'");
                    }
                }
            }
        }
    }
    return $s;
}

function pnClassifyRecordStatus(string $moduleType, string $rawStatus): string
{
    $norm = strtolower(trim($rawStatus));
    if ($norm === 'deleted' || $norm === 'inactive') {
        return 'deleted';
    }
    if ($moduleType === 'properties') {
        return ($norm === 'sold') ? 'sold' : 'available';
    }
    $approvedSet = ['approved', 'approve', 'completed', 'complete', 'paid', 'closed', 'published', 'active', 'available', 'confirmed'];
    if (in_array($norm, $approvedSet, true)) {
        return 'approved';
    }
    return 'pending';
}

function pnStatusBadgeHtml(string $rawStatus): string
{
    $norm = strtolower(trim($rawStatus));
    if ($norm === 'deleted' || $norm === 'inactive') {
        return '<span class="st-badge st-deleted">Deleted</span>';
    }
    if ($norm === 'sold') {
        return '<span class="st-badge st-sold">Sold</span>';
    }
    $approvedSet = ['approved', 'approve', 'completed', 'complete', 'paid', 'closed', 'published', 'active', 'available', 'confirmed'];
    $isApproved = in_array($norm, $approvedSet, true);
    $badgeClass = $isApproved ? 'st-badge st-approved' : 'st-badge st-pending';
    $label = $rawStatus !== '' ? ucfirst($rawStatus) : 'Pending';
    return '<span class="' . $badgeClass . '">' . e($label) . '</span>';
}

function pnUploadMedia(string $fieldName, string $subDir, string &$errOut): string
{
    if (empty($_FILES[$fieldName]['name']) || (int)($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return '';
    }
    $tmpName = $_FILES[$fieldName]['tmp_name'];
    $ext = strtolower(pathinfo((string)$_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowedExts, true)) {
        $errOut = 'Sirf JPG, PNG, WEBP, ya GIF image hi upload karein.';
        return '';
    }
    $cleanSub = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'general';
    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $cleanSub;
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    $newFile = $cleanSub . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (@move_uploaded_file($tmpName, $uploadDir . DIRECTORY_SEPARATOR . $newFile)) {
        return 'uploads/' . $cleanSub . '/' . $newFile;
    }
    $errOut = 'Image upload nahi ho saki.';
    return '';
}

function pnUploadArrayItemMedia(string $fieldName, int $idx, string $subDir, string &$errOut): string
{
    if (
        empty($_FILES[$fieldName]['name'][$idx]) ||
        (int)($_FILES[$fieldName]['error'][$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
    ) {
        return '';
    }
    $tmpName = $_FILES[$fieldName]['tmp_name'][$idx] ?? '';
    $origName = (string)($_FILES[$fieldName]['name'][$idx] ?? '');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowedExts, true)) {
        $errOut = 'Sirf JPG, PNG, WEBP, ya GIF image hi upload karein.';
        return '';
    }
    $cleanSub = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'general';
    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $cleanSub;
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    $newFile = $cleanSub . '_' . time() . '_' . $idx . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if ($tmpName !== '' && @move_uploaded_file($tmpName, $uploadDir . DIRECTORY_SEPARATOR . $newFile)) {
        return 'uploads/' . $cleanSub . '/' . $newFile;
    }
    $errOut = 'Image upload nahi ho saki.';
    return '';
}

function pnInsertSingleBlog($conn, array $bData, string $bImg): bool
{
    if (!$conn || !pnHasTable($conn, 'blogs')) {
        return false;
    }
    $bTitle   = $bData['title'];
    $bCat     = $bData['category'] !== '' ? $bData['category'] : 'Market Guide';
    $bAuthor  = $bData['author'] !== '' ? $bData['author'] : ($_SESSION['user_name'] ?? 'Atul Baghel');
    $bContent = $bData['content'] !== '' ? $bData['content'] : ($bData['excerpt'] !== '' ? $bData['excerpt'] : $bTitle);
    $bExcerpt = $bData['excerpt'] !== '' ? $bData['excerpt'] : mb_substr($bContent, 0, 160);

    $cols = [];
    $placeholders = [];
    $typesStr = '';
    $vals = [];

    if (pnHasColumn($conn, 'blogs', 'title')) {
        $cols[] = 'title'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bTitle;
    }
    if (pnHasColumn($conn, 'blogs', 'slug')) {
        $slugBase = preg_replace('/[^a-z0-9]+/', '-', strtolower($bTitle));
        $slugVal = trim($slugBase, '-') . '-' . time() . '-' . mt_rand(10, 99);
        $cols[] = 'slug'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $slugVal;
    }
    if (pnHasColumn($conn, 'blogs', 'category')) {
        $cols[] = 'category'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bCat;
    }
    if (pnHasColumn($conn, 'blogs', 'author')) {
        $cols[] = 'author'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bAuthor;
    }
    if (pnHasColumn($conn, 'blogs', 'excerpt')) {
        $cols[] = 'excerpt'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bExcerpt;
    }
    if (pnHasColumn($conn, 'blogs', 'content')) {
        $cols[] = 'content'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bContent;
    } elseif (pnHasColumn($conn, 'blogs', 'description')) {
        $cols[] = 'description'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bContent;
    }
    if ($bImg !== '') {
        if (pnHasColumn($conn, 'blogs', 'image')) {
            $cols[] = 'image'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bImg;
        } elseif (pnHasColumn($conn, 'blogs', 'image_path')) {
            $cols[] = 'image_path'; $placeholders[] = '?'; $typesStr .= 's'; $vals[] = $bImg;
        }
    }
    if (pnHasColumn($conn, 'blogs', 'status')) {
        $cols[] = 'status'; $placeholders[] = "'published'";
    }

    if (empty($cols)) {
        return false;
    }
    $bSql = "INSERT INTO blogs (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
    $bStmt = @$conn->prepare($bSql);
    if (!$bStmt) {
        return false;
    }
    $bStmt->bind_param($typesStr, ...$vals);
    $ok = $bStmt->execute();
    $bStmt->close();
    return (bool)$ok;
}

function pnSeedDefaultBlogsIfEmpty($conn): void
{
    if (!$conn || !pnHasTable($conn, 'blogs')) {
        return;
    }
    try {
        $chk = @$conn->query("SELECT COUNT(*) AS cnt FROM `blogs`");
        if ($chk && $row = $chk->fetch_assoc()) {
            if ((int)($row['cnt'] ?? 0) === 0) {
                $seedList = array_reverse(pnDefaultBlogsSeedItems());
                foreach ($seedList as $item) {
                    pnInsertSingleBlog($conn, $item, '');
                }
            }
        }
    } catch (Throwable $ex) {
        // ignore
    }
}

if ($type === 'blogs' && $conn) {
    pnSeedDefaultBlogsIfEmpty($conn);
}

function pnInsertSingleProperty($conn, array $data, string $uploadedRelPath): bool
{
    if (!$conn || !pnHasTable($conn, 'properties')) {
        return false;
    }
    $cols = [];
    $placeholders = [];
    $typesStr = '';
    $vals = [];

    $addCol = static function (string $colName, string $bindType, $val) use (&$cols, &$placeholders, &$typesStr, &$vals, $conn): void {
        if (pnHasColumn($conn, 'properties', $colName)) {
            $cols[] = "`{$colName}`";
            $placeholders[] = '?';
            $typesStr .= $bindType;
            $vals[] = $val;
        }
    };

    $addCol('title', 's', $data['title']);
    $addCol('location', 's', $data['location']);
    $addCol('city', 's', 'Surat');
    $addCol('price', 'd', (float)$data['price']);
    $addCol('property_type', 's', $data['property_type']);
    if ($data['category'] !== '') {
        $addCol('category', 's', $data['category']);
    }
    $addCol('listing_type', 's', $data['listing_type']);
    $addCol('bedrooms', 'i', (int)$data['bedrooms']);
    $addCol('bathrooms', 'i', (int)$data['bathrooms']);
    if ($data['area'] !== '') {
        $addCol('area', 's', $data['area']);
    }
    if ($data['description'] !== '') {
        $addCol('description', 's', $data['description']);
    }
    if ($uploadedRelPath !== '') {
        $addCol('image', 's', $uploadedRelPath);
    }
    if (pnHasColumn($conn, 'properties', 'status')) {
        $cols[] = '`status`';
        $placeholders[] = "'available'";
    }

    if (empty($cols)) {
        return false;
    }
    $insertSql = "INSERT INTO properties (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
    $stmt = @$conn->prepare($insertSql);
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param($typesStr, ...$vals);
    $ok = $stmt->execute();
    $newPropId = $ok ? (int)$conn->insert_id : 0;
    $stmt->close();

    if ($ok && $uploadedRelPath !== '' && $newPropId > 0 && pnHasTable($conn, 'property_images')) {
        $imgStmt = @$conn->prepare("INSERT INTO property_images (property_id, image_path) VALUES (?, ?)");
        if ($imgStmt) {
            $imgStmt->bind_param("is", $newPropId, $uploadedRelPath);
            @$imgStmt->execute();
            $imgStmt->close();
        }
    }
    return (bool)$ok;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    $postAction = $_POST['action'] ?? 'create';
    $returnFilter = (string)($_POST['current_filter'] ?? $recFilter);
    $pkCol = pnGetPrimaryKeyCol($conn, $table);
    $statusCol = pnFirstExistingColumn($conn, $table, ['status', 'payout_status', 'payment_status']);

    if ($postAction === 'delete') {
        $recId = (int)($_POST['id'] ?? 0);
        if ($recId > 0 && pnHasTable($conn, $table)) {
            if ($statusCol !== null) {
                $stmt = @$conn->prepare("UPDATE `{$table}` SET `{$statusCol}` = 'deleted' WHERE `{$pkCol}` = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param("i", $recId);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, $meta['title'] . ' #' . $recId . ' Deleted tab mein move ho gaya!', '', $returnFilter);
                    }
                    $stmt->close();
                }
            }
            $stmt = @$conn->prepare("DELETE FROM `{$table}` WHERE `{$pkCol}` = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $recId);
                if ($stmt->execute()) {
                    $stmt->close();
                    pnModuleRedirect($type, $meta['title'] . ' record #' . $recId . ' delete ho gaya!', '', $returnFilter);
                } else {
                    $dbErr = (string)$stmt->error;
                    $stmt->close();
                    pnModuleRedirect($type, '', 'Record delete nahi ho saka: ' . $dbErr, $returnFilter);
                }
            }
        }
    } elseif ($postAction === 'permanent_delete') {
        $recId = (int)($_POST['id'] ?? 0);
        if ($recId > 0 && pnHasTable($conn, $table)) {
            if ($type === 'properties' && pnHasTable($conn, 'property_images')) {
                $dImg = @$conn->prepare("DELETE FROM `property_images` WHERE `property_id` = ?");
                if ($dImg) {
                    $dImg->bind_param("i", $recId);
                    @$dImg->execute();
                    $dImg->close();
                }
            }
            $stmt = @$conn->prepare("DELETE FROM `{$table}` WHERE `{$pkCol}` = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $recId);
                if ($stmt->execute()) {
                    $stmt->close();
                    pnModuleRedirect($type, $meta['title'] . ' #' . $recId . ' permanently delete ho gaya!', '', $returnFilter);
                }
                $stmt->close();
            }
        }
        pnModuleRedirect($type, '', 'Permanent delete nahi ho saka.', $returnFilter);
    } elseif ($postAction === 'update_status') {
        $recId = (int)($_POST['id'] ?? 0);
        $newStatus = strtolower(trim((string)($_POST['new_status'] ?? '')));
        if ($recId > 0 && $statusCol !== null && $newStatus !== '' && pnHasTable($conn, $table)) {
            $dbStatus = pnNormalizeStatusForDb($conn, $table, $statusCol, $newStatus, $type);
            $stmt = @$conn->prepare("UPDATE `{$table}` SET `{$statusCol}` = ? WHERE `{$pkCol}` = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("si", $dbStatus, $recId);
                if ($stmt->execute()) {
                    $stmt->close();
                    pnModuleRedirect($type, 'Status "' . $dbStatus . '" update ho gaya!', '', $returnFilter);
                } else {
                    $dbErr = (string)$stmt->error;
                    $stmt->close();
                    pnModuleRedirect($type, '', 'Status update nahi ho saka: ' . $dbErr, $returnFilter);
                }
            } else {
                pnModuleRedirect($type, '', 'Status query prepare nahi ho saki: ' . (string)$conn->error, $returnFilter);
            }
        } else {
            pnModuleRedirect($type, '', 'Status column ya record ID nahi mila.', $returnFilter);
        }
    } elseif ($postAction === 'edit_record') {
        $recId = (int)($_POST['id'] ?? 0);
        if ($recId > 0 && pnHasTable($conn, $table)) {
            $sets = [];
            $typesStr = '';
            $vals = [];

            $addSet = static function (string $colName, string $bindType, $val) use (&$sets, &$typesStr, &$vals, $conn, $table): void {
                if (pnHasColumn($conn, $table, $colName)) {
                    $sets[] = "`{$colName}` = ?";
                    $typesStr .= $bindType;
                    $vals[] = $val;
                }
            };

            if ($type === 'properties') {
                $title = trim((string)($_POST['title'] ?? ''));
                $loc   = trim((string)($_POST['location'] ?? ''));
                if ($title === '' || $loc === '') {
                    pnModuleRedirect($type, '', 'Edit ke liye property title aur location bharein.', $returnFilter);
                }
                $uploadedRelPath = pnUploadMedia('edit_property_image', 'properties', $err);
                if ($err !== '') {
                    pnModuleRedirect($type, '', $err, $returnFilter);
                }
                $stVal = strtolower(trim((string)($_POST['status'] ?? 'available')));
                if (!in_array($stVal, ['available', 'sold', 'deleted'], true)) {
                    $stVal = 'available';
                }
                $addSet('title', 's', $title);
                $addSet('location', 's', $loc);
                $addSet('price', 'd', (float)($_POST['price'] ?? 0));
                $addSet('property_type', 's', trim((string)($_POST['property_type'] ?? 'Residential')));
                $addSet('category', 's', trim((string)($_POST['category'] ?? 'Apartment')));
                $addSet('listing_type', 's', trim((string)($_POST['listing_type'] ?? 'Sale')));
                $addSet('bedrooms', 'i', (int)($_POST['bedrooms'] ?? 0));
                $addSet('bathrooms', 'i', (int)($_POST['bathrooms'] ?? 0));
                $addSet('area', 's', trim((string)($_POST['area'] ?? '')));
                $addSet('description', 's', trim((string)($_POST['description'] ?? '')));
                $addSet('status', 's', $stVal);
                if ($uploadedRelPath !== '') {
                    $addSet('image', 's', $uploadedRelPath);
                }
            } elseif ($type === 'blogs') {
                $bTitle = trim((string)($_POST['title'] ?? ''));
                if ($bTitle === '') {
                    pnModuleRedirect($type, '', 'Edit ke liye blog title bharein.', $returnFilter);
                }
                $bCat     = trim((string)($_POST['category'] ?? 'Market Guide'));
                $bAuthor  = trim((string)($_POST['author'] ?? ($_SESSION['user_name'] ?? 'Atul Baghel')));
                $bExcerpt = trim((string)($_POST['excerpt'] ?? ''));
                $bContent = trim((string)($_POST['content'] ?? ''));
                if ($bContent === '') {
                    $bContent = $bExcerpt !== '' ? $bExcerpt : $bTitle;
                }
                if ($bExcerpt === '') {
                    $bExcerpt = mb_substr($bContent, 0, 160);
                }
                $bImg = pnUploadMedia('edit_blog_image', 'blogs', $err);
                if ($err !== '') {
                    pnModuleRedirect($type, '', $err, $returnFilter);
                }
                $addSet('title', 's', $bTitle);
                $addSet('category', 's', $bCat);
                $addSet('author', 's', $bAuthor);
                $addSet('excerpt', 's', $bExcerpt);
                if (pnHasColumn($conn, 'blogs', 'content')) {
                    $addSet('content', 's', $bContent);
                } elseif (pnHasColumn($conn, 'blogs', 'description')) {
                    $addSet('description', 's', $bContent);
                }
                if ($bImg !== '') {
                    if (pnHasColumn($conn, 'blogs', 'image')) {
                        $addSet('image', 's', $bImg);
                    } elseif (pnHasColumn($conn, 'blogs', 'image_path')) {
                        $addSet('image_path', 's', $bImg);
                    }
                }
            } elseif ($type === 'brokers') {
                $bName  = trim((string)($_POST['name'] ?? ''));
                $bPhone = trim((string)($_POST['phone'] ?? ''));
                $bRate  = (float)($_POST['commission_rate'] ?? 0);
                $nCol   = pnFirstExistingColumn($conn, 'brokers', ['name', 'broker_name', 'full_name']);
                if ($nCol !== null && $bName !== '') {
                    $addSet($nCol, 's', $bName);
                }
                $addSet('phone', 's', $bPhone);
                $addSet('commission_rate', 'd', $bRate);
            } elseif ($type === 'clients') {
                $cName = trim((string)($_POST['name'] ?? ''));
                $cPhn  = trim((string)($_POST['phone'] ?? ''));
                $cLoc  = trim((string)($_POST['preferred_location'] ?? ''));
                $nCol  = pnFirstExistingColumn($conn, 'clients', ['name', 'client_name', 'full_name']);
                if ($nCol !== null && $cName !== '') {
                    $addSet($nCol, 's', $cName);
                }
                $addSet('phone', 's', $cPhn);
                $lCol = pnFirstExistingColumn($conn, 'clients', ['preferred_location', 'location']);
                if ($lCol !== null) {
                    $addSet($lCol, 's', $cLoc);
                }
            } elseif ($type === 'appointments') {
                $aName = trim((string)($_POST['client_name'] ?? ''));
                $aPhn  = trim((string)($_POST['client_phone'] ?? ''));
                $aPurp = trim((string)($_POST['purpose'] ?? ''));
                $nCol  = pnFirstExistingColumn($conn, 'appointments', ['client_name', 'name']);
                if ($nCol !== null && $aName !== '') {
                    $addSet($nCol, 's', $aName);
                }
                $pCol = pnFirstExistingColumn($conn, 'appointments', ['client_phone', 'phone']);
                if ($pCol !== null) {
                    $addSet($pCol, 's', $aPhn);
                }
                $addSet('purpose', 's', $aPurp);
            } elseif ($type === 'deals') {
                $dName = trim((string)($_POST['client_name'] ?? ''));
                $dAmt  = (float)($_POST['deal_amount'] ?? 0);
                $dComm = (float)($_POST['commission_amount'] ?? 0);
                $nCol  = pnFirstExistingColumn($conn, 'deals', ['client_name', 'title', 'name']);
                if ($nCol !== null && $dName !== '') {
                    $addSet($nCol, 's', $dName);
                }
                $aCol = pnFirstExistingColumn($conn, 'deals', ['deal_amount', 'amount', 'price']);
                if ($aCol !== null) {
                    $addSet($aCol, 'd', $dAmt);
                }
                $cCol = pnFirstExistingColumn($conn, 'deals', ['commission_amount', 'commission']);
                if ($cCol !== null) {
                    $addSet($cCol, 'd', $dComm);
                }
            } elseif ($type === 'payments') {
                $pAmt  = (float)($_POST['amount'] ?? 0);
                $pMeth = trim((string)($_POST['payment_method'] ?? ''));
                $pRef  = trim((string)($_POST['transaction_ref'] ?? ''));
                $aCol  = pnFirstExistingColumn($conn, 'payments', ['amount', 'paid_amount']);
                if ($aCol !== null) {
                    $addSet($aCol, 'd', $pAmt);
                }
                $mCol = pnFirstExistingColumn($conn, 'payments', ['payment_method', 'method', 'mode']);
                if ($mCol !== null) {
                    $addSet($mCol, 's', $pMeth);
                }
                $rCol = pnFirstExistingColumn($conn, 'payments', ['transaction_ref', 'reference_no', 'txn_id']);
                if ($rCol !== null) {
                    $addSet($rCol, 's', $pRef);
                }
            } elseif ($type === 'commissions') {
                $cDeal = (float)($_POST['deal_amount'] ?? 0);
                $cAmt  = (float)($_POST['commission_amount'] ?? 0);
                $addSet('deal_amount', 'd', $cDeal);
                $aCol = pnFirstExistingColumn($conn, 'commissions', ['commission_amount', 'amount']);
                if ($aCol !== null) {
                    $addSet($aCol, 'd', $cAmt);
                }
            } elseif ($type === 'enquiries') {
                $eName = trim((string)($_POST['client_name'] ?? ''));
                $ePhn  = trim((string)($_POST['phone'] ?? ''));
                $eIntr = trim((string)($_POST['interest'] ?? ''));
                $eNote = trim((string)($_POST['notes'] ?? ''));
                $nCol  = pnFirstExistingColumn($conn, 'enquiries', ['client_name', 'name', 'full_name']);
                if ($nCol !== null && $eName !== '') {
                    $addSet($nCol, 's', $eName);
                }
                $addSet('phone', 's', $ePhn);
                $iCol = pnFirstExistingColumn($conn, 'enquiries', ['interest', 'property_interest', 'subject']);
                if ($iCol !== null) {
                    $addSet($iCol, 's', $eIntr);
                }
                $noCol = pnFirstExistingColumn($conn, 'enquiries', ['notes', 'message', 'requirement']);
                if ($noCol !== null) {
                    $addSet($noCol, 's', $eNote);
                }
            }

            if (!empty($sets)) {
                $updSql = "UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE `{$pkCol}` = ? LIMIT 1";
                $stmt = @$conn->prepare($updSql);
                if ($stmt) {
                    $typesStr .= 'i';
                    $vals[] = $recId;
                    $stmt->bind_param($typesStr, ...$vals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        if ($type === 'properties' && !empty($uploadedRelPath) && pnHasTable($conn, 'property_images')) {
                            $imgStmt = @$conn->prepare("INSERT INTO property_images (property_id, image_path) VALUES (?, ?)");
                            if ($imgStmt) {
                                $imgStmt->bind_param("is", $recId, $uploadedRelPath);
                                @$imgStmt->execute();
                                $imgStmt->close();
                            }
                        }
                        pnModuleRedirect($type, $meta['title'] . ' #' . $recId . ' update ho gaya!', '', $returnFilter);
                    } else {
                        $stmt->close();
                        $err = 'Record update nahi ho saka.';
                    }
                }
            }
        }
    } elseif ($postAction === 'create_multiple_blogs' && $type === 'blogs') {
        $mTitles   = $_POST['mb_title'] ?? [];
        $mCats     = $_POST['mb_category'] ?? [];
        $mAuthors  = $_POST['mb_author'] ?? [];
        $mExcerpts = $_POST['mb_excerpt'] ?? [];
        $mContents = $_POST['mb_content'] ?? [];

        $addedCount = 0;
        if (is_array($mTitles)) {
            foreach ($mTitles as $idx => $rawT) {
                $t = trim((string)$rawT);
                if ($t === '') {
                    continue;
                }
                $imgRel = pnUploadArrayItemMedia('mb_blog_image', (int)$idx, 'blogs', $err);
                if ($err !== '') {
                    break;
                }
                $bItem = [
                    'title'    => $t,
                    'category' => trim((string)($mCats[$idx] ?? 'Market Guide')),
                    'author'   => trim((string)($mAuthors[$idx] ?? ($_SESSION['user_name'] ?? 'Atul Baghel'))),
                    'excerpt'  => trim((string)($mExcerpts[$idx] ?? '')),
                    'content'  => trim((string)($mContents[$idx] ?? '')),
                ];
                if (pnInsertSingleBlog($conn, $bItem, $imgRel)) {
                    $addedCount++;
                }
            }
        }

        if ($err === '' && $addedCount > 0) {
            pnModuleRedirect($type, $addedCount . ' blogs publish ho gaye!', '', $returnFilter);
        } elseif ($err === '') {
            $err = 'Kam se kam ek blog ka title bharein.';
        }
    } elseif ($postAction === 'create_multiple_properties' && $type === 'properties') {
        $mTitles = $_POST['m_title'] ?? [];
        $mLocs   = $_POST['m_location'] ?? [];
        $mPrices = $_POST['m_price'] ?? [];
        $mPtypes = $_POST['m_property_type'] ?? [];
        $mCats   = $_POST['m_category'] ?? [];
        $mLtypes = $_POST['m_listing_type'] ?? [];
        $mBeds   = $_POST['m_bedrooms'] ?? [];
        $mBaths  = $_POST['m_bathrooms'] ?? [];
        $mAreas  = $_POST['m_area'] ?? [];
        $mDescs  = $_POST['m_description'] ?? [];

        $addedCount = 0;
        if (is_array($mTitles)) {
            foreach ($mTitles as $idx => $rawT) {
                $t = trim((string)$rawT);
                $l = trim((string)($mLocs[$idx] ?? ''));
                if ($t === '' || $l === '') {
                    continue;
                }
                $imgRel = pnUploadArrayItemMedia('m_property_image', (int)$idx, 'properties', $err);
                if ($err !== '') {
                    break;
                }
                $rowData = [
                    'title'         => $t,
                    'location'      => $l,
                    'price'         => (float)($mPrices[$idx] ?? 0),
                    'property_type' => trim((string)($mPtypes[$idx] ?? 'Residential')),
                    'category'      => trim((string)($mCats[$idx] ?? 'Apartment')),
                    'listing_type'  => trim((string)($mLtypes[$idx] ?? 'Sale')),
                    'bedrooms'      => (int)($mBeds[$idx] ?? 2),
                    'bathrooms'     => (int)($mBaths[$idx] ?? 2),
                    'area'          => trim((string)($mAreas[$idx] ?? '')),
                    'description'   => trim((string)($mDescs[$idx] ?? '')),
                ];
                if (pnInsertSingleProperty($conn, $rowData, $imgRel)) {
                    $addedCount++;
                }
            }
        }

        if ($err === '' && $addedCount > 0) {
            pnModuleRedirect($type, $addedCount . ' properties add ho gayi!', '', $returnFilter);
        } elseif ($err === '') {
            $err = 'Kam se kam ek property ka title aur location bharein.';
        }
    } else {
        if ($type === 'blogs' && !empty($_POST['title'])) {
            $bItem = [
                'title'    => trim((string)$_POST['title']),
                'category' => trim((string)($_POST['category'] ?? 'Market Guide')),
                'author'   => trim((string)($_POST['author'] ?? ($_SESSION['user_name'] ?? 'Atul Baghel'))),
                'excerpt'  => trim((string)($_POST['excerpt'] ?? '')),
                'content'  => trim((string)($_POST['content'] ?? '')),
            ];
            $bImg = pnUploadMedia('blog_image', 'blogs', $err);

            if ($err === '' && pnHasTable($conn, 'blogs')) {
                if (pnInsertSingleBlog($conn, $bItem, $bImg)) {
                    pnModuleRedirect($type, 'Naya blog publish ho gaya!', '', $returnFilter);
                } else {
                    $err = 'Blog add nahi ho saka.';
                }
            } elseif ($err === '') {
                $err = 'Database mein blogs table nahi mila.';
            }
        } elseif ($type === 'properties' && !empty($_POST['title'])) {
            $rowData = [
                'title'         => trim((string)$_POST['title']),
                'location'      => trim((string)($_POST['location'] ?? 'Surat')),
                'price'         => (float)($_POST['price'] ?? 0),
                'property_type' => trim((string)($_POST['property_type'] ?? 'Residential')),
                'category'      => trim((string)($_POST['category'] ?? 'Apartment')),
                'listing_type'  => trim((string)($_POST['listing_type'] ?? 'Sale')),
                'bedrooms'      => (int)($_POST['bedrooms'] ?? 0),
                'bathrooms'     => (int)($_POST['bathrooms'] ?? 0),
                'area'          => trim((string)($_POST['area'] ?? '')),
                'description'   => trim((string)($_POST['description'] ?? '')),
            ];
            $uploadedRelPath = pnUploadMedia('property_image', 'properties', $err);
            if ($err === '') {
                if (pnInsertSingleProperty($conn, $rowData, $uploadedRelPath)) {
                    pnModuleRedirect($type, 'Nayi property' . ($uploadedRelPath !== '' ? ' image ke saath' : '') . ' add ho gayi!', '', $returnFilter);
                } else {
                    $err = 'Property add nahi ho saki.';
                }
            }
        } elseif ($type === 'brokers' && !empty($_POST['name'])) {
            $name  = trim($_POST['name']);
            $phone = trim($_POST['phone'] ?? '9638350798');
            $rate  = (float)($_POST['commission_rate'] ?? 2.0);
            $email = trim($_POST['email'] ?? '');

            if (pnHasColumn($conn, 'brokers', 'user_id')) {
                if ($email === '') {
                    $slug = preg_replace('/[^a-z0-9]/', '', strtolower($name)) ?: 'broker';
                    $email = $slug . '.' . time() . '@primenestrealty.in';
                }
                $conn->begin_transaction();
                try {
                    $userId = 0;
                    $findU = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                    if ($findU) {
                        $findU->bind_param("s", $email);
                        $findU->execute();
                        $uRes = $findU->get_result();
                        if ($uRes && $uRow = $uRes->fetch_assoc()) {
                            $userId = (int)$uRow['id'];
                        }
                        $findU->close();
                    }
                    if ($userId <= 0) {
                        $hash = password_hash('Broker@123', PASSWORD_DEFAULT);
                        $insU = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'broker', 'active')");
                        if (!$insU) {
                            throw new Exception("Unable to prepare user account.");
                        }
                        $insU->bind_param("sss", $name, $email, $hash);
                        if (!$insU->execute()) {
                            $insU->close();
                            throw new Exception("Unable to create user account.");
                        }
                        $userId = (int)$conn->insert_id;
                        $insU->close();
                    }

                    $bCols = ['user_id'];
                    $bPlace = ['?'];
                    $bTypes = 'i';
                    $bVals = [$userId];

                    if (pnHasColumn($conn, 'brokers', 'phone')) {
                        $bCols[] = 'phone'; $bPlace[] = '?'; $bTypes .= 's'; $bVals[] = $phone;
                    }
                    if (pnHasColumn($conn, 'brokers', 'commission_rate')) {
                        $bCols[] = 'commission_rate'; $bPlace[] = '?'; $bTypes .= 'd'; $bVals[] = $rate;
                    }
                    if (pnHasColumn($conn, 'brokers', 'status')) {
                        $bCols[] = 'status'; $bPlace[] = "'active'";
                    }

                    $insB = $conn->prepare("INSERT INTO brokers (" . implode(', ', $bCols) . ") VALUES (" . implode(', ', $bPlace) . ")");
                    if (!$insB) {
                        throw new Exception("Unable to prepare broker record.");
                    }
                    $insB->bind_param($bTypes, ...$bVals);
                    if (!$insB->execute()) {
                        $insB->close();
                        throw new Exception("Broker add nahi ho saka.");
                    }
                    $insB->close();
                    $conn->commit();
                    pnModuleRedirect($type, 'Naya broker add ho gaya!', '', $returnFilter);
                } catch (Throwable $ex) {
                    $conn->rollback();
                    $err = $ex->getMessage();
                }
            } else {
                $bCols = [];
                $bPlace = [];
                $bTypes = '';
                $bVals = [];
                $nameCol = pnFirstExistingColumn($conn, 'brokers', ['name', 'broker_name', 'full_name']) ?? 'name';
                $bCols[] = "`{$nameCol}`"; $bPlace[] = '?'; $bTypes .= 's'; $bVals[] = $name;
                if (pnHasColumn($conn, 'brokers', 'phone')) {
                    $bCols[] = 'phone'; $bPlace[] = '?'; $bTypes .= 's'; $bVals[] = $phone;
                }
                if (pnHasColumn($conn, 'brokers', 'commission_rate')) {
                    $bCols[] = 'commission_rate'; $bPlace[] = '?'; $bTypes .= 'd'; $bVals[] = $rate;
                }
                if (pnHasColumn($conn, 'brokers', 'status')) {
                    $bCols[] = 'status'; $bPlace[] = "'active'";
                }
                $stmt = @$conn->prepare("INSERT INTO brokers (" . implode(', ', $bCols) . ") VALUES (" . implode(', ', $bPlace) . ")");
                if ($stmt) {
                    $stmt->bind_param($bTypes, ...$bVals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, 'Naya broker add ho gaya!', '', $returnFilter);
                    } else {
                        $err = 'Broker add nahi ho saka.';
                    }
                    $stmt->close();
                }
            }
        } elseif ($type === 'clients' && !empty($_POST['name'])) {
            $name  = trim($_POST['name']);
            $phone = trim($_POST['phone'] ?? '9638350798');
            $loc   = trim($_POST['preferred_location'] ?? 'Surat');

            $cCols = [];
            $cPlace = [];
            $cTypes = '';
            $cVals = [];
            $cNameCol = pnFirstExistingColumn($conn, 'clients', ['name', 'client_name', 'full_name']);
            if ($cNameCol !== null) {
                $cCols[] = "`{$cNameCol}`"; $cPlace[] = '?'; $cTypes .= 's'; $cVals[] = $name;
            }
            if (pnHasColumn($conn, 'clients', 'phone')) {
                $cCols[] = 'phone'; $cPlace[] = '?'; $cTypes .= 's'; $cVals[] = $phone;
            }
            if (pnHasColumn($conn, 'clients', 'preferred_location')) {
                $cCols[] = 'preferred_location'; $cPlace[] = '?'; $cTypes .= 's'; $cVals[] = $loc;
            } elseif (pnHasColumn($conn, 'clients', 'location')) {
                $cCols[] = 'location'; $cPlace[] = '?'; $cTypes .= 's'; $cVals[] = $loc;
            }
            if (pnHasColumn($conn, 'clients', 'status')) {
                $cCols[] = 'status'; $cPlace[] = "'active'";
            }

            if (!empty($cCols)) {
                $stmt = @$conn->prepare("INSERT INTO clients (" . implode(', ', $cCols) . ") VALUES (" . implode(', ', $cPlace) . ")");
                if ($stmt) {
                    $stmt->bind_param($cTypes, ...$cVals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, 'Naya client add ho gaya!', '', $returnFilter);
                    } else {
                        $err = 'Client add nahi ho saka.';
                    }
                    $stmt->close();
                }
            } else {
                $err = 'Clients table mein name column nahi mila.';
            }
        } elseif ($type === 'appointments' && !empty($_POST['client_name'])) {
            $cname = trim($_POST['client_name']);
            $cphon = trim($_POST['client_phone'] ?? '9638350798');
            $purp  = trim($_POST['purpose'] ?? 'Site Visit');

            $aCols = [];
            $aPlace = [];
            $aTypes = '';
            $aVals = [];
            $aNameCol = pnFirstExistingColumn($conn, 'appointments', ['client_name', 'name']);
            if ($aNameCol !== null) {
                $aCols[] = "`{$aNameCol}`"; $aPlace[] = '?'; $aTypes .= 's'; $aVals[] = $cname;
            }
            $aPhoneCol = pnFirstExistingColumn($conn, 'appointments', ['client_phone', 'phone']);
            if ($aPhoneCol !== null) {
                $aCols[] = "`{$aPhoneCol}`"; $aPlace[] = '?'; $aTypes .= 's'; $aVals[] = $cphon;
            }
            if (pnHasColumn($conn, 'appointments', 'purpose')) {
                $aCols[] = 'purpose'; $aPlace[] = '?'; $aTypes .= 's'; $aVals[] = $purp;
            }
            if (pnHasColumn($conn, 'appointments', 'appointment_date')) {
                $aCols[] = 'appointment_date'; $aPlace[] = 'CURDATE()';
            }
            if (pnHasColumn($conn, 'appointments', 'status')) {
                $aCols[] = 'status'; $aPlace[] = "'pending'";
            }

            if (!empty($aCols)) {
                $stmt = @$conn->prepare("INSERT INTO appointments (" . implode(', ', $aCols) . ") VALUES (" . implode(', ', $aPlace) . ")");
                if ($stmt) {
                    $stmt->bind_param($aTypes, ...$aVals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, 'Appointment add ho gayi!', '', $returnFilter);
                    } else {
                        $err = 'Appointment add nahi ho saki.';
                    }
                    $stmt->close();
                }
            }
        } elseif ($type === 'deals' && !empty($_POST['client_name'])) {
            $cname = trim($_POST['client_name']);
            $amt   = (float)($_POST['deal_amount'] ?? 0);
            $comm  = (float)($_POST['commission_amount'] ?? 0);

            $dCols = [];
            $dPlace = [];
            $dTypes = '';
            $dVals = [];
            $dNameCol = pnFirstExistingColumn($conn, 'deals', ['client_name', 'title', 'name']);
            if ($dNameCol !== null) {
                $dCols[] = "`{$dNameCol}`"; $dPlace[] = '?'; $dTypes .= 's'; $dVals[] = $cname;
            }
            $dAmtCol = pnFirstExistingColumn($conn, 'deals', ['deal_amount', 'amount', 'price']);
            if ($dAmtCol !== null) {
                $dCols[] = "`{$dAmtCol}`"; $dPlace[] = '?'; $dTypes .= 'd'; $dVals[] = $amt;
            }
            $dCommCol = pnFirstExistingColumn($conn, 'deals', ['commission_amount', 'commission']);
            if ($dCommCol !== null) {
                $dCols[] = "`{$dCommCol}`"; $dPlace[] = '?'; $dTypes .= 'd'; $dVals[] = $comm;
            }
            if (pnHasColumn($conn, 'deals', 'status')) {
                $dCols[] = 'status'; $dPlace[] = "'pending'";
            }

            if (!empty($dCols)) {
                $stmt = @$conn->prepare("INSERT INTO deals (" . implode(', ', $dCols) . ") VALUES (" . implode(', ', $dPlace) . ")");
                if ($stmt) {
                    $stmt->bind_param($dTypes, ...$dVals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, 'Deal add ho gayi!', '', $returnFilter);
                    } else {
                        $err = 'Deal add nahi ho saki.';
                    }
                    $stmt->close();
                }
            }
        } elseif ($type === 'payments' && isset($_POST['amount'])) {
            $amt  = (float)$_POST['amount'];
            $meth = trim($_POST['payment_method'] ?? 'UPI');
            $ref  = trim($_POST['transaction_ref'] ?? 'TXN9638350798');

            $pCols = [];
            $pPlace = [];
            $pTypes = '';
            $pVals = [];
            $pAmtCol = pnFirstExistingColumn($conn, 'payments', ['amount', 'paid_amount']);
            if ($pAmtCol !== null) {
                $pCols[] = "`{$pAmtCol}`"; $pPlace[] = '?'; $pTypes .= 'd'; $pVals[] = $amt;
            }
            $pMethCol = pnFirstExistingColumn($conn, 'payments', ['payment_method', 'method', 'mode']);
            if ($pMethCol !== null) {
                $pCols[] = "`{$pMethCol}`"; $pPlace[] = '?'; $pTypes .= 's'; $pVals[] = $meth;
            }
            $pRefCol = pnFirstExistingColumn($conn, 'payments', ['transaction_ref', 'reference_no', 'txn_id']);
            if ($pRefCol !== null) {
                $pCols[] = "`{$pRefCol}`"; $pPlace[] = '?'; $pTypes .= 's'; $pVals[] = $ref;
            }
            if (pnHasColumn($conn, 'payments', 'status')) {
                $pCols[] = 'status'; $pPlace[] = "'pending'";
            }
            if (pnHasColumn($conn, 'payments', 'payment_date')) {
                $pCols[] = 'payment_date'; $pPlace[] = 'CURDATE()';
            }

            if (!empty($pCols)) {
                $stmt = @$conn->prepare("INSERT INTO payments (" . implode(', ', $pCols) . ") VALUES (" . implode(', ', $pPlace) . ")");
                if ($stmt) {
                    $stmt->bind_param($pTypes, ...$pVals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, 'Payment record add ho gaya!', '', $returnFilter);
                    } else {
                        $err = 'Payment record add nahi ho saka.';
                    }
                    $stmt->close();
                }
            }
        } elseif ($type === 'commissions' && isset($_POST['commission_amount'])) {
            $dealAmt = (float)($_POST['deal_amount'] ?? 0);
            $commAmt = (float)$_POST['commission_amount'];

            $cmCols = [];
            $cmPlace = [];
            $cmTypes = '';
            $cmVals = [];
            if (pnHasColumn($conn, 'commissions', 'deal_amount')) {
                $cmCols[] = 'deal_amount'; $cmPlace[] = '?'; $cmTypes .= 'd'; $cmVals[] = $dealAmt;
            }
            $cmAmtCol = pnFirstExistingColumn($conn, 'commissions', ['commission_amount', 'amount']);
            if ($cmAmtCol !== null) {
                $cmCols[] = "`{$cmAmtCol}`"; $cmPlace[] = '?'; $cmTypes .= 'd'; $cmVals[] = $commAmt;
            }
            $cmStatCol = pnFirstExistingColumn($conn, 'commissions', ['payout_status', 'status']);
            if ($cmStatCol !== null) {
                $cmCols[] = "`{$cmStatCol}`"; $cmPlace[] = "'pending'";
            }
            if (pnHasColumn($conn, 'commissions', 'payout_date')) {
                $cmCols[] = 'payout_date'; $cmPlace[] = 'CURDATE()';
            }

            if (!empty($cmCols)) {
                $stmt = @$conn->prepare("INSERT INTO commissions (" . implode(', ', $cmCols) . ") VALUES (" . implode(', ', $cmPlace) . ")");
                if ($stmt) {
                    $stmt->bind_param($cmTypes, ...$cmVals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, 'Commission entry add ho gayi!', '', $returnFilter);
                    } else {
                        $err = 'Commission entry add nahi ho saki.';
                    }
                    $stmt->close();
                }
            }
        } elseif ($type === 'enquiries' && !empty($_POST['client_name'])) {
            $cname = trim($_POST['client_name']);
            $phone = trim($_POST['phone'] ?? '9638350798');
            $email = trim($_POST['email'] ?? '');
            $intr  = trim($_POST['interest'] ?? 'Residential');
            $notes = trim($_POST['notes'] ?? 'Added from admin panel');

            $eCols = [];
            $ePlace = [];
            $eTypes = '';
            $eVals = [];
            $eNameCol = pnFirstExistingColumn($conn, 'enquiries', ['client_name', 'name', 'full_name']);
            if ($eNameCol !== null) {
                $eCols[] = "`{$eNameCol}`"; $ePlace[] = '?'; $eTypes .= 's'; $eVals[] = $cname;
            }
            if (pnHasColumn($conn, 'enquiries', 'phone')) {
                $eCols[] = 'phone'; $ePlace[] = '?'; $eTypes .= 's'; $eVals[] = $phone;
            }
            if (pnHasColumn($conn, 'enquiries', 'email')) {
                $eCols[] = 'email'; $ePlace[] = '?'; $eTypes .= 's'; $eVals[] = $email;
            }
            $eIntrCol = pnFirstExistingColumn($conn, 'enquiries', ['interest', 'property_interest', 'subject']);
            if ($eIntrCol !== null) {
                $eCols[] = "`{$eIntrCol}`"; $ePlace[] = '?'; $eTypes .= 's'; $eVals[] = $intr;
            }
            $eNotesCol = pnFirstExistingColumn($conn, 'enquiries', ['notes', 'message', 'requirement']);
            if ($eNotesCol !== null) {
                $eCols[] = "`{$eNotesCol}`"; $ePlace[] = '?'; $eTypes .= 's'; $eVals[] = $notes;
            }
            if (pnHasColumn($conn, 'enquiries', 'status')) {
                $eCols[] = 'status'; $ePlace[] = "'pending'";
            }

            if (!empty($eCols)) {
                $stmt = @$conn->prepare("INSERT INTO enquiries (" . implode(', ', $eCols) . ") VALUES (" . implode(', ', $ePlace) . ")");
                if ($stmt) {
                    $stmt->bind_param($eTypes, ...$eVals);
                    if ($stmt->execute()) {
                        $stmt->close();
                        pnModuleRedirect($type, 'Enquiry add ho gayi!', '', $returnFilter);
                    } else {
                        $err = 'Enquiry add nahi ho saki.';
                    }
                    $stmt->close();
                }
            }
        }
    }
}

$rawRows = [];
$pkCol = pnGetPrimaryKeyCol($conn, $table);
$statusCol = pnFirstExistingColumn($conn, $table, ['status', 'payout_status', 'payment_status']);
$hasStatusCol = ($statusCol !== null);

if ($conn && pnHasTable($conn, $table)) {
    try {
        if ($type === 'brokers' && pnHasColumn($conn, 'brokers', 'user_id') && pnHasTable($conn, 'users')) {
            $res = @$conn->query("
                SELECT b.*, u.name, u.email
                FROM brokers b
                LEFT JOIN users u ON b.user_id = u.id
                ORDER BY b.`{$pkCol}` DESC
            ");
        } else {
            $orderSql = pnHasColumn($conn, $table, $pkCol) ? " ORDER BY `{$pkCol}` DESC" : "";
            $res = @$conn->query("SELECT * FROM `{$table}`{$orderSql}");
        }
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rawRows[] = $r;
            }
        }
    } catch (Throwable $ex) {
        $rawRows = [];
    }
}

$tabCounts = ['all' => 0, 'tab1' => 0, 'tab2' => 0, 'deleted' => 0];
$rows = [];

foreach ($rawRows as $r) {
    $stVal = $statusCol !== null ? (string)($r[$statusCol] ?? '') : '';
    $bucket = pnClassifyRecordStatus($type, $stVal);

    if ($bucket === 'deleted') {
        $tabCounts['deleted']++;
    } else {
        $tabCounts['all']++;
        if ($type === 'properties') {
            if ($bucket === 'sold') {
                $tabCounts['tab2']++;
            } else {
                $tabCounts['tab1']++;
            }
        } else {
            if ($bucket === 'approved') {
                $tabCounts['tab2']++;
            } else {
                $tabCounts['tab1']++;
            }
        }
    }

    if ($recFilter === 'deleted') {
        if ($bucket === 'deleted') $rows[] = $r;
    } elseif ($recFilter === 'sold') {
        if ($bucket === 'sold') $rows[] = $r;
    } elseif ($recFilter === 'available') {
        if ($bucket === 'available') $rows[] = $r;
    } elseif ($recFilter === 'approved') {
        if ($bucket === 'approved') $rows[] = $r;
    } elseif ($recFilter === 'pending') {
        if ($bucket === 'pending') $rows[] = $r;
    } else {
        if ($bucket !== 'deleted') $rows[] = $r;
    }
}

$visibleCols = [];
$sampleRows = !empty($rows) ? $rows : $rawRows;
if (!empty($sampleRows)) {
    $allCols = array_keys($sampleRows[0]);
    $preferredByType = [
        'properties'   => [$pkCol, 'id', 'title', 'location', 'city', 'price', 'property_type', 'listing_type', 'status'],
        'blogs'        => [$pkCol, 'id', 'title', 'category', 'author', 'status'],
        'brokers'      => [$pkCol, 'id', 'name', 'phone', 'commission_rate', 'status'],
        'clients'      => [$pkCol, 'id', 'name', 'client_name', 'phone', 'preferred_location', 'location', 'status'],
        'appointments' => [$pkCol, 'id', 'client_name', 'client_phone', 'purpose', 'appointment_date', 'status'],
        'deals'        => [$pkCol, 'id', 'client_name', 'title', 'deal_amount', 'commission_amount', 'status'],
        'payments'     => [$pkCol, 'id', 'amount', 'payment_method', 'transaction_ref', 'payment_date', 'status'],
        'commissions'  => [$pkCol, 'id', 'deal_amount', 'commission_amount', 'payout_status', 'status'],
        'enquiries'    => [$pkCol, 'id', 'client_name', 'name', 'phone', 'interest', 'status'],
    ];
    $wanted = $preferredByType[$type] ?? array_slice($allCols, 0, 6);
    foreach ($wanted as $wCol) {
        if (in_array($wCol, $allCols, true) && !in_array($wCol, $visibleCols, true)) {
            $visibleCols[] = $wCol;
        }
    }
    if (empty($visibleCols)) {
        $visibleCols = array_slice($allCols, 0, 6);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($meta['title']) ?> | PrimeNest Admin</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html { font-size: 15.5px; }
        html, body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            font-family: 'Segoe UI', system-ui, Arial, Helvetica, sans-serif;
            background: #faf9f6;
            color: #0f172a;
            font-size: 0.94rem;
            font-weight: 400;
            margin: 0;
            padding: 0;
            line-height: 1.5;
        }

        h1, h2, h3, h4, .sidebar-brand, .banner h1, .card h3, th, .partner-item strong {
            font-weight: 400 !important;
            letter-spacing: -0.01em;
        }

        a { text-decoration: none; color: inherit; }

        .workspace { display: flex; min-height: 100vh; width: 100%; }

        .sidebar {
            width: 220px;
            flex-shrink: 0;
            background: linear-gradient(180deg, #071a3d 0%, #0b192c 100%);
            border-right: 3px solid #c59b27;
            color: #ffffff;
            padding: 16px 11px;
        }
        .sidebar-brand { font-size: 1.35rem; color: #ffffff; padding: 0 10px 4px; display: block; }
        .sidebar-sub {
            font-size: 0.68rem; letter-spacing: 1.6px; text-transform: uppercase;
            color: #fde68a; padding: 0 10px 9px; margin-bottom: 9px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
        }
        .sidebar-nav { display: flex; flex-direction: column; gap: 4px; }
        .side-link {
            display: block; padding: 8px 11px; border-radius: 8px;
            font-size: 0.82rem; font-weight: 400; color: #e2e8f0; transition: all 0.2s ease;
        }
        .side-link:hover { background: rgba(197, 155, 39, 0.18); color: #fde68a; }
        .side-link.active { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #ffffff; }

        .main-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }

        .banner {
            background: linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
            color: #ffffff;
            padding: 16px clamp(16px, 2.5vw, 28px);
            border-bottom: 3px solid #c59b27;
        }
        .banner-top { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        .banner-left { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .banner h1 { font-size: clamp(19px, 2.2vw, 25px); line-height: 1.15; margin: 0; }
        .banner p { color: #fde68a; font-size: 0.82rem; font-weight: 400; margin-top: 2px; }

        .wrap { flex: 1; min-width: 0; width: 100%; padding: 16px clamp(16px, 2.5vw, 28px) 32px; }
        .btn {
            display: inline-block; padding: 6px 12px; border-radius: 8px;
            font-size: 0.8rem; font-weight: 400; border: 1px solid rgba(224, 186, 76, 0.45);
            background: rgba(255, 255, 255, 0.12); color: #fff; cursor: pointer;
        }
        .btn:hover { background: #c59b27; color: #071a3d; border-color: #e0ba4c; }
        .btn-primary {
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            color: #fff; border-color: rgba(224, 186, 76, 0.4); padding: 8px 16px;
        }
        .btn-primary:hover, .btn-primary.is-open { background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%); color: #fff; }
        .btn-edit { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; padding: 5px 10px; font-size: 0.78rem; }
        .btn-edit:hover { background: #2563eb; color: #fff; border-color: #1d4ed8; }
        .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fca5a5; padding: 5px 10px; font-size: 0.78rem; }
        .btn-danger:hover, .btn-danger.is-active {
            background: #dc2626 !important;
            color: #ffffff !important;
            border-color: #991b1b !important;
            box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.35);
        }
        .btn-pending { background: #fef3c7; color: #92400e; border-color: #fcd34d; padding: 5px 10px; font-size: 0.78rem; }
        .btn-pending:hover, .btn-pending.is-active {
            background: #d97706 !important;
            color: #ffffff !important;
            border-color: #92400e !important;
            box-shadow: 0 0 0 2px rgba(217, 119, 6, 0.35);
        }
        .btn-approve { background: #dcfce7; color: #166534; border-color: #86efac; padding: 5px 10px; font-size: 0.78rem; }
        .btn-approve:hover, .btn-approve.is-active {
            background: #16a34a !important;
            color: #ffffff !important;
            border-color: #14532d !important;
            box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.35);
        }

        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }
        .filter-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.8rem;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            transition: all 0.2s ease;
        }
        .filter-tab:hover { border-color: #c59b27; background: #fffbeb; }
        .filter-tab.active-all { background: #0b192c; color: #fff; border-color: #0b192c; }
        .filter-tab.active-available, .filter-tab.active-approved { background: #16a34a; color: #fff; border-color: #15803d; }
        .filter-tab.active-sold, .filter-tab.active-pending { background: #d97706; color: #fff; border-color: #b45309; }
        .filter-tab.active-sold { background: #dc2626; border-color: #b91c1c; }
        .filter-tab.active-deleted { background: #475569; color: #fff; border-color: #334155; }
        .tab-count {
            padding: 1px 7px;
            border-radius: 999px;
            font-size: 0.72rem;
            background: rgba(15, 23, 42, 0.12);
        }
        .filter-tab[class*="active-"] .tab-count { background: rgba(255, 255, 255, 0.22); }

        .st-badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 400;
            text-transform: capitalize;
        }
        .st-pending { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .st-approved { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .st-sold { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .st-deleted { background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; }

        .card {
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 12px; padding: clamp(12px, 1.8vw, 18px);
            margin-bottom: 14px; box-shadow: 0 5px 16px rgba(15, 23, 42, .04); width: 100%;
        }
        .card-top-bar { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
        .card h3 { margin: 0; font-size: 1.02rem; color: #0b192c; }
        .mode-btns { display: inline-flex; gap: 8px; flex-wrap: wrap; align-items: center; }

        .mode-panel {
            display: none;
            padding-top: 4px;
        }
        .mode-panel.open { display: block; }

        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 10px; align-items: end; }
        .field-box { display: flex; flex-direction: column; gap: 4px; }
        .field-box label { font-size: 0.76rem; font-weight: 400; color: #475569; }
        input, select {
            width: 100%; padding: 8px 11px; border: 1px solid #cbd5e1;
            border-radius: 8px; font-size: 0.82rem; font-weight: 400; background: #fff; color: #0f172a;
        }
        input[type="file"] { padding: 6px 8px; background: #f8fafc; font-size: 0.78rem; }
        input:focus, select:focus { outline: none; border-color: #c59b27; box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16); }

        .multi-item {
            background: #faf9f6;
            border: 1px solid rgba(197, 155, 39, 0.35);
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
        }
        .multi-item-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            font-size: 0.82rem;
            color: #0b192c;
        }

        .edit-panel {
            display: none;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
        }
        .edit-panel.open { display: block; }

        .table-wrap { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 8px 9px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 0.8rem; font-weight: 400; word-break: break-word; }
        th { background: #0b192c; color: #ffffff; font-size: 0.76rem; }
        .action-cell { display: flex; gap: 5px; align-items: center; flex-wrap: wrap; }

        .alert-ok {
            background: #dcfce7; color: #166534; border: 1px solid #86efac;
            padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; font-weight: 400;
        }
        .alert-err {
            background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;
            padding: 9px 13px; border-radius: 9px; margin-bottom: 12px; font-size: 0.8rem; font-weight: 400;
        }
        .partners-strip {
            background: #fff; border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 12px; padding: 14px 16px; display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;
        }
        .partner-item strong { display: block; color: #0b192c; font-size: 0.88rem; }
        .partner-item small { display: block; color: #475569; margin: 2px 0 4px; font-size: 0.78rem; font-weight: 400; }
        .partner-item a { color: #9a7414; font-weight: 400; font-size: 0.82rem; }

        @media (max-width: 900px) {
            .workspace { flex-direction: column; }
            .sidebar { width: 100%; border-right: none; border-bottom: 3px solid #c59b27; padding: 12px; }
            .sidebar-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 5px; }
        }
    </style>
</head>
<body>
<div class="workspace">
    <aside class="sidebar">
        <a href="dashboard.php" class="sidebar-brand">PrimeNest</a>
        <div class="sidebar-sub">Admin Menu</div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="side-link">Dashboard</a>
            <?php foreach ($allowed as $key => $info): ?>
                <a href="module.php?type=<?= e($key) ?>" class="side-link <?= $key === $type ? 'active' : '' ?>">
                    <?= e($info['title']) ?>
                </a>
            <?php endforeach; ?>
            <a href="commissions.php" class="side-link">Commissions &amp; Payouts</a>
        </nav>
    </aside>

    <div class="main-col">
        <header class="banner">
            <div class="banner-top">
                <div class="banner-left">
                    <button type="button" class="btn" onclick="if(history.length>1){history.back();}else{location.href='dashboard.php';}">← Back</button>
                    <div>
                        <h1><?= e($meta['title']) ?> Management</h1>
                        <p>PrimeNest Realty Admin Module Control</p>
                    </div>
                </div>

                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="dashboard.php" class="btn">Dashboard</a>
                    <a href="commissions.php" class="btn">Commissions</a>
                    <a href="../index.php" class="btn">View Website</a>
                    <a href="logout.php" class="btn btn-danger">Logout</a>
                </div>
            </div>
        </header>

        <div class="wrap">
            <?php if ($msg !== ''): ?>
                <div class="alert-ok">✓ <?= e($msg) ?></div>
            <?php endif; ?>

            <?php if ($err !== ''): ?>
                <div class="alert-err">⚠ <?= e($err) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-top-bar">
                    <h3>Add <?= e($meta['title']) ?></h3>
                    <?php if ($type === 'properties' || $type === 'blogs'): ?>
                        <?php $singularLabel = ($type === 'properties') ? 'Property' : 'Blog'; ?>
                        <div class="mode-btns">
                            <button type="button" id="btnShowSingle" class="btn btn-primary is-open" onclick="selectAddMode('single')">+ Add New <?= e($singularLabel) ?></button>
                            <button type="button" id="btnShowMulti" class="btn btn-primary" onclick="selectAddMode('multi')">+ Add Multiple <?= e($meta['title']) ?></button>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="singleAddPanel" class="mode-panel open">
                    <form method="POST" enctype="multipart/form-data" class="form-row">
                        <input type="hidden" name="action" value="create" />
                        <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                        <?php if ($type === 'blogs'): ?>
                            <div class="field-box">
                                <label>Blog Title *</label>
                                <input type="text" name="title" placeholder="e.g. Top Areas to Buy Home in Surat 2026" required />
                            </div>
                            <div class="field-box">
                                <label>Category</label>
                                <select name="category">
                                    <option>Market Guide</option>
                                    <option>Investment</option>
                                    <option>Buying Tips</option>
                                    <option>Commercial</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Author</label>
                                <input type="text" name="author" value="<?= e($_SESSION['user_name'] ?? 'Atul Baghel') ?>" placeholder="Author name" />
                            </div>
                            <div class="field-box">
                                <label>Short Summary</label>
                                <input type="text" name="excerpt" placeholder="Short summary for card..." />
                            </div>
                            <div class="field-box">
                                <label>Blog Content *</label>
                                <input type="text" name="content" placeholder="Write full blog article text..." required />
                            </div>
                            <div class="field-box">
                                <label>Blog Cover Photo</label>
                                <input type="file" name="blog_image" accept="image/*" />
                            </div>
                        <?php elseif ($type === 'properties'): ?>
                            <div class="field-box">
                                <label>Property Title *</label>
                                <input type="text" name="title" placeholder="e.g. 3 BHK Luxury Flat - Vesu" required />
                            </div>
                            <div class="field-box">
                                <label>Location *</label>
                                <input type="text" name="location" placeholder="e.g. Vesu, Surat" required />
                            </div>
                            <div class="field-box">
                                <label>Price (INR) *</label>
                                <input type="number" name="price" placeholder="e.g. 7500000" required />
                            </div>
                            <div class="field-box">
                                <label>Property Type</label>
                                <select name="property_type">
                                    <option>Residential</option>
                                    <option>Commercial</option>
                                    <option>Plot/Land</option>
                                    <option>Industrial</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Category</label>
                                <select name="category">
                                    <option>Apartment</option>
                                    <option>Villa</option>
                                    <option>Row House</option>
                                    <option>Penthouse</option>
                                    <option>Office</option>
                                    <option>Shop</option>
                                    <option>Showroom</option>
                                    <option>Plot</option>
                                    <option>Warehouse</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Listing Type</label>
                                <select name="listing_type">
                                    <option>Sale</option>
                                    <option>Rent</option>
                                    <option>Lease</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Bedrooms (BHK)</label>
                                <input type="number" name="bedrooms" min="0" value="2" placeholder="e.g. 3" />
                            </div>
                            <div class="field-box">
                                <label>Bathrooms</label>
                                <input type="number" name="bathrooms" min="0" value="2" placeholder="e.g. 2" />
                            </div>
                            <div class="field-box">
                                <label>Area</label>
                                <input type="text" name="area" placeholder="e.g. 1,450 sqft" />
                            </div>
                            <div class="field-box">
                                <label>Property Photo (JPG/PNG/WEBP)</label>
                                <input type="file" name="property_image" accept="image/*" />
                            </div>
                            <div class="field-box">
                                <label>Description</label>
                                <input type="text" name="description" placeholder="Short property highlights..." />
                            </div>
                        <?php elseif ($type === 'brokers'): ?>
                            <input type="text" name="name" placeholder="Broker Name" required />
                            <input type="email" name="email" placeholder="Broker Email (optional)" />
                            <input type="text" name="phone" placeholder="Phone (9638350798)" />
                            <input type="number" step="0.1" name="commission_rate" placeholder="Commission %" />
                        <?php elseif ($type === 'clients'): ?>
                            <input type="text" name="name" placeholder="Client Name" required />
                            <input type="text" name="phone" placeholder="Phone" />
                            <input type="text" name="preferred_location" placeholder="Preferred Area" />
                        <?php elseif ($type === 'appointments'): ?>
                            <input type="text" name="client_name" placeholder="Client Name" required />
                            <input type="text" name="client_phone" placeholder="Phone" />
                            <input type="text" name="purpose" placeholder="Purpose (e.g. Site Visit)" />
                        <?php elseif ($type === 'deals'): ?>
                            <input type="text" name="client_name" placeholder="Client Name" required />
                            <input type="number" name="deal_amount" placeholder="Deal Amount" />
                            <input type="number" name="commission_amount" placeholder="Commission" />
                        <?php elseif ($type === 'payments'): ?>
                            <input type="number" name="amount" placeholder="Amount" required />
                            <input type="text" name="payment_method" placeholder="Method (UPI/Bank)" />
                            <input type="text" name="transaction_ref" placeholder="Transaction Ref" />
                        <?php elseif ($type === 'commissions'): ?>
                            <input type="number" name="deal_amount" placeholder="Deal Amount" />
                            <input type="number" name="commission_amount" placeholder="Commission Amount" required />
                        <?php elseif ($type === 'enquiries'): ?>
                            <input type="text" name="client_name" placeholder="Client Name" required />
                            <input type="text" name="phone" placeholder="Phone" required />
                            <input type="email" name="email" placeholder="Email" />
                            <input type="text" name="interest" placeholder="Interest (Residential/Commercial)" />
                            <input type="text" name="notes" placeholder="Notes / Message" />
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">+ Save</button>
                    </form>
                </div>

                <?php if ($type === 'blogs'): ?>
                    <div id="multiAddPanel" class="mode-panel">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="create_multiple_blogs" />
                            <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                            <div id="multiBlogsList">
                                <div class="multi-item">
                                    <div class="multi-item-head">
                                        <span>Blog #1</span>
                                        <button type="button" class="btn btn-danger" onclick="removeMultiBlogItem(this)">Remove</button>
                                    </div>
                                    <div class="form-row">
                                        <div class="field-box">
                                            <label>Blog Title *</label>
                                            <input type="text" name="mb_title[]" placeholder="e.g. Top Areas to Buy Home in Surat 2026" required />
                                        </div>
                                        <div class="field-box">
                                            <label>Category</label>
                                            <select name="mb_category[]">
                                                <option>Market Guide</option>
                                                <option>Investment</option>
                                                <option>Buying Tips</option>
                                                <option>Commercial</option>
                                            </select>
                                        </div>
                                        <div class="field-box">
                                            <label>Author</label>
                                            <input type="text" name="mb_author[]" value="<?= e($_SESSION['user_name'] ?? 'Atul Baghel') ?>" placeholder="Author name" />
                                        </div>
                                        <div class="field-box">
                                            <label>Short Summary</label>
                                            <input type="text" name="mb_excerpt[]" placeholder="Short summary for card..." />
                                        </div>
                                        <div class="field-box">
                                            <label>Blog Content *</label>
                                            <input type="text" name="mb_content[]" placeholder="Write full blog article text..." required />
                                        </div>
                                        <div class="field-box">
                                            <label>Blog Cover Photo</label>
                                            <input type="file" name="mb_blog_image[]" accept="image/*" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <button type="button" class="btn btn-edit" onclick="addMultiBlogItem()">+ Add Another Row</button>
                                <button type="submit" class="btn btn-primary">Save All Blogs</button>
                            </div>
                        </form>
                    </div>
                <?php elseif ($type === 'properties'): ?>
                    <div id="multiAddPanel" class="mode-panel">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="create_multiple_properties" />
                            <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                            <div id="multiPropertiesList">
                                <div class="multi-item">
                                    <div class="multi-item-head">
                                        <span>Property #1</span>
                                        <button type="button" class="btn btn-danger" onclick="removeMultiPropertyItem(this)">Remove</button>
                                    </div>
                                    <div class="form-row">
                                        <div class="field-box">
                                            <label>Property Title *</label>
                                            <input type="text" name="m_title[]" placeholder="e.g. 3 BHK Flat - Vesu" required />
                                        </div>
                                        <div class="field-box">
                                            <label>Location *</label>
                                            <input type="text" name="m_location[]" placeholder="e.g. Vesu, Surat" required />
                                        </div>
                                        <div class="field-box">
                                            <label>Price (INR) *</label>
                                            <input type="number" name="m_price[]" placeholder="e.g. 7500000" required />
                                        </div>
                                        <div class="field-box">
                                            <label>Property Type</label>
                                            <select name="m_property_type[]">
                                                <option>Residential</option>
                                                <option>Commercial</option>
                                                <option>Plot/Land</option>
                                                <option>Industrial</option>
                                            </select>
                                        </div>
                                        <div class="field-box">
                                            <label>Category</label>
                                            <select name="m_category[]">
                                                <option>Apartment</option>
                                                <option>Villa</option>
                                                <option>Row House</option>
                                                <option>Penthouse</option>
                                                <option>Office</option>
                                                <option>Shop</option>
                                                <option>Showroom</option>
                                                <option>Plot</option>
                                                <option>Warehouse</option>
                                            </select>
                                        </div>
                                        <div class="field-box">
                                            <label>Listing Type</label>
                                            <select name="m_listing_type[]">
                                                <option>Sale</option>
                                                <option>Rent</option>
                                                <option>Lease</option>
                                            </select>
                                        </div>
                                        <div class="field-box">
                                            <label>Bedrooms</label>
                                            <input type="number" name="m_bedrooms[]" min="0" value="2" />
                                        </div>
                                        <div class="field-box">
                                            <label>Bathrooms</label>
                                            <input type="number" name="m_bathrooms[]" min="0" value="2" />
                                        </div>
                                        <div class="field-box">
                                            <label>Area</label>
                                            <input type="text" name="m_area[]" placeholder="e.g. 1,450 sqft" />
                                        </div>
                                        <div class="field-box">
                                            <label>Property Photo</label>
                                            <input type="file" name="m_property_image[]" accept="image/*" />
                                        </div>
                                        <div class="field-box">
                                            <label>Description</label>
                                            <input type="text" name="m_description[]" placeholder="Short highlights..." />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <button type="button" class="btn btn-edit" onclick="addMultiPropertyItem()">+ Add Another Row</button>
                                <button type="submit" class="btn btn-primary">Save All Properties</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <?php if ($hasStatusCol): ?>
                    <div class="filter-tabs">
                        <a href="module.php?type=<?= e($type) ?>&filter=all" class="filter-tab <?= $recFilter === 'all' ? 'active-all' : '' ?>">
                            <?= e($curCfg['all_label']) ?> <span class="tab-count"><?= (int)$tabCounts['all'] ?></span>
                        </a>
                        <a href="module.php?type=<?= e($type) ?>&filter=<?= e($curCfg['tab1_key']) ?>" class="filter-tab <?= $recFilter === $curCfg['tab1_key'] ? 'active-' . e($curCfg['tab1_key']) : '' ?>">
                            <?= e($curCfg['tab1_label']) ?> <span class="tab-count"><?= (int)$tabCounts['tab1'] ?></span>
                        </a>
                        <a href="module.php?type=<?= e($type) ?>&filter=<?= e($curCfg['tab2_key']) ?>" class="filter-tab <?= $recFilter === $curCfg['tab2_key'] ? 'active-' . e($curCfg['tab2_key']) : '' ?>">
                            <?= e($curCfg['tab2_label']) ?> <span class="tab-count"><?= (int)$tabCounts['tab2'] ?></span>
                        </a>
                        <a href="module.php?type=<?= e($type) ?>&filter=deleted" class="filter-tab <?= $recFilter === 'deleted' ? 'active-deleted' : '' ?>">
                            <?= e($curCfg['del_label']) ?> <span class="tab-count"><?= (int)$tabCounts['deleted'] ?></span>
                        </a>
                    </div>
                <?php endif; ?>

                <div id="editRecordPanel" class="edit-panel">
                    <div class="card-top-bar">
                        <h3 id="editRecordHeading">Edit <?= e($meta['title']) ?></h3>
                        <button type="button" class="btn btn-danger" onclick="closeEditRecordPanel()">Close</button>
                    </div>
                    <form method="POST" enctype="multipart/form-data" class="form-row">
                        <input type="hidden" name="action" value="edit_record" />
                        <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                        <input type="hidden" name="id" id="er_id" value="" />

                        <?php if ($type === 'properties'): ?>
                            <div class="field-box">
                                <label>Property Title *</label>
                                <input type="text" name="title" id="er_title" required />
                            </div>
                            <div class="field-box">
                                <label>Location *</label>
                                <input type="text" name="location" id="er_location" required />
                            </div>
                            <div class="field-box">
                                <label>Price (INR) *</label>
                                <input type="number" name="price" id="er_price" required />
                            </div>
                            <div class="field-box">
                                <label>Property Type</label>
                                <select name="property_type" id="er_property_type">
                                    <option>Residential</option>
                                    <option>Commercial</option>
                                    <option>Plot/Land</option>
                                    <option>Industrial</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Category</label>
                                <select name="category" id="er_category">
                                    <option>Apartment</option>
                                    <option>Villa</option>
                                    <option>Row House</option>
                                    <option>Penthouse</option>
                                    <option>Office</option>
                                    <option>Shop</option>
                                    <option>Showroom</option>
                                    <option>Plot</option>
                                    <option>Warehouse</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Listing Type</label>
                                <select name="listing_type" id="er_listing_type">
                                    <option>Sale</option>
                                    <option>Rent</option>
                                    <option>Lease</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Bedrooms</label>
                                <input type="number" name="bedrooms" id="er_bedrooms" min="0" />
                            </div>
                            <div class="field-box">
                                <label>Bathrooms</label>
                                <input type="number" name="bathrooms" id="er_bathrooms" min="0" />
                            </div>
                            <div class="field-box">
                                <label>Area</label>
                                <input type="text" name="area" id="er_area" />
                            </div>
                            <div class="field-box">
                                <label>Status</label>
                                <select name="status" id="er_status">
                                    <option value="available">Available</option>
                                    <option value="sold">Sold</option>
                                    <option value="deleted">Deleted</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>New Photo (optional)</label>
                                <input type="file" name="edit_property_image" accept="image/*" />
                            </div>
                            <div class="field-box">
                                <label>Description</label>
                                <input type="text" name="description" id="er_description" />
                            </div>
                        <?php elseif ($type === 'blogs'): ?>
                            <div class="field-box">
                                <label>Blog Title *</label>
                                <input type="text" name="title" id="er_b_title" required />
                            </div>
                            <div class="field-box">
                                <label>Category</label>
                                <select name="category" id="er_b_category">
                                    <option>Market Guide</option>
                                    <option>Investment</option>
                                    <option>Buying Tips</option>
                                    <option>Commercial</option>
                                </select>
                            </div>
                            <div class="field-box">
                                <label>Author</label>
                                <input type="text" name="author" id="er_b_author" />
                            </div>
                            <div class="field-box">
                                <label>Short Summary</label>
                                <input type="text" name="excerpt" id="er_b_excerpt" />
                            </div>
                            <div class="field-box">
                                <label>Blog Content *</label>
                                <input type="text" name="content" id="er_b_content" required />
                            </div>
                            <div class="field-box">
                                <label>New Cover Photo (optional)</label>
                                <input type="file" name="edit_blog_image" accept="image/*" />
                            </div>
                        <?php elseif ($type === 'brokers'): ?>
                            <div class="field-box">
                                <label>Broker Name *</label>
                                <input type="text" name="name" id="er_br_name" required />
                            </div>
                            <div class="field-box">
                                <label>Phone</label>
                                <input type="text" name="phone" id="er_br_phone" />
                            </div>
                            <div class="field-box">
                                <label>Commission %</label>
                                <input type="number" step="0.1" name="commission_rate" id="er_br_rate" />
                            </div>
                        <?php elseif ($type === 'clients'): ?>
                            <div class="field-box">
                                <label>Client Name *</label>
                                <input type="text" name="name" id="er_cl_name" required />
                            </div>
                            <div class="field-box">
                                <label>Phone</label>
                                <input type="text" name="phone" id="er_cl_phone" />
                            </div>
                            <div class="field-box">
                                <label>Preferred Location</label>
                                <input type="text" name="preferred_location" id="er_cl_loc" />
                            </div>
                        <?php elseif ($type === 'appointments'): ?>
                            <div class="field-box">
                                <label>Client Name *</label>
                                <input type="text" name="client_name" id="er_ap_name" required />
                            </div>
                            <div class="field-box">
                                <label>Phone</label>
                                <input type="text" name="client_phone" id="er_ap_phone" />
                            </div>
                            <div class="field-box">
                                <label>Purpose</label>
                                <input type="text" name="purpose" id="er_ap_purpose" />
                            </div>
                        <?php elseif ($type === 'deals'): ?>
                            <div class="field-box">
                                <label>Client Name *</label>
                                <input type="text" name="client_name" id="er_dl_name" required />
                            </div>
                            <div class="field-box">
                                <label>Deal Amount</label>
                                <input type="number" name="deal_amount" id="er_dl_amount" />
                            </div>
                            <div class="field-box">
                                <label>Commission</label>
                                <input type="number" name="commission_amount" id="er_dl_comm" />
                            </div>
                        <?php elseif ($type === 'payments'): ?>
                            <div class="field-box">
                                <label>Amount *</label>
                                <input type="number" name="amount" id="er_pm_amount" required />
                            </div>
                            <div class="field-box">
                                <label>Payment Method</label>
                                <input type="text" name="payment_method" id="er_pm_method" />
                            </div>
                            <div class="field-box">
                                <label>Transaction Ref</label>
                                <input type="text" name="transaction_ref" id="er_pm_ref" />
                            </div>
                        <?php elseif ($type === 'commissions'): ?>
                            <div class="field-box">
                                <label>Deal Amount</label>
                                <input type="number" name="deal_amount" id="er_cm_deal" />
                            </div>
                            <div class="field-box">
                                <label>Commission Amount *</label>
                                <input type="number" name="commission_amount" id="er_cm_amt" required />
                            </div>
                        <?php elseif ($type === 'enquiries'): ?>
                            <div class="field-box">
                                <label>Client Name *</label>
                                <input type="text" name="client_name" id="er_en_name" required />
                            </div>
                            <div class="field-box">
                                <label>Phone *</label>
                                <input type="text" name="phone" id="er_en_phone" required />
                            </div>
                            <div class="field-box">
                                <label>Interest</label>
                                <input type="text" name="interest" id="er_en_interest" />
                            </div>
                            <div class="field-box">
                                <label>Notes</label>
                                <input type="text" name="notes" id="er_en_notes" />
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary">Update</button>
                    </form>
                </div>

                <div class="table-wrap">
                    <?php if (count($rows) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach ($visibleCols as $col): ?>
                                        <th><?= e($col) ?></th>
                                    <?php endforeach; ?>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <?php
                                    $rowId = (int)($r[$pkCol] ?? ($r['id'] ?? array_values($r)[0] ?? 0));
                                    $statusVal = $statusCol !== null ? ($r[$statusCol] ?? null) : null;
                                    $bucket = pnClassifyRecordStatus($type, (string)$statusVal);
                                    $isDeletedRow = ($bucket === 'deleted');

                                    if ($type === 'properties') {
                                        $btn1Active = ($bucket === 'available');
                                        $btn2Active = ($bucket === 'sold');
                                    } else {
                                        $btn1Active = ($bucket === 'pending');
                                        $btn2Active = ($bucket === 'approved');
                                    }

                                    $editNameVal = $r['client_name'] ?? ($r['name'] ?? ($r['broker_name'] ?? ($r['full_name'] ?? ($r['title'] ?? ''))));
                                    $editPhoneVal = $r['phone'] ?? ($r['client_phone'] ?? '');
                                    $editLocVal = $r['preferred_location'] ?? ($r['location'] ?? '');
                                    $editDealAmtVal = $r['deal_amount'] ?? ($r['amount'] ?? ($r['price'] ?? '0'));
                                    $editCommAmtVal = $r['commission_amount'] ?? ($r['commission'] ?? '0');
                                    $editPayAmtVal = $r['amount'] ?? ($r['paid_amount'] ?? '0');
                                    $editPayMethVal = $r['payment_method'] ?? ($r['method'] ?? ($r['mode'] ?? ''));
                                    $editPayRefVal = $r['transaction_ref'] ?? ($r['reference_no'] ?? ($r['txn_id'] ?? ''));
                                    $editEnqIntrVal = $r['interest'] ?? ($r['property_interest'] ?? ($r['subject'] ?? ''));
                                    $editEnqNotesVal = $r['notes'] ?? ($r['message'] ?? ($r['requirement'] ?? ''));
                                    ?>
                                    <tr>
                                        <?php foreach ($visibleCols as $colName): ?>
                                            <?php $val = $r[$colName] ?? ''; ?>
                                            <td>
                                                <?php if (in_array((string)$colName, ['status', 'payout_status', 'payment_status'], true)): ?>
                                                    <?= pnStatusBadgeHtml((string)$val) ?>
                                                <?php else: ?>
                                                    <?= e((string)$val) ?>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td>
                                            <div class="action-cell">
                                                <?php if ($rowId > 0 && $hasStatusCol): ?>
                                                    <?php if ($isDeletedRow): ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="action" value="update_status" />
                                                            <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                                                            <input type="hidden" name="id" value="<?= $rowId ?>" />
                                                            <input type="hidden" name="new_status" value="<?= e($curCfg['restore_val']) ?>" />
                                                            <button type="submit" class="btn btn-approve"><?= e($curCfg['restore_label']) ?></button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="action" value="update_status" />
                                                            <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                                                            <input type="hidden" name="id" value="<?= $rowId ?>" />
                                                            <input type="hidden" name="new_status" value="<?= e($curCfg['btn1_val']) ?>" />
                                                            <button type="submit" class="btn <?= $type === 'properties' ? 'btn-approve' : 'btn-pending' ?> <?= $btn1Active ? 'is-active' : '' ?>"><?= e($curCfg['btn1_label']) ?></button>
                                                        </form>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="action" value="update_status" />
                                                            <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                                                            <input type="hidden" name="id" value="<?= $rowId ?>" />
                                                            <input type="hidden" name="new_status" value="<?= e($curCfg['btn2_val']) ?>" />
                                                            <button type="submit" class="btn <?= $type === 'properties' ? 'btn-danger' : 'btn-approve' ?> <?= $btn2Active ? 'is-active' : '' ?>"><?= e($curCfg['btn2_label']) ?></button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>

                                                <?php if ($rowId > 0): ?>
                                                    <button
                                                        type="button"
                                                        class="btn btn-edit"
                                                        data-id="<?= $rowId ?>"
                                                        data-title="<?= e($r['title'] ?? '') ?>"
                                                        data-location="<?= e($r['location'] ?? '') ?>"
                                                        data-price="<?= e($r['price'] ?? '0') ?>"
                                                        data-ptype="<?= e($r['property_type'] ?? 'Residential') ?>"
                                                        data-category="<?= e($r['category'] ?? 'Market Guide') ?>"
                                                        data-ltype="<?= e($r['listing_type'] ?? 'Sale') ?>"
                                                        data-bedrooms="<?= e($r['bedrooms'] ?? '0') ?>"
                                                        data-bathrooms="<?= e($r['bathrooms'] ?? '0') ?>"
                                                        data-area="<?= e($r['area'] ?? '') ?>"
                                                        data-description="<?= e($r['description'] ?? '') ?>"
                                                        data-status="<?= e($bucket === 'deleted' ? 'deleted' : ($bucket === 'sold' ? 'sold' : 'available')) ?>"
                                                        data-author="<?= e($r['author'] ?? ($_SESSION['user_name'] ?? 'Atul Baghel')) ?>"
                                                        data-excerpt="<?= e($r['excerpt'] ?? '') ?>"
                                                        data-content="<?= e($r['content'] ?? ($r['description'] ?? '')) ?>"
                                                        data-name="<?= e($editNameVal) ?>"
                                                        data-phone="<?= e($editPhoneVal) ?>"
                                                        data-rate="<?= e($r['commission_rate'] ?? '0') ?>"
                                                        data-prefloc="<?= e($editLocVal) ?>"
                                                        data-purpose="<?= e($r['purpose'] ?? '') ?>"
                                                        data-dealamt="<?= e($editDealAmtVal) ?>"
                                                        data-commamt="<?= e($editCommAmtVal) ?>"
                                                        data-payamt="<?= e($editPayAmtVal) ?>"
                                                        data-paymeth="<?= e($editPayMethVal) ?>"
                                                        data-payref="<?= e($editPayRefVal) ?>"
                                                        data-interest="<?= e($editEnqIntrVal) ?>"
                                                        data-notes="<?= e($editEnqNotesVal) ?>"
                                                        onclick="openEditRecordPanel(this)"
                                                    >Edit</button>
                                                <?php endif; ?>

                                                <?php if ($rowId > 0): ?>
                                                    <?php if ($isDeletedRow): ?>
                                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Kya aap is record ko permanently delete karna chahte hain?');">
                                                            <input type="hidden" name="action" value="permanent_delete" />
                                                            <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                                                            <input type="hidden" name="id" value="<?= $rowId ?>" />
                                                            <button type="submit" class="btn btn-danger">Permanent Delete</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Kya aap is record ko delete karna chahte hain?');">
                                                            <input type="hidden" name="action" value="delete" />
                                                            <input type="hidden" name="current_filter" value="<?= e($recFilter) ?>" />
                                                            <input type="hidden" name="id" value="<?= $rowId ?>" />
                                                            <button type="submit" class="btn btn-danger">Delete</button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="margin:0; color:#475569; font-size:0.9rem; font-weight:400;">
                            <?= ($hasStatusCol && $recFilter !== 'all') ? 'Is tab (' . e(ucfirst($recFilter)) . ') mein abhi koi record nahi hai.' : 'Abhi koi record nahi hai. Upar form se add karein.' ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="partners-strip">
                <?php foreach ($partners as $p): ?>
                    <?php $cleanPhone = preg_replace('/\D+/', '', (string)($p["raw"] ?? $p["phone"] ?? "")); ?>
                    <div class="partner-item">
                        <strong><?= e($p["name"] ?? "") ?></strong>
                        <small><?= e($p["role"]) ?></small>
                        <a href="tel:<?= e($cleanPhone) ?>">📞 <?= e($p["phone"]) ?></a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
function selectAddMode(mode) {
    var singlePanel = document.getElementById('singleAddPanel');
    var multiPanel  = document.getElementById('multiAddPanel');
    var btnSingle   = document.getElementById('btnShowSingle');
    var btnMulti    = document.getElementById('btnShowMulti');
    if (!singlePanel || !multiPanel || !btnSingle || !btnMulti) return;

    if (mode === 'multi') {
        singlePanel.classList.remove('open');
        multiPanel.classList.add('open');
        btnMulti.classList.add('is-open');
        btnSingle.classList.remove('is-open');
    } else {
        multiPanel.classList.remove('open');
        singlePanel.classList.add('open');
        btnSingle.classList.add('is-open');
        btnMulti.classList.remove('is-open');
    }
}

function reindexMultiBlogItems() {
    var items = document.querySelectorAll('#multiBlogsList .multi-item');
    items.forEach(function(item, i) {
        var headSpan = item.querySelector('.multi-item-head span');
        if (headSpan) headSpan.textContent = 'Blog #' + (i + 1);
    });
}
function addMultiBlogItem() {
    var list = document.getElementById('multiBlogsList');
    if (!list) return;
    var first = list.querySelector('.multi-item');
    if (!first) return;
    var clone = first.cloneNode(true);
    clone.querySelectorAll('input').forEach(function(inp) {
        if (inp.name === 'mb_author[]') {
            inp.value = '<?= e($_SESSION['user_name'] ?? 'Atul Baghel') ?>';
        } else {
            inp.value = '';
        }
    });
    clone.querySelectorAll('select').forEach(function(sel) {
        sel.selectedIndex = 0;
    });
    list.appendChild(clone);
    reindexMultiBlogItems();
}
function removeMultiBlogItem(btn) {
    var list = document.getElementById('multiBlogsList');
    if (!list) return;
    var items = list.querySelectorAll('.multi-item');
    if (items.length <= 1) return;
    var item = btn.closest('.multi-item');
    if (item) {
        item.remove();
        reindexMultiBlogItems();
    }
}

function reindexMultiPropertyItems() {
    var items = document.querySelectorAll('#multiPropertiesList .multi-item');
    items.forEach(function(item, i) {
        var headSpan = item.querySelector('.multi-item-head span');
        if (headSpan) headSpan.textContent = 'Property #' + (i + 1);
    });
}
function addMultiPropertyItem() {
    var list = document.getElementById('multiPropertiesList');
    if (!list) return;
    var first = list.querySelector('.multi-item');
    if (!first) return;
    var clone = first.cloneNode(true);
    clone.querySelectorAll('input').forEach(function(inp) {
        if (inp.type === 'file' || inp.type === 'text' || inp.type === 'number') {
            if (inp.name === 'm_bedrooms[]' || inp.name === 'm_bathrooms[]') {
                inp.value = '2';
            } else {
                inp.value = '';
            }
        }
    });
    clone.querySelectorAll('select').forEach(function(sel) {
        sel.selectedIndex = 0;
    });
    list.appendChild(clone);
    reindexMultiPropertyItems();
}
function removeMultiPropertyItem(btn) {
    var list = document.getElementById('multiPropertiesList');
    if (!list) return;
    var items = list.querySelectorAll('.multi-item');
    if (items.length <= 1) return;
    var item = btn.closest('.multi-item');
    if (item) {
        item.remove();
        reindexMultiPropertyItems();
    }
}

function setValIfExists(id, val) {
    var el = document.getElementById(id);
    if (el) el.value = val;
}

function openEditRecordPanel(btn) {
    var panel = document.getElementById('editRecordPanel');
    if (!panel) return;
    var recId = btn.dataset.id || '';
    setValIfExists('er_id', recId);
    setValIfExists('editRecordHeading', 'Edit <?= e($meta['title']) ?> #' + recId);

    setValIfExists('er_title', btn.dataset.title || '');
    setValIfExists('er_location', btn.dataset.location || '');
    setValIfExists('er_price', btn.dataset.price || '0');
    setValIfExists('er_property_type', btn.dataset.ptype || 'Residential');
    setValIfExists('er_category', btn.dataset.category || 'Apartment');
    setValIfExists('er_listing_type', btn.dataset.ltype || 'Sale');
    setValIfExists('er_bedrooms', btn.dataset.bedrooms || '0');
    setValIfExists('er_bathrooms', btn.dataset.bathrooms || '0');
    setValIfExists('er_area', btn.dataset.area || '');
    setValIfExists('er_description', btn.dataset.description || '');
    setValIfExists('er_status', btn.dataset.status || 'available');

    setValIfExists('er_b_title', btn.dataset.title || '');
    setValIfExists('er_b_category', btn.dataset.category || 'Market Guide');
    setValIfExists('er_b_author', btn.dataset.author || '');
    setValIfExists('er_b_excerpt', btn.dataset.excerpt || '');
    setValIfExists('er_b_content', btn.dataset.content || '');

    setValIfExists('er_br_name', btn.dataset.name || '');
    setValIfExists('er_br_phone', btn.dataset.phone || '');
    setValIfExists('er_br_rate', btn.dataset.rate || '0');

    setValIfExists('er_cl_name', btn.dataset.name || '');
    setValIfExists('er_cl_phone', btn.dataset.phone || '');
    setValIfExists('er_cl_loc', btn.dataset.prefloc || '');

    setValIfExists('er_ap_name', btn.dataset.name || '');
    setValIfExists('er_ap_phone', btn.dataset.phone || '');
    setValIfExists('er_ap_purpose', btn.dataset.purpose || '');

    setValIfExists('er_dl_name', btn.dataset.name || '');
    setValIfExists('er_dl_amount', btn.dataset.dealamt || '0');
    setValIfExists('er_dl_comm', btn.dataset.commamt || '0');

    setValIfExists('er_pm_amount', btn.dataset.payamt || '0');
    setValIfExists('er_pm_method', btn.dataset.paymeth || '');
    setValIfExists('er_pm_ref', btn.dataset.payref || '');

    setValIfExists('er_cm_deal', btn.dataset.dealamt || '0');
    setValIfExists('er_cm_amt', btn.dataset.commamt || '0');

    setValIfExists('er_en_name', btn.dataset.name || '');
    setValIfExists('er_en_phone', btn.dataset.phone || '');
    setValIfExists('er_en_interest', btn.dataset.interest || '');
    setValIfExists('er_en_notes', btn.dataset.notes || '');

    panel.classList.add('open');
    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function closeEditRecordPanel() {
    var panel = document.getElementById('editRecordPanel');
    if (panel) panel.classList.remove('open');
}
</script>
</body>
</html>