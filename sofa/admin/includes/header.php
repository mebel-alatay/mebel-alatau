<?php
// expects: $pageTitle (string), $activePage (string), optional $breadcrumb (string)
// activeCategory is derived automatically from activePage
$activeCategory = match($activePage ?? '') {
    'sofas', 'colors', 'views', 'import_colors' => 'sofa',
    'tables'                   => 'tables',
    'settings'                 => 'settings',
    'projects'                 => 'projects',
    default                    => ''
};
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle ?? 'Admin') ?> — Mebel Alatau</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
  --sb: #1a2332;
  --sb2: #243047;
  --accent: #f6a623;
  --accent2: #e88b00;
  --sw: 256px;
  --text: #2d3748;
  --muted: #718096;
  --border: #e2e8f0;
  --bg: #f0f4f8;
}
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: var(--text); }

/* ── Sidebar ── */
.sidebar {
  position: fixed; left: 0; top: 0;
  width: var(--sw); height: 100vh;
  background: var(--sb);
  display: flex; flex-direction: column;
  z-index: 200; overflow: hidden;
}
.sb-brand {
  padding: 22px 20px 18px;
  border-bottom: 1px solid rgba(255,255,255,.07);
  display: flex; align-items: center; gap: 12px;
}
.sb-brand-icon {
  width: 40px; height: 40px; border-radius: 10px;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem; color: white; flex-shrink: 0;
}
.sb-brand-text { font-size: 1.1rem; font-weight: 700; color: white; line-height: 1.2; }
.sb-brand-text span { color: var(--accent); }
.sb-brand-sub { font-size: 0.7rem; color: #5a7090; }

.sb-nav { flex: 1; padding: 14px 0; overflow-y: auto; }
.sb-section {
  padding: 14px 20px 6px;
  font-size: 0.62rem; font-weight: 700;
  color: #3a5070; text-transform: uppercase; letter-spacing: 1.2px;
}
.sb-link {
  display: flex; align-items: center; gap: 11px;
  padding: 10px 20px; color: #6a8aaa;
  text-decoration: none; font-size: 0.875rem;
  border-left: 3px solid transparent;
  transition: all .18s;
}
.sb-link i { width: 18px; text-align: center; }
.sb-link:hover { color: #c0d4e8; background: rgba(255,255,255,.04); }
.sb-link.active {
  color: var(--accent); background: rgba(246,166,35,.1);
  border-left-color: var(--accent); font-weight: 600;
}
.sb-footer {
  padding: 14px 20px;
  border-top: 1px solid rgba(255,255,255,.07);
}
.sb-logout {
  display: flex; align-items: center; gap: 10px;
  color: #5a7090; text-decoration: none; font-size: 0.85rem;
  padding: 8px 12px; border-radius: 8px; transition: all .18s;
}
.sb-logout:hover { color: #fc8181; background: rgba(252,129,129,.08); }

/* ── Main ── */
.main { margin-left: var(--sw); min-height: 100vh; display: flex; flex-direction: column; }
.topbar {
  background: white; padding: 14px 28px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
  position: sticky; top: 0; z-index: 100;
}
.topbar-title { font-size: 1.15rem; font-weight: 700; color: var(--text); margin: 0; }
.topbar-bc { margin: 0; font-size: 0.78rem; }
.topbar-bc .breadcrumb-item a { color: var(--accent); text-decoration: none; }

.content { padding: 26px 28px; flex: 1; }

/* ── Cards ── */
.card { border: none; border-radius: 14px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
.card-header {
  background: white; border-bottom: 1px solid var(--border);
  border-radius: 14px 14px 0 0 !important;
  padding: 16px 22px;
  display: flex; align-items: center; justify-content: space-between;
}
.card-header h5 { margin: 0; font-weight: 700; font-size: 0.95rem; color: var(--text); }

/* ── Stats ── */
.stat-card {
  background: white; border-radius: 14px;
  padding: 22px; display: flex; align-items: center; gap: 16px;
  box-shadow: 0 1px 4px rgba(0,0,0,.08);
}
.stat-icon {
  width: 50px; height: 50px; border-radius: 13px;
  display: flex; align-items: center; justify-content: center; font-size: 1.3rem;
}
.stat-val { font-size: 1.9rem; font-weight: 800; color: var(--text); line-height: 1; }
.stat-label { font-size: 0.75rem; color: var(--muted); margin-top: 3px; }

/* ── Table ── */
.table { margin: 0; }
.table th {
  background: #f7fafc; font-size: 0.72rem; font-weight: 700;
  text-transform: uppercase; letter-spacing: .5px; color: var(--muted);
  border-top: none; padding: 12px 16px;
}
.table td { vertical-align: middle; padding: 12px 16px; }
.table tbody tr:hover { background: #fafbfd; }

/* ── Form ── */
.form-label { font-weight: 600; font-size: 0.82rem; color: #4a5568; }
.form-control, .form-select {
  border-radius: 9px; border: 1.5px solid var(--border); font-size: 0.9rem;
  padding: 10px 14px;
}
.form-control:focus, .form-select:focus {
  border-color: var(--accent); box-shadow: 0 0 0 3px rgba(246,166,35,.15);
}
textarea.form-control { resize: vertical; }

/* ── Upload ── */
.upload-area {
  border: 2px dashed var(--border); border-radius: 10px;
  padding: 20px 16px; text-align: center; cursor: pointer;
  transition: all .2s; position: relative; background: #fafbfd;
}
.upload-area:hover { border-color: var(--accent); background: rgba(246,166,35,.03); }
.upload-area input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
.upload-area .ua-icon { font-size: 1.8rem; color: #cbd5e0; margin-bottom: 6px; }
.upload-area .ua-text { font-size: 0.82rem; color: var(--muted); }
.upload-area .ua-hint { font-size: 0.72rem; color: #a0aec0; margin-top: 3px; }
.upload-preview { max-width: 100px; max-height: 100px; border-radius: 8px; object-fit: cover; display: none; margin: 8px auto 0; border: 2px solid var(--border); }

/* ── Buttons ── */
.btn-accent { background: var(--accent); border-color: var(--accent); color: white; font-weight: 600; }
.btn-accent:hover { background: var(--accent2); border-color: var(--accent2); color: white; }
.btn-sm { font-size: 0.78rem; padding: 5px 11px; border-radius: 7px; }

/* ── Category tabs ── */
.cat-tabs {
  display: flex; gap: 6px; padding: 6px 12px 10px;
}
.cat-tab {
  flex: 1; display: flex; flex-direction: column;
  align-items: center; gap: 4px;
  padding: 8px 4px; border-radius: 9px;
  color: #5a7090; text-decoration: none; font-size: 0.7rem;
  font-weight: 600; text-transform: uppercase; letter-spacing: .4px;
  border: 1.5px solid rgba(255,255,255,.06);
  transition: all .18s;
}
.cat-tab i { font-size: 1rem; }
.cat-tab:hover { color: #9ab4cc; background: rgba(255,255,255,.05); }
.cat-tab.active {
  color: var(--accent); background: rgba(246,166,35,.12);
  border-color: rgba(246,166,35,.3);
}
.sb-sub { padding-left: 28px; font-size: 0.83rem; }
.sb-empty {
  padding: 20px 16px; text-align: center;
  color: #3a5070; font-size: 0.8rem;
}
.sb-empty i { font-size: 1.5rem; margin-bottom: 6px; display: block; }

/* ── Misc ── */
.color-thumb {
  width: 38px; height: 38px; border-radius: 8px;
  object-fit: cover; border: 2px solid var(--border);
}
.color-thumb-ph {
  width: 38px; height: 38px; border-radius: 8px;
  background: #edf2f7; display: flex; align-items: center; justify-content: center;
  color: #cbd5e0; font-size: 1rem;
}
.sofa-thumb {
  width: 56px; height: 44px; border-radius: 8px;
  object-fit: cover; border: 2px solid var(--border);
}
.sofa-thumb-ph {
  width: 56px; height: 44px; border-radius: 8px;
  background: #edf2f7; display: flex; align-items: center; justify-content: center;
  color: #cbd5e0; font-size: 1.2rem;
}
.alert { border-radius: 10px; border: none; font-size: 0.875rem; }
.badge { font-size: 0.7rem; border-radius: 6px; padding: 4px 8px; }

/* ── Color checkbox grid ── */
.color-check-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(74px, 1fr));
  gap: 8px;
}
.color-check-item {
  position: relative; cursor: pointer;
  border: 2px solid #dde3ea; border-radius: 10px;
  padding: 9px 5px 7px; text-align: center;
  transition: all .2s; user-select: none;
  background: #f3f5f7;
  opacity: 0.55;
}
.color-check-item input[type=checkbox] { position: absolute; opacity: 0; width: 0; height: 0; }
.color-check-item img {
  width: 44px; height: 44px; border-radius: 7px;
  object-fit: cover; display: block; margin: 0 auto 5px;
  filter: grayscale(0.4);
  transition: filter .2s;
}
.color-check-item .c-ph {
  width: 44px; height: 44px; border-radius: 7px;
  background: #e2e8f0; display: flex; align-items: center;
  justify-content: center; color: #b0bec5; margin: 0 auto 5px;
}
.color-check-item .c-name { font-size: 0.68rem; color: #8a9bb0; line-height: 1.2; }
.color-check-item .c-tick {
  position: absolute; top: 4px; right: 4px;
  width: 20px; height: 20px; border-radius: 50%;
  background: var(--accent); color: white;
  display: none; align-items: center; justify-content: center;
  font-size: 0.6rem; box-shadow: 0 2px 6px rgba(246,166,35,.45);
}

/* Hover — чуть активнее */
.color-check-item:hover {
  opacity: 0.8;
  border-color: #c0ccd8;
}

/* Выбранный — полностью активный */
.color-check-item.is-checked {
  border-color: var(--accent);
  background: #fff;
  opacity: 1;
  box-shadow: 0 2px 10px rgba(246,166,35,.25);
}
.color-check-item.is-checked img { filter: none; }
.color-check-item.is-checked .c-ph { background: #fff3e0; color: var(--accent); }
.color-check-item.is-checked .c-name { color: #2d3748; font-weight: 600; }
.color-check-item.is-checked .c-tick { display: flex; }

/* CSS :has() для браузеров без JS */
.color-check-item:has(input:checked) {
  border-color: var(--accent); background: #fff;
  opacity: 1; box-shadow: 0 2px 10px rgba(246,166,35,.25);
}
.color-check-item:has(input:checked) img { filter: none; }
.color-check-item:has(input:checked) .c-tick { display: flex; }

.color-check-section { font-size: 0.8rem; color: var(--muted); margin-bottom: 8px; }
@media (max-width: 768px) {
  .color-check-grid { grid-template-columns: repeat(auto-fill, minmax(64px, 1fr)); }
}

/* ── Mobile ── */
.hamburger {
  display: none;
  background: none; border: none; color: var(--text);
  font-size: 1.4rem; padding: 6px 10px; cursor: pointer;
  border-radius: 9px; line-height: 1; margin-right: 8px;
}
.hamburger:hover { background: var(--bg); }

.sb-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.55); z-index: 190;
  backdrop-filter: blur(2px); -webkit-backdrop-filter: blur(2px);
}
.sb-overlay.open { display: block; }

@media (max-width: 768px) {
  .sidebar {
    transform: translateX(-100%);
    transition: transform .28s cubic-bezier(.4,0,.2,1);
    z-index: 300; overflow-y: auto;
    box-shadow: 4px 0 24px rgba(0,0,0,.3);
  }
  .sidebar.open { transform: translateX(0); }
  .main { margin-left: 0; }
  .topbar { padding: 12px 14px; gap: 8px; }
  .topbar-bc { display: none; }
  .topbar-title { font-size: 1rem; }
  .hamburger { display: inline-flex; align-items: center; justify-content: center; }
  .content { padding: 14px; }

  /* Bigger touch targets */
  .sb-link { padding: 13px 20px; font-size: 1rem; }
  .cat-tab { padding: 10px 4px; font-size: 0.72rem; }
  .form-control, .form-select { padding: 13px 14px; font-size: 1rem; }
  .btn { min-height: 46px; font-size: 0.95rem; }
  .btn-sm { min-height: 36px; }

  /* Upload — bigger tap zone, camera-friendly */
  .upload-area { padding: 30px 16px; }
  .upload-area .ua-icon { font-size: 2.8rem; }
  .upload-area .ua-text { font-size: 1rem; }
  .upload-area .ua-hint { font-size: 0.8rem; }
  .upload-preview { max-width: 140px; max-height: 140px; }

  /* Stats: 1 column */
  .row.g-3 > .col-md-4 { flex: 0 0 100%; max-width: 100%; }

  /* Table: hide less important columns */
  .table .hide-mobile { display: none; }
}
</style>
</head>
<body>

<!-- Mobile overlay -->
<div class="sb-overlay" id="sbOverlay"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="sb-brand">
    <div class="sb-brand-icon"><i class="fas fa-couch"></i></div>
    <div>
      <div class="sb-brand-text">Mebel <span>Alatau</span></div>
      <div class="sb-brand-sub">Панель управления</div>
    </div>
  </div>

  <nav class="sb-nav">
    <div class="sb-section">Главная</div>
    <a href="index.php" class="sb-link <?= ($activePage??'')==='dashboard'?'active':'' ?>">
      <i class="fas fa-chart-pie"></i> Дашборд
    </a>
    <a href="projects.php" class="sb-link <?= ($activePage??'')==='projects'?'active':'' ?>">
      <i class="fas fa-users"></i> Проекты клиентов
    </a>

    <div class="sb-section">Каталог</div>

    <!-- Category tabs -->
    <div class="cat-tabs">
      <a href="sofas.php"  class="cat-tab <?= $activeCategory==='sofa'   ?'active':'' ?>" title="Диваны">
        <i class="fas fa-couch"></i><span>Диван</span>
      </a>
      <a href="tables.php" class="cat-tab <?= $activeCategory==='tables' ?'active':'' ?>" title="Столы">
        <i class="fas fa-border-all"></i><span>Столы</span>
      </a>
    </div>

    <!-- Sofa sub-pages -->
    <?php if ($activeCategory === 'sofa'): ?>
    <a href="sofas.php"  class="sb-link sb-sub <?= ($activePage??'')==='sofas' ?'active':'' ?>">
      <i class="fas fa-couch"></i> Диваны
    </a>
    <a href="colors.php" class="sb-link sb-sub <?= ($activePage??'')==='colors'?'active':'' ?>">
      <i class="fas fa-palette"></i> Цвета
    </a>
    <a href="views.php"  class="sb-link sb-sub <?= ($activePage??'')==='views' ?'active':'' ?>">
      <i class="fas fa-shapes"></i> Виды
    </a>
    <a href="import_color_photos.php" class="sb-link sb-sub <?= ($activePage??'')==='import_colors'?'active':'' ?>">
      <i class="fas fa-file-import"></i> Импорт цветов
    </a>
    <?php endif; ?>

    <!-- Tables sub-pages (empty for now) -->
    <?php if ($activeCategory === 'tables'): ?>
    <div class="sb-empty">
      <i class="fas fa-hammer"></i>
      <div>Раздел в разработке</div>
    </div>
    <?php endif; ?>

  </nav>

  <div class="sb-footer">
    <a href="settings.php" class="sb-link <?= ($activePage??'')==='settings'?'active':'' ?>" style="margin-bottom:4px">
      <i class="fas fa-cog"></i> Настройки сайта
    </a>
    <a href="logout.php" class="sb-logout">
      <i class="fas fa-sign-out-alt"></i> Выйти
    </a>
  </div>
</aside>

<!-- Main -->
<div class="main">
  <div class="topbar">
    <div class="d-flex align-items-center">
      <button class="hamburger" id="hamburger" aria-label="Меню">
        <i class="fas fa-bars"></i>
      </button>
      <h1 class="topbar-title"><?= h($pageTitle ?? '') ?></h1>
    </div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb topbar-bc mb-0">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <?php if (!empty($breadcrumb)): ?>
        <li class="breadcrumb-item active"><?= h($breadcrumb) ?></li>
        <?php endif; ?>
      </ol>
    </nav>
  </div>
  <div class="content">
