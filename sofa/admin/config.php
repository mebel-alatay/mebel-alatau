<?php
session_start();

// Load credentials from config.secret.php (not in git).
// See config.secret.php.example for the template.
if (file_exists(__DIR__ . '/config.secret.php')) {
    require_once __DIR__ . '/config.secret.php';
}

if (!defined('DB_HOST'))    define('DB_HOST',    'localhost');
if (!defined('DB_NAME'))    define('DB_NAME',    'mebel_alatau');
if (!defined('DB_USER'))    define('DB_USER',    'mebel_user');
if (!defined('DB_PASS'))    define('DB_PASS',    'CHANGE_ME');
if (!defined('ADMIN_PASS')) define('ADMIN_PASS', 'CHANGE_ME');

define('DIR_COLORS',       '/var/www/html/sofa/photos/colors/');
define('DIR_SOFAS',        '/var/www/html/sofa/photos/sofas/');
define('DIR_VIDEOS',       '/var/www/html/sofa/videos/');
define('DIR_SOFA_COLORS',  '/var/www/html/sofa/photos/sofa-colors/');
define('URL_COLORS',       '/sofa/photos/colors/');
define('URL_SOFAS',        '/sofa/photos/sofas/');
define('URL_VIDEOS',       '/sofa/videos/');
define('URL_SOFA_COLORS',  '/sofa/photos/sofa-colors/');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function requireAuth(): void {
    if (empty($_SESSION['admin'])) {
        header('Location: login.php'); exit;
    }
}

function uploadImage(array $file, string $dir): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'], $allowed, true)) return null;
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $name = uniqid('', true) . '.' . $ext;
    return move_uploaded_file($file['tmp_name'], $dir . $name) ? $name : null;
}

function uploadVideo(array $file, string $dir): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['video/mp4','video/quicktime','video/webm','video/x-msvideo',
                'video/avi','video/mov','video/x-matroska'];
    $mime = $file['type'];
    // Fallback mime check by extension for iOS/Android quirks
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($mime, $allowed, true) && !in_array($ext, ['mp4','mov','webm','avi','mkv'], true)) {
        return null;
    }

    $tmpName = uniqid('vid_raw_', true) . '.' . $ext;
    $tmpPath = $dir . $tmpName;
    if (!move_uploaded_file($file['tmp_name'], $tmpPath)) return null;

    // Compress to H.264 720p max, target ~5MB/min
    $outName = uniqid('vid_', true) . '.mp4';
    $outPath = $dir . $outName;
    $cmd = sprintf(
        'ffmpeg -i %s -vcodec libx264 -crf 26 -preset fast '
        . '-vf "scale=trunc(iw/2)*2:trunc(ih/2)*2,scale=-2:min(720\,ih)" '
        . '-acodec aac -b:a 96k -movflags +faststart -y %s 2>/dev/null',
        escapeshellarg($tmpPath),
        escapeshellarg($outPath)
    );
    set_time_limit(0);
    exec($cmd, $out, $rc);

    if ($rc === 0 && file_exists($outPath) && filesize($outPath) > 0) {
        @unlink($tmpPath);
        return $outName;
    }
    // ffmpeg failed — save original as-is
    @unlink($outPath);
    return $tmpName;
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function popFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
