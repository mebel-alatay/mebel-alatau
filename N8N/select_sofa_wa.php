<?php
// select_sofa_wa.php — сохраняет выбранный диван в sofa_projects
// POST: chat_id, sofa_id
// Берёт length_cm из sofa_sizes (is_default=1) и сохраняет вместе с sofa_id

header('Content-Type: application/json; charset=utf-8');

require_once '/var/www/html/sofa/admin/config.php';

function ok($data = null) { echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE); exit; }
function err($msg)        { http_response_code(400); echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); exit; }

$chatId  = trim($_POST['chat_id']  ?? '');
$sofaId  = (int)($_POST['sofa_id'] ?? 0);

if (!$chatId) err('chat_id required');
if (!$sofaId) err('sofa_id required');

$chatIdDb = str_replace('@c.us', '', $chatId);

// Берём длину выбранного дивана из sofa_sizes (default размер)
$st = db()->prepare("
    SELECT sz.length_cm, sz.price, s.name
    FROM sofa_sizes sz
    JOIN sofas s ON s.id = sz.sofa_id
    WHERE sz.sofa_id = ? AND sz.is_default = 1
    LIMIT 1
");
$st->execute([$sofaId]);
$sofa = $st->fetch();

if (!$sofa) err('Диван не найден');

// Сохраняем в sofa_projects
$st = db()->prepare("
    UPDATE sofa_projects
    SET sofa_id    = ?,
        sofa_name  = ?,
        length_cm  = ?,
        price      = ?,
        client_status = 'ready',
        updated_at = NOW()
    WHERE source        = 'whatsapp'
      AND chat_id       = ?
      AND client_status = 'collecting'
    ORDER BY updated_at DESC
    LIMIT 1
");
$st->execute([$sofaId, $sofa['name'], $sofa['length_cm'], $sofa['price'] ?? 0, $chatIdDb]);

ok([
    'sofa_id'   => $sofaId,
    'sofa_name' => $sofa['name'],
    'length_cm' => $sofa['length_cm'],
    'price'     => $sofa['price'],
]);
