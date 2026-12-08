<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('rbac.manage');

$pdo = db();
$roleId = (int) ($_GET['role_id'] ?? 0);

$roleStmt = $pdo->prepare('SELECT * FROM roles WHERE id = ? LIMIT 1');
$roleStmt->execute([$roleId]);
$role = $roleStmt->fetch();

if (!$role) {
    set_flash('error', 'Role tidak ditemukan.');
    redirect('/modules/rbac/index.php');
}

$allPermissions = $pdo->query('SELECT * FROM permissions ORDER BY id ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selectedIds = $_POST['permissions'] ?? [];
    if (!is_array($selectedIds)) {
        $selectedIds = [];
    }

    $validPermIds = array_map(static fn($p) => (int) $p['id'], $allPermissions);
    $cleanIds = array_values(array_unique(array_intersect(
        array_map('intval', $selectedIds),
        $validPermIds
    )));

    // Proteksi: Role admin wajib selalu mempertahankan permission rbac.manage & dashboard.view
    if ($role['slug'] === 'admin') {
        foreach ($allPermissions as $p) {
            if (in_array($p['slug'], ['rbac.manage', 'dashboard.view'], true) && !in_array((int) $p['id'], $cleanIds, true)) {
                $cleanIds[] = (int) $p['id'];
            }
        }
    }

    $pdo->beginTransaction();
    try {
        $del = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?');
        $del->execute([$roleId]);

        if (!empty($cleanIds)) {
            $ins = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            foreach ($cleanIds as $permId) {
                $ins->execute([$roleId, $permId]);
            }
        }
        $pdo->commit();
        set_flash('success', 'Hak akses untuk role ' . $role['name'] . ' berhasil diperbarui.');
        redirect('/modules/rbac/index.php');
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Gagal menyimpan perubahan hak akses.');
        redirect('/modules/rbac/permissions.php?role_id=' . $roleId);
    }
}

$currentStmt = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id = ?');
$currentStmt->execute([$roleId]);
$assignedIds = array_map('intval', $currentStmt->fetchAll(PDO::FETCH_COLUMN));

$grouped = [];
foreach ($allPermissions as $p) {
    $grouped[$p['module']][] = $p;
}

$pageTitle = 'Atur Hak Akses RBAC';
$activeMenu = 'rbac';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Atur Hak Akses: <?= e($role['name']) ?></h2>
      <p class="muted" style="margin:0.2rem 0 0;font-size:0.88rem;"><?= e($role['description'] ?: 'Centang permission yang diizinkan untuk role ini.') ?></p>
    </div>
    <a href="<?= e(url('/modules/rbac/index.php')) ?>" class="btn btn-secondary btn-sm">Kembali</a>
  </div>

  <?php if ($role['slug'] === 'admin'): ?>
    <div class="alert alert-success" role="note">
      <i data-lucide="shield-check" class="icon icon-md alert-icon" aria-hidden="true"></i>
      <span>Role <strong>Admin</strong> otomatis mempertahankan akses <strong>Lihat Dashboard</strong> dan <strong>Kelola Role &amp; Hak Akses</strong> agar kontrol sistem tetap aman.</span>
    </div>
  <?php endif; ?>

  <form method="post" action="">
    <?= csrf_field() ?>

    <?php foreach ($grouped as $moduleName => $perms): ?>
      <div class="perm-group">
        <h3 class="perm-group-title">Modul <?= e($moduleName) ?></h3>
        <div class="perm-list">
          <?php foreach ($perms as $p): ?>
            <?php
              $checked = in_array((int) $p['id'], $assignedIds, true);
              $locked = $role['slug'] === 'admin' && in_array($p['slug'], ['rbac.manage', 'dashboard.view'], true);
            ?>
            <label class="perm-option">
              <input
                type="checkbox"
                name="permissions[]"
                value="<?= (int) $p['id'] ?>"
                <?= $checked ? 'checked' : '' ?>
                <?= $locked ? 'checked onclick="return false;"' : '' ?>
              >
              <span><?= e($p['name']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Simpan Hak Akses</button>
      <a href="<?= e(url('/modules/rbac/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
