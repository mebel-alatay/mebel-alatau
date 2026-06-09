<?php
require 'config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /catalog.php'); exit; }

$product = db()->prepare("
    SELECT s.*, v.name AS view_name
    FROM sofas s
    LEFT JOIN sofa_views v ON v.id = s.view_id
    WHERE s.id = ?
");
$product->execute([$id]);
$product = $product->fetch();
if (!$product) { header('Location: /catalog.php'); exit; }

// Characteristics
$chars = db()->prepare("SELECT name, value FROM sofa_characteristics WHERE sofa_id = ? ORDER BY sort_order, id");
$chars->execute([$id]);
$chars = $chars->fetchAll();

// Sizes
$sizes = db()->prepare("SELECT * FROM sofa_sizes WHERE sofa_id = ? ORDER BY is_default DESC, sort_order, id");
$sizes->execute([$id]);
$sizes = $sizes->fetchAll();

// Gallery photos
$gallery = db()->prepare("SELECT * FROM sofa_photos WHERE sofa_id = ? ORDER BY sort_order, id");
$gallery->execute([$id]);
$gallery = $gallery->fetchAll();

// Colors (including per-sofa color photo)
$colors = db()->prepare("
    SELECT c.*, sco.photo_url AS sofa_color_photo
    FROM sofa_colors c
    JOIN sofa_color_options sco ON sco.color_id = c.id
    WHERE sco.sofa_id = ?
    ORDER BY c.name_ru
");
$colors->execute([$id]);
$colors = $colors->fetchAll();

// Related products (same category, same view if possible)
$related = db()->prepare("
    SELECT s.*, v.name AS view_name,
           GROUP_CONCAT(DISTINCT c.hex_color ORDER BY c.id SEPARATOR '||') AS hex_colors
    FROM sofas s
    LEFT JOIN sofa_views v ON v.id = s.view_id
    LEFT JOIN sofa_color_options sco ON sco.sofa_id = s.id
    LEFT JOIN sofa_colors c ON c.id = sco.color_id
    WHERE s.id != ? AND s.category = ?
    GROUP BY s.id
    ORDER BY (s.view_id = ?) DESC, s.id DESC
    LIMIT 4
");
$related->execute([$id, $product['category'], $product['view_id']]);
$related = $related->fetchAll();

$pageTitle = h($product['name']) . ' — Mebel Alatau';
$metaDesc  = 'Купить ' . $product['name'] . ' в Алматы. Цена ' . ($product['price'] ? price((int)$product['price']) : 'по запросу') . '. Доставка.';

require 'includes/header.php';
?>

<div class="product-page">
<div class="container">

  <!-- Breadcrumb -->
  <nav class="breadcrumb">
    <a href="/">Главная</a>
    <span>›</span>
    <a href="/catalog.php?cat=<?= h($product['category']) ?>">
      <?= $product['category'] === 'chair' ? 'Стулья' : 'Диваны' ?>
    </a>
    <?php if ($product['view_name']): ?>
    <span>›</span>
    <a href="/catalog.php?cat=<?= h($product['category']) ?>&view=<?= (int)$product['view_id'] ?>">
      <?= h($product['view_name']) ?>
    </a>
    <?php endif; ?>
    <span>›</span>
    <span><?= h($product['name']) ?></span>
  </nav>

  <div class="product-layout">

    <!-- LEFT: gallery -->
    <div class="product-gallery">
      <div class="product-main-img" id="mainImgWrap">
        <?php $mainPhoto = $product['photo_url']; ?>
        <?php if ($mainPhoto): ?>
        <img src="<?= h(URL_SOFAS . $mainPhoto) ?>" alt="<?= h($product['name']) ?>" id="mainImg">
        <?php else: ?>
        <div class="product-no-img"><?= $product['category'] === 'chair' ? '🪑' : '🛋️' ?></div>
        <?php endif; ?>
      </div>

      <?php $allPhotos = array_merge(
          $mainPhoto ? [['photo_url' => $mainPhoto, 'label' => 'Главное фото', '_main' => true]] : [],
          $gallery
      ); ?>

      <?php if (count($allPhotos) > 1): ?>
      <div class="product-thumbs">
        <?php foreach ($allPhotos as $i => $ph): ?>
        <img src="<?= h(URL_SOFAS . $ph['photo_url']) ?>"
             alt="<?= h($ph['label'] ?? '') ?>"
             class="product-thumb <?= $i === 0 ? 'active' : '' ?>"
             onclick="setMainImg(this, '<?= h(URL_SOFAS . $ph['photo_url']) ?>')">
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

    </div>

    <!-- RIGHT: info -->
    <div class="product-info">
      <?php if ($product['view_name']): ?>
      <span class="product-badge"><?= h($product['view_name']) ?></span>
      <?php endif; ?>

      <h1 class="product-name"><?= h($product['name']) ?></h1>

      <?php
        // Price: from sofa_sizes default, fallback to sofas.price
        $defaultSize = null;
        foreach ($sizes as $sz) { if ($sz['is_default']) { $defaultSize = $sz; break; } }
        if (!$defaultSize && !empty($sizes)) $defaultSize = $sizes[0];
        $displayPrice = $defaultSize['price'] ?? $product['price'] ?? null;
      ?>
      <div class="product-price" id="productPrice">
        <?= $displayPrice ? price((int)$displayPrice) : '<span class="price-request">Цена по запросу</span>' ?>
      </div>

      <?php if (count($sizes) > 1): ?>
      <div class="product-sizes">
        <div class="product-sizes-label">
          Длина: <strong id="selectedSizeLabel"><?= h($defaultSize['label'] ?? '') ?></strong>
        </div>
        <div class="size-btns">
          <?php foreach ($sizes as $sz): ?>
          <button type="button"
                  class="size-btn <?= ($defaultSize && $sz['id'] == $defaultSize['id']) ? 'active' : '' ?>"
                  data-size-id="<?= (int)$sz['id'] ?>"
                  data-size-label="<?= h($sz['label'] ?? '') ?>"
                  data-size-price="<?= (int)($sz['price'] ?? 0) ?>"
                  onclick="selectSize(this)">
            <?= h($sz['label'] ?? '') ?>
          </button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($product['length_cm']): ?>
      <div class="product-meta">
        <span>📏 Длина: <strong><?= (int)$product['length_cm'] ?> см</strong></span>
      </div>
      <?php endif; ?>

      <!-- Color selection -->
      <?php if (!empty($colors)): ?>
      <div class="product-colors">
        <div class="product-colors-label">
          Цвет: <strong id="selectedColorName"><?= h($colors[0]['name_ru']) ?></strong>
        </div>
        <div class="color-swatches">
          <?php foreach ($colors as $i => $c): ?>
          <button type="button"
                  class="color-swatch <?= $i === 0 ? 'active' : '' ?>"
                  style="background:<?= h($c['hex_color'] ?? '#ccc') ?>"
                  title="<?= h($c['name_ru']) ?>"
                  data-color-id="<?= (int)$c['id'] ?>"
                  data-color-name="<?= h($c['name_ru']) ?>"
                  onclick="selectColor(this)">
            <?php if ($c['photo_url']): ?>
            <img src="<?= h(URL_COLORS . $c['photo_url']) ?>" alt="">
            <?php endif; ?>
          </button>
          <?php endforeach; ?>
        </div>
        <input type="hidden" id="selectedColorId" value="<?= (int)$colors[0]['id'] ?>">
        <input type="hidden" id="selectedColorHex" value="<?= h($colors[0]['hex_color'] ?? '') ?>">
      </div>
      <?php else: ?>
      <input type="hidden" id="selectedColorId" value="0">
      <?php endif; ?>

      <!-- Qty & Add to cart -->
      <div class="product-buy">
        <div class="qty-control">
          <button type="button" onclick="changeQty(-1)">−</button>
          <input type="number" id="qtyInput" value="1" min="1" max="99" readonly>
          <button type="button" onclick="changeQty(1)">+</button>
        </div>
        <button class="btn btn-primary btn-lg btn-add"
                onclick="addToCart(<?= $id ?>)">
          В корзину
        </button>
      </div>

      <a href="<?= 'https://wa.me/'.setting('whatsapp','77001234567') ?>&text=<?= urlencode('Здравствуйте! Интересует ' . $product['name'] . ' (' . ($product['price'] ? price((int)$product['price']) : 'уточнить цену') . ')') ?>"
         target="_blank" rel="noopener"
         class="btn btn-wa btn-lg" style="margin-top:8px;display:flex;align-items:center;justify-content:center;gap:8px">
        💬 Написать в WhatsApp
      </a>

      <!-- Characteristics -->
      <div class="product-tabs">
        <div class="tab-list">
          <button class="tab-btn active" onclick="showTab('chars')">Характеристики</button>
          <?php if ($product['material']): ?>
          <button class="tab-btn" onclick="showTab('material')">Материал</button>
          <?php endif; ?>
          <?php if ($product['features']): ?>
          <button class="tab-btn" onclick="showTab('features')">Особенности</button>
          <?php endif; ?>
        </div>
        <div class="tab-panel active" id="tab-chars">
          <table class="chars-table">
            <?php if ($product['view_name']): ?>
            <tr><td>Тип</td><td><?= h($product['view_name']) ?></td></tr>
            <?php endif; ?>

            <?php if (!empty($sizes)): ?>
            <tbody id="sizeCharsBody">
              <?php $sz = $defaultSize; if ($sz): ?>
              <?php if ($sz['size_length'] && $sz['size_width']): ?>
              <tr><td>Длина × ширина</td><td><?= (int)$sz['size_length'] ?> × <?= (int)$sz['size_width'] ?> см</td></tr>
              <?php elseif ($sz['length_cm']): ?>
              <tr><td>Длина</td><td><?= (int)$sz['length_cm'] ?> см</td></tr>
              <?php endif; ?>
              <?php if ($sz['sleep_length'] && $sz['sleep_width']): ?>
              <tr><td>Размер в развернутом виде</td><td><?= (int)$sz['sleep_length'] ?> × <?= (int)$sz['sleep_width'] ?> см</td></tr>
              <?php endif; ?>
              <?php if ($sz['price']): ?>
              <tr><td>Цена</td><td><?= price((int)$sz['price']) ?></td></tr>
              <?php endif; ?>
              <?php endif; ?>
            </tbody>
            <?php elseif ($product['length_cm']): ?>
            <tr><td>Длина</td><td><?= (int)$product['length_cm'] ?> см</td></tr>
            <?php endif; ?>

            <?php if (!empty($colors)): ?>
            <tr><td>Цветов в наличии</td><td><?= count($colors) ?></td></tr>
            <?php endif; ?>
            <?php if ($product['mechanism']): ?>
            <tr><td>Механизм</td><td><?= h($product['mechanism']) ?></td></tr>
            <?php endif; ?>
            <?php if ($product['fabric']): ?>
            <tr><td>Обивка</td><td><?= h($product['fabric']) ?></td></tr>
            <?php endif; ?>
            <?php if ($product['warranty']): ?>
            <tr><td>Гарантия</td><td><?= h($product['warranty']) ?></td></tr>
            <?php endif; ?>
            <?php foreach ($chars as $ch): ?>
            <tr><td><?= h($ch['name']) ?></td><td><?= h($ch['value']) ?></td></tr>
            <?php endforeach; ?>
          </table>
        </div>
        <?php if ($product['material']): ?>
        <div class="tab-panel" id="tab-material">
          <div class="rich-content"><?= strip_tags($product['material'], '<p><br><strong><em><u><s><h2><h3><ol><ul><li><blockquote><span>') ?></div>
        </div>
        <?php endif; ?>
        <?php if ($product['features']): ?>
        <div class="tab-panel" id="tab-features">
          <div class="rich-content"><?= strip_tags($product['features'], '<p><br><strong><em><u><s><h2><h3><ol><ul><li><blockquote><span>') ?></div>
        </div>
        <?php endif; ?>
      </div>

    </div>

    <?php if ($product['video_url']): ?>
    <div class="product-video-wrap">
      <video src="<?= h(URL_VIDEOS . $product['video_url']) ?>"
             controls preload="metadata"
             style="width:100%;border-radius:12px;border:2px solid #e0d8cf">
      </video>
    </div>
    <?php endif; ?>

  </div>

  <!-- Related products -->
  <?php if (!empty($related)): ?>
  <div class="section" style="padding:40px 0 0">
    <div class="section-head">
      <h2>Похожие товары</h2>
    </div>
    <div class="products-grid">
      <?php foreach ($related as $p): ?>
        <?php include 'includes/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</div>
</div>

<script>
// All sizes data for dynamic characteristics update
var allSizesData = <?= json_encode(array_values($sizes)) ?>;

// Map: color_id → URL of sofa photo for that color
var colorPhotoMap = <?= json_encode(
    array_reduce($colors, function ($carry, $c) {
        if (!empty($c['sofa_color_photo'])) {
            $carry[(string)$c['id']] = URL_SOFA_COLORS . $c['sofa_color_photo'];
        }
        return $carry;
    }, [])
) ?>;
var defaultMainSrc = '<?= $mainPhoto ? h(URL_SOFAS . $mainPhoto) : '' ?>';

function setMainImg(thumb, src) {
    document.getElementById('mainImg') && (document.getElementById('mainImg').src = src);
    document.querySelectorAll('.product-thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
}
function selectColor(btn) {
    document.querySelectorAll('.color-swatch').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('selectedColorId').value = btn.dataset.colorId;
    document.getElementById('selectedColorHex') && (document.getElementById('selectedColorHex').value = btn.dataset.colorHex || '');
    document.getElementById('selectedColorName').textContent = btn.dataset.colorName;
    // Change main photo based on selected color
    var imgEl = document.getElementById('mainImg');
    if (imgEl) {
        var src = colorPhotoMap[btn.dataset.colorId] || defaultMainSrc;
        if (src) imgEl.src = src;
    }
}
// On page load: show "В интерьере" photo if available, else first color photo
(function () {
    var thumbs = document.querySelectorAll('.product-thumb');
    var interior = Array.from(thumbs).find(function(t) {
        return t.alt && t.alt.indexOf('интерьере') !== -1;
    });
    if (interior) {
        setMainImg(interior, interior.src);
        return;
    }
    var first = document.querySelector('.color-swatch.active');
    if (first) {
        var imgEl = document.getElementById('mainImg');
        var src = colorPhotoMap[first.dataset.colorId] || defaultMainSrc;
        if (imgEl && src) imgEl.src = src;
    }
})();
function selectSize(btn) {
    document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    var label = btn.dataset.sizeLabel;
    var labelEl = document.getElementById('selectedSizeLabel');
    if (labelEl) labelEl.textContent = label;
    // Update price
    var p = parseInt(btn.dataset.sizePrice) || 0;
    var priceEl = document.getElementById('productPrice');
    if (priceEl) {
        priceEl.innerHTML = p > 0
            ? p.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₸'
            : '<span class="price-request">Цена по запросу</span>';
    }
    // Update characteristics table
    var body = document.getElementById('sizeCharsBody');
    if (!body || !allSizesData.length) return;
    var sizeId = parseInt(btn.dataset.sizeId);
    var sz = allSizesData.find(function(s) { return parseInt(s.id) === sizeId; });
    if (!sz) return;
    var rows = '';
    if (sz.size_length && sz.size_width) {
        rows += '<tr><td>Длина × ширина</td><td>' + sz.size_length + ' × ' + sz.size_width + ' см</td></tr>';
    } else if (sz.length_cm) {
        rows += '<tr><td>Длина</td><td>' + sz.length_cm + ' см</td></tr>';
    }
    if (sz.sleep_length && sz.sleep_width) {
        rows += '<tr><td>Размер в развернутом виде</td><td>' + sz.sleep_length + ' × ' + sz.sleep_width + ' см</td></tr>';
    }
    if (sz.price) {
        rows += '<tr><td>Цена</td><td>' + parseInt(sz.price).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₸</td></tr>';
    }
    body.innerHTML = rows;
}
function changeQty(delta) {
    var inp = document.getElementById('qtyInput');
    var v = Math.max(1, Math.min(99, parseInt(inp.value) + delta));
    inp.value = v;
}
function showTab(name) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    event.target.classList.add('active');
}
function addToCart(productId) {
    var colorId   = parseInt(document.getElementById('selectedColorId').value) || 0;
    var colorName = document.getElementById('selectedColorName')?.textContent || '';
    var qty       = parseInt(document.getElementById('qtyInput').value) || 1;
    var btn       = document.querySelector('.btn-add');
    btn.disabled  = true;
    btn.textContent = '...';

    fetch('/cart-api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=add&product_id=' + productId + '&color_id=' + colorId
            + '&color_name=' + encodeURIComponent(colorName) + '&qty=' + qty
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.textContent = 'В корзину';
        if (data.ok) {
            updateCartBadge(data.count);
            showToast('Добавлено в корзину!');
        }
    })
    .catch(() => { btn.disabled = false; btn.textContent = 'В корзину'; });
}
</script>

<?php require 'includes/footer.php'; ?>
