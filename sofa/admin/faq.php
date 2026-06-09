<?php
require 'config.php';
requireAuth();

$editFaq = null;
$flash   = popFlash();

// ── Handle POST ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare("DELETE FROM faq WHERE id = ?")->execute([$id]);
        setFlash('Вопрос удалён');
        header('Location: faq.php'); exit;
    }

    // save (add / edit)
    $id           = (int)($_POST['id'] ?? 0);
    $product_type = in_array($_POST['product_type'] ?? '', ['all','sofa','chair','table','kitchen','wardrobe'])
                    ? $_POST['product_type'] : 'all';
    $question     = trim($_POST['question'] ?? '');
    $answer       = trim($_POST['answer']   ?? '');
    $category     = trim($_POST['category'] ?? '') ?: null;
    $keywords     = trim($_POST['keywords'] ?? '') ?: null;
    $sort_order   = (int)($_POST['sort_order'] ?? 0);

    if (!$question || !$answer) {
        setFlash('Заполните вопрос и ответ', 'danger');
        header('Location: faq.php' . ($id ? "?edit=$id" : '')); exit;
    }

    if ($id) {
        db()->prepare("UPDATE faq SET product_type=?, question=?, answer=?, category=?, keywords=?, sort_order=? WHERE id=?")
            ->execute([$product_type, $question, $answer, $category, $keywords, $sort_order, $id]);
        setFlash('Вопрос обновлён');
    } else {
        db()->prepare("INSERT INTO faq (product_type, question, answer, category, keywords, sort_order) VALUES (?,?,?,?,?,?)")
            ->execute([$product_type, $question, $answer, $category, $keywords, $sort_order]);
        setFlash('Вопрос добавлен');
    }
    header('Location: faq.php'); exit;
}

// ── Load edit ────────────────────────────────────────────────────
if (isset($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM faq WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editFaq = $stmt->fetch();
}

// ── Filter ───────────────────────────────────────────────────────
$filterType = $_GET['type'] ?? 'all_types';
if ($filterType !== 'all_types') {
    $stmt = db()->prepare("SELECT * FROM faq WHERE product_type = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([$filterType]);
    $faqs = $stmt->fetchAll();
} else {
    $faqs = db()->query("SELECT * FROM faq ORDER BY product_type ASC, sort_order ASC, id ASC")->fetchAll();
}

$pageTitle  = 'FAQ';
$activePage = 'faq';
$breadcrumb = 'Маркетинг / FAQ';
require 'includes/header.php';

$productLabels = [
    'all'      => 'Общие',
    'sofa'     => 'Диваны',
    'chair'    => 'Стулья',
    'table'    => 'Столы',
    'kitchen'  => 'Кухни',
    'wardrobe' => 'Шкафы',
];
$productIcons = [
    'all'      => 'fa-globe',
    'sofa'     => 'fa-couch',
    'chair'    => 'fa-chair',
    'table'    => 'fa-border-all',
    'kitchen'  => 'fa-utensils',
    'wardrobe' => 'fa-door-closed',
];
$productColors = [
    'all'      => '#718096',
    'sofa'     => '#f6a623',
    'chair'    => '#667eea',
    'table'    => '#48bb78',
    'kitchen'  => '#ed8936',
    'wardrobe' => '#9f7aea',
];

// Count by type
$counts = [];
foreach ($productLabels as $type => $label) {
    $st = db()->prepare("SELECT COUNT(*) FROM faq WHERE product_type = ?");
    $st->execute([$type]);
    $counts[$type] = (int)$st->fetchColumn();
}
$totalCount = array_sum($counts);
?>

<?php if ($flash): ?>
<div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show mb-3" role="alert">
  <?= h($flash['msg']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(246,166,35,.15);color:var(--accent)"><i class="fas fa-question-circle"></i></div>
      <div><div class="stat-val"><?= $totalCount ?></div><div class="stat-label">Всего вопросов</div></div>
    </div>
  </div>
  <?php foreach (['sofa','kitchen','all'] as $t): ?>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(0,0,0,.05);color:<?= $productColors[$t] ?>">
        <i class="fas <?= $productIcons[$t] ?>"></i>
      </div>
      <div>
        <div class="stat-val"><?= $counts[$t] ?></div>
        <div class="stat-label"><?= $productLabels[$t] ?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <!-- ── Форма ── -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <h5>
          <?php if ($editFaq): ?>
            <i class="fas fa-edit me-2" style="color:var(--accent)"></i>Редактировать
          <?php else: ?>
            <i class="fas fa-plus me-2" style="color:var(--accent)"></i>Новый вопрос
          <?php endif; ?>
        </h5>
        <?php if ($editFaq): ?>
        <a href="faq.php" class="btn btn-sm btn-outline-secondary">Отмена</a>
        <?php endif; ?>
      </div>
      <div class="card-body p-3">
        <form method="POST" action="faq.php">
          <?php $f = $editFaq ?? []; ?>
          <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">

          <div class="mb-3">
            <label class="form-label">Раздел (тип товара) <span class="text-danger">*</span></label>
            <select name="product_type" class="form-select">
              <?php foreach ($productLabels as $v => $l): ?>
              <option value="<?= $v ?>" <?= (($f['product_type'] ?? 'all') === $v) ? 'selected' : '' ?>>
                <?= $l ?>
              </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">К какому товару относится вопрос</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Вопрос <span class="text-danger">*</span></label>
            <input type="text" name="question" class="form-control"
              value="<?= h($f['question'] ?? '') ?>"
              placeholder="Какой срок изготовления?" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Ответ <span class="text-danger">*</span></label>
            <textarea name="answer" class="form-control" rows="5"
              placeholder="Подробный ответ на вопрос..." required><?= h($f['answer'] ?? '') ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">Категория</label>
            <input type="text" name="category" class="form-control"
              value="<?= h($f['category'] ?? '') ?>"
              placeholder="цены, гарантия, доставка...">
            <div class="form-text">Внутренняя метка для группировки</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Ключевые слова</label>
            <input type="text" name="keywords" class="form-control"
              value="<?= h($f['keywords'] ?? '') ?>"
              placeholder="цена, стоимость, сколько стоит">
            <div class="form-text">Через запятую — для поиска ботом</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Порядок сортировки</label>
            <input type="number" name="sort_order" class="form-control" min="0"
              value="<?= (int)($f['sort_order'] ?? 0) ?>">
            <div class="form-text">Меньше = выше в списке</div>
          </div>

          <button type="submit" class="btn btn-accent w-100">
            <i class="fas fa-save me-1"></i>
            <?= $editFaq ? 'Сохранить изменения' : 'Добавить вопрос' ?>
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- ── Список ── -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header" style="flex-wrap:wrap;gap:8px">
        <h5><i class="fas fa-list me-2" style="color:var(--accent)"></i>Вопросы и ответы</h5>
        <!-- Filter tabs -->
        <div class="d-flex gap-1 flex-wrap">
          <a href="faq.php" class="btn btn-sm <?= $filterType === 'all_types' ? 'btn-accent' : 'btn-outline-secondary' ?>">
            Все <span class="badge bg-white text-dark ms-1"><?= $totalCount ?></span>
          </a>
          <?php foreach ($productLabels as $v => $l): if ($counts[$v] === 0) continue; ?>
          <a href="faq.php?type=<?= $v ?>"
             class="btn btn-sm <?= $filterType === $v ? 'btn-accent' : 'btn-outline-secondary' ?>"
             style="<?= $filterType === $v ? '' : "color:{$productColors[$v]}" ?>">
            <i class="fas <?= $productIcons[$v] ?> me-1"></i><?= $l ?>
            <span class="badge bg-white text-dark ms-1"><?= $counts[$v] ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if (empty($faqs)): ?>
      <div class="card-body text-center text-muted py-5">
        <i class="fas fa-question-circle fa-3x mb-3 d-block" style="color:#cbd5e0"></i>
        Вопросов нет. Добавьте первый!
      </div>
      <?php else: ?>

      <?php
      // Group by product_type for display
      $grouped = [];
      foreach ($faqs as $row) {
          $grouped[$row['product_type']][] = $row;
      }
      ?>

      <div class="p-3" style="display:flex;flex-direction:column;gap:16px">
        <?php foreach ($grouped as $type => $items): ?>
        <div>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;padding-bottom:6px;border-bottom:2px solid var(--border)">
            <i class="fas <?= $productIcons[$type] ?? 'fa-tag' ?>" style="color:<?= $productColors[$type] ?? '#718096' ?>"></i>
            <span style="font-weight:700;font-size:.85rem;color:var(--text)"><?= $productLabels[$type] ?? h($type) ?></span>
            <span class="badge bg-light text-muted"><?= count($items) ?></span>
          </div>

          <?php foreach ($items as $faq): ?>
          <div class="card mb-2" style="border:1px solid var(--border);border-radius:10px;box-shadow:none">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div style="flex:1;min-width:0">
                  <div style="font-weight:600;font-size:.875rem;margin-bottom:4px">
                    <?= h($faq['question']) ?>
                  </div>
                  <div style="font-size:.8rem;color:var(--muted);white-space:pre-line;line-height:1.5">
                    <?= h(mb_strimwidth($faq['answer'], 0, 160, '...')) ?>
                  </div>
                  <div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap">
                    <?php if ($faq['category']): ?>
                    <span class="badge" style="background:#edf2f7;color:#4a5568;font-size:.65rem">
                      <?= h($faq['category']) ?>
                    </span>
                    <?php endif; ?>
                    <?php if ($faq['keywords']): ?>
                    <span style="font-size:.7rem;color:#a0aec0">
                      <i class="fas fa-key me-1"></i><?= h(mb_strimwidth($faq['keywords'], 0, 60, '...')) ?>
                    </span>
                    <?php endif; ?>
                  </div>
                </div>
                <div style="display:flex;gap:4px;flex-shrink:0">
                  <a href="faq.php?edit=<?= $faq['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-pen"></i>
                  </a>
                  <form method="POST" action="faq.php" style="display:inline"
                        onsubmit="return confirm('Удалить этот вопрос?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id"     value="<?= $faq['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                      <i class="fas fa-trash"></i>
                    </button>
                  </form>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
