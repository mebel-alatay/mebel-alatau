<?php
require 'config.php';
if (!empty($_SESSION['admin'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['password'] === ADMIN_PASS) {
        $_SESSION['admin'] = true;
        header('Location: index.php'); exit;
    }
    $error = 'Неверный пароль. Попробуйте ещё раз.';
}
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Вход — Mebel Alatau Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  body {
    background: linear-gradient(135deg, #1a2332 0%, #2d3f55 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Segoe UI', sans-serif;
  }
  .login-wrap { width: 100%; max-width: 420px; padding: 16px; }
  .login-card {
    background: white;
    border-radius: 20px;
    padding: 44px 40px;
    box-shadow: 0 24px 64px rgba(0,0,0,0.35);
  }
  .brand-icon {
    width: 64px; height: 64px; border-radius: 16px;
    background: linear-gradient(135deg, #f6a623, #e88b00);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.8rem; color: white; margin-bottom: 20px;
  }
  .brand-title { font-size: 1.5rem; font-weight: 700; color: #1a2332; }
  .brand-title span { color: #f6a623; }
  .brand-sub { color: #8a9bb0; font-size: 0.875rem; margin-top: 4px; margin-bottom: 32px; }
  .form-label { font-weight: 600; font-size: 0.85rem; color: #4a5568; }
  .form-control {
    border-radius: 10px; padding: 12px 16px; font-size: 0.95rem;
    border: 1.5px solid #e2e8f0;
  }
  .form-control:focus { border-color: #f6a623; box-shadow: 0 0 0 3px rgba(246,166,35,.15); }
  .btn-login {
    background: linear-gradient(135deg, #f6a623, #e88b00);
    border: none; color: white; font-weight: 600; font-size: 1rem;
    padding: 13px; border-radius: 10px; width: 100%;
    transition: all 0.2s; margin-top: 8px;
  }
  .btn-login:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(246,166,35,.4); }
  .alert { border-radius: 10px; border: none; font-size: 0.875rem; }
  .pass-wrap { position: relative; }
  .pass-toggle {
    position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
    background: none; border: none; color: #8a9bb0; cursor: pointer; padding: 0;
  }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="brand-icon"><i class="fas fa-couch"></i></div>
    <div class="brand-title">Mebel <span>Alatau</span></div>
    <div class="brand-sub">Панель управления диванами</div>

    <?php if ($error): ?>
    <div class="alert alert-danger mb-3">
      <i class="fas fa-exclamation-circle me-2"></i><?= h($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-4">
        <label class="form-label">Пароль администратора</label>
        <div class="pass-wrap">
          <input type="password" name="password" id="passInput"
                 class="form-control" placeholder="Введите пароль" autofocus required>
          <button type="button" class="pass-toggle" onclick="togglePass()">
            <i class="fas fa-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn-login">
        <i class="fas fa-sign-in-alt me-2"></i>Войти
      </button>
    </form>
  </div>
</div>
<script>
function togglePass() {
  const input = document.getElementById('passInput');
  const icon  = document.getElementById('eyeIcon');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fas fa-eye';
  }
}
</script>
</body>
</html>
