<?php
// sofa_card.php?id=X
// Возвращает фото дивана с ценой (сверху) и цветными кружками (снизу)
header('Content-Type: image/jpeg');

require_once '/var/www/html/sofa/admin/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(404); exit; }

$st = db()->prepare("
    SELECT s.photo_url,
           (SELECT sz.price FROM sofa_sizes sz WHERE sz.sofa_id = s.id AND sz.is_default = 1 LIMIT 1) AS price,
           GROUP_CONCAT(c.hex_color ORDER BY c.id SEPARATOR ',') AS hex_colors
    FROM sofas s
    LEFT JOIN sofa_color_options sco ON sco.sofa_id = s.id
    LEFT JOIN sofa_colors c ON c.id = sco.color_id
    WHERE s.id = ?
    GROUP BY s.id
");
$st->execute([$id]);
$row = $st->fetch();

if (!$row || !$row['photo_url']) { http_response_code(404); exit; }

$photoPath = '/var/www/html/sofa/photos/sofas/' . $row['photo_url'];
if (!file_exists($photoPath)) { http_response_code(404); exit; }

$ext = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION));
$src = match($ext) {
    'jpg', 'jpeg' => imagecreatefromjpeg($photoPath),
    'png'         => imagecreatefrompng($photoPath),
    'webp'        => imagecreatefromwebp($photoPath),
    default       => null,
};
if (!$src) { http_response_code(500); exit; }

$w = imagesx($src);
$h = imagesy($src);

$white  = imagecolorallocate($src, 255, 255, 255);
$black  = imagecolorallocate($src, 0, 0, 0);
$orange = imagecolorallocate($src, 246, 166, 35);

// ── Цена сверху-слева ─────────────────────────────────────
if ($row['price']) {
    $priceText = number_format((int)$row['price'], 0, '', ' ') . ' T';
    $font      = 5; // встроенный шрифт GD, 9×15 px
    $charW     = imagefontwidth($font);
    $charH     = imagefontheight($font);
    $textW     = strlen($priceText) * $charW;
    $pad       = 10;
    $boxX      = $pad;
    $boxY      = $pad;
    $boxW      = $textW + $pad * 2;
    $boxH      = $charH + $pad;

    // Тёмный фон под ценой
    $overlay = imagecreatetruecolor($boxW, $boxH);
    $bgColor = imagecolorallocatealpha($overlay, 0, 0, 0, 40);
    imagefill($overlay, 0, 0, $bgColor);
    imagecopymerge($src, $overlay, $boxX, $boxY, 0, 0, $boxW, $boxH, 65);
    imagedestroy($overlay);

    // Скруглённый прямоугольник (эффект через заливку)
    imagefilledrectangle($src, $boxX, $boxY, $boxX + $boxW, $boxY + $boxH, $orange);

    // Текст цены
    imagestring($src, $font, $boxX + $pad, $boxY + (int)($pad / 2), $priceText, $black);
}

// ── Цвета снизу ───────────────────────────────────────────
$colors = $row['hex_colors'] ? array_filter(array_map('trim', explode(',', $row['hex_colors']))) : [];

if (!empty($colors)) {
    $dotSize = max(32, (int)($w * 0.06));
    $gap     = 8;
    $pad     = 16;
    $stripH  = $dotSize + $pad * 2;

    // Полупрозрачная полоса снизу
    $overlay = imagecreatetruecolor($w, $stripH);
    $bgDark  = imagecolorallocatealpha($overlay, 0, 0, 0, 80);
    imagefill($overlay, 0, 0, $bgDark);
    imagecopymerge($src, $overlay, 0, $h - $stripH, 0, 0, $w, $stripH, 55);
    imagedestroy($overlay);

    $startX = $pad;
    $cy = $h - $pad - (int)($dotSize / 2);

    foreach ($colors as $i => $hex) {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) continue;
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $cx = $startX + $i * ($dotSize + $gap) + (int)($dotSize / 2);

        $fill   = imagecolorallocate($src, $r, $g, $b);
        $shadow = imagecolorallocate($src, 0, 0, 0);

        imagefilledellipse($src, $cx + 1, $cy + 1, $dotSize, $dotSize, $shadow);
        imagefilledellipse($src, $cx, $cy, $dotSize, $dotSize, $fill);
        imageellipse($src, $cx, $cy, $dotSize + 3, $dotSize + 3, $white);
    }
}

imagejpeg($src, null, 92);
imagedestroy($src);
