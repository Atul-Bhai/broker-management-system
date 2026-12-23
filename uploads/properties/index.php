<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists(__DIR__ . '/../../config/helpers.php')) {
    require_once __DIR__ . '/../../config/helpers.php';
}

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

$cssFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'primenest-style.css';
$cssVer  = file_exists($cssFile) ? (string)filemtime($cssFile) : '20261130';

$partners = function_exists('pn_partners') ? pn_partners() : [
    ["name" => "Atul Baghel", "role" => "Founder & Managing Partner", "phone" => "9638350798", "raw" => "919638350798"],
    ["name" => "Sumit Sharma", "role" => "Partner", "phone" => "8140189202", "raw" => "918140189202"],
    ["name" => "Kanhaiya Patel", "role" => "Partner", "phone" => "88662 57719", "raw" => "918866257719"],
];

$dir = __DIR__;
$search = trim($_GET["q"] ?? "");
$images = [];

$allowedExt = ["jpg", "jpeg", "png", "webp", "gif"];

if (is_dir($dir)) {
    $items = scandir($dir);
    if ($items !== false) {
        foreach ($items as $item) {
            if ($item === "." || $item === "..") {
                continue;
            }
            $fullPath = $dir . DIRECTORY_SEPARATOR . $item;
            if (!is_file($fullPath)) {
                continue;
            }
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }
            if ($search !== "" && stripos($item, $search) === false) {
                continue;
            }
            $sizeKb = round(filesize($fullPath) / 1024, 1);
            $updated = date("d M Y, h:i A", filemtime($fullPath));
            $images[] = [
                "name"    => $item,
                "url"     => rawurlencode($item),
                "ext"     => strtoupper($ext),
                "size_kb" => $sizeKb,
                "updated" => $updated,
            ];
        }
    }
}

usort($images, function ($a, $b) {
    return strcmp($b["name"], $a["name"]);
});

$totalImages = count($images);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Property Uploads | PrimeNest Realty</title>
    <link rel="stylesheet" href="../../assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            font-size: 18px;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            background: #faf9f6;
            color: #0f172a;
            font-size: 1.05rem;
            line-height: 1.65;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .header {
            width: 100%;
            background: radial-gradient(circle at 80% 15%, rgba(197, 155, 39, 0.22) 0%, transparent 50%),
                        linear-gradient(125deg, #071a3d 0%, #0b192c 60%, #13294b 100%);
            color: #fff;
            padding: 24px clamp(18px, 3.5vw, 48px);
            border-bottom: 3px solid #c59b27;
            box-shadow: 0 10px 28px rgba(7, 26, 61, 0.2);
        }

        .header-inner {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .nav-btn {
            padding: 10px 17px;
            border-radius: 9px;
            border: 1px solid rgba(224, 186, 76, 0.45);
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .nav-btn:hover {
            background: #c59b27;
            color: #071a3d;
        }

        .brand h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: clamp(28px, 3.6vw, 38px);
            font-weight: 800;
            line-height: 1.1;
        }

        .brand p {
            font-size: 1rem;
            color: #fde68a;
            margin-top: 3px;
            font-weight: 600;
        }

        .container {
            width: 100%;
            max-width: 100%;
            padding: 30px clamp(18px, 3.5vw, 48px) 54px;
        }

        .toolbar {
            background: #fff;
            border: 1px solid rgba(197, 155, 39, 0.25);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            width: 100%;
        }

        .toolbar-info strong {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 1.65rem;
            font-weight: 800;
            color: #0b192c;
            display: block;
        }

        .toolbar-info span {
            font-size: 0.98rem;
            color: #475569;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-form input {
            padding: 12px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 1rem;
            min-width: 240px;
            background: #fdfcfb;
            color: #0f172a;
        }

        .search-form input:focus {
            outline: none;
            border-color: #c59b27;
            box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.16);
        }

        .btn-blue {
            padding: 12px 19px;
            border-radius: 9px;
            border: 1px solid rgba(224, 186, 76, 0.4);
            background: linear-gradient(135deg, #0b192c 0%, #13294b 100%);
            color: #fff;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-blue:hover {
            background: linear-gradient(135deg, #c59b27 0%, #9a7414 100%);
        }

        .btn-light {
            padding: 12px 17px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0b192c;
            font-size: 0.98rem;
            font-weight: 700;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            width: 100%;
        }

        .img-card {
            background: #fff;
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.06);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .img-thumb-wrap {
            width: 100%;
            height: 215px;
            background: #e2e8f0;
            overflow: hidden;
        }

        .img-thumb-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            cursor: pointer;
            transition: transform .25s ease;
        }

        .img-thumb-wrap img:hover {
            transform: scale(1.03);
        }

        .img-body {
            padding: 18px 20px;
        }

        .img-name {
            font-size: 1.02rem;
            font-weight: 800;
            color: #0b192c;
            word-break: break-all;
            margin-bottom: 6px;
        }

        .img-meta {
            font-size: 0.94rem;
            color: #475569;
            line-height: 1.6;
        }

        .empty-box {
            background: #fff;
            border: 1px solid rgba(197, 155, 39, 0.25);
            border-radius: 14px;
            padding: 46px 24px;
            text-align: center;
            color: #475569;
            margin-bottom: 28px;
            font-size: 1.02rem;
        }

        .partners-strip {
            background: #fff;
            border: 1px solid rgba(197, 155, 39, 0.28);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(11, 25, 44, 0.05);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
            width: 100%;
        }

        .partner-item strong {
            display: block;
            color: #0b192c;
            font-size: 1.12rem;
            font-weight: 800;
        }

        .partner-item small {
            display: block;
            color: #475569;
            margin: 4px 0 6px;
            font-size: 0.95rem;
        }

        .partner-item a {
            color: #9a7414;
            font-weight: 700;
            font-size: 1.02rem;
        }

        .lightbox {
            position: fixed;
            inset: 0;
            background: rgba(7, 26, 61, 0.88);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 9999;
        }

        .lightbox.active {
            display: flex;
        }

        .lightbox-inner {
            max-width: 960px;
            width: 100%;
            background: #0b192c;
            border: 1px solid rgba(224, 186, 76, 0.45);
            border-radius: 14px;
            padding: 20px;
            text-align: center;
            color: #fff;
        }

        .lightbox-inner img {
            max-width: 100%;
            max-height: 75vh;
            border-radius: 10px;
            display: block;
            margin: 0 auto 14px;
        }

        @media (max-width: 600px) {
            .search-form {
                width: 100%;
            }
            .search-form input {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="header-inner">
        <div class="header-left">
            <button type="button" class="nav-btn" onclick="if(history.length>1){history.back();}else{location.href='../../index.php';}">← Back</button>
            <div class="brand">
                <h1>PrimeNest Realty</h1>
                <p>Uploaded Property Media Gallery</p>
            </div>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="../../admin/dashboard.php" class="nav-btn">Dashboard</a>
            <a href="../../properties/index.php" class="nav-btn">Properties</a>
        </div>
    </div>
</header>

<main class="container">
    <div class="toolbar">
        <div class="toolbar-info">
            <strong>Property Images (<?= (int)$totalImages ?>)</strong>
            <span>Folder: uploads/properties</span>
        </div>

        <form method="GET" class="search-form">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search image filename..." />
            <button type="submit" class="btn-blue">Search</button>
            <?php if ($search !== ""): ?>
                <a href="index.php" class="btn-light">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($totalImages > 0): ?>
        <div class="gallery-grid">
            <?php foreach ($images as $img): ?>
                <article class="img-card">
                    <div class="img-thumb-wrap">
                        <img
                            src="<?= e($img["url"]) ?>"
                            alt="<?= e($img["name"]) ?>"
                            onclick="openLightbox('<?= e($img["url"]) ?>', '<?= e($img["name"]) ?>')"
                        />
                    </div>
                    <div class="img-body">
                        <div class="img-name"><?= e($img["name"]) ?></div>
                        <div class="img-meta">
                            <?= e($img["ext"]) ?> · <?= e((string)$img["size_kb"]) ?> KB<br>
                            Updated: <?= e($img["updated"]) ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-box">
            <strong>Koi property image nahi mili.</strong><br>
            <span>Agar aapne search filter lagaya hai toh Reset karein, ya property add/edit karte waqt images upload karein.</span>
        </div>
    <?php endif; ?>

    <div class="partners-strip">
        <?php foreach ($partners as $p): ?>
            <?php
            $rawPhone = $p["raw"] ?? preg_replace('/\D+/', '', (string)($p["phone"] ?? ""));
            $cleanPhone = preg_replace('/\D+/', '', (string)$rawPhone);
            ?>
            <div class="partner-item">
                <strong><?= e($p["name"] ?? "") ?></strong>
                <small><?= e($p["role"] ?? "") ?></small>
                <a href="tel:<?= e($cleanPhone) ?>">📞 <?= e($p["phone"] ?? "") ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<div class="lightbox" id="lightbox" onclick="closeLightbox(event)">
    <div class="lightbox-inner" onclick="event.stopPropagation()">
        <img id="lightboxImg" src="" alt="" />
        <div id="lightboxCaption" style="font-size:1rem; margin-bottom:14px; word-break:break-all;"></div>
        <button type="button" class="nav-btn" onclick="closeLightbox()">Close Preview</button>
    </div>
</div>

<script>
function openLightbox(src, title) {
    const box = document.getElementById("lightbox");
    const img = document.getElementById("lightboxImg");
    const cap = document.getElementById("lightboxCaption");
    if (!box || !img || !cap) return;
    img.src = src;
    img.alt = title;
    cap.textContent = title;
    box.classList.add("active");
}

function closeLightbox() {
    const box = document.getElementById("lightbox");
    if (box) box.classList.remove("active");
}

document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeLightbox();
});
</script>

</body>
</html>