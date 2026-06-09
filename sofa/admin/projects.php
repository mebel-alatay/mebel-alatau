<?php
require 'config.php';
requireAuth();

// ── Labels ──────────────────────────────────────────────────────────────────
$sourceLabels = [
    'instagram' => ['label' => 'Instagram', 'icon' => 'fa-instagram',    'color' => '#e1306c'],
    'tiktok'    => ['label' => 'TikTok',    'icon' => 'fa-tiktok',       'color' => '#010101'],
    'telegram'  => ['label' => 'Telegram',  'icon' => 'fa-telegram',     'color' => '#229ed9'],
    'site'      => ['label' => 'Сайт',      'icon' => 'fa-globe',        'color' => '#38a169'],
];

$clientStatusLabels = [
    'new'        => ['label' => 'Новый',           'bg' => '#ebf8ff', 'color' => '#2b6cb0'],
    'consulting' => ['label' => 'Консультируется', 'bg' => '#fffbeb', 'color' => '#b7791f'],
    'ordered'    => ['label' => 'Заказал',         'bg' => '#f0fff4', 'color' => '#276749'],
    'done'       => ['label' => 'Выполнен',        'bg' => '#e9d8fd', 'color' => '#553c9a'],
    'cancelled'  => ['label' => 'Отказался',       'bg' => '#fff5f5', 'color' => '#c53030'],
];

$botStatusLabels = [
    'pending' => ['label' => 'Ожидает', 'bg' => '#fffbeb', 'color' => '#b7791f'],
    'success' => ['label' => 'Готов',   'bg' => '#f0fff4', 'color' => '#276749'],
];

// ── Handle POST (edit) ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'edit') {
        $id            = (int)($_POST['id'] ?? 0);
        $client_name   = trim($_POST['client_name']   ?? '') ?: null;
        $source        = in_array($_POST['source'] ?? '', ['instagram','tiktok','telegram','site'], true)
                         ? $_POST['source'] : 'telegram';
        $color_id      = (int)($_POST['color_id'] ?? 0) ?: null;
        $price         = (int)($_POST['price']    ?? 0) ?: null;
        $client_status = in_array($_POST['client_status'] ?? '', array_keys($clientStatusLabels), true)
                         ? $_POST['client_status'] : 'new';
        $status        = in_array($_POST['status'] ?? '', ['pending','success'], true)
                         ? $_POST['status'] : 'pending';

        $st = db()->prepare("UPDATE sofa_projects
            SET client_name=?, source=?, color_id=?, price=?, client_status=?, status=?
            WHERE id=?");
        $st->execute([$client_name, $source, $color_id, $price, $client_status, $status, $id]);
        setFlash('Проект #'.$id.' обновлён.');
        header('Location: projects.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare("DELETE FROM sofa_projects WHERE id=?")->execute([$id]);
        setFlash('Проект удалён.', 'danger');
        header('Location: projects.php'); exit;
    }
}

// ── Filters ──────────────────────────────────────────────────────────────────
$filterSource        = $_GET['source']        ?? '';
$filterClientStatus  = $_GET['client_status'] ?? '';
$filterBotStatus     = $_GET['status']        ?? '';

$where  = [];
$params = [];

if ($filterSource && isset($sourceLabels[$filterSource])) {
    $where[]  = 'p.source = ?';
    $params[] = $filterSource;
}
if ($filterClientStatus && isset($clientStatusLabels[$filterClientStatus])) {
    $where[]  = 'p.client_status = ?';
    $params[] = $filterClientStatus;
}
if ($filterBotStatus && isset($botStatusLabels[$filterBotStatus])) {
    $where[]  = 'p.status = ?';
    $params[] = $filterBotStatus;
}

$whereSql = $where ? 'WHERE '.implode(' AND ', $where) : '';

$projects = db()->prepare("
    SELECT p.*, c.name_ru AS color_name
    FROM sofa_projects p
    LEFT JOIN sofa_colors c ON c.id = p.color_id
    {$whereSql}
    ORDER BY p.id DESC
");
$projects->execute($params);
$projects = $projects->fetchAll();

// ── Stats ────────────────────────────────────────────────────────────────────
$stats = db()->query("
    SELECT
        COUNT(*) AS total,
        SUM(source = 'instagram') AS from_instagram,
        SUM(source = 'tiktok')    AS from_tiktok,
        SUM(source = 'telegram')  AS from_telegram,
        SUM(source = 'site')      AS from_site,
        SUM(client_status = 'new')     AS st_new,
        SUM(client_status = 'ordered') AS st_ordered
    FROM sofa_projects
")->fetch();

$allColors = db()->query("SELECT id, name_ru FROM sofa_colors ORDER BY name_ru")->fetchAll();

// ── Edit record ───────────────────────────────────────────────────────────────
$editProject = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare("SELECT * FROM sofa_projects WHERE id=?");
    $st->execute([(int)$_GET['edit']]);
    $editProject = $st->fetch();
}

$pageTitle  = 'Проекты клиентов';
$activePage = 'projects';
$breadcrumb = 'Проекты';
require 'includes/header.php';
?>

<?php $flash = popFlash(); if ($flash): ?>
<div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> mb-4">
  <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
  <?= h($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#e3f2fd">
        <i class="fas fa-users" style="color:#1e88e5"></i>
      </div>
      <div>
        <div class="stat-val"><?= (int)$stats['total'] ?></div>
        <div class="stat-label">Всего проектов</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fce4ec">
        <i class="fab fa-instagram" style="color:#e1306c"></i>
      </div>
      <div>
        <div class="stat-val"><?= (int)$stats['from_instagram'] ?></div>
        <div class="stat-label">Instagram</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#e8f5e9">
        <i class="fas fa-shopping-bag" style="color:#43a047"></i>
      </div>
      <div>
        <div class="stat-val"><?= (int)$stats['st_ordered'] ?></div>
        <div class="stat-label">Заказали</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fff3e0">
        <i class="fas fa-clock" style="color:#f6a623"></i>
      </div>
      <div>
        <div class="stat-val"><?= (int)$stats['st_new'] ?></div>
        <div class="stat-label">Новых</div>
      </div>
    </div>
  </div>
</div>

<?php if ($editProject): ?>
<!-- Edit form -->
<div class="card mb-4">
  <div class="card-header">
    <h5><i class="fas fa-edit me-2" style="color:var(--accent)"></i>Редактировать проект #<?= $editProject['id'] ?></h5>
    <a href="projects.php" class="btn btn-outline-secondary btn-sm">Отмена</a>
  </div>
  <div class="card-body p-4">
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" value="<?= $editProject['id'] ?>">

      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Имя клиента</label>
          <input type="text" name="client_name" class="form-control"
                 value="<?= h($editProject['client_name'] ?? '') ?>"
                 placeholder="Напр. Айгуль">
        </div>

        <div class="col-md-4">
          <label class="form-label">Откуда клиент</label>
          <select name="source" class="form-select">
            <?php foreach ($sourceLabels as $val => $info): ?>
            <option value="<?= $val ?>" <?= ($editProject['source'] ?? '') === $val ? 'selected' : '' ?>>
              <?= h($info['label']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Цвет дивана</label>
          <select name="color_id" class="form-select">
            <option value="">— не выбран —</option>
            <?php foreach ($allColors as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (int)($editProject['color_id'] ?? 0) === $c['id'] ? 'selected' : '' ?>>
              <?= h($c['name_ru']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Цена для клиента, ₸</label>
          <input type="number" name="price" class="form-control" min="0" step="1000"
                 value="<?= h((string)($editProject['price'] ?? '')) ?>"
                 placeholder="Оставьте пустым если стандартная">
          <div class="form-text" style="font-size:.72rem">Индивидуальная / акционная цена</div>
        </div>

        <div class="col-md-4">
          <label class="form-label">Статус клиента</label>
          <select name="client_status" class="form-select">
            <?php foreach ($clientStatusLabels as $val => $info): ?>
            <option value="<?= $val ?>" <?= ($editProject['client_status'] ?? 'new') === $val ? 'selected' : '' ?>>
              <?= h($info['label']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Статус бота</label>
          <select name="status" class="form-select">
            <?php foreach ($botStatusLabels as $val => $info): ?>
            <option value="<?= $val ?>" <?= ($editProject['status'] ?? 'pending') === $val ? 'selected' : '' ?>>
              <?= h($info['label']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 pt-2">
          <button type="submit" class="btn btn-accent px-4">
            <i class="fas fa-save me-2"></i>Сохранить
          </button>
          <a href="projects.php" class="btn btn-outline-secondary ms-2">Отмена</a>
        </div>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body py-3 px-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-6 col-md-3">
        <label class="form-label mb-1" style="font-size:.75rem">Откуда</label>
        <select name="source" class="form-select form-select-sm">
          <option value="">Все источники</option>
          <?php foreach ($sourceLabels as $val => $info): ?>
          <option value="<?= $val ?>" <?= $filterSource === $val ? 'selected' : '' ?>><?= h($info['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label mb-1" style="font-size:.75rem">Статус клиента</label>
        <select name="client_status" class="form-select form-select-sm">
          <option value="">Все статусы</option>
          <?php foreach ($clientStatusLabels as $val => $info): ?>
          <option value="<?= $val ?>" <?= $filterClientStatus === $val ? 'selected' : '' ?>><?= h($info['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label mb-1" style="font-size:.75rem">Статус бота</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">Любой</option>
          <?php foreach ($botStatusLabels as $val => $info): ?>
          <option value="<?= $val ?>" <?= $filterBotStatus === $val ? 'selected' : '' ?>><?= h($info['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <button type="submit" class="btn btn-accent btn-sm w-100">
          <i class="fas fa-filter me-1"></i>Фильтр
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <h5><i class="fas fa-list-ul me-2 text-muted"></i>Проекты</h5>
    <span class="badge bg-secondary"><?= count($projects) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>#</th>
          <th>Имя клиента</th>
          <th>Chat ID</th>
          <th>Откуда</th>
          <th class="hide-mobile">Цвет дивана</th>
          <th class="hide-mobile">Цена, ₸</th>
          <th>Статус клиента</th>
          <th class="hide-mobile">Бот</th>
          <th class="hide-mobile">Дата</th>
          <th>Действия</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($projects)): ?>
        <tr><td colspan="9" class="text-center text-muted py-5">
          <i class="fas fa-inbox fa-3x mb-3 d-block" style="color:#e2e8f0"></i>
          Проектов не найдено
        </td></tr>
        <?php else: ?>
        <?php foreach ($projects as $p):
          $src = $sourceLabels[$p['source']] ?? $sourceLabels['telegram'];
          $cst = $clientStatusLabels[$p['client_status']] ?? $clientStatusLabels['new'];
          $bst = $botStatusLabels[$p['status']] ?? $botStatusLabels['pending'];
        ?>
        <tr>
          <td class="text-muted" style="font-size:.8rem"><?= $p['id'] ?></td>
          <td class="fw-semibold">
            <?= $p['client_name'] ? h($p['client_name']) : '<span class="text-muted">—</span>' ?>
          </td>
          <td class="text-muted" style="font-size:.8rem"><?= h((string)$p['chat_id']) ?></td>
          <td>
            <span style="font-size:.8rem;font-weight:600;color:<?= $src['color'] ?>">
              <i class="fab <?= $src['icon'] ?> me-1"></i><?= h($src['label']) ?>
            </span>
          </td>
          <td class="hide-mobile">
            <?php if ($p['color_name']): ?>
            <span class="badge" style="background:#f0f4f8;color:#4a5568"><?= h($p['color_name']) ?></span>
            <?php else: ?>
            <span class="text-muted small">—</span>
            <?php endif; ?>
          </td>
          <td class="hide-mobile fw-semibold" style="color:#2d3748">
            <?php if ($p['price']): ?>
            <span style="color:#e88b00"><?= number_format((int)$p['price'], 0, '', ' ') ?> ₸</span>
            <?php else: ?>
            <span class="text-muted small">—</span>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge" style="background:<?= $cst['bg'] ?>;color:<?= $cst['color'] ?>">
              <?= h($cst['label']) ?>
            </span>
          </td>
          <td class="hide-mobile">
            <span class="badge" style="background:<?= $bst['bg'] ?>;color:<?= $bst['color'] ?>">
              <?= h($bst['label']) ?>
            </span>
          </td>
          <td class="hide-mobile text-muted" style="font-size:.78rem">
            <?= date('d.m.Y', strtotime($p['created_at'])) ?>
          </td>
          <td>
            <a href="projects.php?edit=<?= $p['id'] ?>" class="btn btn-outline-secondary btn-sm me-1">
              <i class="fas fa-edit"></i>
            </a>
            <form method="POST" class="d-inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="btn btn-outline-danger btn-sm btn-delete">
                <i class="fas fa-trash-alt"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.querySelectorAll('.btn-delete').forEach(function(btn) {
  btn.addEventListener('click', function(e) {
    if (!confirm('Удалить этот проект?')) e.preventDefault();
  });
});
</script>

<?php require 'includes/footer.php'; ?>
