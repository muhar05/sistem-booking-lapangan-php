<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('rbac.manage');

$pdo = db();

$roles = $pdo->query(
    'SELECT r.*,
            (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count,
            (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS perm_count
     FROM roles r
     ORDER BY r.id ASC'
)->fetchAll();

$permissions = $pdo->query('SELECT * FROM permissions ORDER BY id ASC')->fetchAll();
$rpRows = $pdo->query('SELECT role_id, permission_id FROM role_permissions')->fetchAll();

$matrix = [];
foreach ($rpRows as $rp) {
    $matrix[(int) $rp['role_id']][(int) $rp['permission_id']] = true;
}

$pageTitle = 'Manajemen RBAC';
$pageSubtitle = 'Atur daftar role pengguna dan matriks hak akses (Role-Based Access Control) secara dinamis.';
$pageActionsHtml = '<a href="' . e(url('/modules/rbac/role_form.php')) . '" class="btn btn-primary">Tambah role</a>';
$activeMenu = 'rbac';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar role pengguna</h2>
  </div>

  <div tabindex="0" role="region" aria-labelledby="roles-table-caption" class="table-wrapper">
    <table class="data-table is-stackable">
      <caption id="roles-table-caption">Role aktif pada sistem ArenaBook (<?= count($roles) ?> role)</caption>
      <thead>
        <tr>
          <th>Nama Role</th>
          <th>Slug</th>
          <th>Deskripsi</th>
          <th>User</th>
          <th>Permission</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($roles as $r): ?>
          <?php $isCore = in_array($r['slug'], CORE_ROLE_SLUGS, true); ?>
          <tr>
            <th>
              <?= e($r['name']) ?>
              <?php if ($isCore): ?>
                <span class="badge badge-neutral" style="margin-left:0.35rem;">Default</span>
              <?php endif; ?>
            </th>
            <td data-label="Slug"><code><?= e($r['slug']) ?></code></td>
            <td data-label="Deskripsi"><?= e($r['description'] ?: '-') ?></td>
            <td data-label="User"><?= (int) $r['user_count'] ?></td>
            <td data-label="Permission"><?= (int) $r['perm_count'] ?> / <?= count($permissions) ?></td>
            <td data-label="Aksi">
              <div class="actions-inline">
                <a href="<?= e(url('/modules/rbac/permissions.php?role_id=' . (int) $r['id'])) ?>" class="btn btn-primary btn-sm">Atur Hak Akses</a>
                <a href="<?= e(url('/modules/rbac/role_form.php?id=' . (int) $r['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                <?php if (!$isCore): ?>
                  <form method="post" action="<?= e(url('/modules/rbac/role_delete.php')) ?>" class="inline-form" data-confirm="Hapus role '<?= e($r['name']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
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
</section>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Matriks Hak Akses (Role &times; Permission)</h2>
      <p class="card-desc">Ringkasan visual hak akses setiap role. Klik "Atur Hak Akses" di atas untuk mengubah izin per role.</p>
    </div>
  </div>

  <div tabindex="0" role="region" aria-labelledby="matrix-table-caption" class="table-wrapper">
    <table class="data-table">
      <caption id="matrix-table-caption">Ringkasan matriks otorisasi RBAC seluruh role</caption>
      <thead>
        <tr>
          <th>Modul</th>
          <th>Hak akses</th>
          <?php foreach ($roles as $r): ?>
            <th class="text-center"><?= e($r['name']) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($permissions as $p): ?>
          <tr>
            <th><span class="badge badge-neutral"><?= e($p['module']) ?></span></th>
            <td><?= e($p['name']) ?></td>
            <?php foreach ($roles as $r): ?>
              <?php $granted = !empty($matrix[(int) $r['id']][(int) $p['id']]); ?>
              <td class="matrix-cell">
                <?php if ($granted): ?>
                  <span class="matrix-pill is-yes" role="img" aria-label="Diizinkan">
                    <i data-lucide="check" class="icon icon-sm" aria-hidden="true"></i>
                  </span>
                <?php else: ?>
                  <span class="matrix-pill is-no" role="img" aria-label="Tidak diizinkan">
                    <i data-lucide="minus" class="icon icon-sm" aria-hidden="true"></i>
                  </span>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
