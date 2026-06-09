<?php
header('Content-Type: application/json');

if (file_exists(__DIR__ . '/config.secret.php')) require_once __DIR__ . '/config.secret.php';
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'mebel_alatau');
if (!defined('DB_USER')) define('DB_USER', 'mebel_user');
if (!defined('DB_PASS')) define('DB_PASS', 'CHANGE_ME');
define('BASE_URL',  'https://admin.mebel-alatau.kz');
define('READY_DIR', '/var/www/html/sofa/admin/videos/ready/');
define('MUSIC_FILE','/var/www/html/sofa/admin/music/background.mp3');
define('JOBS_DIR',  '/tmp/reel_jobs/');
define('SECRET',    'mebel_alatay_secret_2026');

@mkdir(JOBS_DIR, 0755, true);

function db(): PDO {
    static $pdo;
    if (!$pdo) $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
    );
    return $pdo;
}

// ── GET: check job status ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $jobId = $_GET['job_id'] ?? '';
    if (!$jobId || !preg_match('/^[a-f0-9]+$/', $jobId)) {
        die(json_encode(['success'=>false,'error'=>'invalid job_id']));
    }
    $statusFile = JOBS_DIR . $jobId . '/status.json';
    if (!file_exists($statusFile)) {
        die(json_encode(['success'=>false,'error'=>'job not found']));
    }
    echo file_get_contents($statusFile);
    exit;
}

// ── POST: start job ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success'=>false,'error'=>'POST only']));
}
if (($_POST['secret'] ?? '') !== SECRET) {
    http_response_code(403);
    die(json_encode(['success'=>false,'error'=>'Forbidden']));
}

$sofaId         = (int)($_POST['sofa_id'] ?? 0);
$replicateToken = trim($_POST['replicate_token'] ?? '');
$caption        = trim($_POST['caption'] ?? '');
$hashtags       = trim($_POST['hashtags'] ?? '');
$scenesRaw      = trim($_POST['scenes'] ?? '');

if (!$sofaId || !$replicateToken || !$scenesRaw) {
    die(json_encode(['success'=>false,'error'=>'sofa_id, replicate_token and scenes required']));
}
$scenes = json_decode($scenesRaw, true);
if (!is_array($scenes) || empty($scenes)) {
    die(json_encode(['success'=>false,'error'=>'scenes must be a valid JSON array']));
}

// Create job
$jobId  = bin2hex(random_bytes(8));
$jobDir = JOBS_DIR . $jobId . '/';
mkdir($jobDir, 0755, true);

// Save status
file_put_contents($jobDir . 'status.json', json_encode([
    'success' => false,
    'status'  => 'processing',
    'job_id'  => $jobId,
    'message' => 'Запуск генерации...',
]));

// Save params for background worker
file_put_contents($jobDir . 'params.json', json_encode([
    'sofa_id'         => $sofaId,
    'replicate_token' => $replicateToken,
    'caption'         => $caption,
    'hashtags'        => $hashtags,
    'scenes'          => $scenes,
    'job_id'          => $jobId,
]));

// Launch background worker
$workerScript = __DIR__ . '/create_reel_worker.php';
$cmd = "php {$workerScript} " . escapeshellarg($jobId) . " > /dev/null 2>&1 &";
exec($cmd);

echo json_encode([
    'success'    => true,
    'status'     => 'queued',
    'job_id'     => $jobId,
    'status_url' => BASE_URL . '/create_reel.php?job_id=' . $jobId,
    'message'    => 'Генерация запущена в фоне. Проверяй status_url каждые 15 сек.',
]);
