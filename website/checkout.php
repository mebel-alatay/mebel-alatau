<?php
require 'config.php';

$items = cartItems();
if (empty($items)) { redirect('/cart.php'); }

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $address = trim($_POST['address'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    if (mb_strlen($name) < 2)    $errors[] = 'Введите имя (минимум 2 символа)';
    if (mb_strlen($phone) < 7)   $errors[] = 'Введите корректный номер телефона';

    if (empty($errors)) {
        $total = cartTotal();
        $st = db()->prepare("INSERT INTO orders (name, phone, address, comment, total) VALUES (?,?,?,?,?)");
        $st->execute([$name, $phone, $address ?: null, $comment ?: null, $total]);
        $orderId = (int)db()->lastInsertId();

        $ins = db()->prepare("INSERT INTO order_items (order_id, product_id, product_name, color_name, price, qty) VALUES (?,?,?,?,?,?)");
        foreach ($items as $item) {
            $ins->execute([$orderId, $item['id'], $item['name'], $item['color_name'] ?: null, $item['price'], $item['qty']]);
        }

        $_SESSION['cart'] = [];
        $_SESSION['last_order_id'] = $orderId;
        redirect('/order-success.php');
    }
}

$total = cartTotal();
$pageTitle = 'Оформление заказа — Mebel Alatau';
require 'includes/header.php';
?>

<div class="container" style="padding-top:32px;padding-bottom:60px">
  <h1 class="page-title">Оформление заказа</h1>

  <?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <?php foreach ($errors as $e): ?><div>⚠️ <?= h($e) ?></div><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="checkout-layout">
    <form class="checkout-form" method="POST">
      <div class="checkout-section">
        <h3>Ваши данные</h3>
        <div class="form-group">
          <label>Имя <span class="req">*</span></label>
          <input type="text" name="name" value="<?= h($_POST['name'] ?? '') ?>"
                 placeholder="Введите ваше имя" required>
        </div>
        <div class="form-group">
          <label>Телефон <span class="req">*</span></label>
          <input type="tel" name="phone" value="<?= h($_POST['phone'] ?? '') ?>"
                 placeholder="+7 (___) ___-__-__" required>
        </div>
        <div class="form-group">
          <label>Адрес доставки</label>
          <input type="text" name="address" value="<?= h($_POST['address'] ?? '') ?>"
                 placeholder="г. Алматы, ул. ..., кв. ...">
        </div>
        <div class="form-group">
          <label>Комментарий</label>
          <textarea name="comment" rows="3" placeholder="Пожелания к заказу..."><?= h($_POST['comment'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="checkout-section">
        <h3>Оплата и доставка</h3>
        <div class="info-block">
          <p>💳 Оплата при получении (наличными или картой)</p>
          <p>🚚 Доставка по Алматы — обсуждается с менеджером</p>
          <p>📞 Наш менеджер свяжется с вами для подтверждения заказа</p>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width:100%">
        Подтвердить заказ
      </button>
    </form>

    <div class="checkout-summary">
      <h3>Ваш заказ</h3>
      <?php foreach ($items as $item): ?>
      <div class="checkout-item">
        <div class="checkout-item-img">
          <?php if ($item['photo']): ?>
          <img src="<?= h(URL_SOFAS . $item['photo']) ?>" alt="">
          <?php else: ?>
          <span><?= $item['category'] === 'chair' ? '🪑' : '🛋️' ?></span>
          <?php endif; ?>
        </div>
        <div class="checkout-item-info">
          <div class="checkout-item-name"><?= h($item['name']) ?></div>
          <?php if ($item['color_name']): ?>
          <div class="checkout-item-color">Цвет: <?= h($item['color_name']) ?></div>
          <?php endif; ?>
          <div class="checkout-item-qty"><?= (int)$item['qty'] ?> шт. × <?= price($item['price']) ?></div>
        </div>
        <div class="checkout-item-total"><?= price($item['price'] * $item['qty']) ?></div>
      </div>
      <?php endforeach; ?>
      <div class="checkout-total">
        <span>Итого</span>
        <strong><?= price($total) ?></strong>
      </div>
    </div>

  </div>
</div>

<?php require 'includes/footer.php'; ?>
