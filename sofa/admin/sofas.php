<?php
require 'config.php';
requireAuth();

$editSofa          = null;
$selectedColors    = [];
$galleryPhotos     = [];
$colorOptionPhotos = [];
$characteristics   = [];
$sofaSizes         = [];

// ── Helpers ─────────────────────────────────────────────────────
function colorCardStyle(string $hex, bool $checked): string {
    if (!$hex || !$checked) return '';
    $r = hexdec(substr($hex,1,2)); $g = hexdec(substr($hex,3,2)); $b = hexdec(substr($hex,5,2));
    return "border-color:{$hex};background:rgba({$r},{$g},{$b},0.13)";
}

// ── Handle POST ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Delete single gallery photo
    if ($action === 'delete_photo') {
        $pid = (int)($_POST['photo_id'] ?? 0);
        $row = db()->prepare("SELECT photo_url FROM sofa_photos WHERE id = ?");
        $row->execute([$pid]);
        $p = $row->fetch();
        if ($p && file_exists(DIR_SOFAS . $p['photo_url'])) @unlink(DIR_SOFAS . $p['photo_url']);
        db()->prepare("DELETE FROM sofa_photos WHERE id = ?")->execute([$pid]);
        $sofaId = (int)($_POST['sofa_id'] ?? 0);
        header('Location: sofas.php?edit=' . $sofaId); exit;
    }

    $name      = trim($_POST['name']      ?? '');
    $category  = in_array($_POST['category'] ?? '', ['sofa','chair'], true) ? $_POST['category'] : 'sofa';
    $length_cm = (int)($_POST['length_cm'] ?? 0) ?: null;
    $price     = (int)($_POST['price']     ?? 0) ?: null;
    $view_id   = (int)($_POST['view_id']   ?? 0) ?: null;
    $material  = trim($_POST['material']  ?? '') ?: null;
    $features  = trim($_POST['features']  ?? '') ?: null;
    $colorIds  = array_map('intval', $_POST['color_ids'] ?? []);

    // Save characteristics helper
    function saveCharacteristics(int $sofaId): void {
        db()->prepare("DELETE FROM sofa_characteristics WHERE sofa_id=?")->execute([$sofaId]);
        $names  = $_POST['char_names']  ?? [];
        $values = $_POST['char_values'] ?? [];
        $st = db()->prepare("INSERT INTO sofa_characteristics (sofa_id, name, value, sort_order) VALUES (?,?,?,?)");
        foreach ($names as $i => $name) {
            $name  = trim($name);
            $value = trim($values[$i] ?? '');
            if ($name !== '' && $value !== '') {
                $st->execute([$sofaId, $name, $value, $i]);
            }
        }
    }

    // Save sizes helper
    function saveSizes(int $sofaId): void {
        db()->prepare("DELETE FROM sofa_sizes WHERE sofa_id=?")->execute([$sofaId]);
        $labels       = $_POST['size_labels']        ?? [];
        $lengths      = $_POST['size_lengths']       ?? [];
        $widths       = $_POST['size_widths']        ?? [];
        $slLengths    = $_POST['sleep_lengths']      ?? [];
        $slWidths     = $_POST['sleep_widths']       ?? [];
        $prices       = $_POST['size_prices']        ?? [];
        $defaultFlags = $_POST['size_default_flags'] ?? [];
        $st = db()->prepare("
            INSERT INTO sofa_sizes (sofa_id, label, size_length, size_width, sleep_length, sleep_width, price, is_default, sort_order)
            VALUES (?,?,?,?,?,?,?,?,?)
        ");
        foreach ($labels as $i => $label) {
            $label    = trim($label);
            $length   = (int)($lengths[$i]   ?? 0) ?: null;
            $width    = (int)($widths[$i]    ?? 0) ?: null;
            $slLength = (int)($slLengths[$i] ?? 0) ?: null;
            $slWidth  = (int)($slWidths[$i]  ?? 0) ?: null;
            $price    = (int)($prices[$i]    ?? 0) ?: null;
            $isDefault = (($defaultFlags[$i] ?? '0') === '1') ? 1 : 0;
            if ($label === '' && !$length && !$width && !$price) continue;
            $st->execute([$sofaId, $label ?: null, $length, $width, $slLength, $slWidth, $price, $isDefault, $i]);
        }
    }

    // Save gallery photos helper
    $saveGallery = function(int $sofaId) {
        $files  = $_FILES['photos'] ?? [];
        $labels = $_POST['photo_labels'] ?? [];
        if (empty($files['name'])) return;
        $count = count($files['name']);
        $st = db()->prepare("INSERT INTO sofa_photos (sofa_id, photo_url, label, sort_order) VALUES (?,?,?,?)");
        $existing = db()->prepare("SELECT MAX(sort_order) as m FROM sofa_photos WHERE sofa_id = ?");
        $existing->execute([$sofaId]);
        $maxOrder = (int)($existing->fetch()['m'] ?? -1);
        for ($i = 0; $i < $count; $i++) {
            if (($files['error'][$i] ?? 1) !== UPLOAD_ERR_OK || empty($files['name'][$i])) continue;
            $file = ['name'=>$files['name'][$i],'type'=>$files['type'][$i],
                     'tmp_name'=>$files['tmp_name'][$i],'error'=>$files['error'][$i]];
            $uploaded = uploadImage($file, DIR_SOFAS);
            if ($uploaded) {
                $label = trim($labels[$i] ?? '') ?: null;
                $st->execute([$sofaId, $uploaded, $label, ++$maxOrder]);
            }
        }
    };

    if ($action === 'add') {
        $photo = null;
        if (!empty($_FILES['photo']['name'])) $photo = uploadImage($_FILES['photo'], DIR_SOFAS);
        $video = null;
        if (!empty($_FILES['video']['name'])) $video = uploadVideo($_FILES['video'], DIR_VIDEOS);
        $st = db()->prepare("INSERT INTO sofas (category,name,photo_url,video_url,length_cm,price,material,view_id,features) VALUES (?,?,?,?,?,?,?,?,?)");
        $st->execute([$category,$name,$photo,$video,$length_cm,$price,$material,$view_id,$features]);
        $sofaId = (int)db()->lastInsertId();
        $ins = db()->prepare("INSERT IGNORE INTO sofa_color_options (sofa_id,color_id) VALUES (?,?)");
        foreach ($colorIds as $cid) { if ($cid) $ins->execute([$sofaId,$cid]); }
        $saveGallery($sofaId);
        saveCharacteristics($sofaId);
        saveSizes($sofaId);
        setFlash('Диван «'.$name.'» добавлен.');
        header('Location: sofas.php'); exit;
    }

    if ($action === 'edit') {
        $id  = (int)($_POST['id'] ?? 0);
        $row = db()->prepare("SELECT photo_url, video_url FROM sofas WHERE id = ?");
        $row->execute([$id]); $old = $row->fetch();
        $photo = $old['photo_url'] ?? null;
        $video = $old['video_url'] ?? null;
        if (!empty($_FILES['photo']['name'])) {
            $up = uploadImage($_FILES['photo'], DIR_SOFAS);
            if ($up) { if ($photo && file_exists(DIR_SOFAS.$photo)) @unlink(DIR_SOFAS.$photo); $photo=$up; }
        }
        if (!empty($_FILES['video']['name'])) {
            $upv = uploadVideo($_FILES['video'], DIR_VIDEOS);
            if ($upv) { if ($video && file_exists(DIR_VIDEOS.$video)) @unlink(DIR_VIDEOS.$video); $video=$upv; }
        }
        $st = db()->prepare("UPDATE sofas SET category=?,name=?,photo_url=?,video_url=?,length_cm=?,price=?,material=?,view_id=?,features=? WHERE id=?");
        $st->execute([$category,$name,$photo,$video,$length_cm,$price,$material,$view_id,$features,$id]);
        // Preserve existing color photos before delete
        $existingColorPhotos = [];
        $stcp = db()->prepare("SELECT color_id, photo_url FROM sofa_color_options WHERE sofa_id=?");
        $stcp->execute([$id]);
        foreach ($stcp->fetchAll() as $row) {
            $existingColorPhotos[(int)$row['color_id']] = $row['photo_url'];
        }

        db()->prepare("DELETE FROM sofa_color_options WHERE sofa_id=?")->execute([$id]);
        $ins = db()->prepare("INSERT INTO sofa_color_options (sofa_id,color_id,photo_url) VALUES (?,?,?)");
        foreach ($colorIds as $cid) {
            if ($cid) $ins->execute([$id, $cid, $existingColorPhotos[$cid] ?? null]);
        }

        // Handle per-color photo uploads
        if (!is_dir(DIR_SOFA_COLORS)) @mkdir(DIR_SOFA_COLORS, 0755, true);
        foreach ($colorIds as $cid) {
            if (!$cid) continue;
            $fileKey = 'color_photo_' . $cid;
            if (!empty($_FILES[$fileKey]['name']) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
                $up = uploadImage($_FILES[$fileKey], DIR_SOFA_COLORS);
                if ($up) {
                    $oldPhoto = $existingColorPhotos[$cid] ?? null;
                    if ($oldPhoto && file_exists(DIR_SOFA_COLORS . $oldPhoto)) @unlink(DIR_SOFA_COLORS . $oldPhoto);
                    db()->prepare("UPDATE sofa_color_options SET photo_url=? WHERE sofa_id=? AND color_id=?")
                        ->execute([$up, $id, $cid]);
                }
            }
        }

        $saveGallery($id);
        saveCharacteristics($id);
        saveSizes($id);
        setFlash('Диван обновлён.');
        header('Location: sofas.php?edit='.$id); exit;
    }

    if ($action === 'delete') {
        $id  = (int)($_POST['id'] ?? 0);
        $row = db()->prepare("SELECT photo_url FROM sofas WHERE id=?"); $row->execute([$id]); $old=$row->fetch();
        if ($old && $old['photo_url'] && file_exists(DIR_SOFAS.$old['photo_url'])) @unlink(DIR_SOFAS.$old['photo_url']);
        if ($old && $old['video_url'] && file_exists(DIR_VIDEOS.$old['video_url'])) @unlink(DIR_VIDEOS.$old['video_url']);
        $photos = db()->prepare("SELECT photo_url FROM sofa_photos WHERE sofa_id=?"); $photos->execute([$id]);
        foreach ($photos->fetchAll() as $p) { if (file_exists(DIR_SOFAS.$p['photo_url'])) @unlink(DIR_SOFAS.$p['photo_url']); }
        $cps = db()->prepare("SELECT photo_url FROM sofa_color_options WHERE sofa_id=? AND photo_url IS NOT NULL");
        $cps->execute([$id]);
        foreach ($cps->fetchAll() as $cp) { if (file_exists(DIR_SOFA_COLORS.$cp['photo_url'])) @unlink(DIR_SOFA_COLORS.$cp['photo_url']); }
        db()->prepare("DELETE FROM sofa_sizes WHERE sofa_id=?")->execute([$id]);
        db()->prepare("DELETE FROM sofas WHERE id=?")->execute([$id]);
        setFlash('Диван удалён.','danger');
        header('Location: sofas.php'); exit;
    }
}

// ── Load edit record ─────────────────────────────────────────────
if (isset($_GET['edit'])) {
    $st = db()->prepare("SELECT * FROM sofas WHERE id=?");
    $st->execute([(int)$_GET['edit']]); $editSofa = $st->fetch();
    if ($editSofa) {
        $st2 = db()->prepare("SELECT color_id, photo_url FROM sofa_color_options WHERE sofa_id=?");
        $st2->execute([$editSofa['id']]);
        $colorOptionRows   = $st2->fetchAll();
        $selectedColors    = array_column($colorOptionRows, 'color_id');
        $colorOptionPhotos = array_column($colorOptionRows, 'photo_url', 'color_id');
        $st3 = db()->prepare("SELECT * FROM sofa_photos WHERE sofa_id=? ORDER BY sort_order,id");
        $st3->execute([$editSofa['id']]);
        $galleryPhotos = $st3->fetchAll();
        $st4 = db()->prepare("SELECT * FROM sofa_characteristics WHERE sofa_id=? ORDER BY sort_order,id");
        $st4->execute([$editSofa['id']]);
        $characteristics = $st4->fetchAll();
        $st5 = db()->prepare("SELECT * FROM sofa_sizes WHERE sofa_id=? ORDER BY sort_order, id");
        $st5->execute([$editSofa['id']]);
        $sofaSizes = $st5->fetchAll();
    }
}

// ── Page data ────────────────────────────────────────────────────
$sofas = db()->query("
    SELECT s.*, v.name AS view_name,
           GROUP_CONCAT(DISTINCT c.name_ru ORDER BY c.name_ru SEPARATOR '||') AS colors_str,
           GROUP_CONCAT(DISTINCT c.photo_url ORDER BY c.name_ru SEPARATOR '||') AS colors_photos,
           COUNT(DISTINCT sp.id) AS photo_count
    FROM sofas s
    LEFT JOIN sofa_views  v   ON v.id = s.view_id
    LEFT JOIN sofa_color_options sco ON sco.sofa_id = s.id
    LEFT JOIN sofa_colors c   ON c.id = sco.color_id
    LEFT JOIN sofa_photos sp  ON sp.sofa_id = s.id
    GROUP BY s.id ORDER BY s.id DESC
")->fetchAll();

$allColors = db()->query("SELECT * FROM sofa_colors ORDER BY name_ru")->fetchAll();
$views     = db()->query("SELECT id, name FROM sofa_views ORDER BY name")->fetchAll();

$photoLabels = ['Основное фото','В развёрнутом виде','Механизм трансформации',
                'Детали обивки','Размеры','В интерьере'];

$pageTitle  = 'Диваны';
$activePage = 'sofas';
$breadcrumb = 'Диваны';
require 'includes/header.php';
?>

<?php $flash = popFlash(); if ($flash): ?>
<div class="alert alert-<?= $flash['type']==='success'?'success':'danger' ?> mb-4">
  <i class="fas fa-<?= $flash['type']==='success'?'check-circle':'exclamation-circle' ?> me-2"></i>
  <?= h($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- ── Form ── -->
<div class="card mb-4">
  <div class="card-header">
    <?php if ($editSofa): ?>
    <h5><i class="fas fa-edit me-2" style="color:var(--accent)"></i>Редактировать диван</h5>
    <a href="sofas.php" class="btn btn-outline-secondary btn-sm">Отмена</a>
    <?php else: ?>
    <h5><i class="fas fa-plus-circle me-2" style="color:var(--accent)"></i>Добавить диван</h5>
    <?php endif; ?>
  </div>
  <div class="card-body p-4">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="<?= $editSofa?'edit':'add' ?>">
      <?php if ($editSofa): ?><input type="hidden" name="id" value="<?= $editSofa['id'] ?>"><?php endif; ?>

      <div class="row g-3">

        <div class="col-md-5">
          <label class="form-label">Название <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control"
                 value="<?= h($editSofa['name']??'') ?>" placeholder="Диван Comfort MAX" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Категория</label>
          <select name="category" class="form-select">
            <option value="sofa" <?= ($editSofa['category']??'sofa')==='sofa'?'selected':'' ?>>🛋️ Диван</option>
            <option value="chair" <?= ($editSofa['category']??'')==='chair'?'selected':'' ?>>🪑 Стул</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Длина, см</label>
          <input type="number" name="length_cm" class="form-control" min="50" max="999"
                 value="<?= h($editSofa['length_cm']??'') ?>" placeholder="210">
        </div>
        <div class="col-md-2">
          <label class="form-label">Цена, ₸</label>
          <input type="number" name="price" class="form-control" min="0"
                 value="<?= h($editSofa['price']??'') ?>" placeholder="150000">
        </div>
        <div class="col-md-1"></div>
        <div class="col-md-3">
          <label class="form-label">Вид</label>
          <select name="view_id" class="form-select">
            <option value="">— не выбрано —</option>
            <?php foreach ($views as $v): ?>
            <option value="<?= $v['id'] ?>" <?= (($editSofa['view_id']??null)==$v['id'])?'selected':'' ?>>
              <?= h($v['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Cover photo -->
        <div class="col-md-4">
          <label class="form-label">Обложка <span class="text-muted fw-normal">(главное фото)</span></label>
          <div class="upload-area">
            <input type="file" name="photo" accept="image/*" capture="environment">
            <?php if (!empty($editSofa['photo_url'])): ?>
            <img src="<?= h(URL_SOFAS.$editSofa['photo_url']) ?>" class="upload-preview" style="display:block">
            <?php else: ?>
            <div class="ua-icon"><i class="fas fa-camera"></i></div>
            <div class="ua-text">Сфотографируйте или выберите</div>
            <div class="ua-hint">Это фото показывается в каталоге</div>
            <img class="upload-preview">
            <?php endif; ?>
          </div>
        </div>

        <!-- Video -->
        <div class="col-md-8">
          <label class="form-label">
            <i class="fas fa-video me-1 text-muted"></i>Видео
            <span class="text-muted fw-normal ms-1" style="font-size:.8rem">— MP4, MOV, WEBM до 512 МБ</span>
          </label>

          <?php if (!empty($editSofa['video_url'])): ?>
          <div class="mb-2">
            <video src="<?= h(URL_VIDEOS.$editSofa['video_url']) ?>" controls
                   style="max-width:100%;max-height:220px;border-radius:10px;border:2px solid var(--border);display:block">
            </video>
            <div class="form-text">Загрузите новое видео, чтобы заменить текущее</div>
          </div>
          <?php endif; ?>

          <div class="upload-area" id="videoUploadArea">
            <input type="file" name="video" accept="video/*" id="videoInput">
            <div class="ua-icon" id="videoIcon"><i class="fas fa-video"></i></div>
            <div class="ua-text" id="videoText">
              <?= empty($editSofa['video_url']) ? 'Снимите или выберите видео' : 'Заменить видео' ?>
            </div>
            <div class="ua-hint">На телефоне можно записать видео прямо сейчас</div>
          </div>
          <div id="videoPreview" style="display:none;margin-top:10px">
            <video id="videoEl" controls
                   style="max-width:100%;max-height:220px;border-radius:10px;border:2px solid var(--accent);display:block">
            </video>
            <div class="text-muted small mt-1" id="videoFileName"></div>
          </div>
        </div>

        <div class="col-md-4"><!-- spacer for layout --></div>

        <div class="col-md-8">
          <label class="form-label">Материал</label>
          <textarea name="material" id="materialInput" style="display:none"><?= h($editSofa['material']??'') ?></textarea>
          <div id="materialEditor" class="rich-editor-wrap"></div>
        </div>

        <!-- Colors -->
        <div class="col-12">
          <label class="form-label d-block">
            Доступные цвета
            <span class="text-muted fw-normal ms-1" style="font-size:.8rem">— отметьте все цвета в наличии</span>
          </label>
          <?php if (empty($allColors)): ?>
          <div class="text-muted small"><i class="fas fa-info-circle me-1"></i>Сначала добавьте цвета в разделе <a href="colors.php">Цвета</a></div>
          <?php else: ?>
          <div class="color-check-grid">
            <?php foreach ($allColors as $c):
              $isChecked = in_array($c['id'],$selectedColors);
              $hex = $c['hex_color']??'';
              $cardStyle = colorCardStyle($hex,$isChecked);
              $tickStyle = ($isChecked&&$hex)?"background:{$hex}":'';
            ?>
            <label class="color-check-item <?= $isChecked?'is-checked':'' ?>"
                   data-color="<?= h($hex) ?>" style="<?= $cardStyle ?>">
              <input type="checkbox" name="color_ids[]" value="<?= $c['id'] ?>" <?= $isChecked?'checked':'' ?>>
              <div class="c-tick" style="<?= $tickStyle ?>"><i class="fas fa-check"></i></div>
              <?php if ($c['photo_url']): ?>
              <img src="<?= h(URL_COLORS.$c['photo_url']) ?>" alt="<?= h($c['name_ru']) ?>">
              <?php else: ?>
              <div class="c-ph" <?= ($isChecked&&$hex)?"style=\"background:{$hex}22;color:{$hex}\"":''; ?>>
                <i class="fas fa-palette"></i>
              </div>
              <?php endif; ?>
              <div class="c-name"><?= h($c['name_ru']) ?></div>
            </label>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- ── Color Photos (only in edit mode) ── -->
        <?php if ($editSofa && !empty($selectedColors)): ?>
        <div class="col-12">
          <label class="form-label d-block">
            <i class="fas fa-camera-retro me-1 text-muted"></i>
            Фото дивана по цвету
            <span class="text-muted fw-normal ms-1" style="font-size:.8rem">— на сайте при выборе цвета покажет соответствующее фото</span>
          </label>
          <div class="row g-2">
            <?php foreach ($allColors as $c):
                if (!in_array($c['id'], $selectedColors)) continue;
                $curPhoto = $colorOptionPhotos[$c['id']] ?? null;
            ?>
            <div class="col-6 col-md-4 col-lg-3">
              <div style="border:1.5px solid var(--border);border-radius:10px;padding:12px;background:white">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                  <?php if ($c['hex_color']): ?>
                  <span style="width:14px;height:14px;border-radius:4px;background:<?= h($c['hex_color']) ?>;
                               border:1px solid #dde3ea;flex-shrink:0;display:inline-block"></span>
                  <?php endif; ?>
                  <span style="font-size:.8rem;font-weight:600;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($c['name_ru']) ?></span>
                  <?php if ($c['color_code'] ?? null): ?>
                  <code style="background:#f0f4f8;padding:1px 6px;border-radius:4px;font-size:.7rem;color:#718096">#<?= h($c['color_code']) ?></code>
                  <?php endif; ?>
                </div>
                <?php if ($curPhoto): ?>
                <div style="margin-bottom:8px">
                  <img src="<?= h(URL_SOFA_COLORS . $curPhoto) ?>"
                       style="width:100%;border-radius:8px;object-fit:cover;aspect-ratio:4/3;border:1px solid var(--border)">
                  <div style="font-size:.65rem;color:var(--muted);text-align:center;margin-top:2px">Текущее фото</div>
                </div>
                <?php endif; ?>
                <div class="upload-area" style="padding:10px">
                  <input type="file" name="color_photo_<?= (int)$c['id'] ?>" accept="image/*" capture="environment">
                  <div class="ua-icon" style="font-size:1.4rem"><i class="fas fa-camera"></i></div>
                  <div class="ua-text" style="font-size:.75rem"><?= $curPhoto ? 'Заменить фото' : 'Загрузить фото' ?></div>
                  <img class="upload-preview">
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="col-12">
          <label class="form-label">Дополнительные особенности</label>
          <textarea name="features" id="featuresInput" style="display:none"><?= h($editSofa['features']??'') ?></textarea>
          <div id="featuresEditor" class="rich-editor-wrap"></div>
        </div>

        <!-- ── Characteristics ── -->
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label mb-0">
              <i class="fas fa-list-alt me-1 text-muted"></i>
              Характеристики
              <span class="text-muted fw-normal ms-1" style="font-size:.8rem">— размеры, механизм, гарантия, страна...</span>
            </label>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addCharRow()">
              <i class="fas fa-plus me-1"></i>Добавить
            </button>
          </div>
          <div id="charsContainer">
            <?php foreach ($characteristics as $ch): ?>
            <div class="char-row">
              <input type="text" name="char_names[]"  class="form-control" placeholder="Название" value="<?= h($ch['name']) ?>">
              <input type="text" name="char_values[]" class="form-control" placeholder="Значение"  value="<?= h($ch['value']) ?>">
              <button type="button" class="btn btn-outline-danger btn-sm char-del-btn" onclick="this.closest('.char-row').remove()" title="Удалить">
                <i class="fas fa-times"></i>
              </button>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (empty($characteristics)): ?>
          <div class="text-muted small mt-1" id="charsEmpty" style="padding:6px 0">
            <i class="fas fa-info-circle me-1"></i>Нажмите «Добавить» чтобы внести характеристики
          </div>
          <?php endif; ?>
        </div>

        <!-- ── Sizes ── -->
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label mb-0">
              <i class="fas fa-ruler-combined me-1 text-muted"></i>
              Размеры и цены
              <span class="text-muted fw-normal ms-1" style="font-size:.8rem">— несколько вариантов комплектации</span>
            </label>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addSizeRow()">
              <i class="fas fa-plus me-1"></i>Добавить размер
            </button>
          </div>
          <div id="sizesContainer">
            <?php foreach ($sofaSizes as $i => $sz): ?>
            <div class="size-row" id="srow-pre<?= $i ?>">
              <div class="size-row-top">
                <input type="text" name="size_labels[]" class="form-control"
                       placeholder="Название (напр. 240 см)" value="<?= h($sz['label'] ?? '') ?>">
                <input type="hidden" name="size_default_flags[]"
                       value="<?= $sz['is_default'] ? '1' : '0' ?>" class="size-default-flag">
                <button type="button"
                        class="btn btn-sm size-default-btn <?= $sz['is_default'] ? 'btn-success' : 'btn-outline-secondary' ?>"
                        onclick="setDefaultSize(this)">
                  <?= $sz['is_default'] ? '★ Основной' : '☆ Основной' ?>
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm"
                        onclick="this.closest('.size-row').remove()" title="Удалить размер">
                  <i class="fas fa-times"></i>
                </button>
              </div>
              <div class="size-row-fields">
                <div class="size-field-group">
                  <label class="size-field-label">Длина × Ширина, см</label>
                  <div class="d-flex align-items-center gap-1">
                    <input type="number" name="size_lengths[]" class="form-control form-control-sm"
                           placeholder="240" min="0" value="<?= (int)($sz['size_length'] ?? 0) ?: '' ?>">
                    <span style="flex-shrink:0;color:#718096">×</span>
                    <input type="number" name="size_widths[]" class="form-control form-control-sm"
                           placeholder="105" min="0" value="<?= (int)($sz['size_width'] ?? 0) ?: '' ?>">
                  </div>
                </div>
                <div class="size-field-group">
                  <label class="size-field-label">Размер в развернутом виде, см</label>
                  <div class="d-flex align-items-center gap-1">
                    <input type="number" name="sleep_lengths[]" class="form-control form-control-sm"
                           placeholder="200" min="0" value="<?= (int)($sz['sleep_length'] ?? 0) ?: '' ?>">
                    <span style="flex-shrink:0;color:#718096">×</span>
                    <input type="number" name="sleep_widths[]" class="form-control form-control-sm"
                           placeholder="145" min="0" value="<?= (int)($sz['sleep_width'] ?? 0) ?: '' ?>">
                  </div>
                </div>
                <div class="size-field-group">
                  <label class="size-field-label">Цена, ₸</label>
                  <input type="number" name="size_prices[]" class="form-control form-control-sm"
                         placeholder="260000" min="0" value="<?= (int)($sz['price'] ?? 0) ?: '' ?>">
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (empty($sofaSizes)): ?>
          <div class="text-muted small mt-1" id="sizesEmpty" style="padding:6px 0">
            <i class="fas fa-info-circle me-1"></i>Нажмите «Добавить размер» для управления размерами
          </div>
          <?php endif; ?>
        </div>

        <!-- ── Gallery ── -->
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label mb-0">
              <i class="fas fa-images me-1 text-muted"></i>
              Галерея фотографий
              <span class="text-muted fw-normal ms-1" style="font-size:.8rem">— фото в развёрнутом виде, механизм, детали...</span>
            </label>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addPhotoRow()">
              <i class="fas fa-plus me-1"></i>Добавить фото
            </button>
          </div>

          <?php if ($editSofa && !empty($galleryPhotos)): ?>
          <!-- Existing gallery photos -->
          <div class="gallery-existing mb-3">
            <div class="row g-2">
              <?php foreach ($galleryPhotos as $gp): ?>
              <div class="col-6 col-md-3 col-lg-2">
                <div class="gallery-card">
                  <img src="<?= h(URL_SOFAS.$gp['photo_url']) ?>" class="gallery-thumb">
                  <div class="gallery-label"><?= h($gp['label']??'Без названия') ?></div>
                  <button type="button"
                          class="btn-gallery-del"
                          title="Удалить"
                          onclick="deleteGalleryPhoto(<?= (int)$gp['id'] ?>, <?= (int)$editSofa['id'] ?>)">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <!-- New photo rows (filled by JS) -->
          <div id="photosContainer"></div>
        </div>

        <div class="col-12 pt-2">
          <button type="submit" class="btn btn-accent px-4">
            <i class="fas fa-<?= $editSofa?'save':'plus' ?> me-2"></i>
            <?= $editSofa?'Сохранить изменения':'Добавить диван' ?>
          </button>
          <?php if ($editSofa): ?>
          <a href="sofas.php" class="btn btn-outline-secondary ms-2">Отмена</a>
          <?php endif; ?>
        </div>

      </div>
    </form>
  </div>
</div>

<!-- Delete gallery photo form — OUTSIDE main form to avoid nested form bug -->
<form method="POST" id="deletePhotoForm" style="display:none">
  <input type="hidden" name="action" value="delete_photo">
  <input type="hidden" name="photo_id" id="deletePhotoId" value="">
  <input type="hidden" name="sofa_id" id="deleteSofaId" value="">
</form>

<!-- ── Table ── -->
<div class="card">
  <div class="card-header">
    <h5><i class="fas fa-couch me-2 text-muted"></i>Все диваны</h5>
    <span class="badge bg-secondary"><?= count($sofas) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Фото</th>
          <th>Название</th>
          <th class="hide-mobile">Длина</th>
          <th class="hide-mobile">Цена</th>
          <th>Цвета</th>
          <th class="hide-mobile">Вид</th>
          <th class="hide-mobile">Галерея</th>
          <th class="hide-mobile">Видео</th>
          <th>Действия</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($sofas)): ?>
        <tr><td colspan="7" class="text-center text-muted py-5">
          <i class="fas fa-couch fa-3x mb-3 d-block" style="color:#e2e8f0"></i>
          <div>Диваны ещё не добавлены</div>
        </td></tr>
        <?php else: ?>
        <?php foreach ($sofas as $s):
          $colorNames  = $s['colors_str']   ? explode('||',$s['colors_str'])   : [];
          $colorPhotos = $s['colors_photos'] ? explode('||',$s['colors_photos']): [];
        ?>
        <tr>
          <td>
            <?php if ($s['photo_url']): ?>
            <img src="<?= h(URL_SOFAS.$s['photo_url']) ?>" class="sofa-thumb">
            <?php else: ?>
            <div class="sofa-thumb-ph"><i class="fas fa-image"></i></div>
            <?php endif; ?>
          </td>
          <td class="fw-semibold"><?= h($s['name']) ?></td>
          <td class="text-muted hide-mobile"><?= $s['length_cm']?h($s['length_cm']).' см':'—' ?></td>
          <td class="hide-mobile fw-semibold" style="color:#2d3748">
            <?= $s['price'] ? number_format((int)$s['price'],0,'',' ').' ₸' : '—' ?>
          </td>
          <td>
            <?php if (empty($colorNames)): ?>
            <span class="text-muted small">—</span>
            <?php else: ?>
            <div class="d-flex flex-wrap gap-1">
              <?php foreach ($colorNames as $i=>$cn): ?>
              <span class="d-inline-flex align-items-center gap-1"
                    style="font-size:.72rem;background:#f0f4f8;border-radius:6px;padding:2px 7px 2px 4px">
                <?php if (!empty($colorPhotos[$i])): ?>
                <img src="<?= h(URL_COLORS.$colorPhotos[$i]) ?>"
                     style="width:14px;height:14px;border-radius:3px;object-fit:cover">
                <?php endif; ?>
                <?= h($cn) ?>
              </span>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </td>
          <td class="hide-mobile">
            <?php if ($s['view_name']): ?>
            <span class="badge" style="background:#f0f4f8;color:#4a5568"><?= h($s['view_name']) ?></span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td class="hide-mobile">
            <?php if ($s['photo_count'] > 0): ?>
            <span class="badge" style="background:#e8f5e9;color:#2e7d32">
              <i class="fas fa-images me-1"></i><?= (int)$s['photo_count'] ?>
            </span>
            <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
          </td>
          <td class="hide-mobile">
            <?php if ($s['video_url']): ?>
            <span class="badge" style="background:#e3f2fd;color:#1565c0">
              <i class="fas fa-video"></i>
            </span>
            <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
          </td>
          <td>
            <a href="sofas.php?edit=<?= $s['id'] ?>" class="btn btn-outline-secondary btn-sm me-1">
              <i class="fas fa-edit"></i>
            </a>
            <form method="POST" class="d-inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $s['id'] ?>">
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

<style>
.photo-row {
  display: grid; grid-template-columns: 1fr 1fr; gap: 10px;
  padding: 12px; background: #f8fafc; border-radius: 10px;
  border: 1.5px dashed var(--border); margin-bottom: 8px;
}
.photo-row-preview { position: relative; }
.gallery-existing .gallery-card {
  position: relative; border-radius: 10px; overflow: hidden;
  border: 1.5px solid var(--border); background: white;
}
.gallery-thumb {
  width: 100%; aspect-ratio: 4/3; object-fit: cover; display: block;
}
.gallery-label {
  font-size: 0.7rem; color: #4a5568; padding: 5px 8px;
  background: white; border-top: 1px solid var(--border);
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.btn-gallery-del {
  position: absolute; top: 5px; right: 5px;
  width: 24px; height: 24px; border-radius: 50%;
  background: rgba(0,0,0,.5); border: none; color: white;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.65rem; cursor: pointer; transition: all .18s;
}
.btn-gallery-del:hover { background: #e53e3e; }
@media (max-width: 768px) {
  .photo-row { grid-template-columns: 1fr; }
}
</style>

<script>
function deleteGalleryPhoto(photoId, sofaId) {
  if (!confirm('Удалить фото? Это действие нельзя отменить.')) return;
  document.getElementById('deletePhotoId').value = photoId;
  document.getElementById('deleteSofaId').value = sofaId;
  document.getElementById('deletePhotoForm').submit();
}

// Video preview
(function() {
  var input = document.getElementById('videoInput');
  if (!input) return;
  input.addEventListener('change', function() {
    var file = this.files[0];
    if (!file) return;
    var preview = document.getElementById('videoPreview');
    var el      = document.getElementById('videoEl');
    var fname   = document.getElementById('videoFileName');
    var icon    = document.getElementById('videoIcon');
    var text    = document.getElementById('videoText');
    el.src = URL.createObjectURL(file);
    var mb = (file.size / 1024 / 1024).toFixed(1);
    fname.textContent = file.name + ' (' + mb + ' МБ)';
    preview.style.display = 'block';
    if (icon) icon.style.display = 'none';
    if (text) text.textContent = '✓ Видео выбрано';
  });
})();

var photoLabels = <?= json_encode($photoLabels) ?>;

function buildPhotoRow(idx) {
  var labelOpts = photoLabels.map(function(l) {
    return '<option value="'+l+'">'+l+'</option>';
  }).join('');
  return '<div class="photo-row" id="prow'+idx+'">'
    + '<div>'
    + '<label class="form-label" style="font-size:.8rem">Подпись к фото</label>'
    + '<select name="photo_labels[]" class="form-select form-select-sm mb-2">'
    + '<option value="">— выберите подпись —</option>'
    + labelOpts
    + '</select>'
    + '</div>'
    + '<div>'
    + '<div class="upload-area" style="padding:16px">'
    + '<input type="file" name="photos[]" accept="image/*" capture="environment">'
    + '<div class="ua-icon" style="font-size:1.6rem"><i class="fas fa-camera"></i></div>'
    + '<div class="ua-text" style="font-size:.8rem">Фото</div>'
    + '<img class="upload-preview">'
    + '</div>'
    + '</div>'
    + '<div style="grid-column:1/-1;text-align:right">'
    + '<button type="button" class="btn btn-outline-danger btn-sm" onclick="removePhotoRow('+idx+')">'
    + '<i class="fas fa-times me-1"></i>Убрать</button>'
    + '</div>'
    + '</div>';
}

var rowIdx = 0;

function addPhotoRow() {
  rowIdx++;
  var container = document.getElementById('photosContainer');
  var div = document.createElement('div');
  div.innerHTML = buildPhotoRow(rowIdx);
  container.appendChild(div.firstChild);
  initUploadPreview(container.lastChild);
}

function removePhotoRow(idx) {
  var row = document.getElementById('prow'+idx);
  if (row) row.remove();
}

function initUploadPreview(area) {
  var uploadAreas = [];
  if (area && area.classList && area.classList.contains('upload-area')) {
    uploadAreas = [area];
  } else if (area) {
    uploadAreas = Array.from(area.querySelectorAll('.upload-area'));
  }
  uploadAreas.forEach(function(uploadArea) {
    var input   = uploadArea.querySelector('input[type=file]');
    var preview = uploadArea.querySelector('.upload-preview');
    if (!input || !preview) return;
    input.addEventListener('change', function() {
      if (this.files && this.files[0]) {
        preview.src = URL.createObjectURL(this.files[0]);
        preview.style.display = 'block';
        ['ua-icon','ua-text','ua-hint'].forEach(function(cls) {
          var el = uploadArea.querySelector('.'+cls);
          if (el) el.style.display = 'none';
        });
      }
    });
  });
}

// Init first row
document.addEventListener('DOMContentLoaded', function() {
  var container = document.getElementById('photosContainer');
  container.innerHTML = buildPhotoRow(0);
  initUploadPreview(container.querySelector('.photo-row'));
});
</script>

<!-- ── Sizes JS + CSS ── -->
<style>
.size-row {
  border: 1.5px solid var(--border); border-radius: 10px;
  padding: 14px; margin-bottom: 10px; background: #f8fafc;
}
.size-row-top {
  display: flex; gap: 8px; align-items: center; margin-bottom: 12px; flex-wrap: wrap;
}
.size-row-top input[type=text] { flex: 1; min-width: 160px; }
.size-row-fields {
  display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px;
}
.size-field-group { display: flex; flex-direction: column; }
.size-field-label {
  font-size: .75rem; font-weight: 600; color: #718096; margin-bottom: 4px; display: block;
}
@media (max-width: 768px) {
  .size-row-fields { grid-template-columns: 1fr; }
}
</style>
<script>
function setDefaultSize(btn) {
  document.querySelectorAll('.size-default-flag').forEach(function(f) { f.value = '0'; });
  document.querySelectorAll('.size-default-btn').forEach(function(b) {
    b.className = 'btn btn-outline-secondary btn-sm size-default-btn';
    b.textContent = '☆ Основной';
  });
  btn.closest('.size-row').querySelector('.size-default-flag').value = '1';
  btn.className = 'btn btn-success btn-sm size-default-btn';
  btn.textContent = '★ Основной';
}

var sizeRowIdx = 0;

function buildSizeRow(idx) {
  return '<div class="size-row" id="srow' + idx + '">'
    + '<div class="size-row-top">'
    + '<input type="text" name="size_labels[]" class="form-control" placeholder="Название (напр. 240 см)">'
    + '<input type="hidden" name="size_default_flags[]" value="0" class="size-default-flag">'
    + '<button type="button" class="btn btn-outline-secondary btn-sm size-default-btn" onclick="setDefaultSize(this)">☆ Основной</button>'
    + '<button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest(\'.size-row\').remove()" title="Удалить размер"><i class="fas fa-times"></i></button>'
    + '</div>'
    + '<div class="size-row-fields">'
    + '<div class="size-field-group"><label class="size-field-label">Длина × Ширина, см</label>'
    + '<div class="d-flex align-items-center gap-1">'
    + '<input type="number" name="size_lengths[]" class="form-control form-control-sm" placeholder="240" min="0">'
    + '<span style="flex-shrink:0;color:#718096">×</span>'
    + '<input type="number" name="size_widths[]" class="form-control form-control-sm" placeholder="105" min="0">'
    + '</div></div>'
    + '<div class="size-field-group"><label class="size-field-label">Размер в развернутом виде, см</label>'
    + '<div class="d-flex align-items-center gap-1">'
    + '<input type="number" name="sleep_lengths[]" class="form-control form-control-sm" placeholder="200" min="0">'
    + '<span style="flex-shrink:0;color:#718096">×</span>'
    + '<input type="number" name="sleep_widths[]" class="form-control form-control-sm" placeholder="145" min="0">'
    + '</div></div>'
    + '<div class="size-field-group"><label class="size-field-label">Цена, ₸</label>'
    + '<input type="number" name="size_prices[]" class="form-control form-control-sm" placeholder="260000" min="0">'
    + '</div>'
    + '</div>'
    + '</div>';
}

function addSizeRow() {
  var container = document.getElementById('sizesContainer');
  var empty = document.getElementById('sizesEmpty');
  if (empty) empty.style.display = 'none';
  var div = document.createElement('div');
  div.innerHTML = buildSizeRow(++sizeRowIdx);
  container.appendChild(div.firstChild);
  container.lastChild.querySelector('input[type=text]').focus();
}
</script>

<!-- ── Characteristics JS ── -->
<script>
function addCharRow() {
  var container = document.getElementById('charsContainer');
  var empty     = document.getElementById('charsEmpty');
  if (empty) empty.style.display = 'none';
  var div = document.createElement('div');
  div.className = 'char-row';
  div.innerHTML =
    '<input type="text" name="char_names[]"  class="form-control" placeholder="Например: Глубина сидения">'
    + '<input type="text" name="char_values[]" class="form-control" placeholder="Например: 55 см">'
    + '<button type="button" class="btn btn-outline-danger btn-sm char-del-btn" onclick="this.closest(\'.char-row\').remove()" title="Удалить">'
    + '<i class="fas fa-times"></i></button>';
  container.appendChild(div);
  div.querySelector('input').focus();
}
</script>

<style>
.char-row {
  display: grid; grid-template-columns: 1fr 1fr 38px;
  gap: 8px; margin-bottom: 8px; align-items: center;
}
.char-del-btn { height: 38px; padding: 0; display: flex; align-items: center; justify-content: center; }
@media (max-width: 576px) {
  .char-row { grid-template-columns: 1fr 38px; }
  .char-row input:last-of-type { grid-column: 1; }
}
</style>

<!-- ── Quill Rich Text Editor ── -->
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>

<style>
.rich-editor-wrap .ql-toolbar { border-radius: 8px 8px 0 0; border-color: #dde3ea; background: #f8fafc; }
.rich-editor-wrap .ql-container { border-radius: 0 0 8px 8px; border-color: #dde3ea; font-size: .9rem; font-family: inherit; min-height: 90px; }
.rich-editor-wrap .ql-editor { min-height: 80px; }
.rich-editor-wrap .ql-editor p { margin-bottom: 4px; }
.rich-editor-wrap .ql-snow .ql-picker { color: #4a5568; }
/* Emoji picker popup */
.emoji-popup {
  display: none; position: absolute; z-index: 999;
  background: #fff; border: 1px solid #dde3ea; border-radius: 10px;
  box-shadow: 0 8px 24px rgba(0,0,0,.12); padding: 10px;
  width: 280px; max-height: 220px; overflow-y: auto;
}
.emoji-popup.open { display: block; }
.emoji-popup span {
  display: inline-block; width: 32px; height: 32px; line-height: 32px;
  text-align: center; font-size: 1.2rem; cursor: pointer; border-radius: 6px;
}
.emoji-popup span:hover { background: #f0f4f8; }
.emoji-popup-wrap { position: relative; display: inline-block; }
</style>

<script>
(function() {
  var EMOJIS = [
    '😀','😊','😄','🙂','😉','😍','🤩','😎','🥰','👍','👌','🙌','💪','✅','⭐',
    '🔥','❤️','💛','💚','💙','💜','🎉','🎊','🎁','🏆','💯','✨','🌟','💎','🔑',
    '🏠','🏡','🛋️','🪑','🛏️','🚿','🛁','🪞','🚪','🪟','💡','🔦','🔨','🪛','⚙️',
    '📦','🚚','🛒','🛍️','💳','💰','💸','📞','💬','📩','📝','📋','📅','⏰','🕐',
    '🌿','🌸','🌺','🌻','🍃','🌈','☀️','❄️','🌙','⚡','🔵','🟢','🟡','🟠','🔴',
    '1️⃣','2️⃣','3️⃣','➡️','⬅️','⬆️','⬇️','◀️','▶️','🔹','🔸','▪️','▫️','🔲','🔳'
  ];

  function buildEmojiPopup(id) {
    var div = document.createElement('div');
    div.className = 'emoji-popup';
    div.id = 'ep-' + id;
    EMOJIS.forEach(function(em) {
      var s = document.createElement('span');
      s.textContent = em;
      s.title = em;
      div.appendChild(s);
    });
    return div;
  }

  function initEditor(editorId, inputId, placeholder) {
    var wrap = document.getElementById(editorId);
    if (!wrap) return;

    var toolbarContainer = document.createElement('div');
    toolbarContainer.id = 'toolbar-' + editorId;
    toolbarContainer.innerHTML =
      '<span class="ql-formats">'
      + '<select class="ql-header"><option value="2">Заголовок</option><option value="3">Подзаголовок</option><option selected></option></select>'
      + '</span>'
      + '<span class="ql-formats">'
      + '<button class="ql-bold" title="Жирный"></button>'
      + '<button class="ql-italic" title="Курсив"></button>'
      + '<button class="ql-underline" title="Подчёркнутый"></button>'
      + '<button class="ql-strike" title="Зачёркнутый"></button>'
      + '</span>'
      + '<span class="ql-formats">'
      + '<button class="ql-list" value="ordered" title="Нумерованный список"></button>'
      + '<button class="ql-list" value="bullet" title="Маркированный список"></button>'
      + '</span>'
      + '<span class="ql-formats">'
      + '<button class="ql-blockquote" title="Цитата"></button>'
      + '<button class="ql-clean" title="Очистить форматирование"></button>'
      + '</span>'
      + '<span class="ql-formats emoji-popup-wrap">'
      + '<button type="button" id="emoji-btn-' + editorId + '" title="Вставить эмодзи" style="width:auto;padding:0 6px;font-size:1rem">😊</button>'
      + '</span>';

    wrap.appendChild(toolbarContainer);
    var editorDiv = document.createElement('div');
    wrap.appendChild(editorDiv);

    var quill = new Quill(editorDiv, {
      theme: 'snow',
      placeholder: placeholder || '',
      modules: { toolbar: '#toolbar-' + editorId }
    });

    // Pre-fill with existing content
    var input = document.getElementById(inputId);
    if (input && input.value.trim()) {
      // HTML content (new) or plain text (legacy)
      var content = input.value;
      if (content.indexOf('<') !== -1) {
        quill.root.innerHTML = content;
      } else {
        quill.setText(content);
      }
    }

    // Emoji picker
    var emojiBtn = document.getElementById('emoji-btn-' + editorId);
    var popup = buildEmojiPopup(editorId);
    emojiBtn.parentNode.appendChild(popup);

    emojiBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      document.querySelectorAll('.emoji-popup.open').forEach(function(p) {
        if (p !== popup) p.classList.remove('open');
      });
      popup.classList.toggle('open');
    });

    popup.addEventListener('click', function(e) {
      var em = e.target.textContent;
      if (!em) return;
      var range = quill.getSelection(true);
      quill.insertText(range ? range.index : 0, em);
      popup.classList.remove('open');
    });

    document.addEventListener('click', function() {
      popup.classList.remove('open');
    });

    // Sync to hidden textarea on form submit
    quill._targetInput = input;
    return quill;
  }

  var editors = [];
  document.addEventListener('DOMContentLoaded', function() {
    editors.push(initEditor('materialEditor', 'materialInput', 'Обивка — велюр, каркас — берёза, наполнитель — ППУ'));
    editors.push(initEditor('featuresEditor', 'featuresInput', 'Механизм — еврокнижка, ящик для белья, съёмные чехлы...'));

    // Sync quill → hidden input before form submit
    var form = document.querySelector('form[enctype]');
    if (form) {
      form.addEventListener('submit', function() {
        editors.forEach(function(q) {
          if (q && q._targetInput) {
            var html = q.root.innerHTML;
            q._targetInput.value = (html === '<p><br></p>') ? '' : html;
          }
        });
      });
    }
  });
})();
</script>

<?php require 'includes/footer.php'; ?>
