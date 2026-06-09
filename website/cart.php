<?php
require 'config.php';

$items = cartItems();
$total = cartTotal();

$pageTitle = 'Корзина — Mebel Alatau';
require 'includes/header.php';
?>

<div class="container" style="padding-top:32px;padding-bottom:60px">
  <h1 class="page-title">Корзина</h1>

  <?php if (empty($items)): ?>
  <div class="empty-state" style="margin-top:40px">
    <div class="empty-state-icon">🛒</div>
    <h3>Корзина пуста</h3>
    <p>Перейдите в каталог и добавьте товары</p>
    <a href="/catalog.php" class="btn btn-primary">Перейти в каталог</a>
  </div>

  <?php else: ?>
  <div class="cart-layout">
    <div class="cart-items">
      <?php foreach ($items as $key => $item): ?>
      <div class="cart-item" id="ci-<?= h($key) ?>">
        <a href="/product.php?id=<?= (int)$item['id'] ?>" class="cart-item-img">
          <?php if ($item['photo']): ?>
          <img src="<?= h(URL_SOFAS . $item['photo']) ?>" alt="<?= h($item['name']) ?>">
          <?php else: ?>
          <div class="cart-item-no-img"><?= $item['category'] === 'chair' ? '🪑' : '🛋️' ?></div>
          <?php endif; ?>
        </a>
        <div class="cart-item-info">
          <a href="/product.php?id=<?= (int)$item['id'] ?>" class="cart-item-name">
            <?= h($item['name']) ?>
          </a>
          <?php if ($item['color_name']): ?>
          <div class="cart-item-color">Цвет: <?= h($item['color_name']) ?></div>
          <?php endif; ?>
          <div class="cart-item-price"><?= price($item['price']) ?> / шт.</div>
        </div>
        <div class="cart-item-controls">
          <div class="qty-control">
            <button type="button" onclick="cartUpdate('<?= h($key) ?>', -1)">−</button>
            <input type="number" value="<?= (int)$item['qty'] ?>" min="1" max="99"
                   id="qty-<?= h($key) ?>" onchange="cartUpdateAbs('<?= h($key) ?>', this.value)" readonly>
            <button type="button" onclick="cartUpdate('<?= h($key) ?>', 1)">+</button>
          </div>
          <div class="cart-item-subtotal">
            <?= price($item['price'] * $item['qty']) ?>
          </div>
          <button class="cart-item-remove" onclick="cartRemove('<?= h($key) ?>')" title="Удалить">✕</button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="cart-summary">
      <h3>Итого</h3>
      <div class="cart-summary-row">
        <span>Товаров</span>
        <span id="summaryCount"><?= cartCount() ?> шт.</span>
      </div>
      <div class="cart-summary-row cart-summary-row--total">
        <span>Сумма</span>
        <span id="summaryTotal"><?= price($total) ?></span>
      </div>
      <a href="/checkout.php" class="btn btn-primary btn-lg" style="width:100%;margin-top:16px;text-align:center;display:block">
        Оформить заказ
      </a>
      <a href="/catalog.php" class="btn btn-outline" style="width:100%;margin-top:10px;text-align:center;display:block">
        Продолжить покупки
      </a>
      <button onclick="cartClear()" class="cart-clear-btn">
        Очистить корзину
      </button>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function cartUpdate(key, delta) {
    var inp = document.getElementById('qty-' + key);
    var newQty = Math.max(1, Math.min(99, parseInt(inp.value) + delta));
    cartUpdateAbs(key, newQty);
}
function cartUpdateAbs(key, qty) {
    qty = Math.max(1, Math.min(99, parseInt(qty)));
    document.getElementById('qty-' + key).value = qty;
    fetch('/cart-api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=update&key=' + encodeURIComponent(key) + '&qty=' + qty
    })
    .then(r => r.json())
    .then(data => {
        updateCartBadge(data.count);
        document.getElementById('summaryCount').textContent = data.count + ' шт.';
        document.getElementById('summaryTotal').textContent = formatPrice(data.total);
    });
}
function cartRemove(key) {
    fetch('/cart-api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=remove&key=' + encodeURIComponent(key)
    })
    .then(r => r.json())
    .then(data => {
        var el = document.getElementById('ci-' + key);
        if (el) el.remove();
        updateCartBadge(data.count);
        document.getElementById('summaryCount').textContent = data.count + ' шт.';
        document.getElementById('summaryTotal').textContent = formatPrice(data.total);
        if (data.count === 0) location.reload();
    });
}
function cartClear() {
    if (!confirm('Очистить всю корзину?')) return;
    fetch('/cart-api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=clear'
    })
    .then(() => location.reload());
}
function formatPrice(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' ₸';
}
</script>

<?php require 'includes/footer.php'; ?>
