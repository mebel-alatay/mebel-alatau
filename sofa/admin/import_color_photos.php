<?php
require 'config.php';
requireAuth();

$sofas  = db()->query("SELECT id, name FROM sofas ORDER BY name")->fetchAll();
$result = [];
$errors = [];
$sofaId = 0;
$prefix = 'Magnat';
$importDir = '/var/www/html/Photo/Magnat/MagnatColor';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $sofaId    = (int)($_POST['sofa_id']    ?? 0);
    $importDir = rtrim(trim($_POST['import_dir'] ?? $importDir), '/\\');
    $prefix    = trim($_POST['prefix'] ?? $prefix);

    if ($action === 'import') {
        if (!$sofaId) {
            $errors[] = 'Выберите диван.';
        } elseif (!is_dir($importDir)) {
            $errors[] = "Папка не найдена на сервере: <code>$importDir</code>";
        } else {
            if (!is_dir(DIR_SOFA_COLORS)) @mkdir(DIR_SOFA_COLORS, 0755, true);

            // Load colors linked to this sofa (those with color_code = hex without #)
            $st = db()->prepare("
                SELECT c.id, c.name_ru, c.hex_color, c.color_code, sco.photo_url
                FROM sofa_colors c
                JOIN sofa_color_options sco ON sco.color_id = c.id
                WHERE sco.sofa_id = ?
                  AND c.color_code IS NOT NULL AND c.color_code != ''
            ");
            $st->execute([$sofaId]);
            $colorsByCode = [];
            foreach ($st->fetchAll() as $c) {
                $colorsByCode[strtolower($c['color_code'])] = $c;
            }

            if (empty($colorsByCode)) {
                $errors[] = 'У выбранного дивана нет цветов с HEX-кодом. '
                    . 'Откройте раздел <a href="colors.php"><strong>Цвета</strong></a>, '
                    . 'задайте каждому цвету HEX-значение (код заполнится автоматически), '
                    . 'затем нажмите <strong>«Синхронизировать коды»</strong>.';
            } else {
                $files = glob($importDir . '/' . $prefix . '*.*');
                if (empty($files)) {
                    $errors[] = "Файлы не найдены: <code>$importDir/{$prefix}*.*</code>";
                }

                foreach ((array)$files as $filePath) {
                    $filename = basename($filePath);
                    $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['png','jpg','jpeg','webp'])) continue;

                    $base = pathinfo($filename, PATHINFO_FILENAME);
                    if (stripos($base, $prefix) !== 0) continue;
                    $code = strtolower(substr($base, strlen($prefix)));

                    if (!isset($colorsByCode[$code])) {
                        $result[] = [
                            'file'   => $filename,
                            'status' => 'skip',
                            'msg'    => "Цвет с кодом «{$code}» не привязан к этому дивану или не найден.",
                        ];
                        continue;
                    }

                    $colorData = $colorsByCode[$code];
                    $colorId   = (int)$colorData['id'];

                    // Remove old sofa-color photo file
                    if ($colorData['photo_url'] && file_exists(DIR_SOFA_COLORS . $colorData['photo_url'])) {
                        @unlink(DIR_SOFA_COLORS . $colorData['photo_url']);
                    }

                    $newName = uniqid('scp_', true) . '.' . $ext;
                    if (@copy($filePath, DIR_SOFA_COLORS . $newName)) {
                        db()->prepare("UPDATE sofa_color_options SET photo_url=? WHERE sofa_id=? AND color_id=?")
                            ->execute([$newName, $sofaId, $colorId]);
                        $result[] = [
                            'file'   => $filename,
                            'status' => 'ok',
                            'msg'    => "→ цвет «{$colorData['name_ru']}» (#{$colorData['color_code']})",
                            'photo'  => $newName,
                        ];
                    } else {
                        $result[] = [
                            'file'   => $filename,
                            'status' => 'error',
                            'msg'    => 'Ошибка копирования. Проверьте права на папку ' . DIR_SOFA_COLORS,
                        ];
                    }
                }
            }
        }
    }
}

// For naming hint: get sofa colors with their codes
$sofaColorsForHint = [];
if ($sofaId) {
    $st = db()->prepare("
        SELECT c.name_ru, c.hex_color, c.color_code
        FROM sofa_colors c
        JOIN sofa_color_options sco ON sco.color_id = c.id
        WHERE sco.sofa_id = ?
        ORDER BY c.name_ru
    ");
    $st->execute([$sofaId]);
    $sofaColorsForHint = $st->fetchAll();
}

$pageTitle      = 'Импорт фото цветов';
$activePage     = 'import_colors';
$activeCategory = 'sofa';
$breadcrumb     = 'Импорт фото по цвету';
require 'includes/header.php';
?>

<?php $flash = popFlash(); if ($flash): ?>
<div class="alert alert-success mb-4"><i class="fas fa-check-circle me-2"></i><?= h($flash['msg']) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger mb-4">
  <i class="fas fa-exclamation-circle me-2"></i>
  <?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($result)): ?>
<div class="card mb-4">
  <div class="card-header">
    <h5><i class="fas fa-check-circle me-2" style="color:var(--accent)"></i>Результат импорта</h5>
    <span class="badge bg-secondary"><?= count($result) ?> файлов</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr><th>Файл</th><th>Превью</th><th>Результат</th></tr></thead>
      <tbody>
        <?php foreach ($result as $r): ?>
        <tr>
          <td class="fw-semibold font-monospace" style="font-size:.85rem"><?= h($r['file']) ?></td>
          <td>
            <?php if ($r['status'] === 'ok' && !empty($r['photo'])): ?>
            <img src="<?= h(URL_SOFA_COLORS . $r['photo']) ?>"
                 style="height:48px;border-radius:6px;object-fit:cover;border:1px solid var(--border)">
            <?php else: ?>—<?php endif; ?>
          </td>
          <td>
            <?php if ($r['status'] === 'ok'): ?>
            <span class="badge" style="background:#e8f5e9;color:#2e7d32">
              <i class="fas fa-check me-1"></i><?= h($r['msg']) ?>
            </span>
            <?php elseif ($r['status'] === 'skip'): ?>
            <span class="badge" style="background:#fff3e0;color:#e65100">
              <i class="fas fa-minus-circle me-1"></i><?= h($r['msg']) ?>
            </span>
            <?php else: ?>
            <span class="badge bg-danger"><i class="fas fa-times me-1"></i><?= h($r['msg']) ?></span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="row g-4">

  <!-- Form -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-file-import me-2" style="color:var(--accent)"></i>Импорт из папки</h5>
      </div>
      <div class="card-body p-4">
        <form method="POST" id="importForm">
          <input type="hidden" name="action" value="import">

          <div class="mb-3">
            <label class="form-label">Диван <span class="text-danger">*</span></label>
            <select name="sofa_id" class="form-select" required id="sofaSelect">
              <option value="">— выберите диван —</option>
              <?php foreach ($sofas as $s): ?>
              <option value="<?= $s['id'] ?>" <?= ($s['id'] == $sofaId) ? 'selected' : '' ?>>
                <?= h($s['name']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Папка с фото на сервере</label>
            <input type="text" name="import_dir" class="form-control font-monospace"
                   value="<?= h($importDir) ?>"
                   placeholder="/var/www/html/Photo/Magnat/MagnatColor">
          </div>

          <div class="mb-4">
            <label class="form-label">Префикс файла</label>
            <input type="text" name="prefix" class="form-control" value="<?= h($prefix) ?>" placeholder="Magnat">
            <div class="form-text">
              Для файла <code>Magnat9e9e9e.png</code> — префикс <code>Magnat</code>, код <code>9e9e9e</code>.
            </div>
          </div>

          <button type="submit" class="btn btn-accent px-4">
            <i class="fas fa-file-import me-2"></i>Импортировать фото
          </button>
        </form>
      </div>
    </div>

    <!-- Naming guide -->
    <?php if ($sofaId && !empty($sofaColorsForHint)):
          // Get selected sofa name
          $sofaName = '';
          foreach ($sofas as $s) { if ($s['id'] == $sofaId) { $sofaName = $s['name']; break; } }
    ?>
    <div class="card mt-4">
      <div class="card-header">
        <h5><i class="fas fa-tag me-2 text-muted"></i>Как назвать файлы для «<?= h($sofaName) ?>»</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead>
            <tr>
              <th>Цвет</th>
              <th>HEX</th>
              <th>Имя файла</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($sofaColorsForHint as $c): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if ($c['hex_color']): ?>
                  <span style="width:16px;height:16px;border-radius:4px;background:<?= h($c['hex_color']) ?>;
                               border:1px solid #dde3ea;flex-shrink:0;display:inline-block"></span>
                  <?php endif; ?>
                  <?= h($c['name_ru']) ?>
                </div>
              </td>
              <td>
                <?php if ($c['color_code']): ?>
                <code style="font-size:.8rem">#<?= h($c['color_code']) ?></code>
                <?php else: ?>
                <span class="text-danger small">код не задан</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($c['color_code']): ?>
                <code style="background:#e8f5e9;padding:2px 8px;border-radius:5px;font-size:.8rem;color:#2e7d32">
                  <?= h($sofaName . $c['color_code']) ?>.png
                </code>
                <?php else: ?>—<?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Instructions -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-info-circle me-2 text-muted"></i>Порядок действий</h5>
      </div>
      <div class="card-body p-4">
        <ol style="padding-left:20px;line-height:2;color:#4a5568;font-size:.875rem">
          <li>
            В разделе <a href="colors.php"><strong>Цвета</strong></a> задайте
            HEX каждому цвету — код заполнится автоматически.<br>
            <span style="color:#718096;font-size:.8rem">Или нажмите «Синхронизировать коды»</span>
          </li>
          <li>
            Назовите фото по схеме:<br>
            <code style="background:#f0f4f8;padding:2px 8px;border-radius:5px">
              {НазваниеДивана}{hexкод}.png
            </code><br>
            <span style="color:#718096;font-size:.8rem">
              Пример: серый <code>#9e9e9e</code> → <code>Магнат9e9e9e.png</code>
            </span>
          </li>
          <li>
            Загрузите фото на сервер через PowerShell:<br>
            <code style="font-size:.75rem;display:block;background:#1a2332;color:#a0c4ff;
                         padding:8px;border-radius:6px;margin-top:4px;white-space:pre-wrap">.\deploy_magnat_photos.ps1</code>
          </li>
          <li>Выберите диван, нажмите «Импортировать»</li>
        </ol>

        <hr style="border-color:var(--border);margin:16px 0">

        <div style="font-size:.8rem;color:#718096">
          <strong>Файлы в папке на сервере:</strong><br>
          <div style="margin-top:6px">
          <?php
          $testFiles = is_dir($importDir) ? glob($importDir . '/*.{png,jpg,jpeg,webp}', GLOB_BRACE) : [];
          if (!empty($testFiles)):
              foreach ($testFiles as $f): ?>
          <code style="display:inline-block;margin:2px 3px;background:#f0f4f8;
                       padding:1px 7px;border-radius:4px;color:#2d3748">
            <?= h(basename($f)) ?>
          </code>
          <?php   endforeach;
          else: ?>
          <span style="color:#e53e3e">
            <i class="fas fa-times-circle me-1"></i>Папка пуста или не найдена.
            Запустите <code>deploy_magnat_photos.ps1</code>
          </span>
          <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
// Reload hint table when sofa changes
document.getElementById('sofaSelect')?.addEventListener('change', function() {
    if (this.value) this.form.submit();
});
</script>

<?php require 'includes/footer.php'; ?>
