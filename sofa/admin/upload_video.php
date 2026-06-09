<?php
$secret = 'mebel_alatay_secret_2026';
if ($_GET['secret'] !== $secret) {
    http_response_code(403);
    die('Forbidden');
}

$videoUrl = $_POST['video_url'];
$fileName = 'generated_' . time() . '_' . uniqid() . '.mp4';
$savePath = __DIR__ . '/videos/generated/' . $fileName;

if (!is_dir(__DIR__ . '/videos/generated/')) {
    mkdir(__DIR__ . '/videos/generated/', 0755, true);
}

$videoData = file_get_contents($videoUrl);
file_put_contents($savePath, $videoData);

echo json_encode([
    'success' => true,
    'file_name' => $fileName,
    'public_url' => 'https://admin.mebel-alatau.kz/videos/generated/' . $fileName
]);
