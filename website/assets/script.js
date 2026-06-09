// ── Burger / Mobile nav ──
(function () {
    var btn     = document.getElementById('burgerBtn');
    var nav     = document.getElementById('mainNav');
    var overlay = document.getElementById('mobileOverlay');
    if (!btn) return;

    function openNav()  { nav.classList.add('open'); overlay.classList.add('open'); btn.classList.add('open'); }
    function closeNav() { nav.classList.remove('open'); overlay.classList.remove('open'); btn.classList.remove('open'); }

    btn.addEventListener('click', function () {
        nav.classList.contains('open') ? closeNav() : openNav();
    });
    overlay.addEventListener('click', closeNav);
    nav.querySelectorAll('a').forEach(function (a) {
        a.addEventListener('click', closeNav);
    });
})();

// ── Sticky header shadow ──
(function () {
    var header = document.getElementById('siteHeader');
    if (!header) return;
    window.addEventListener('scroll', function () {
        header.style.boxShadow = window.scrollY > 4
            ? '0 2px 20px rgba(0,0,0,.10)'
            : '';
    }, { passive: true });
})();

// ── Cart badge update ──
function updateCartBadge(count) {
    var badge = document.getElementById('cartBadge');
    if (!badge) return;
    badge.textContent = count;
    if (count > 0) {
        badge.classList.remove('cart-badge--hidden');
    } else {
        badge.classList.add('cart-badge--hidden');
    }
}

// ── Toast notification ──
function showToast(msg, duration) {
    duration = duration || 2200;
    var toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(function () {
        toast.classList.remove('show');
    }, duration);
}

// ── Mobile catalog filter sidebar toggle ──
(function () {
    var btn = document.getElementById('mobileFilterBtn');
    var sidebar = document.querySelector('.catalog-sidebar');
    if (!btn || !sidebar) return;
    btn.addEventListener('click', function () {
        var open = sidebar.classList.toggle('open');
        btn.textContent = open ? 'Скрыть фильтры ▴' : 'Фильтры ▾';
    });
})();

// ── Add to cart (catalog / product card) ──
document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-add-cart]');
    if (!btn) return;
    var productId = btn.dataset.addCart;
    if (!productId) return;
    e.preventDefault();

    fetch('/cart-api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=add&product_id=' + productId + '&color_id=0&qty=1'
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.ok) {
            updateCartBadge(data.count);
            showToast('Добавлено в корзину!');
        }
    });
});
