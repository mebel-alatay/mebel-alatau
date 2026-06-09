<?php
set_time_limit(0);
ini_set('max_execution_time', 0);

if (file_exists(__DIR__ . '/config.secret.php')) require_once __DIR__ . '/config.secret.php';
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'mebel_alatau');
if (!defined('DB_USER')) define('DB_USER', 'mebel_user');
if (!defined('DB_PASS')) define('DB_PASS', 'CHANGE_ME');
define('BASE_URL',  'https://admin.mebel-alatau.kz');
define('READY_DIR', '/var/www/html/sofa/admin/videos/ready/');
define('MUSIC_FILE','/var/www/html/sofa/admin/music/background.mp3');
define('JOBS_DIR',  '/tmp/reel_jobs/');

$jobId = $argv[1] ?? '';
if (!$jobId) exit(1);

$jobDir     = JOBS_DIR . $jobId . '/';
$logFile    = $jobDir . 'log.txt';
$paramsFile = $jobDir . 'params.json';
if (!file_exists($paramsFile)) exit(1);

$p              = json_decode(file_get_contents($paramsFile), true);
$sofaId         = (int)$p['sofa_id'];
$replicateToken = $p['replicate_token'];
$caption        = $p['caption'];
$hashtags       = $p['hashtags'];
$scenes         = $p['scenes'];

$tmpDir = "/tmp/reel_{$sofaId}_" . time();
mkdir($tmpDir, 0755, true);

// ── Helpers ───────────────────────────────────────────────────────

function log_step(string $msg, string $logFile): void {
    file_put_contents($logFile, '[' . date('H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

function set_status(string $jobDir, array $data): void {
    file_put_contents($jobDir . 'status.json', json_encode($data));
}

function db(): PDO {
    static $pdo;
    if (!$pdo) $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    return $pdo;
}

function fail(string $msg, string $jobDir, string $logFile): never {
    log_step("FAIL: $msg", $logFile);
    set_status($jobDir, ['success' => false, 'status' => 'failed', 'error' => $msg]);
    exit(1);
}

function toEnglish(string $text): string {
    $map = [
        'диван'=>'sofa','дивана'=>'sofa','диваны'=>'sofas',
        'комфорт'=>'comfort','стиль'=>'style','стильный'=>'stylish',
        'современный'=>'modern','интерьер'=>'interior','красивый'=>'beautiful',
        'удобный'=>'comfortable','уютный'=>'cozy','уют'=>'coziness',
        'качество'=>'quality','высокое'=>'high','цвет'=>'color',
        'велюр'=>'velvet','кожа'=>'leather','ткань'=>'fabric',
        'спальный'=>'sleeping','раскладной'=>'folding','механизм'=>'mechanism',
        'ящик'=>'storage','хранение'=>'storage','гарантия'=>'warranty',
        'новый'=>'new','коллекция'=>'collection','алматы'=>'Almaty',
        'казахстан'=>'Kazakhstan','мебель'=>'furniture','дом'=>'home',
        'комната'=>'room','гостиная'=>'living room','семья'=>'family',
        'большой'=>'large','маленький'=>'small','цена'=>'price',
        'доступный'=>'affordable','премиум'=>'premium','люкс'=>'luxury',
    ];
    $lower = mb_strtolower($text);
    foreach ($map as $ru => $en) $lower = str_replace($ru, $en, $lower);
    return $lower;
}

// Remove emojis and special chars for clean TTS
function cleanForTTS(string $text): string {
    // Remove emoji ranges
    $text = preg_replace('/[\x{1F000}-\x{1FFFF}|\x{2600}-\x{27BF}|\x{FE00}-\x{FEFF}|\x{1F300}-\x{1F9FF}]/u', '', $text);
    // Keep only letters, digits, spaces, basic punctuation
    $text = preg_replace('/[^\p{L}\p{N}\s\.,!\?\-]/u', ' ', $text);
    // Normalize spaces
    return trim(preg_replace('/\s+/', ' ', $text));
}

// Wrap subtitle text at word boundaries for drawtext
function wrapSubtitle(string $text, int $maxChars = 25): string {
    $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    $lines = [];
    $line  = '';
    foreach ($words as $word) {
        if ($line === '') {
            $line = $word;
        } elseif (mb_strlen($line) + 1 + mb_strlen($word) <= $maxChars) {
            $line .= ' ' . $word;
        } else {
            $lines[] = $line;
            $line = $word;
        }
    }
    if ($line !== '') $lines[] = $line;
    return implode("\n", $lines);
}

// Get actual video duration via ffprobe
function getVideoDuration(string $path): float {
    $out = shell_exec("ffprobe -v quiet -show_entries format=duration -of csv=p=0 " . escapeshellarg($path) . " 2>/dev/null");
    return max(1.0, (float)trim($out));
}

// Build xfade+audio concat filter for N scenes
function buildConcatFilter(array $durations, float $crossfade = 1.0): string {
    $n = count($durations);
    $parts = [];

    // Scale+fps each video input
    for ($i = 0; $i < $n; $i++) {
        $parts[] = "[{$i}:v]fps=24[v{$i}]";
    }

    if ($n === 1) {
        $parts[] = "[0:v]fps=24[vout]";
        $parts[] = "[0:a]acopy[aout]";
        return implode(';', $parts);
    }

    // xfade chain — each offset advances by (duration - crossfade) to account for overlap
    $cumOffset = (float)$durations[0] - $crossfade;
    for ($i = 1; $i < $n; $i++) {
        $inA  = ($i === 1) ? 'v0' : "x{$i}";
        $inB  = "v{$i}";
        $out  = ($i === $n - 1) ? 'vout' : "x" . ($i + 1);
        $parts[] = "[{$inA}][{$inB}]xfade=transition=fade:duration={$crossfade}:offset={$cumOffset}[{$out}]";
        $cumOffset += (float)$durations[$i] - $crossfade;
    }

    // Audio concat
    $aInputs = implode('', array_map(fn($i) => "[{$i}:a]", range(0, $n - 1)));
    $parts[] = "{$aInputs}concat=n={$n}:v=0:a=1[aout]";

    return implode(';', $parts);
}

// ── Main ──────────────────────────────────────────────────────────

log_step("Worker started: sofa_id=$sofaId, scenes=" . count($scenes), $logFile);
set_status($jobDir, [
    'success' => false, 'status' => 'processing', 'job_id' => $jobId,
    'message' => 'Старт генерации...', 'step' => 0, 'total' => count($scenes),
]);

$scenePaths  = [];
$sceneDurations = [];

foreach ($scenes as $i => $scene) {
    $n        = $i + 1;
    $photoUrl = $scene['photo_url'] ?? '';
    $text     = $scene['text'] ?? '';
    $duration = max(5, (int)($scene['duration'] ?? 5)); // min 5 sec
    $promptEn = toEnglish($text) . ', cinematic, smooth camera movement, 9:16 vertical video, cozy interior';

    set_status($jobDir, [
        'success' => false, 'status' => 'processing', 'job_id' => $jobId,
        'message' => "Сцена $n/" . count($scenes) . ": запрос Replicate ({$duration}s)...",
        'step' => $i, 'total' => count($scenes),
    ]);
    log_step("Scene $n: duration={$duration}s prompt=\"{$promptEn}\"", $logFile);

    // ── Replicate API ─────────────────────────────────────────────
    $payload = json_encode([
        'version' => 'e2870aa4965fd9ddfd87c16a3c8ab952c18e745e63f3f3b123c2dc8b538ad2b5',
        'input'   => [
            'image'          => $photoUrl,
            'prompt'         => $promptEn,
            'aspect_ratio'   => '9:16',
            'sample_steps'   => 30,
            'negative_prompt'=> 'blurry, low quality, distorted, ugly',
        ],
    ]);

    $ch = curl_init('https://api.replicate.com/v1/predictions');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $replicateToken,
            'Content-Type: application/json',
        ],
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);

    $pred = json_decode($resp, true);
    if (empty($pred['id'])) {
        fail("Scene $n: Replicate start error: $resp", $jobDir, $logFile);
    }

    $predId = $pred['id'];
    log_step("Scene $n: pred_id=$predId", $logFile);

    // Polling
    $videoUrl = null;
    for ($attempt = 0; $attempt < 72; $attempt++) {
        sleep(10);
        $ch = curl_init("https://api.replicate.com/v1/predictions/{$predId}");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $replicateToken],
        ]);
        $sd     = json_decode(curl_exec($ch), true);
        curl_close($ch);
        $status = $sd['status'] ?? 'unknown';
        log_step("Scene $n: attempt=$attempt status=$status", $logFile);
        set_status($jobDir, [
            'success' => false, 'status' => 'processing', 'job_id' => $jobId,
            'message' => "Сцена $n: генерация видео ($status)...",
            'step' => $i, 'total' => count($scenes),
        ]);
        if ($status === 'succeeded') {
            $out = $sd['output'] ?? null;
            $videoUrl = is_array($out) ? ($out[0] ?? null) : $out;
            break;
        } elseif (in_array($status, ['failed', 'canceled'])) {
            fail("Scene $n: Replicate failed: " . ($sd['error'] ?? ''), $jobDir, $logFile);
        }
    }
    if (!$videoUrl) fail("Scene $n: polling timeout", $jobDir, $logFile);
    log_step("Scene $n: video=$videoUrl", $logFile);

    // ── Download raw video ────────────────────────────────────────
    $rawPath = "{$tmpDir}/scene_{$n}_raw.mp4";
    $ch = curl_init($videoUrl);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 120]);
    file_put_contents($rawPath, curl_exec($ch));
    curl_close($ch);
    log_step("Scene $n: downloaded (" . round(filesize($rawPath)/1024) . " KB)", $logFile);

    // ── Loop raw video to target duration ────────────────────────
    $loopedPath = "{$tmpDir}/scene_{$n}_looped.mp4";
    exec("ffmpeg -stream_loop -1 -i {$rawPath} -t {$duration} -c copy -y {$loopedPath} 2>>{$logFile}", $out, $loopRc);
    $videoInput = ($loopRc === 0 && file_exists($loopedPath)) ? $loopedPath : $rawPath;
    log_step("Scene $n: looped to {$duration}s (rc={$loopRc})", $logFile);

    // ── TTS voice ─────────────────────────────────────────────────
    set_status($jobDir, [
        'success' => false, 'status' => 'processing', 'job_id' => $jobId,
        'message' => "Сцена $n: озвучка...", 'step' => $i, 'total' => count($scenes),
    ]);

    $cleanText = cleanForTTS($text);
    $voiceMp3  = "{$tmpDir}/voice_{$n}.mp3";
    $voiceAac  = "{$tmpDir}/voice_{$n}.aac";

    exec("gtts-cli " . escapeshellarg($cleanText) . " --lang ru --output {$voiceMp3} 2>>{$logFile}", $out, $rc);
    if ($rc !== 0 || !file_exists($voiceMp3) || filesize($voiceMp3) < 100) {
        log_step("Scene $n: TTS failed, using silence", $logFile);
        exec("ffmpeg -f lavfi -i anullsrc=r=44100:cl=stereo -t {$duration} -c:a aac -b:a 192k -ar 44100 -ac 2 -y {$voiceAac} 2>>{$logFile}");
    } else {
        // MP3 → AAC: speed up 15% with atempo, stereo 44100, then pad with silence to full $duration
        $voiceRaw = "{$tmpDir}/voice_{$n}_raw.aac";
        exec("ffmpeg -i {$voiceMp3} -filter:a 'atempo=1.15' -c:a aac -b:a 192k -ar 44100 -ac 2 -y {$voiceRaw} 2>>{$logFile}", $out, $rc);
        $srcAac = ($rc === 0 && file_exists($voiceRaw)) ? $voiceRaw : $voiceMp3;
        exec("ffmpeg -i {$srcAac} -af \"apad\" -t {$duration} -c:a aac -b:a 192k -ar 44100 -ac 2 -y {$voiceAac} 2>>{$logFile}", $out, $rc);
        if ($rc !== 0 || !file_exists($voiceAac)) {
            log_step("Scene $n: apad failed, using raw aac", $logFile);
            copy($srcAac, $voiceAac);
        }
    }
    log_step("Scene $n: TTS ok cleanText=\"{$cleanText}\"", $logFile);

    // ── FFmpeg: resize + subtitles + voice with 0.5s delay ────────
    $procPath = "{$tmpDir}/scene_{$n}_proc.mp4";

    // Write wrapped subtitle to file to avoid shell escaping issues
    $subtitleFile = "{$tmpDir}/subtitle_{$n}.txt";
    file_put_contents($subtitleFile, wrapSubtitle($cleanText, 25));

    $videoFilter = "scale=720:1280:force_original_aspect_ratio=increase,crop=720:1280,fps=24,"
        . "drawtext=textfile={$subtitleFile}"
        . ":fontsize=28:fontcolor=white"
        . ":box=1:boxcolor=black@0.6:boxborderw=10"
        . ":x=(w-text_w)/2:y=h-150:line_spacing=8";

    // Replicate video has no audio — use voice (padded to $duration) with 0.5s delay
    $ffCmd = "ffmpeg -i {$videoInput} -i {$voiceAac}"
        . " -filter_complex \"[1:a]adelay=500|500[aout]\""
        . " -vf \"{$videoFilter}\""
        . " -map 0:v -map \"[aout]\""
        . " -c:v libx264 -preset fast -crf 22 -b:v 2M -pix_fmt yuv420p"
        . " -c:a aac -b:a 192k -ar 44100 -ac 2"
        . " -t {$duration} -y {$procPath} 2>>{$logFile}";

    exec($ffCmd, $out, $rc);
    if ($rc !== 0 || !file_exists($procPath)) {
        fail("Scene $n: FFmpeg processing failed", $jobDir, $logFile);
    }

    $actualDuration = getVideoDuration($procPath);
    $sceneDurations[] = $actualDuration;
    $scenePaths[]     = $procPath;
    log_step("Scene $n: processed ok, actual_duration={$actualDuration}s", $logFile);
}

// ── Step 5: Concat with xfade transitions ─────────────────────────
set_status($jobDir, [
    'success' => false, 'status' => 'processing', 'job_id' => $jobId,
    'message' => 'Склейка с переходами...', 'step' => count($scenes), 'total' => count($scenes),
]);
log_step("Concat " . count($scenePaths) . " scenes with xfade...", $logFile);

$concatPath  = "{$tmpDir}/concat.mp4";
$inputArgs   = implode(' ', array_map(fn($p) => "-i " . escapeshellarg($p), $scenePaths));
$filterGraph = buildConcatFilter($sceneDurations, 1.0);

$concatCmd = "ffmpeg {$inputArgs}"
    . " -filter_complex \"{$filterGraph}\""
    . " -map \"[vout]\" -map \"[aout]\""
    . " -c:v libx264 -preset fast -crf 22 -b:v 2M -pix_fmt yuv420p"
    . " -c:a aac -b:a 192k -ar 44100 -ac 2"
    . " -y {$concatPath} 2>>{$logFile}";

exec($concatCmd, $out, $rc);
if ($rc !== 0 || !file_exists($concatPath)) {
    log_step("xfade concat failed, falling back to simple concat", $logFile);
    $listFile = "{$tmpDir}/concat.txt";
    file_put_contents($listFile, implode("\n", array_map(fn($p) => "file '$p'", $scenePaths)) . "\n");
    exec("ffmpeg -f concat -safe 0 -i {$listFile} -c copy -y {$concatPath} 2>>{$logFile}", $out, $rc);
    if ($rc !== 0 || !file_exists($concatPath)) {
        fail("Concat failed", $jobDir, $logFile);
    }
}
log_step("Concat ok", $logFile);

// ── Step 6: Mix background music ──────────────────────────────────
$timestamp = time();
$finalName = "{$sofaId}_{$timestamp}.mp4";
$finalPath = READY_DIR . $finalName;

set_status($jobDir, [
    'success' => false, 'status' => 'processing', 'job_id' => $jobId,
    'message' => 'Финальная обработка...', 'step' => count($scenes), 'total' => count($scenes),
]);

if (file_exists(MUSIC_FILE)) {
    log_step("Mixing background music at 15%...", $logFile);
    $mixCmd = "ffmpeg -i {$concatPath} -stream_loop -1 -i " . escapeshellarg(MUSIC_FILE)
        . " -filter_complex \"[1:a]volume=0.30[bg];[0:a]volume=1.5[voice];[voice][bg]amix=inputs=2:duration=first:dropout_transition=2[aout]\""
        . " -map 0:v -map \"[aout]\""
        . " -c:v libx264 -preset fast -b:v 2M -pix_fmt yuv420p"
        . " -c:a aac -b:a 192k -ar 44100 -ac 2"
        . " -movflags +faststart"
        . " -y {$finalPath} 2>>{$logFile}";
    exec($mixCmd, $out, $rc);
    if ($rc !== 0 || !file_exists($finalPath)) {
        log_step("Music mix failed, using without music", $logFile);
        copy($concatPath, $finalPath);
    } else {
        log_step("Music mixed ok", $logFile);
    }
} else {
    log_step("No music file, copying concat", $logFile);
    copy($concatPath, $finalPath);
}

// Verify 9:16 ratio
$checkCmd = "ffprobe -v quiet -select_streams v:0 -show_entries stream=width,height -of csv=p=0 " . escapeshellarg($finalPath) . " 2>/dev/null";
$dims = trim(shell_exec($checkCmd));
log_step("Final video dimensions: $dims", $logFile);

@chown($finalPath, 'www-data');
$publicUrl = BASE_URL . '/videos/ready/' . $finalName;
log_step("Final video: $publicUrl (" . round(filesize($finalPath)/1024/1024, 1) . " MB)", $logFile);

// ── Update DB ─────────────────────────────────────────────────────
try {
    db()->prepare("UPDATE content_plan SET generated_video_url=?, status='Готово' WHERE sofa_id=?")
       ->execute([$publicUrl, $sofaId]);
    log_step("DB updated", $logFile);
} catch (Exception $e) {
    log_step("DB error: " . $e->getMessage(), $logFile);
}

// ── Done ──────────────────────────────────────────────────────────
set_status($jobDir, [
    'success'   => true,
    'status'    => 'done',
    'job_id'    => $jobId,
    'video_url' => $publicUrl,
    'caption'   => $caption,
    'hashtags'  => $hashtags,
    'message'   => 'Готово!',
    'dims'      => $dims,
]);

exec("rm -rf " . escapeshellarg($tmpDir));
log_step("Cleanup done", $logFile);
