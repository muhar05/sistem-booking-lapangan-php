<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('user.view');

$pdo = db();
$search = trim((string) ($_GET['q'] ?? ''));
$roleFilter = (int) ($_GET['role_id'] ?? 0);

$roles = $pdo->query('SELECT id, name FROM roles ORDER BY id ASC')->fetchAll();

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($roleFilter > 0) {
    $where[] = 'u.role_id = ?';
    $params[] = $roleFilter;
}

$sql = 'SELECT u.id, u.name, u.email, u.phone, u.created_at, r.name AS role_name
        FROM users u
        INNER JOIN roles r ON r.id = u.role_id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY u.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$currentUserId = (int) current_user()['id'];

$pageTitle = 'Manajemen User';
$pageSubtitle = 'Kelola akun pengguna dan penetapan role akses sistem.';
$pageActionsHtml = has_permission('user.create')
    ? '<a href="' . e(url('/modules/users/create.php')) . '" class="btn btn-primary">Tambah user</a>'
    : '';
$activeMenu = 'users';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="toolbar">
    <form method="get" action="" class="filter-form">
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau email..." aria-label="Cari user">
      <select name="role_id" aria-label="Filter role user">
        <option value="0">Semua role</option>
        <?php foreach ($roles as $r): ?>
          <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $roleFilter ? 'selected' : '' ?>>
            <?= e($r['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
      <?php if ($search !== '' || $roleFilter > 0): ?>
        <a href="<?= e(url('/modules/users/index.php')) ?>" class="btn btn-ghost btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if (empty($users)): ?>
    <div class="empty-state">
      <p>Belum ada data user yang sesuai dengan filter.</p>
    </div>
  <?php else: ?>
    <div tabindex="0" role="region" aria-labelledby="users-table-caption" class="table-wrapper">
      <table class="data-table is-stackable">
        <caption id="users-table-caption">Daftar pengguna sistem (<?= count($users) ?> data)</caption>
        <thead>
          <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>No. HP</th>
            <th>Role</th>
            <th>Terdaftar</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <th><?= e($u['name']) ?></th>
              <td data-label="Email"><?= e($u['email']) ?></td>
              <td data-label="No. HP" class="num-cell"><?= e($u['phone'] ?: '-') ?></td>
              <td data-label="Role"><span class="badge badge-role"><?= e($u['role_name']) ?></span></td>
              <td data-label="Terdaftar" class="num-cell"><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
              <td data-label="Aksi">
                <div class="actions-inline">
                  <?php if (has_permission('user.update')): ?>
                    <a href="<?= e(url('/modules/users/edit.php?id=' . (int) $u['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <?php endif; ?>
                  <?php if (has_permission('user.delete') && (int) $u['id'] !== $currentUserId): ?>
                    <form method="post" action="<?= e(url('/modules/users/delete.php')) ?>" class="inline-form" data-confirm="Hapus user '<?= e($u['name']) ?>'?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
