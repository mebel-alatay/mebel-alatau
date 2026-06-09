</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <div class="footer-col">
      <a href="/" class="logo logo--footer">
        <img src="/assets/logo.png" alt="<?= h(setting('company_name','Mebel Alatau')) ?>" class="logo-img">
        <span class="logo-name"><?= h(setting('company_name','Mebel Alatau')) ?></span>
      </a>
      <p class="footer-about"><?= h(setting('description','Производим и продаём мебель в Алматы более 10 лет.')) ?></p>
      <?php $ig = setting('instagram'); if ($ig): ?>
      <a href="<?= h($ig) ?>" target="_blank" rel="noopener" class="footer-social">Instagram</a>
      <?php endif; ?>
    </div>
    <div class="footer-col">
      <h4>Каталог</h4>
      <ul>
        <li><a href="/catalog.php?cat=sofa&view=1">Прямые диваны</a></li>
        <li><a href="/catalog.php?cat=sofa&view=2">Угловые диваны</a></li>
        <li><a href="/catalog.php?cat=chair">Стулья</a></li>
        <li><a href="/catalog.php">Весь каталог</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Контакты</h4>
      <ul>
        <?php $ph = setting('phone'); if ($ph): ?>
        <li><a href="tel:<?= h($ph) ?>"><?= h($ph) ?></a></li>
        <?php endif; ?>
        <?php $wa = setting('whatsapp'); if ($wa): ?>
        <li><a href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp</a></li>
        <?php endif; ?>
        <?php $em = setting('email'); if ($em): ?>
        <li><a href="mailto:<?= h($em) ?>"><?= h($em) ?></a></li>
        <?php endif; ?>
        <?php $addr = setting('address'); if ($addr): ?>
        <li><?= h($addr) ?></li>
        <?php endif; ?>
        <?php $hrs = setting('hours'); if ($hrs): ?>
        <li><?= h($hrs) ?></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container">© <?= date('Y') ?> <?= h(setting('company_name','MebelAlatau')) ?>. Все права защищены.</div>
  </div>
</footer>

<div class="toast" id="toast"></div>
<script src="/assets/script.js"></script>
</body>
</html>
