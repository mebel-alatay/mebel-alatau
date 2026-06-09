<?php
// detect_type.php — определяет тип товара по входящему тексту
// Вызов: GET/POST ?text=ваш текст
// Ответ: { "ok": true, "type": "sofa" } или { "ok": true, "type": "else" }

header('Content-Type: application/json; charset=utf-8');

require_once '/var/www/html/sofa/admin/config.php';

$text = trim($_POST['text'] ?? '');

if ($text === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'text required']);
    exit;
}

$textLower = mb_strtolower($text, 'UTF-8');

// Загружаем все типы с ключевыми словами
$rows = db()->query("SELECT id, type, keywords FROM product_types WHERE keywords IS NOT NULL AND keywords != '' ORDER BY id")
            ->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    $keywords = array_map('trim', explode(',', mb_strtolower($row['keywords'], 'UTF-8')));
    foreach ($keywords as $kw) {
        if ($kw !== '' && mb_strpos($textLower, $kw, 0, 'UTF-8') !== false) {
            echo json_encode(['ok' => true, 'id' => (int)$row['id'], 'type' => $row['type'], 'matched' => $kw]);
            exit;
        }
    }
}

echo json_encode(['ok' => true, 'id' => null, 'type' => 'else']);
