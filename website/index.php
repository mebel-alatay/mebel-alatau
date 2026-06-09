<?php
require 'config.php';

$featured = db()->query("
    SELECT s.*, v.name AS view_name,
           GROUP_CONCAT(DISTINCT c.hex_color ORDER BY c.id SEPARATOR '||') AS hex_colors
    FROM sofas s
    LEFT JOIN sofa_views v ON v.id = s.view_id
    LEFT JOIN sofa_color_options sco ON sco.sofa_id = s.id
    LEFT JOIN sofa_colors c ON c.id = sco.color_id
    GROUP BY s.id
    ORDER BY s.id DESC
    LIMIT 8
")->fetchAll();

$pageTitle = 'Mebel Alatau — Диваны и стулья в Алматы';
$metaDesc  = 'Качественные диваны и стулья в Алматы. Прямые и угловые диваны собственного производства. Доставка, гарантия 2 года.';
require 'includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-text">
      <span class="hero-tag">Алматы — собственное производство</span>
      <h1>Диваны и стулья<br>для уютного дома</h1>
      <p>Прямые и угловые диваны, обеденные и офисные стулья. Гарантия 2 года, доставка по Алматы.</p>
      <div class="hero-btns">
        <a href="/catalog.php" class="btn btn-primary btn-lg">Перейти в каталог</a>
        <a href="<?= 'https://wa.me/'.setting('whatsapp','77001234567') ?>" target="_blank" rel="noopener" class="btn btn-outline btn-lg">
          WhatsApp
        </a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat"><strong>10+</strong><span>лет на рынке</span></div>
        <div class="hero-stat"><strong>2 года</strong><span>гарантия</span></div>
        <div class="hero-stat"><strong>1 день</strong><span>доставка</span></div>
      </div>
    </div>
    <div class="hero-img">
      <svg viewBox="0 0 520 380" xmlns="http://www.w3.org/2000/svg">
        <rect width="520" height="380" fill="#f5ede4"/>
        <rect x="0" y="290" width="520" height="90" fill="#e8ddd1"/>
        <rect x="0" y="0" width="520" height="290" fill="#fdf8f3"/>
        <rect x="60" y="200" width="380" height="90" rx="12" fill="#8b6540"/>
        <rect x="60" y="165" width="380" height="55" rx="12" fill="#7a5530"/>
        <rect x="80" y="173" width="110" height="47" rx="8" fill="#9e7454"/>
        <rect x="205" y="173" width="110" height="47" rx="8" fill="#9e7454"/>
        <rect x="330" y="173" width="95" height="47" rx="8" fill="#9e7454"/>
        <rect x="44" y="168" width="28" height="122" rx="8" fill="#6a4428"/>
        <rect x="448" y="168" width="28" height="122" rx="8" fill="#6a4428"/>
        <rect x="84" y="283" width="14" height="18" rx="4" fill="#4a2e18"/>
        <rect x="422" y="283" width="14" height="18" rx="4" fill="#4a2e18"/>
        <rect x="170" y="260" width="180" height="12" rx="6" fill="#5a3820"/>
        <rect x="183" y="272" width="14" height="24" rx="3" fill="#4a2e18"/>
        <rect x="323" y="272" width="14" height="24" rx="3" fill="#4a2e18"/>
        <rect x="390" y="220" width="16" height="70" rx="3" fill="#a08050"/>
        <ellipse cx="398" cy="206" rx="34" ry="36" fill="#5a8a3a"/>
        <ellipse cx="378" cy="220" rx="22" ry="24" fill="#4a7a2a"/>
        <rect x="180" y="30" width="140" height="105" rx="6" fill="#d8eef8" stroke="#c0d8e8" stroke-width="2"/>
        <line x1="250" y1="30" x2="250" y2="135" stroke="#c0d8e8" stroke-width="2"/>
        <line x1="180" y1="82" x2="320" y2="82" stroke="#c0d8e8" stroke-width="2"/>
        <rect x="60" y="60" width="8" height="110" fill="#c8a870"/>
        <polygon points="32,60 96,60 84,28 44,28" fill="#f0d888"/>
      </svg>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Наш ассортимент</h2>
      <p>Выбирайте по типу и стилю</p>
    </div>
    <div class="cat-grid">
      <a href="/catalog.php?cat=sofa&view=1" class="cat-card">
        <div class="cat-card-img" style="background:linear-gradient(135deg,#7a5530 0%,#9e7454 100%)">
          <svg viewBox="0 0 200 140" xmlns="http://www.w3.org/2000/svg">
            <rect x="10" y="70" width="180" height="55" rx="8" fill="rgba(255,255,255,.2)"/>
            <rect x="10" y="48" width="180" height="32" rx="8" fill="rgba(255,255,255,.15)"/>
            <rect x="38" y="55" width="55" height="25" rx="5" fill="rgba(255,255,255,.25)"/>
            <rect x="102" y="55" width="55" height="25" rx="5" fill="rgba(255,255,255,.25)"/>
            <rect x="4" y="52" width="16" height="73" rx="5" fill="rgba(255,255,255,.12)"/>
            <rect x="180" y="52" width="16" height="73" rx="5" fill="rgba(255,255,255,.12)"/>
          </svg>
        </div>
        <div class="cat-card-body">
          <h3>Прямые диваны</h3>
          <p>Классика и современность для любой гостиной</p>
          <span class="cat-card-link">Смотреть →</span>
        </div>
      </a>
      <a href="/catalog.php?cat=sofa&view=2" class="cat-card">
        <div class="cat-card-img" style="background:linear-gradient(135deg,#4a5568 0%,#718096 100%)">
          <svg viewBox="0 0 200 140" xmlns="http://www.w3.org/2000/svg">
            <rect x="10" y="55" width="100" height="70" rx="8" fill="rgba(255,255,255,.2)"/>
            <rect x="100" y="90" width="90" height="35" rx="8" fill="rgba(255,255,255,.2)"/>
            <rect x="10" y="40" width="100" height="22" rx="6" fill="rgba(255,255,255,.15)"/>
            <rect x="170" y="60" width="22" height="65" rx="6" fill="rgba(255,255,255,.12)"/>
            <rect x="4" y="44" width="14" height="81" rx="5" fill="rgba(255,255,255,.12)"/>
            <rect x="100" y="85" width="14" height="16" rx="4" fill="rgba(255,255,255,.18)"/>
          </svg>
        </div>
        <div class="cat-card-body">
          <h3>Угловые диваны</h3>
          <p>Максимум комфорта и простора в вашей комнате</p>
          <span class="cat-card-link">Смотреть →</span>
        </div>
      </a>
      <a href="/catalog.php?cat=chair" class="cat-card">
        <div class="cat-card-img" style="background:linear-gradient(135deg,#2d6a4f 0%,#52b788 100%)">
          <svg viewBox="0 0 200 140" xmlns="http://www.w3.org/2000/svg">
            <rect x="65" y="30" width="70" height="45" rx="10" fill="rgba(255,255,255,.22)"/>
            <rect x="65" y="72" width="70" height="30" rx="6" fill="rgba(255,255,255,.18)"/>
            <rect x="78" y="100" width="10" height="35" rx="4" fill="rgba(255,255,255,.18)"/>
            <rect x="112" y="100" width="10" height="35" rx="4" fill="rgba(255,255,255,.18)"/>
            <rect x="60" y="100" width="80" height="8" rx="4" fill="rgba(255,255,255,.2)"/>
            <rect x="58" y="20" width="12" height="60" rx="4" fill="rgba(255,255,255,.15)"/>
          </svg>
        </div>
        <div class="cat-card-body">
          <h3>Стулья</h3>
          <p>Обеденные, офисные и барные стулья</p>
          <span class="cat-card-link">Смотреть →</span>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- FEATURED PRODUCTS -->
<?php if (!empty($featured)): ?>
<section class="section section--gray">
  <div class="container">
    <div class="section-head">
      <h2>Популярные модели</h2>
      <a href="/catalog.php" class="section-head-link">Весь каталог →</a>
    </div>
    <div class="products-grid">
      <?php foreach ($featured as $p): ?>
        <?php include 'includes/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- WHY US -->
<section class="section">
  <div class="container">
    <div class="section-head"><h2>Почему выбирают нас</h2></div>
    <div class="why-grid">
      <div class="why-card">
        <div class="why-icon">🏭</div>
        <h3>Собственное производство</h3>
        <p>Контролируем качество от выбора материала до сборки и упаковки каждого изделия.</p>
      </div>
      <div class="why-card">
        <div class="why-icon">🎨</div>
        <h3>10 цветов на выбор</h3>
        <p>Белый, серый, бежевый, коричневый, синий и другие. Подберём цвет под ваш интерьер.</p>
      </div>
      <div class="why-card">
        <div class="why-icon">🚚</div>
        <h3>Доставка 1 день</h3>
        <p>Быстрая доставка по всей Алматы. Сборка и установка в удобное для вас время.</p>
      </div>
      <div class="why-card">
        <div class="why-icon">✅</div>
        <h3>Гарантия 2 года</h3>
        <p>Даём официальную гарантию на все изделия. Ремонт или замена при производственном браке.</p>
      </div>
    </div>
  </div>
</section>

<!-- CONTACT CTA -->
<section class="section section--brown" id="contact">
  <div class="container cta-inner">
    <div class="cta-text">
      <h2>Остались вопросы?</h2>
      <p>Позвоните или напишите — ответим в течение 5 минут</p>
      <div class="cta-btns">
        <a href="tel:<?= setting('phone','+7 (700) 123-45-67') ?>" class="btn btn-white"><?= setting('phone','+7 (700) 123-45-67') ?></a>
        <a href="<?= 'https://wa.me/'.setting('whatsapp','77001234567') ?>" target="_blank" rel="noopener" class="btn btn-wa">WhatsApp</a>
      </div>
    </div>
    <div class="cta-info">
      <div class="cta-info-item">📍 <?= setting('address','г. Алматы') ?></div>
      <div class="cta-info-item">⏰ <?= setting('hours','Пн–Пт 9:00–19:00') ?></div>
    </div>
  </div>
</section>

<?php require 'includes/footer.php'; ?>
