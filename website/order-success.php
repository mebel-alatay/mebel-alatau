<?php
require 'config.php';

$orderId = (int)($_SESSION['last_order_id'] ?? 0);
if (!$orderId) { redirect('/'); }
unset($_SESSION['last_order_id']);

$pageTitle = 'Заказ принят — Mebel Alatau';
require 'includes/header.php';
?>

<div class="container" style="padding:60px 20px;text-align:center">
  <div class="success-icon">✅</div>
  <h1 style="margin:16px 0 8px">Заказ принят!</h1>
  <p class="success-sub">Номер вашего заказа: <strong>#<?= $orderId ?></strong></p>
  <p style="color:#6b7280;max-width:480px;margin:0 auto 32px">
    Наш менеджер свяжется с вами в ближайшее время для подтверждения заказа и уточнения деталей доставки.
  </p>
  <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
    <a href="/catalog.php" class="btn btn-primary">Продолжить покупки</a>
    <a href="<?= 'https://wa.me/'.setting('whatsapp','77001234567') ?>" target="_blank" rel="noopener" class="btn btn-wa">Написать в WhatsApp</a>
  </div>
  <p style="margin-top:28px;color:#9ca3af;font-size:.9rem">
    📞 <?= setting('phone','+7 (700) 123-45-67') ?> — <?= setting('hours','Пн–Пт 9:00–19:00') ?>
  </p>
</div>

<?php require 'includes/footer.php'; ?>
