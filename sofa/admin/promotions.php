<?php
require 'config.php';
requireAuth();

$editPromo = null;
$flash = popFlash();

// ── Handle POST ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare("DELETE FROM promotions WHERE id = ?")->execute([$id]);
        setFlash('Акция удалена');
        header('Location: promotions.php'); exit;
    }

    if ($action === 'toggle_status') {
        $id  = (int)($_POST['id'] ?? 0);
        $new = $_POST['new_status'] ?? 'inactive';
        $new = in_array($new, ['active','inactive']) ? $new : 'inactive';
        db()->prepare("UPDATE promotions SET status = ? WHERE id = ?")->execute([$new, $id]);
        header('Location: promotions.php'); exit;
    }

    // save (add / edit)
    $id           = (int)($_POST['id'] ?? 0);
    $type         = in_array($_POST['type'] ?? '', ['discount','promo','sale','bundle']) ? $_POST['type'] : 'discount';
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '') ?: null;
    $discount_pct = strlen(trim($_POST['discount_percent'] ?? '')) ? (float)$_POST['discount_percent'] : null;
    $discount_amt = strlen(trim($_POST['discount_amount']  ?? '')) ? (float)$_POST['discount_amount']  : null;
    $promo_code   = trim($_POST['promo_code'] ?? '') ?: null;
    $apply_to     = in_array($_POST['apply_to'] ?? '', ['all','category','product']) ? $_POST['apply_to'] : 'all';
    $category     = in_array($_POST['category'] ?? '', ['sofa','chair','table']) ? $_POST['category'] : null;
    $started_at   = trim($_POST['started_at'] ?? '');
    $ended_at     = trim($_POST['ended_at']   ?? '') ?: null;
    $status       = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
    $post_caption = trim($_POST['post_caption'] ?? '') ?: null;
    $banner_url   = trim($_POST['banner_url'] ?? '') ?: null;

    if (!$title || !$started_at) {
        setFlash('Заполните обязательные поля: название и дата начала', 'danger');
        header('Location: promotions.php' . ($id ? "?edit=$id" : '')); exit;
    }

    if ($id) {
        db()->prepare("UPDATE promotions SET type=?, title=?, description=?, discount_percent=?, discount_amount=?,
            promo_code=?, apply_to=?, category=?, started_at=?, ended_at=?, status=?, post_caption=?, banner_url=?
            WHERE id=?")
            ->execute([$type,$title,$description,$discount_pct,$discount_amt,
                       $promo_code,$apply_to,$category,$started_at,$ended_at,$status,$post_caption,$banner_url,$id]);
        setFlash('Акция обновлена');
    } else {
        db()->prepare("INSERT INTO promotions (type,title,description,discount_percent,discount_amount,
            promo_code,apply_to,category,started_at,ended_at,status,post_caption,banner_url)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$type,$title,$description,$discount_pct,$discount_amt,
                       $promo_code,$apply_to,$category,$started_at,$ended_at,$status,$post_caption,$banner_url]);
        setFlash('Акция добавлена');
    }
    header('Location: promotions.php'); exit;
}

// ── Load edit ────────────────────────────────────────────────────
if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM promotions WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editPromo = $stmt->fetch();
}

// ── Load list ────────────────────────────────────────────────────
$promos = db()->query("SELECT * FROM promotions ORDER BY created_at DESC")->fetchAll();

$pageTitle  = 'Скидки и акции';
$activePage = 'promotions';
$breadcrumb = 'Маркетинг / Скидки и акции';
require 'includes/header.php';

$typeLabels = ['discount'=>'Скидка','promo'=>'Промокод','sale'=>'Распродажа','bundle'=>'Комплект'];
$typeColors = ['discount'=>'warning','promo'=>'info','sale'=>'danger','bundle'=>'success'];
$catLabels  = ['sofa'=>'Диван','chair'=>'Стул','table'=>'Стол'];
?>

<?php if ($flash): ?>
<div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show mb-3" role="alert">
  <?= h($flash['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(246,166,35,.15);color:var(--accent)"><i class="fas fa-tags"></i></div>
      <div>
        <div class="stat-val"><?= count($promos) ?></div>
        <div class="stat-label">Всего акций</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(72,187,120,.15);color:#38a169"><i class="fas fa-check-circle"></i></div>
      <div>
        <div class="stat-val"><?= count(array_filter($promos, fn($x) => $x['status'] === 'active')) ?></div>
        <div class="stat-label">Активных</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(102,126,234,.15);color:#667eea"><i class="fas fa-share-alt"></i></div>
      <div>
        <div class="stat-val"><?= count(array_filter($promos, fn($x) => $x['posted_at'] !== null)) ?></div>
        <div class="stat-label">Опубликовано</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- ── Форма ── -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <h5>
          <?php if ($editPromo): ?>
            <i class="fas fa-edit me-2" style="color:var(--accent)"></i>Редактировать
          <?php else: ?>
            <i class="fas fa-plus me-2" style="color:var(--accent)"></i>Новая акция
          <?php endif; ?>
        </h5>
        <?php if ($editPromo): ?>
        <a href="promotions.php" class="btn btn-sm btn-outline-secondary">Отмена</a>
        <?php endif; ?>
      </div>
      <div class="card-body p-3">
        <form method="POST" action="promotions.php">
          <?php $p = $editPromo ?? []; ?>
          <input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">

          <div class="mb-3">
            <label class="form-label">Тип акции <span class="text-danger">*</span></label>
            <select name="type" class="form-select">
              <?php foreach ($typeLabels as $v => $l): ?>
              <option value="<?= $v ?>" <?= (($p['type'] ?? 'discount') === $v) ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Название <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control"
              value="<?= h($p['title'] ?? '') ?>" placeholder="Скидка 10% на диваны" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Описание</label>
            <textarea name="description" class="form-control" rows="2"
              placeholder="Краткое описание для клиентов"><?= h($p['description'] ?? '') ?></textarea>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Скидка %</label>
              <input type="number" name="discount_percent" class="form-control" step="0.01" min="0" max="100"
                value="<?= h($p['discount_percent'] ?? '') ?>" placeholder="10">
            </div>
            <div class="col-6">
              <label class="form-label">Сумма скидки ₸</label>
              <input type="number" name="discount_amount" class="form-control" min="0"
                value="<?= h($p['discount_amount'] ?? '') ?>" placeholder="5000">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Промокод</label>
            <input type="text" name="promo_code" class="form-control"
              value="<?= h($p['promo_code'] ?? '') ?>" placeholder="DIVAN10">
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Применить к</label>
              <select name="apply_to" class="form-select" id="applyToSel">
                <option value="all"      <?= (($p['apply_to'] ?? 'all') === 'all')      ? 'selected' : '' ?>>Всем</option>
                <option value="category" <?= (($p['apply_to'] ?? '') === 'category')    ? 'selected' : '' ?>>Категории</option>
                <option value="product"  <?= (($p['apply_to'] ?? '') === 'product')     ? 'selected' : '' ?>>Товару</option>
              </select>
            </div>
            <div class="col-6" id="catWrap">
              <label class="form-label">Категория</label>
              <select name="category" class="form-select">
                <option value="">— любая —</option>
                <?php foreach ($catLabels as $v => $l): ?>
                <option value="<?= $v ?>" <?= (($p['category'] ?? '') === $v) ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label">Начало <span class="text-danger">*</span></label>
              <input type="datetime-local" name="started_at" class="form-control"
                value="<?= h(isset($p['started_at']) && $p['started_at'] ? date('Y-m-d\TH:i', strtotime($p['started_at'])) : '') ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Окончание <small class="text-muted">(пусто = бессрочно)</small></label>
              <input type="datetime-local" name="ended_at" class="form-control"
                value="<?= h(isset($p['ended_at']) && $p['ended_at'] ? date('Y-m-d\TH:i', strtotime($p['ended_at'])) : '') ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Статус</label>
            <select name="status" class="form-select">
              <option value="active"   <?= (($p['status'] ?? 'active') === 'active')   ? 'selected' : '' ?>>Активна</option>
              <option value="inactive" <?= (($p['status'] ?? '') === 'inactive')        ? 'selected' : '' ?>>Неактивна</option>
            </select>
          </div>

          <hr class="my-3">

          <div class="mb-3">
            <label class="form-label"><i class="fab fa-instagram me-1"></i>Текст поста</label>
            <textarea name="post_caption" class="form-control" rows="3"
              placeholder="Текст для публикации в соцсетях"><?= h($p['post_caption'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">URL баннера</label>
            <input type="url" name="banner_url" class="form-control"
              value="<?= h($p['banner_url'] ?? '') ?>" placeholder="https://...">
          </div>

          <button type="submit" name="action" value="save" class="btn btn-accent w-100">
            <i class="fas fa-save me-1"></i>
            <?= $editPromo ? 'Сохранить изменения' : 'Добавить акцию' ?>
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- ── Список ── -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-list me-2" style="color:var(--accent)"></i>Все акции</h5>
        <span class="badge bg-secondary"><?= count($promos) ?></span>
      </div>
      <?php if (empty($promos)): ?>
      <div class="card-body text-center text-muted py-5">
        <i class="fas fa-tags fa-3x mb-3 d-block" style="color:#cbd5e0"></i>
        Акций пока нет. Добавьте первую!
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>Название</th>
              <th class="hide-mobile">Тип</th>
              <th class="hide-mobile">Скидка</th>
              <th class="hide-mobile">Период</th>
              <th>Статус</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($promos as $promo):
            $isActive  = $promo['status'] === 'active';
            $isExpired = $promo['ended_at'] && strtotime($promo['ended_at']) < time();
          ?>
          <tr class="<?= $isExpired ? 'table-secondary' : '' ?>">
            <td>
              <div style="font-weight:600;font-size:.875rem"><?= h($promo['title']) ?></div>
              <?php if ($promo['promo_code']): ?>
              <code style="font-size:.72rem"><?= h($promo['promo_code']) ?></code>
              <?php endif; ?>
              <?php if ($promo['posted_at']): ?>
              <span class="badge bg-light text-muted" style="font-size:.65rem">
                <i class="fas fa-share-alt me-1"></i>Опубл.
              </span>
              <?php endif; ?>
            </td>
            <td class="hide-mobile">
              <span class="badge bg-<?= $typeColors[$promo['type']] ?? 'secondary' ?>">
                <?= $typeLabels[$promo['type']] ?? h($promo['type']) ?>
              </span>
              <?php if ($promo['category']): ?>
              <div style="font-size:.7rem;color:var(--muted)"><?= $catLabels[$promo['category']] ?? h($promo['category']) ?></div>
              <?php endif; ?>
            </td>
            <td class="hide-mobile" style="font-size:.85rem">
              <?php if ($promo['discount_percent']): ?>
                <span class="text-success fw-bold"><?= $promo['discount_percent'] ?>%</span>
              <?php elseif ($promo['discount_amount']): ?>
                <span class="text-success fw-bold"><?= number_format((float)$promo['discount_amount'], 0, '.', ' ') ?> ₸</span>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
            <td class="hide-mobile" style="font-size:.75rem;color:var(--muted)">
              <?= date('d.m.Y', strtotime($promo['started_at'])) ?>
              <?php if ($promo['ended_at']): ?>
              <br>→ <?= date('d.m.Y', strtotime($promo['ended_at'])) ?>
              <?php if ($isExpired): ?>
              <br><span class="badge bg-danger" style="font-size:.65rem">Истекла</span>
              <?php endif; ?>
              <?php else: ?>
              <br><span style="color:#68d391">бессрочно</span>
              <?php endif; ?>
            </td>
            <td>
              <form method="POST" action="promotions.php" style="display:inline">
                <input type="hidden" name="action"     value="toggle_status">
                <input type="hidden" name="id"         value="<?= $promo['id'] ?>">
                <input type="hidden" name="new_status" value="<?= $isActive ? 'inactive' : 'active' ?>">
                <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-success' : 'btn-outline-secondary' ?>">
                  <i class="fas <?= $isActive ? 'fa-eye' : 'fa-eye-slash' ?>"></i>
                </button>
              </form>
            </td>
            <td style="white-space:nowrap">
              <a href="promotions.php?edit=<?= $promo['id'] ?>" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-pen"></i>
              </a>
              <form method="POST" action="promotions.php" style="display:inline"
                    onsubmit="return confirm('Удалить эту акцию?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id"     value="<?= $promo['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function(){
  const sel  = document.getElementById('applyToSel');
  const wrap = document.getElementById('catWrap');
  function toggle() { wrap.style.opacity = sel.value === 'all' ? '0.4' : '1'; }
  if (sel) { sel.addEventListener('change', toggle); toggle(); }
})();
</script>

<?php require 'includes/footer.php'; ?>
