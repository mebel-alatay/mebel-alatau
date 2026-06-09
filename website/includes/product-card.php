<?php
// Expects $p array with: id, name, photo_url, price, view_name, hex_colors, category
$hexArr = !empty($p['hex_colors']) ? explode('||', $p['hex_colors']) : [];
$hexArr = array_filter(array_unique($hexArr));
?>
<div class="product-card">
  <a href="/product.php?id=<?= (int)$p['id'] ?>" class="product-card__img-wrap">
    <?php if ($p['photo_url']): ?>
    <img src="<?= h(URL_SOFAS . $p['photo_url']) ?>" alt="<?= h($p['name']) ?>" loading="lazy">
    <?php else: ?>
    <div class="product-card__no-img">
      <?= $p['category'] === 'chair' ? '🪑' : '🛋️' ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($p['view_name'])): ?>
    <span class="product-card__badge"><?= h($p['view_name']) ?></span>
    <?php endif; ?>
  </a>
  <div class="product-card__body">
    <a href="/product.php?id=<?= (int)$p['id'] ?>" class="product-card__name"><?= h($p['name']) ?></a>
    <?php if (!empty($hexArr)): ?>
    <div class="product-card__colors">
      <?php foreach (array_slice($hexArr, 0, 8) as $hex): ?>
      <span class="color-dot" style="background:<?= h($hex) ?>" title="<?= h($hex) ?>"></span>
      <?php endforeach; ?>
      <?php if (count($hexArr) > 8): ?>
      <span class="color-dot-more">+<?= count($hexArr) - 8 ?></span>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="product-card__footer">
      <span class="product-card__price">
        <?= $p['price'] ? price((int)$p['price']) : 'Цена по запросу' ?>
      </span>
      <a href="/product.php?id=<?= (int)$p['id'] ?>" class="btn-add-cart">
        В корзину
      </a>
    </div>
  </div>
</div>
