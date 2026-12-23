<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/helpers.php')) {
    require_once __DIR__ . '/../config/helpers.php';
}

/*
|--------------------------------------------------------------------------
| CLIENT / USER LOGIN CHECK
|--------------------------------------------------------------------------
*/

$hasUserSession  = isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
$hasAdminSession = isset($_SESSION["admin_id"]) && (int)$_SESSION["admin_id"] > 0;
$currentRole     = strtolower(trim((string)($_SESSION["user_role"] ?? "")));

if (!$hasUserSession && !$hasAdminSession) {
    header("Location: ../auth/login.php");
    exit;
}

if ($hasUserSession && !$hasAdminSession && !in_array($currentRole, ["client", "user", "broker"], true)) {
    header("Location: ../auth/login.php");
    exit;
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('formatInr')) {
    function formatInr($amount, int $decimals = 0): string {
        if (!is_numeric($amount)) {
            return e((string)$amount);
        }
        $num = (float)$amount;
        if ($num >= 10000000) {
            return "₹" . number_format($num / 10000000, 2) . " Cr";
        } elseif ($num >= 100000) {
            return "₹" . number_format($num / 100000, 2) . " Lac";
        }
        return "₹" . number_format($num, $decimals);
    }
}

$cssFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261202';

$hasPropTypeCol = false;
$hasCategoryCol = false;
$hasImageCol    = false;
$hasPropImgTbl  = false;

if ($conn) {
    $c1 = @$conn->query("SHOW COLUMNS FROM properties LIKE 'property_type'");
    $c2 = @$conn->query("SHOW COLUMNS FROM properties LIKE 'category'");
    $c3 = @$conn->query("SHOW COLUMNS FROM properties LIKE 'image'");
    $t1 = @$conn->query("SHOW TABLES LIKE 'property_images'");

    $hasPropTypeCol = (bool)($c1 && $c1->num_rows > 0);
    $hasCategoryCol = (bool)($c2 && $c2->num_rows > 0);
    $hasImageCol    = (bool)($c3 && $c3->num_rows > 0);
    $hasPropImgTbl  = (bool)($t1 && $t1->num_rows > 0);
}

$defaultImages = [
    'Residential' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
    'Commercial'  => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=900&q=80',
    'Plot/Land'   => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=80',
    'Industrial'  => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=900&q=80',
];
$galleryPool = [
    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=900&q=80',
];

/*
|--------------------------------------------------------------------------
| FILTERS & SORTING
|--------------------------------------------------------------------------
*/

$search = trim($_GET["search"] ?? "");
$type   = trim($_GET["type"] ?? "");
$city   = trim($_GET["city"] ?? "");
$sort   = $_GET["sort"] ?? "newest";

$properties = [];
if ($conn) {
    $imgSelect = $hasPropImgTbl
        ? ", (SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.id ASC LIMIT 1) AS gallery_image"
        : ", '' AS gallery_image";

    $sql = "SELECT p.*{$imgSelect} FROM properties p WHERE 1=1";
    $params = [];
    $types = "";

    if ($search !== "") {
        $sql .= " AND (p.title LIKE ? OR p.location LIKE ? OR p.city LIKE ? OR p.description LIKE ?)";
        $like = "%" . $search . "%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= "ssss";
    }

    if ($type !== "") {
        $likeType = "%" . $type . "%";
        if ($hasPropTypeCol && $hasCategoryCol) {
            $sql .= " AND (p.property_type LIKE ? OR p.category LIKE ?)";
            $params[] = $likeType;
            $params[] = $likeType;
            $types .= "ss";
        } elseif ($hasPropTypeCol) {
            $sql .= " AND p.property_type LIKE ?";
            $params[] = $likeType;
            $types .= "s";
        } elseif ($hasCategoryCol) {
            $sql .= " AND p.category LIKE ?";
            $params[] = $likeType;
            $types .= "s";
        }
    }

    if ($city !== "") {
        $sql .= " AND p.city LIKE ?";
        $params[] = "%" . $city . "%";
        $types .= "s";
    }

    if ($sort === "price_asc") {
        $sql .= " ORDER BY p.price ASC";
    } elseif ($sort === "price_desc") {
        $sql .= " ORDER BY p.price DESC";
    } else {
        $sql .= " ORDER BY p.id DESC";
    }

    $stmt = @$conn->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            while ($res && $row = $res->fetch_assoc()) {
                $properties[] = $row;
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties | PrimeNest Realty</title>
    <link rel="stylesheet" href="../assets/css/primenest-style.css?v=<?= e($cssVer) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { font-size: 15.5px; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #faf9f6;
            color: #0f172a;
            font-size: 0.94rem;
            font-weight: 400;
            line-height: 1.5;
        }

        /* Headlines & Titles Normal Weight (400) */
        h1, h2, h3, h4, .logo h2, .property-content h2, .price, .empty h2 {
            font-weight: 400 !important;
            letter-spacing: -0.01em;
        }

        a { text-decoration: none; color: inherit; }

        .header {
            width: 100%;
            background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                        linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
            color: white;
            padding: 10px clamp(16px, 3vw, 40px);
            border-bottom: 3px solid #c59b27;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .back-btn {
            color: white;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(224, 186, 76, 0.45);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 400;
            cursor: pointer;
        }

        .back-btn:hover {
            background: #c59b27;
            color: #071a3d;
        }

        .logo h2 {
            margin: 0;
            font-size: 19px;
            line-height: 1.05;
        }

        .logo span {
            display: block;
            font-size: 9px;
            letter-spacing: 1.8px;
            color: #fde68a;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .back {
            color: #071a3d;
            background: linear-gradient(135deg, #e0ba4c 0%, #c59b27 100%);
            padding: 6px 13px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 400;
            transition: .2s;
        }

        .back:hover {
            filter: brightness(1.05);
        }

        .menu-wrap {
            position: relative;
        }

        .menu-toggle {
            display: inline-flex;
            flex-direction: column;
            justify-content: center;
            gap: 4px;
            width: 36px;
            height: 32px;
            padding: 0 8px;
            border-radius: 8px;
            border: 1px solid rgba(224, 186, 76, 0.55);
            background: rgba(255, 255, 255, 0.14);
            cursor: pointer;
        }

        .menu-toggle span {
            display: block;
            width: 100%;
            height: 2px;
            background: #fde68a;
            border-radius: 2px;
        }

        .menu-toggle:hover {
            background: #c59b27;
        }

        .menu-toggle:hover span {
            background: #071a3d;
        }

        .menu-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            min-width: 205px;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid rgba(197, 155, 39, 0.35);
            border-radius: 10px;
            box-shadow: 0 12px 28px rgba(11, 25, 44, 0.18);
            padding: 6px;
            z-index: 200;
        }

        .menu-dropdown.open {
            display: block;
        }

        .menu-dropdown a {
            display: block;
            padding: 7px 11px;
            border-radius: 7px;
            font-size: 0.82rem;
            font-weight: 400;
            color: #0b192c;
        }

        .menu-dropdown a:hover {
            background: rgba(197, 155, 39, 0.16);
            color: #9a7414;
        }

        .container {
            width: 100%;
            max-width: 100%;
            padding: 20px clamp(16px, 3vw, 40px) 40px;
        }

        h1 {
            margin: 0 0 4px;
            font-size: clamp(20px, 2.2vw, 25px);
            color: #0b192c;
        }

        .subtitle {
            color: #475569;
            font-size: 0.86rem;
            margin: 0 0 14px;
        }

        .filter-bar {
            background: #ffffff;
            border: 1px solid rgba(197, 155, 39, 0.25);
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 18px;
            box-shadow: 0 6px 18px rgba(11, 25, 44, 0.05);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)) auto;
            gap: 9px;
            align-items: center;
        }

        .filter-bar input,
        .filter-bar select {
            width: 100%;
            padding: 8px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.82rem;
            color: #0f172a;
            background: #fdfcfb;
        }

        .filter-bar input:focus,
        .filter-bar select:focus {
            outline: none;
            border-color: #c59b27;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .filter-btn {
            padding: 8px 16px;
            border: 1px solid rgba(224, 186, 76, 0.4);
            border-radius: 8px;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            color: #fff;
            font-size: 0.82rem;
            font-weight: 400;
            cursor: pointer;
        }

        .filter-btn:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
        }

        .property-card {
            background: white;
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 22px rgba(11, 25, 44, .06);
            transition: transform .25s ease, box-shadow .25s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .property-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px rgba(11, 25, 44, .11);
        }

        .property-image {
            height: 175px;
            background: linear-gradient(135deg, #0b192c, #13294b);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fde68a;
            font-size: 38px;
            overflow: hidden;
        }

        .property-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .property-content {
            padding: 15px;
        }

        .property-content h2 {
            margin: 0 0 5px;
            font-size: 1.02rem;
            color: #0b192c;
            line-height: 1.3;
        }

        .property-content p {
            color: #475569;
            font-size: 0.82rem;
            margin: 4px 0;
            line-height: 1.45;
        }

        .price {
            color: #9a7414 !important;
            font-size: 0.98rem !important;
        }

        .card-btns {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .view-btn {
            flex: 1;
            text-align: center;
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            color: white;
            padding: 7px 11px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 400;
        }

        .view-btn:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .wa-btn {
            background: #16a34a;
            color: white;
            padding: 7px 11px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 400;
        }

        .partners-wrap {
            margin-top: 22px;
        }

        .empty {
            background: white;
            border: 1px solid rgba(197, 155, 39, 0.25);
            padding: 28px;
            border-radius: 14px;
            text-align: center;
            color: #475569;
            grid-column: 1 / -1;
        }
    </style>
</head>
<body>

<header class="header">
    <div class="header-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='../index.php';}">← Back</button>
        <div class="logo">
            <h2>PrimeNest</h2>
            <span>REALTY</span>
        </div>
    </div>

    <div class="header-actions">
        <a href="appointments.php" class="back">My Appointments</a>
        <a href="../index.php" class="back">Home</a>
        <div class="menu-wrap">
            <button type="button" class="menu-toggle" id="userMenuBtn" aria-label="Open User Menu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="menu-dropdown" id="userMenuDropdown">
                <a href="dashboard.php">User Dashboard</a>
                <a href="appointments.php">My Appointments</a>
                <a href="../index.php">Home</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </div>
</header>

<main class="container">
    <h1>Available Properties</h1>
    <p class="subtitle">Explore properties available through PrimeNest Realty.</p>

    <form method="GET" class="filter-bar">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search title, location, city...">
        <select name="type">
            <option value="">All Property Types</option>
            <option value="Residential" <?= $type === "Residential" ? "selected" : "" ?>>Residential</option>
            <option value="Commercial" <?= $type === "Commercial" ? "selected" : "" ?>>Commercial</option>
            <option value="Plot/Land" <?= $type === "Plot/Land" ? "selected" : "" ?>>Plot / Land</option>
            <option value="Industrial" <?= $type === "Industrial" ? "selected" : "" ?>>Industrial</option>
        </select>
        <input type="text" name="city" value="<?= e($city) ?>" placeholder="City (e.g. Surat)">
        <select name="sort">
            <option value="newest" <?= $sort === "newest" ? "selected" : "" ?>>Newest First</option>
            <option value="price_asc" <?= $sort === "price_asc" ? "selected" : "" ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort === "price_desc" ? "selected" : "" ?>>Price: High to Low</option>
        </select>
        <button type="submit" class="filter-btn">Filter</button>
    </form>

    <div class="property-grid">
        <?php if (count($properties) > 0): ?>
            <?php foreach ($properties as $property): ?>
                <?php
                $title   = $property["title"] ?? "Property";
                $cityVal = $property["city"] ?? "";
                $locVal  = $property["location"] ?? "";
                $waText  = urlencode("Hi, I want details for " . $title . " in " . ($locVal ?: $cityVal));

                $rawImg = "";
                if ($hasImageCol && !empty($property["image"])) {
                    $rawImg = trim((string)$property["image"]);
                } elseif (!empty($property["gallery_image"])) {
                    $rawImg = trim((string)$property["gallery_image"]);
                }

                $imgUrl = "";
                if ($rawImg !== "") {
                    if (preg_match("/^https?:\/\//i", $rawImg)) {
                        $imgUrl = $rawImg;
                    } else {
                        $cleanImg = ltrim(preg_replace("#^(\./|\.\./)+#", "", $rawImg), "/");
                        if ($cleanImg !== "" && is_file(__DIR__ . "/../" . $cleanImg)) {
                            $imgUrl = "../" . $cleanImg;
                        }
                    }
                }

                if ($imgUrl === "") {
                    $ptype  = (string)($property["property_type"] ?? "");
                    $idx    = ((int)($property["id"] ?? 0)) % count($galleryPool);
                    $imgUrl = $defaultImages[$ptype] ?? $galleryPool[$idx];
                }
                ?>
                <div class="property-card">
                    <div>
                        <div class="property-image">
                            <img src="<?= e($imgUrl) ?>" alt="<?= e($title) ?>" loading="lazy">
                        </div>

                        <div class="property-content">
                            <h2><?= e($title) ?></h2>

                            <?php if (isset($property["price"])): ?>
                                <p class="price"><?= e(formatInr($property["price"])) ?></p>
                            <?php endif; ?>

                            <?php if ($locVal !== "" || $cityVal !== ""): ?>
                                <p>📍 <?= e(trim($locVal . ($locVal && $cityVal ? ", " : "") . $cityVal)) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($property["description"])): ?>
                                <p><?= e($property["description"]) ?></p>
                            <?php endif; ?>

                            <div class="card-btns">
                                <a href="properties-details.php?id=<?= (int)($property["id"] ?? 0) ?>" class="view-btn">View Property</a>
                                <a href="tel:919638350798" class="view-btn" style="flex:0 0 auto;">Call</a>
                                <a href="https://wa.me/919638350798?text=<?= e($waText) ?>" target="_blank" class="wa-btn">WhatsApp</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty">
                <h2>No Properties Available</h2>
                <p>Properties will appear here when they are added.</p>
            </div>
        <?php endif; ?>
    </div>

    <?php if (function_exists('pn_render_partners')): ?>
        <div class="partners-wrap">
            <?php pn_render_partners(); ?>
        </div>
    <?php endif; ?>
</main>

<script>
(function () {
    var btn = document.getElementById('userMenuBtn');
    var menu = document.getElementById('userMenuDropdown');
    if (!btn || !menu) return;
    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var isOpen = menu.classList.toggle('open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function () {
        menu.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
    });
})();
</script>

</body>
</html>