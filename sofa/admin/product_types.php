<?php
require 'config.php';

$msg = '';

// ── POST handlers ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $type     = $_POST['type']     ?? '';
        $keywords = trim($_POST['keywords'] ?? '');
        $comment  = trim($_POST['comment']  ?? '');

        if (!$type) { $msg = 'error:Укажите тип'; goto done; }

        if ($id) {
            db()->prepare("UPDATE product_types SET type=?, keywords=?, comment=? WHERE id=?")
               ->execute([$type, $keywords ?: null, $comment ?: null, $id]);
            $msg = 'ok:Тип обновлён';
        } else {
            db()->prepare("INSERT INTO product_types (type, keywords, comment) VALUES (?,?,?)")
               ->execute([$type, $keywords ?: null, $comment ?: null]);
            $msg = 'ok:Тип добавлен';
        }
    }

    if ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            db()->prepare("DELETE FROM product_types WHERE id=?")->execute([$id]);
            $msg = 'ok:Тип удалён';
        }
    }

    done:
}

// ── Data ──────────────────────────────────────────────────
$types = db()->query("SELECT * FROM product_types ORDER BY id")->fetchAll();

// Edit mode
$editing = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare("SELECT * FROM product_types WHERE id=?");
    $st->execute([(int)$_GET['edit']]);
    $editing = $st->fetch();
}

$pageTitle  = 'Типы товаров';
$activePage = 'product_types';
$breadcrumb = 'Справочники / Типы товаров';
require 'includes/header.php';

$typeLabels = [
    'sofa'     => 'Диван',
    'chair'    => 'Стул',
    'table'    => 'Стол',
    'kitchen'  => 'Кухня',
    'wardrobe' => 'Шкаф',
];
$typeIcons = [
    'sofa'     => 'fa-couch',
    'chair'    => 'fa-chair',
    'table'    => 'fa-border-all',
    'kitchen'  => 'fa-utensils',
    'wardrobe' => 'fa-door-closed',
];
?>

<?php if ($msg): ?>
<?php [$lvl, $txt] = explode(':', $msg, 2); ?>
<div class="alert alert-<?= $lvl === 'ok' ? 'success' : 'danger' ?> mx-3 mt-3">
  <?= h($txt) ?>
</div>
<?php endif; ?>

<div class="row g-3">

  <!-- Список -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-layer-group me-2 text-warning"></i>Типы товаров</h5>
        <a href="product_types.php" class="btn btn-accent btn-sm">
          <i class="fas fa-plus me-1"></i>Добавить
        </a>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Тип</th>
              <th>Ключевые слова</th>
              <th>Комментарий</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($types as $t): ?>
            <tr>
              <td>
                <span class="d-flex align-items-center gap-2">
                  <i class="fas <?= $typeIcons[$t['type']] ?? 'fa-box' ?> text-warning"></i>
                  <span class="fw-600"><?= h($typeLabels[$t['type']] ?? $t['type']) ?></span>
                  <code class="text-muted" style="font-size:.72rem"><?= h($t['type']) ?></code>
                </span>
              </td>
              <td style="font-size:.82rem;max-width:280px">
                <?php if ($t['keywords']): ?>
                <div class="text-muted" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:260px" title="<?= h($t['keywords']) ?>">
                  <?= h($t['keywords']) ?>
                </div>
                <?php else: ?>
                <span class="text-muted fst-italic">—</span>
                <?php endif; ?>
              </td>
              <td style="font-size:.82rem;color:#718096"><?= h($t['comment'] ?? '—') ?></td>
              <td class="text-end" style="white-space:nowrap">
                <a href="?edit=<?= $t['id'] ?>" class="btn btn-outline-secondary btn-sm">
                  <i class="fas fa-pen"></i>
                </a>
                <form method="post" class="d-inline"
                      onsubmit="return confirm('Удалить тип «<?= h($typeLabels[$t['type']] ?? $t['type']) ?>»?')">
                  <input type="hidden" name="act" value="delete">
                  <input type="hidden" name="id"  value="<?= $t['id'] ?>">
                  <button class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Форма -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <h5>
          <i class="fas fa-<?= $editing ? 'pen' : 'plus' ?> me-2 text-warning"></i>
          <?= $editing ? 'Редактировать тип' : 'Новый тип' ?>
        </h5>
      </div>
      <div class="card-body p-3">
        <form method="post">
          <input type="hidden" name="act" value="save">
          <input type="hidden" name="id"  value="<?= (int)($editing['id'] ?? 0) ?>">

          <div class="mb-3">
            <label class="form-label">Тип <span class="text-danger">*</span></label>
            <select name="type" class="form-select" required>
              <option value="">— выберите —</option>
              <?php foreach ($typeLabels as $val => $label): ?>
              <option value="<?= $val ?>" <?= ($editing['type'] ?? '') === $val ? 'selected' : '' ?>>
                <?= $label ?> (<?= $val ?>)
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Ключевые слова</label>
            <textarea name="keywords" class="form-control" rows="4"
                      placeholder="диван, диваны, угловой, раскладной..."><?= h($editing['keywords'] ?? '') ?></textarea>
            <div class="form-text">Через запятую, на русском</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Комментарий</label>
            <textarea name="comment" class="form-control" rows="2"
                      placeholder="Краткое описание"><?= h($editing['comment'] ?? '') ?></textarea>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-accent flex-fill">
              <i class="fas fa-save me-1"></i><?= $editing ? 'Сохранить' : 'Добавить' ?>
            </button>
            <?php if ($editing): ?>
            <a href="product_types.php" class="btn btn-outline-secondary">Отмена</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

</div>

<?php require 'includes/footer.php'; ?>
