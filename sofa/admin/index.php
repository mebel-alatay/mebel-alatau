<?php
require 'config.php';
requireAuth();

$stats = db()->query("
  SELECT
    (SELECT COUNT(*) FROM sofas)       AS sofas,
    (SELECT COUNT(*) FROM sofa_colors) AS colors,
    (SELECT COUNT(*) FROM sofa_views)  AS views
")->fetch();

$recent = db()->query("
  SELECT s.id, s.name, s.photo_url, s.length_cm,
         GROUP_CONCAT(c.name_ru ORDER BY c.name_ru SEPARATOR ', ') AS colors,
         v.name AS view_name
  FROM sofas s
  LEFT JOIN sofa_color_options sco ON sco.sofa_id = s.id
  LEFT JOIN sofa_colors c ON c.id = sco.color_id
  LEFT JOIN sofa_views  v ON v.id = s.view_id
  GROUP BY s.id
  ORDER BY s.id DESC LIMIT 5
")->fetchAll();

$pageTitle  = 'Дашборд';
$activePage = 'dashboard';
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
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fff3e0">
        <i class="fas fa-couch" style="color:#f6a623"></i>
      </div>
      <div>
        <div class="stat-val"><?= (int)$stats['sofas'] ?></div>
        <div class="stat-label">Диванов в каталоге</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#e8f5e9">
        <i class="fas fa-palette" style="color:#43a047"></i>
      </div>
      <div>
        <div class="stat-val"><?= (int)$stats['colors'] ?></div>
        <div class="stat-label">Цветов</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#e3f2fd">
        <i class="fas fa-shapes" style="color:#1e88e5"></i>
      </div>
      <div>
        <div class="stat-val"><?= (int)$stats['views'] ?></div>
        <div class="stat-label">Видов дивана</div>
      </div>
    </div>
  </div>
</div>

<!-- Recent sofas -->
<div class="card">
  <div class="card-header">
    <h5><i class="fas fa-clock me-2 text-muted"></i>Последние добавленные диваны</h5>
    <a href="sofas.php" class="btn btn-accent btn-sm">
      <i class="fas fa-plus me-1"></i>Добавить диван
    </a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Фото</th>
          <th>Название</th>
          <th>Цвет</th>
          <th>Вид</th>
          <th>Длина, см</th>
          <th>Действия</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($recent)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">
          <i class="fas fa-inbox fa-2x mb-2 d-block"></i>Диваны ещё не добавлены
        </td></tr>
        <?php else: ?>
        <?php foreach ($recent as $r): ?>
        <tr>
          <td>
            <?php if ($r['photo_url']): ?>
            <img src="<?= h(URL_SOFAS . $r['photo_url']) ?>" class="sofa-thumb">
            <?php else: ?>
            <div class="sofa-thumb-ph"><i class="fas fa-image"></i></div>
            <?php endif; ?>
          </td>
          <td class="fw-semibold"><?= h($r['name']) ?></td>
          <td><?= h($r['colors'] ?? '—') ?></td>
          <td><?= h($r['view_name'] ?? '—') ?></td>
          <td><?= $r['length_cm'] ? h($r['length_cm']).' см' : '—' ?></td>
          <td>
            <a href="sofas.php?edit=<?= $r['id'] ?>" class="btn btn-outline-secondary btn-sm">
              <i class="fas fa-edit"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
