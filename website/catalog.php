<?php
require 'config.php';

$cat    = $_GET['cat']  ?? '';   // 'sofa' | 'chair' | ''
$viewId = (int)($_GET['view'] ?? 0);
$sort   = $_GET['sort'] ?? 'new'; // new | price_asc | price_desc

// Validate
if (!in_array($cat, ['sofa','chair',''], true)) $cat = '';

// Build query conditions
$where  = ['1=1'];
$params = [];

if ($cat !== '') {
    $where[]  = 's.category = ?';
    $params[] = $cat;
}
if ($viewId > 0) {
    $where[]  = 's.view_id = ?';
    $params[] = $viewId;
}

$orderBy = match($sort) {
    'price_asc'  => 's.price ASC',
    'price_desc' => 's.price DESC',
    default      => 's.id DESC'
};

$whereStr = implode(' AND ', $where);

$products = db()->prepare("
    SELECT s.*, v.name AS view_name,
           GROUP_CONCAT(DISTINCT c.hex_color ORDER BY c.id SEPARATOR '||') AS hex_colors
    FROM sofas s
    LEFT JOIN sofa_views v ON v.id = s.view_id
    LEFT JOIN sofa_color_options sco ON sco.sofa_id = s.id
    LEFT JOIN sofa_colors c ON c.id = sco.color_id
    WHERE $whereStr
    GROUP BY s.id
    ORDER BY $orderBy
");
$products->execute($params);
$products = $products->fetchAll();

// Get all views for filter
$allViews = db()->query("SELECT * FROM sofa_views ORDER BY id")->fetchAll();

// Page title
$catLabel = match($cat) {
    'sofa'  => 'Диваны',
    'chair' => 'Стулья',
    default => 'Весь каталог'
};
$viewLabel = '';
if ($viewId > 0) {
    foreach ($allViews as $v) {
        if ((int)$v['id'] === $viewId) { $viewLabel = $v['name']; break; }
    }
}

$pageTitle = ($viewLabel ?: $catLabel) . ' — Mebel Alatau';
$metaDesc  = 'Купить ' . mb_strtolower($catLabel) . ' в Алматы. Доставка, гарантия 2 года.';
require 'includes/header.php';
?>

<div class="catalog-page">
  <div class="container">

    <!-- Breadcrumb -->
    <nav class="breadcrumb">
      <a href="/">Главная</a>
      <span>›</span>
      <?php if ($cat): ?>
        <a href="/catalog.php?cat=<?= h($cat) ?>"><?= h($catLabel) ?></a>
        <?php if ($viewLabel): ?>
        <span>›</span>
        <span><?= h($viewLabel) ?></span>
        <?php endif; ?>
      <?php else: ?>
        <span>Весь каталог</span>
      <?php endif; ?>
    </nav>

    <div class="catalog-layout">

      <!-- Sidebar filters -->
      <aside class="catalog-sidebar">
        <h3 class="sidebar-title">Категории</h3>
        <ul class="sidebar-nav">
          <li>
            <a href="/catalog.php" class="<?= $cat===''?'active':'' ?>">
              Все товары
            </a>
          </li>
          <li>
            <a href="/catalog.php?cat=sofa" class="<?= $cat==='sofa'&&!$viewId?'active':'' ?>">
              🛋️ Диваны
            </a>
            <ul class="sidebar-sub">
              <?php foreach ($allViews as $v):
                if (!in_array($v['id'], [1,2])) continue; ?>
              <li>
                <a href="/catalog.php?cat=sofa&view=<?= $v['id'] ?>"
                   class="<?= ($cat==='sofa'&&$viewId===$v['id'])?'active':'' ?>">
                  <?= h($v['name']) ?>
                </a>
              </li>
              <?php endforeach; ?>
            </ul>
          </li>
          <li>
            <a href="/catalog.php?cat=chair" class="<?= $cat==='chair'?'active':'' ?>">
              🪑 Стулья
            </a>
          </li>
        </ul>

        <h3 class="sidebar-title" style="margin-top:24px">Сортировка</h3>
        <ul class="sidebar-nav">
          <li><a href="?<?= http_build_query(array_merge($_GET,['sort'=>'new'])) ?>"
                 class="<?= $sort==='new'?'active':'' ?>">Сначала новые</a></li>
          <li><a href="?<?= http_build_query(array_merge($_GET,['sort'=>'price_asc'])) ?>"
                 class="<?= $sort==='price_asc'?'active':'' ?>">Цена: по возрастанию</a></li>
          <li><a href="?<?= http_build_query(array_merge($_GET,['sort'=>'price_desc'])) ?>"
                 class="<?= $sort==='price_desc'?'active':'' ?>">Цена: по убыванию</a></li>
        </ul>
      </aside>

      <!-- Products -->
      <div class="catalog-main">
        <div class="catalog-header">
          <h1 class="catalog-title"><?= h($viewLabel ?: $catLabel) ?></h1>
          <span class="catalog-count"><?= count($products) ?> товаров</span>
        </div>

        <!-- Mobile filter toggle -->
        <button class="mobile-filter-btn" id="mobileFilterBtn">
          Фильтры ▾
        </button>

        <?php if (empty($products)): ?>
        <div class="empty-state">
          <div class="empty-state-icon">📦</div>
          <h3>Товары не найдены</h3>
          <p>Попробуйте выбрать другую категорию</p>
          <a href="/catalog.php" class="btn btn-primary">Весь каталог</a>
        </div>
        <?php else: ?>
        <div class="products-grid">
          <?php foreach ($products as $p): ?>
            <?php include 'includes/product-card.php'; ?>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
