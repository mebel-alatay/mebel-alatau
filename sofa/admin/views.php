<?php
require 'config.php';
requireAuth();

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $st = db()->prepare("INSERT INTO sofa_views (name) VALUES (?)");
            $st->execute([$name]);
            setFlash('Вид «' . $name . '» добавлен.');
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare("DELETE FROM sofa_views WHERE id = ?")->execute([$id]);
        setFlash('Вид удалён.', 'danger');
    }

    header('Location: views.php'); exit;
}

$views = db()->query("
  SELECT v.*, COUNT(s.id) AS sofa_count
  FROM sofa_views v
  LEFT JOIN sofas s ON s.view_id = v.id
  GROUP BY v.id
  ORDER BY v.id
")->fetchAll();

$pageTitle  = 'Виды диванов';
$activePage = 'views';
$breadcrumb = 'Виды';
require 'includes/header.php';
?>

<?php $flash = popFlash(); if ($flash): ?>
<div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> mb-4">
  <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
  <?= h($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="row g-4">

  <!-- List -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-shapes me-2 text-muted"></i>Список видов</h5>
        <span class="badge bg-secondary"><?= count($views) ?></span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>#</th>
              <th>Название</th>
              <th>Диванов</th>
              <th>Действия</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($views)): ?>
            <tr><td colspan="4" class="text-center text-muted py-4">
              <i class="fas fa-inbox fa-2x mb-2 d-block"></i>Виды ещё не добавлены
            </td></tr>
            <?php else: ?>
            <?php foreach ($views as $v): ?>
            <tr>
              <td class="text-muted"><?= $v['id'] ?></td>
              <td class="fw-semibold"><?= h($v['name']) ?></td>
              <td>
                <span class="badge bg-light text-dark"><?= (int)$v['sofa_count'] ?> шт.</span>
              </td>
              <td>
                <form method="POST" class="d-inline">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $v['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm btn-delete">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Add form -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-plus-circle me-2" style="color:var(--accent)"></i>Добавить вид</h5>
      </div>
      <div class="card-body p-4">
        <form method="POST">
          <input type="hidden" name="action" value="add">
          <div class="mb-3">
            <label class="form-label">Название вида</label>
            <input type="text" name="name" class="form-control"
                   placeholder="Например: Прямой" required>
            <div class="form-text">Прямой, Угловой, Модульный...</div>
          </div>
          <button type="submit" class="btn btn-accent w-100">
            <i class="fas fa-plus me-2"></i>Добавить
          </button>
        </form>
      </div>
    </div>
  </div>

</div>

<?php require 'includes/footer.php'; ?>
