<?php
// get_sofas_wa.php — список диванов для отправки в WhatsApp
// POST: chat_id
// Возвращает диваны по длине из активного проекта клиента

header('Content-Type: application/json; charset=utf-8');

require_once '/var/www/html/sofa/admin/config.php';

function ok($data)  { echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE); exit; }
function err($msg)  { http_response_code(400); echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); exit; }

$chatId   = trim($_POST['chat_id'] ?? '');
if (!$chatId) err('chat_id required');

$chatIdDb = str_replace('@c.us', '', $chatId);

// Получаем длину из активного проекта
$st = db()->prepare("
    SELECT length_cm FROM sofa_projects
    WHERE source = 'whatsapp'
      AND chat_id = ?
      AND client_status = 'collecting'
    ORDER BY updated_at DESC
    LIMIT 1
");
$st->execute([$chatIdDb]);
$project = $st->fetch();

if (!$project || !$project['length_cm']) err('Нет активного проекта с длиной дивана');

$len    = (int)$project['length_cm'];
$minLen = $len - 50;
$maxLen = $len + 30;

// Диваны в диапазоне длины
$st = db()->prepare("
    SELECT s.id, s.name, s.photo_url,
           v.name AS view_name,
           (SELECT sz.price     FROM sofa_sizes sz WHERE sz.sofa_id = s.id AND sz.is_default = 1 LIMIT 1) AS price,
           (SELECT sz.length_cm FROM sofa_sizes sz WHERE sz.sofa_id = s.id AND sz.is_default = 1 LIMIT 1) AS length_cm,
           GROUP_CONCAT(DISTINCT c.name_ru  ORDER BY c.id SEPARATOR ', ') AS color_names
    FROM sofas s
    LEFT JOIN sofa_views v           ON v.id  = s.view_id
    LEFT JOIN sofa_color_options sco ON sco.sofa_id = s.id
    LEFT JOIN sofa_colors c          ON c.id  = sco.color_id
    WHERE s.photo_url IS NOT NULL AND s.photo_url != ''
      AND EXISTS (
          SELECT 1 FROM sofa_sizes sz
          WHERE sz.sofa_id = s.id
            AND sz.length_cm BETWEEN ? AND ?
      )
    GROUP BY s.id
    ORDER BY ABS(
        COALESCE((SELECT sz.length_cm FROM sofa_sizes sz WHERE sz.sofa_id = s.id AND sz.is_default = 1 LIMIT 1), 0) - ?
    ) ASC
    LIMIT 5
");
$st->execute([$minLen, $maxLen, $len]);
$sofas = $st->fetchAll();

if (empty($sofas)) err('Диваны по вашим параметрам не найдены');

$base = 'https://mebel-alatau.kz';

foreach ($sofas as &$s) {
    $price = $s['price'] ? number_format((int)$s['price'], 0, '', ' ') . ' ₸' : 'Цена по запросу';
    $s['photo_url_full'] = $base . '/sofa/photos/sofas/' . $s['photo_url'];
    $s['card_url']       = $base . '/N8N/sofa_card.php?id=' . $s['id'];  // фото с цветами
    $s['price_fmt']      = $price;
    $s['caption']        = implode("\n", array_filter([
        '*' . $s['name'] . '*',
        $s['view_name'] ? 'Тип: ' . $s['view_name'] : '',
        'Длина: ' . ($s['length_cm'] ? $s['length_cm'] . ' см' : '—'),
        'Цена: ' . $price,
        $s['color_names'] ? 'Цвета: ' . $s['color_names'] : '',
    ]));
}
unset($s);

ok([
    'length_cm' => $len,
    'range'     => ['min' => $minLen, 'max' => $maxLen],
    'count'     => count($sofas),
    'sofas'     => $sofas,
]);
