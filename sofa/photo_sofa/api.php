<?php
// Bot API — вызывается из n8n
header('Content-Type: application/json');

require_once '/var/www/html/sofa/admin/config.php';

$action  = $_GET['action'] ?? $_POST['action'] ?? '';
$chatId  = (int)($_GET['chat_id'] ?? $_POST['chat_id'] ?? 0);

// ── helpers ────────────────────────────────────────────────
function ok(mixed $data = null): void {
    echo json_encode(['ok' => true, 'data' => $data]);
    exit;
}
function err(string $msg): void {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

// ── get_session ────────────────────────────────────────────
// GET /api.php?action=get_session&chat_id=XXX
if ($action === 'get_session') {
    if (!$chatId) err('chat_id required');
    $st = db()->prepare("SELECT * FROM bot_sessions WHERE chat_id = ?");
    $st->execute([$chatId]);
    $row = $st->fetch();
    if (!$row) {
        // Создаём новую сессию
        db()->prepare("INSERT INTO bot_sessions (chat_id, state) VALUES (?, 'start')")
            ->execute([$chatId]);
        $row = ['chat_id' => $chatId, 'state' => 'start',
                'length_cm' => null, 'room_file_id' => null,
                'sofa_file_id' => null, 'sofa_id' => null];
    }
    ok($row);
}

// ── set_state ──────────────────────────────────────────────
// POST /api.php  body: action=set_state&chat_id=X&state=Y[&field=value...]
if ($action === 'set_state') {
    if (!$chatId) err('chat_id required');
    $state = $_POST['state'] ?? '';

    // Upsert сессии
    db()->prepare("INSERT INTO bot_sessions (chat_id, state) VALUES (?,?)
                   ON DUPLICATE KEY UPDATE state = ?, updated_at = NOW()")
        ->execute([$chatId, $state, $state]);

    // Обновляем дополнительные поля если переданы
    $fields = ['length_cm', 'room_file_id', 'sofa_file_id', 'sofa_id'];
    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            db()->prepare("UPDATE bot_sessions SET $f = ? WHERE chat_id = ?")
                ->execute([$_POST[$f] ?: null, $chatId]);
        }
    }
    ok();
}

// ── get_sofas ─────────────────────────────────────────────
// GET /api.php?action=get_sofas&length=210&tolerance=30
// Возвращает диваны с длиной в диапазоне ±tolerance от length
if ($action === 'get_sofas') {
    $length    = (int)($_GET['length'] ?? 0);
    $tolerance = (int)($_GET['tolerance'] ?? 40);

    $where  = "s.photo_url IS NOT NULL AND s.photo_url != ''";
    $params = [];

    if ($length > 0) {
        $where   .= " AND s.length_cm BETWEEN ? AND ?";
        $params[] = max(0, $length - $tolerance);
        $params[] = $length + $tolerance;
    }

    $st = db()->prepare("
        SELECT s.id, s.name, s.length_cm, s.price, s.photo_url,
               v.name AS view_name
        FROM sofas s
        LEFT JOIN sofa_views v ON v.id = s.view_id
        WHERE $where
        ORDER BY ABS(COALESCE(s.length_cm,0) - ?) ASC, s.id DESC
        LIMIT 5
    ");
    $allParams = $length > 0 ? array_merge($params, [$length]) : [0];
    $st->execute($allParams);
    $sofas = $st->fetchAll();

    // Добавляем URL фото
    foreach ($sofas as &$s) {
        $s['photo_url_full'] = $s['photo_url']
            ? 'https://mebel-alatau.kz/sofa/photos/sofas/' . $s['photo_url']
            : null;
        $s['price_fmt'] = $s['price']
            ? number_format((int)$s['price'], 0, '', ' ') . ' ₸'
            : 'Цена по запросу';
    }
    ok($sofas);
}

// ── save_project ──────────────────────────────────────────
// POST /api.php  body: action=save_project&chat_id=X[&room_photo=Y|&room_prompt=Y][&sofa_photo=Z&sofa_id=Z]
if ($action === 'save_project') {
    if (!$chatId) err('chat_id required');

    $st = db()->prepare("SELECT id FROM sofa_projects WHERE chat_id = ? AND status = 'pending' LIMIT 1");
    $st->execute([$chatId]);
    $existing = $st->fetch();

    if ($existing) {
        $fields = ['room_photo', 'room_prompt', 'sofa_options', 'sofa_photo', 'sofa_id'];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) {
                db()->prepare("UPDATE sofa_projects SET $f = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([$_POST[$f] ?: null, $existing['id']]);
            }
        }
        ok(['id' => $existing['id']]);
    } else {
        db()->prepare("INSERT INTO sofa_projects (chat_id, room_photo, room_prompt, sofa_options, sofa_photo, sofa_id) VALUES (?,?,?,?,?,?)")
            ->execute([
                $chatId,
                $_POST['room_photo']   ?? null,
                $_POST['room_prompt']  ?? null,
                $_POST['sofa_options'] ?? null,
                $_POST['sofa_photo']   ?? null,
                $_POST['sofa_id']      ? (int)$_POST['sofa_id'] : null,
            ]);
        ok(['id' => db()->lastInsertId()]);
    }
}

// ── get_project ───────────────────────────────────────────
// GET /api.php?action=get_project&chat_id=X
if ($action === 'get_project') {
    if (!$chatId) err('chat_id required');
    $st = db()->prepare("
        SELECT sp.*,
               s.name        AS sofa_name,
               s.length_cm   AS sofa_length,
               sc.name_ru    AS sofa_color
        FROM sofa_projects sp
        LEFT JOIN sofas s        ON s.id  = sp.sofa_id
        LEFT JOIN sofa_colors sc ON sc.id = s.color_id
        WHERE sp.chat_id = ? AND sp.status = 'pending'
        ORDER BY sp.id DESC LIMIT 1
    ");
    $st->execute([$chatId]);
    $row = $st->fetch();
    if (!$row) err('Project not found');
    ok($row);
}

// ── complete_project ───────────────────────────────────────
// POST /api.php  body: action=complete_project&chat_id=X
if ($action === 'complete_project') {
    if (!$chatId) err('chat_id required');
    db()->prepare("UPDATE sofa_projects SET status = 'success', updated_at = NOW()
                   WHERE chat_id = ? AND status = 'pending'")
        ->execute([$chatId]);
    ok();
}

// ── get_sofa ──────────────────────────────────────────────
// GET /api.php?action=get_sofa&id=X
if ($action === 'get_sofa') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) err('id required');
    $st = db()->prepare("
        SELECT s.*, v.name AS view_name
        FROM sofas s LEFT JOIN sofa_views v ON v.id = s.view_id
        WHERE s.id = ?
    ");
    $st->execute([$id]);
    $sofa = $st->fetch();
    if (!$sofa) err('Sofa not found');
    $sofa['photo_url_full'] = $sofa['photo_url']
        ? 'https://mebel-alatau.kz/sofa/photos/sofas/' . $sofa['photo_url']
        : null;
    $sofa['price_fmt'] = $sofa['price']
        ? number_format((int)$sofa['price'], 0, '', ' ') . ' ₸'
        : 'Цена по запросу';
    ok($sofa);
}

err('Unknown action');
