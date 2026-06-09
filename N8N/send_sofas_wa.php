<?php
// send_sofas_wa.php — берёт диваны из БД и отправляет в WhatsApp через Green API
// POST: chat_id

header('Content-Type: application/json; charset=utf-8');

require_once '/var/www/html/sofa/admin/config.php';

function ok($data = null) { echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE); exit; }
function err($msg)        { http_response_code(400); echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); exit; }

$chatIdRaw = trim($_POST['chat_id'] ?? '');
if (!$chatIdRaw) err('chat_id required');

$chatIdDb = str_replace('@c.us', '', $chatIdRaw);
$chatIdWa = str_contains($chatIdRaw, '@') ? $chatIdRaw : $chatIdRaw . '@c.us';

// Green API
$gaInstance   = '7107627932';
$gaToken      = '4fc0c36d51c343bda9143d43d89b74f831405442160c4022af';
$gaHost       = '7107';
$gaUrlFile    = "https://{$gaHost}.api.green-api.com/waInstance{$gaInstance}/sendFileByUrl/{$gaToken}";
$gaUrlButtons = "https://{$gaHost}.api.green-api.com/waInstance{$gaInstance}/sendInteractiveButtons/{$gaToken}";

// ── Получаем length_cm из активного проекта ───────────────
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

if (!$project || !$project['length_cm']) err('Нет активного проекта с длиной. chat_id_db=' . $chatIdDb);

$len    = (int)$project['length_cm'];
$minLen = $len - 50;
$maxLen = $len + 30;

// ── Диваны в диапазоне ────────────────────────────────────
$st = db()->prepare("
    SELECT s.id, s.name, s.photo_url,
           v.name AS view_name,
           (SELECT sz.price     FROM sofa_sizes sz WHERE sz.sofa_id = s.id AND sz.is_default = 1 LIMIT 1) AS price,
           (SELECT sz.length_cm FROM sofa_sizes sz WHERE sz.sofa_id = s.id AND sz.is_default = 1 LIMIT 1) AS length_cm,
           GROUP_CONCAT(DISTINCT c.name_ru ORDER BY c.id SEPARATOR ', ') AS color_names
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

if (empty($sofas)) err('Диваны не найдены. range=' . $minLen . '-' . $maxLen);

$base    = 'https://mebel-alatau.kz';
$results = [];

function gaPost(string $url, array $payload): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $response  = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    return [
        'http_code'  => $httpCode,
        'response'   => json_decode($response, true) ?? $response,
        'curl_error' => $curlError ?: null,
    ];
}

// ── Отправляем каждый диван в WhatsApp ────────────────────
foreach ($sofas as $s) {
    $price   = $s['price'] ? number_format((int)$s['price'], 0, '', ' ') . ' ₸' : 'Цена по запросу';
    $cardUrl = $base . '/N8N/sofa_card.php?id=' . $s['id'];

    $caption = implode("\n", array_filter([
        '*' . $s['name'] . '*',
        $s['view_name']   ? 'Тип: '   . $s['view_name']         : '',
        $s['length_cm']   ? 'Длина: ' . $s['length_cm'] . ' см' : '',
        $s['color_names'] ? 'Цвета: ' . $s['color_names']        : '',
        'Цена: ' . $price,
    ]));

    // 1. Фото дивана с подписью
    $photoResult = gaPost($gaUrlFile, [
        'chatId'   => $chatIdWa,
        'urlFile'  => $cardUrl,
        'fileName' => 'sofa_' . $s['id'] . '.jpg',
        'caption'  => $caption,
    ]);

    usleep(600000);

    // 2. Кнопка выбора
    $btnResult = gaPost($gaUrlButtons, [
        'chatId'  => $chatIdWa,
        'header'  => $s['name'],
        'body'    => 'Хотите выбрать этот диван?',
        'footer'  => $price,
        'buttons' => [
            ['buttonId' => 'Клиент выбрал диван ID=' . $s['id'], 'buttonText' => '✅ Выбрать этот диван', 'type' => 'reply'],
        ],
    ]);

    $results[] = [
        'sofa_id'   => $s['id'],
        'sofa_name' => $s['name'],
        'photo'     => $photoResult,
        'button'    => $btnResult,
    ];

    if (count($results) < count($sofas)) usleep(700000);
}

ok([
    'chat_id_wa' => $chatIdWa,
    'chat_id_db' => $chatIdDb,
    'length_cm'  => $len,
    'range'      => ['min' => $minLen, 'max' => $maxLen],
    'sent'       => count($results),
    'debug'      => $results,
]);
