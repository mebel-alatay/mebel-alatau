<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= h($metaDesc ?? setting('tagline', 'Mebel Alatau — мебель в Алматы')) ?>">
  <title><?= h($pageTitle ?? setting('company_name', 'Mebel Alatau') . ' — Мебель в Алматы') ?></title>
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/favicon-32.png">
  <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
  <link rel="stylesheet" href="/assets/style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
</head>
<body>

<header class="site-header" id="siteHeader">
  <div class="container header-inner">
    <a href="/" class="logo">
      <img src="/assets/logo.png" alt="<?= h(setting('company_name','Mebel Alatau')) ?>" class="logo-img">
      <span class="logo-name"><?= h(setting('company_name','Mebel Alatau')) ?></span>
    </a>

    <nav class="main-nav" id="mainNav">
      <a href="/" class="nav-link">Главная</a>
      <a href="/catalog.php" class="nav-link">Каталог</a>
      <div class="nav-dropdown">
        <span class="nav-link nav-link--drop">Диваны ▾</span>
        <div class="dropdown-menu">
          <a href="/catalog.php?cat=sofa&view=1">Прямые диваны</a>
          <a href="/catalog.php?cat=sofa&view=2">Угловые диваны</a>
        </div>
      </div>
      <a href="/catalog.php?cat=chair" class="nav-link">Стулья</a>
      <a href="/#contact" class="nav-link">Контакты</a>
      <?php $ph = setting('phone'); if ($ph): ?>
      <a href="tel:<?= h($ph) ?>" class="nav-link nav-link--phone"><?= h($ph) ?></a>
      <?php endif; ?>
    </nav>

    <div class="header-actions">
      <a href="/cart.php" class="cart-btn" aria-label="Корзина">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
          <line x1="3" y1="6" x2="21" y2="6"/>
          <path d="M16 10a4 4 0 01-8 0"/>
        </svg>
        <?php $cnt = cartCount(); ?>
        <span class="cart-badge <?= $cnt === 0 ? 'cart-badge--hidden' : '' ?>" id="cartBadge">
          <?= $cnt > 0 ? $cnt : 0 ?>
        </span>
      </a>
      <button class="burger-btn" id="burgerBtn" aria-label="Меню">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>
<div class="mobile-overlay" id="mobileOverlay"></div>

<main class="site-main">
