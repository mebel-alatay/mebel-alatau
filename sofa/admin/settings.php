<?php
require 'config.php';
requireAuth();

// Handle POST save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare("UPDATE site_settings SET svalue = ? WHERE skey = ?");
    foreach ($_POST['settings'] ?? [] as $key => $val) {
        $st->execute([trim($val), $key]);
    }
    setFlash('Настройки сохранены.');
    header('Location: settings.php'); exit;
}

// Load all settings grouped
$rows = db()->query("SELECT skey, svalue, label, grp FROM site_settings ORDER BY grp, skey")->fetchAll();

$grouped = [];
foreach ($rows as $r) {
    $grouped[$r['grp']][] = $r;
}

$groupLabels = [
    'general'  => '🏢 Компания',
    'contacts' => '📞 Контакты',
    'shop'     => '🛒 Магазин',
    'content'  => '📝 Контент сайта',
];

// Multiline fields
$multiline = ['description', 'delivery_info', 'payment_info', 'hero_subtitle'];

$pageTitle  = 'Настройки сайта';
$activePage = 'settings';
$breadcrumb = 'Настройки';
require 'includes/header.php';
?>

<?php $flash = popFlash(); if ($flash): ?>
<div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> mb-4">
  <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
  <?= h($flash['msg']) ?>
</div>
<?php endif; ?>

<form method="POST">
<?php foreach ($grouped as $grp => $fields): ?>
<div class="card mb-4">
  <div class="card-header">
    <h5><?= h($groupLabels[$grp] ?? $grp) ?></h5>
  </div>
  <div class="card-body p-4">
    <div class="row g-3">
      <?php foreach ($fields as $f): ?>
      <div class="col-md-<?= in_array($f['skey'], $multiline) ? '12' : '6' ?>">
        <label class="form-label fw-semibold"><?= h($f['label']) ?></label>
        <?php if (in_array($f['skey'], $multiline)): ?>
        <textarea name="settings[<?= h($f['skey']) ?>]" class="form-control" rows="3"><?= h($f['svalue'] ?? '') ?></textarea>
        <?php else: ?>
        <input type="text" name="settings[<?= h($f['skey']) ?>]"
               class="form-control"
               value="<?= h($f['svalue'] ?? '') ?>">
        <?php endif; ?>
        <?php if (in_array($f['skey'], ['phone_raw','whatsapp'])): ?>
        <div class="form-text text-muted">Только цифры, без пробелов и знаков. Например: 77001234567</div>
        <?php endif; ?>
        <?php if ($f['skey'] === 'instagram'): ?>
        <div class="form-text text-muted">Полная ссылка: https://instagram.com/ваш_аккаунт</div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>

<div class="d-flex gap-3 mb-5">
  <button type="submit" class="btn btn-accent px-5">
    <i class="fas fa-save me-2"></i>Сохранить все настройки
  </button>
  <a href="/" target="_blank" class="btn btn-outline-secondary">
    <i class="fas fa-external-link-alt me-2"></i>Открыть сайт
  </a>
</div>
</form>

<?php require 'includes/footer.php'; ?>
