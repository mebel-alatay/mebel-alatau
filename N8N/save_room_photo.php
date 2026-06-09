<?php
// save_room_photo.php — сохраняет фото комнаты клиента
// POST: chat_id, file (binary multipart), filename (обязательно)

header('Content-Type: application/json; charset=utf-8');

require_once '/var/www/html/sofa/admin/config.php';

function ok($data = null) { echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE); exit; }
function err($msg)        { http_response_code(400); echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); exit; }

$chatId = trim($_POST['chat_id'] ?? '');
if (!$chatId) err('chat_id required');

if (empty($_FILES['file'])) err('file required');

$uploadedFile = $_FILES['file'];
if ($uploadedFile['error'] !== UPLOAD_ERR_OK) err('Upload error: ' . $uploadedFile['error']);

$chatIdDb = str_replace('@c.us', '', $chatId);

$fileName = trim($_POST['filename'] ?? '');
if (!$fileName) err('filename required');

// Оставляем только безопасные символы в имени файла
$fileName = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $fileName);
$savePath = '/var/www/html/sofa/photos/rooms/' . $fileName;

if (!move_uploaded_file($uploadedFile['tmp_name'], $savePath)) err('Не удалось сохранить файл');

$fileUrl = 'https://mebel-alatau.kz/sofa/photos/rooms/' . $fileName;

// Обновляем sofa_projects
$st = db()->prepare('
    UPDATE sofa_projects
    SET room_photo = ?,
        updated_at = NOW()
    WHERE source        = \'whatsapp\'
      AND chat_id       = ?
      AND client_status = \'collecting\'
    ORDER BY updated_at DESC
    LIMIT 1
');
$st->execute([$fileUrl, $chatIdDb]);

ok([
    'file_name'    => $fileName,
    'file_url'     => $fileUrl,
    'rows_updated' => $st->rowCount(),
]);
