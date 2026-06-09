<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Load credentials from config.secret.php (not in git).
// See config.secret.php.example for the template.
if (file_exists(__DIR__ . '/config.secret.php')) {
    require_once __DIR__ . '/config.secret.php';
}

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'mebel_alatau');
if (!defined('DB_USER')) define('DB_USER', 'mebel_user');
if (!defined('DB_PASS')) define('DB_PASS', 'CHANGE_ME');

define('URL_SOFAS',       '/sofa/photos/sofas/');
define('URL_COLORS',      '/sofa/photos/colors/');
define('URL_VIDEOS',      '/sofa/videos/');
define('URL_SOFA_COLORS', '/sofa/photos/sofa-colors/');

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

// Load all site settings into static cache
function settings(): array {
    static $s = null;
    if ($s === null) {
        $rows = db()->query("SELECT skey, svalue FROM site_settings")->fetchAll();
        $s = array_column($rows, 'svalue', 'skey');
    }
    return $s;
}

function setting(string $key, string $default = ''): string {
    $s = settings();
    return $s[$key] ?? $default;
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function price(int|float $p): string {
    return number_format((int)$p, 0, '', ' ') . ' ₸';
}

function cartKey(int $productId, int $colorId): string {
    return $productId . '_' . $colorId;
}

function cartCount(): int {
    return array_sum(array_column($_SESSION['cart'] ?? [], 'qty'));
}

function cartTotal(): int {
    $t = 0;
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $t += ($item['price'] ?? 0) * ($item['qty'] ?? 1);
    }
    return $t;
}

function cartItems(): array {
    return $_SESSION['cart'] ?? [];
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}
