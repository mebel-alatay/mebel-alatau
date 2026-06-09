<?php
require 'config.php';
requireAuth();

$editColor = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $name_en = trim($_POST['name_en'] ?? '');
    $name_ru = trim($_POST['name_ru'] ?? '');
    $note    = trim($_POST['note']    ?? '');
    $hex_raw = trim($_POST['hex_color'] ?? '');
    $hex_color  = $hex_raw ?: null;
    // color_code always equals hex without # (auto-derived)
    $color_code = $hex_raw ? strtolower(ltrim($hex_raw, '#')) : null;

    if ($action === 'sync_codes') {
        // Bulk-sync all color_codes from hex_color
        db()->exec("UPDATE sofa_colors SET color_code = LOWER(REPLACE(hex_color,'#','')) WHERE hex_color IS NOT NULL AND hex_color != ''");
        setFlash('Коды всех цветов синхронизированы с HEX.');
        header('Location: colors.php'); exit;
    }

    if ($action === 'add') {
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $photo = uploadImage($_FILES['photo'], DIR_COLORS);
        }
        $st = db()->prepare("INSERT INTO sofa_colors (name_en, name_ru, note, photo_url, hex_color, color_code) VALUES (?,?,?,?,?,?)");
        $st->execute([$name_en, $name_ru, $note ?: null, $photo, $hex_color, $color_code]);
        setFlash('Цвет «' . $name_ru . '» добавлен.');
        header('Location: colors.php'); exit;
    }

    if ($action === 'edit') {
        $id  = (int)($_POST['id'] ?? 0);
        $row = db()->prepare("SELECT photo_url FROM sofa_colors WHERE id = ?");
        $row->execute([$id]);
        $old = $row->fetch();

        $photo = $old['photo_url'] ?? null;
        if (!empty($_FILES['photo']['name'])) {
            $uploaded = uploadImage($_FILES['photo'], DIR_COLORS);
            if ($uploaded) {
                if ($photo && file_exists(DIR_COLORS . $photo)) @unlink(DIR_COLORS . $photo);
                $photo = $uploaded;
            }
        }
        $st = db()->prepare("UPDATE sofa_colors SET name_en=?, name_ru=?, note=?, photo_url=?, hex_color=?, color_code=? WHERE id=?");
        $st->execute([$name_en, $name_ru, $note ?: null, $photo, $hex_color, $color_code, $id]);
        setFlash('Цвет обновлён.');
        header('Location: colors.php'); exit;
    }

    if ($action === 'delete') {
        $id  = (int)($_POST['id'] ?? 0);
        $row = db()->prepare("SELECT photo_url FROM sofa_colors WHERE id = ?");
        $row->execute([$id]);
        $old = $row->fetch();
        if ($old && $old['photo_url'] && file_exists(DIR_COLORS . $old['photo_url'])) {
            @unlink(DIR_COLORS . $old['photo_url']);
        }
        db()->prepare("DELETE FROM sofa_colors WHERE id = ?")->execute([$id]);
        setFlash('Цвет удалён.', 'danger');
        header('Location: colors.php'); exit;
    }
}

if (isset($_GET['edit'])) {
    $st = db()->prepare("SELECT * FROM sofa_colors WHERE id = ?");
    $st->execute([(int)$_GET['edit']]);
    $editColor = $st->fetch();
}

$colors = db()->query("SELECT * FROM sofa_colors ORDER BY id")->fetchAll();

$pageTitle  = 'Цвета';
$activePage = 'colors';
$breadcrumb = 'Цвета';
require 'includes/header.php';
?>

<?php $flash = popFlash(); if ($flash): ?>
<div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> mb-4">
  <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
  <?= h($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="row g-4">

  <!-- ── Table ── -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-palette me-2 text-muted"></i>Список цветов</h5>
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-secondary"><?= count($colors) ?></span>
          <!-- Sync all button -->
          <form method="POST" class="d-inline ms-2">
            <input type="hidden" name="action" value="sync_codes">
            <button type="submit" class="btn btn-outline-secondary btn-sm"
                    title="Обновить коды всех цветов из HEX значения"
                    onclick="return confirm('Синхронизировать коды всех цветов из HEX?')">
              <i class="fas fa-sync-alt me-1"></i>Синхронизировать коды
            </button>
          </form>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>Образец</th>
              <th>Рус. название</th>
              <th>EN название</th>
              <th>HEX код</th>
              <th>Примечание</th>
              <th>Действия</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($colors)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">
              <i class="fas fa-inbox fa-2x mb-2 d-block"></i>Цвета ещё не добавлены
            </td></tr>
            <?php else: ?>
            <?php foreach ($colors as $c): ?>
            <tr>
              <td>
                <?php if ($c['photo_url']): ?>
                <img src="<?= h(URL_COLORS . $c['photo_url']) ?>" class="color-thumb">
                <?php else: ?>
                <div class="color-thumb-ph"><i class="fas fa-image"></i></div>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if ($c['hex_color']): ?>
                  <span style="display:inline-block;width:18px;height:18px;border-radius:4px;
                               background:<?= h($c['hex_color']) ?>;border:1px solid #dde3ea;flex-shrink:0"></span>
                  <?php endif; ?>
                  <span class="fw-semibold"><?= h($c['name_ru']) ?></span>
                </div>
              </td>
              <td class="text-muted"><?= h($c['name_en']) ?></td>
              <td>
                <?php if ($c['color_code']): ?>
                <div class="d-flex align-items-center gap-1">
                  <?php if ($c['hex_color']): ?>
                  <span style="width:12px;height:12px;border-radius:3px;background:<?= h($c['hex_color']) ?>;
                               border:1px solid #dde3ea;flex-shrink:0;display:inline-block"></span>
                  <?php endif; ?>
                  <code style="background:#f0f4f8;padding:2px 7px;border-radius:5px;font-size:.8rem;letter-spacing:.5px">
                    <?= h($c['color_code']) ?>
                  </code>
                </div>
                <?php else: ?>
                <span class="text-danger small"><i class="fas fa-exclamation-circle me-1"></i>нет кода</span>
                <?php endif; ?>
              </td>
              <td class="text-muted small"><?= h($c['note'] ?? '—') ?></td>
              <td>
                <a href="colors.php?edit=<?= $c['id'] ?>" class="btn btn-outline-secondary btn-sm me-1">
                  <i class="fas fa-edit"></i>
                </a>
                <form method="POST" class="d-inline">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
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
  </div>

  <!-- ── Form ── -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <?php if ($editColor): ?>
        <h5><i class="fas fa-edit me-2" style="color:var(--accent)"></i>Редактировать</h5>
        <a href="colors.php" class="btn btn-outline-secondary btn-sm">Отмена</a>
        <?php else: ?>
        <h5><i class="fas fa-plus-circle me-2" style="color:var(--accent)"></i>Добавить цвет</h5>
        <?php endif; ?>
      </div>
      <div class="card-body p-4">
        <form method="POST" enctype="multipart/form-data" id="colorForm">
          <input type="hidden" name="action" value="<?= $editColor ? 'edit' : 'add' ?>">
          <?php if ($editColor): ?>
          <input type="hidden" name="id" value="<?= $editColor['id'] ?>">
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label">Название (русский) <span class="text-danger">*</span></label>
            <input type="text" name="name_ru" class="form-control"
                   value="<?= h($editColor['name_ru'] ?? '') ?>"
                   placeholder="Серый" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Название (English) <span class="text-danger">*</span></label>
            <input type="text" name="name_en" class="form-control"
                   value="<?= h($editColor['name_en'] ?? '') ?>"
                   placeholder="gray" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Примечание</label>
            <input type="text" name="note" class="form-control"
                   value="<?= h($editColor['note'] ?? '') ?>"
                   placeholder="Например: светло-серый матовый">
          </div>

          <!-- HEX picker — source of truth for the code -->
          <div class="mb-3">
            <label class="form-label">HEX цвет <span class="text-danger">*</span></label>
            <div class="d-flex align-items-center gap-2">
              <input type="color" name="hex_color" id="hexPicker"
                     class="form-control form-control-color"
                     style="width:52px;height:42px;padding:3px;border-radius:9px;cursor:pointer"
                     value="<?= h($editColor['hex_color'] ?? '#cccccc') ?>">
              <input type="text" id="hexText"
                     class="form-control font-monospace"
                     style="width:110px"
                     maxlength="7"
                     placeholder="#cccccc"
                     value="<?= h($editColor['hex_color'] ?? '#cccccc') ?>">
              <span class="text-muted small flex-grow-1">Выберите цвет</span>
            </div>
          </div>

          <!-- color_code: read-only, auto-filled from hex -->
          <div class="mb-4">
            <label class="form-label">
              Код цвета
              <span class="badge ms-1" style="background:#e8f5e9;color:#2e7d32;font-size:.7rem;font-weight:500">авто</span>
            </label>
            <div class="input-group">
              <span class="input-group-text" style="background:#f8fafc;color:#718096">#</span>
              <input type="text" name="color_code" id="colorCodeDisplay"
                     class="form-control font-monospace"
                     style="background:#f8fafc;letter-spacing:.5px"
                     value="<?= h($editColor['color_code'] ?? ltrim($editColor['hex_color'] ?? 'cccccc', '#')) ?>"
                     readonly>
            </div>
            <div class="form-text">Заполняется автоматически из HEX. Используется для именования фото: <code>Магнат<?= h($editColor['color_code'] ?? '9e9e9e') ?>.png</code></div>
          </div>

          <div class="mb-4">
            <label class="form-label">Образец цвета (фото ткани)</label>
            <div class="upload-area">
              <input type="file" name="photo" accept="image/*" capture="environment">
              <?php if (!empty($editColor['photo_url'])): ?>
              <img src="<?= h(URL_COLORS . $editColor['photo_url']) ?>" class="upload-preview" style="display:block">
              <?php else: ?>
              <div class="ua-icon"><i class="fas fa-camera"></i></div>
              <div class="ua-text">Сфотографируйте или выберите файл</div>
              <div class="ua-hint">JPG, PNG, WEBP — до 5 МБ</div>
              <img class="upload-preview">
              <?php endif; ?>
            </div>
            <?php if (!empty($editColor['photo_url'])): ?>
            <div class="form-text">Загрузите новое фото, чтобы заменить текущее</div>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-accent w-100">
            <i class="fas fa-<?= $editColor ? 'save' : 'plus' ?> me-2"></i>
            <?= $editColor ? 'Сохранить изменения' : 'Добавить цвет' ?>
          </button>
        </form>
      </div>
    </div>
  </div>

</div>

<script>
(function () {
    var picker  = document.getElementById('hexPicker');
    var text    = document.getElementById('hexText');
    var display = document.getElementById('colorCodeDisplay');
    if (!picker) return;

    function syncFromHex(hex) {
        var clean = hex.replace('#', '').toLowerCase();
        if (display) display.value = clean;
        if (text)    text.value = hex;
        if (picker)  picker.value = hex;
    }

    // Color picker → sync text & code
    picker.addEventListener('input', function () { syncFromHex(this.value); });

    // Text input → sync picker & code (validate hex format)
    if (text) {
        text.addEventListener('input', function () {
            var v = this.value.trim();
            if (!v.startsWith('#')) v = '#' + v;
            if (/^#[0-9a-fA-F]{6}$/.test(v)) {
                picker.value = v;
                if (display) display.value = v.replace('#','').toLowerCase();
            }
        });
    }

    // On page load: ensure code is synced (for edit mode)
    if (picker.value && display && !display.value) {
        syncFromHex(picker.value);
    }
})();
</script>

<?php require 'includes/footer.php'; ?>
