<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('rbac.manage');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$editing = false;
$isCore = false;

$name = '';
$slug = '';
$description = '';
$error = '';

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM roles WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $role = $stmt->fetch();
    if (!$role) {
        set_flash('error', 'Role tidak ditemukan.');
        redirect('/modules/rbac/index.php');
    }
    $editing = true;
    $isCore = in_array($role['slug'], CORE_ROLE_SLUGS, true);
    $name = $role['name'];
    $slug = $role['slug'];
    $description = (string) ($role['description'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $rawSlug = $isCore ? $slug : trim((string) ($_POST['slug'] ?? ''));
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $rawSlug !== '' ? $rawSlug : $name));
    $slug = trim($slug, '_');
    $description = trim((string) ($_POST['description'] ?? ''));

    if ($name === '' || $slug === '') {
        $error = 'Nama role dan slug wajib diisi.';
    } else {
        if ($editing) {
            $check = $pdo->prepare('SELECT id FROM roles WHERE (name = ? OR slug = ?) AND id <> ? LIMIT 1');
            $check->execute([$name, $slug, $id]);
        } else {
            $check = $pdo->prepare('SELECT id FROM roles WHERE name = ? OR slug = ? LIMIT 1');
            $check->execute([$name, $slug]);
        }

        if ($check->fetch()) {
            $error = 'Nama atau slug role sudah digunakan.';
        } else {
            if ($editing) {
                $upd = $pdo->prepare('UPDATE roles SET name = ?, slug = ?, description = ? WHERE id = ?');
                $upd->execute([$name, $slug, $description !== '' ? $description : null, $id]);
                set_flash('success', 'Role berhasil diperbarui.');
                redirect('/modules/rbac/index.php');
            } else {
                $ins = $pdo->prepare('INSERT INTO roles (name, slug, description) VALUES (?, ?, ?)');
                $ins->execute([$name, $slug, $description !== '' ? $description : null]);
                $newRoleId = (int) $pdo->lastInsertId();
                set_flash('success', 'Role baru berhasil ditambahkan. Silakan atur hak aksesnya.');
                redirect('/modules/rbac/permissions.php?role_id=' . $newRoleId);
            }
        }
    }
}

$pageTitle = $editing ? 'Edit Role' : 'Tambah Role';
$activeMenu = 'rbac';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title"><?= $editing ? 'Edit Role: ' . e($name) : 'Form Tambah Role Baru' ?></h2>
    <a href="<?= e(url('/modules/rbac/index.php')) ?>" class="btn btn-secondary btn-sm">Kembali</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="name">Nama Role</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required placeholder="Contoh: Supervisor" data-error="name-error">
        <div id="name-error" class="error-msg">Nama role wajib diisi.</div>
      </div>

      <div class="field">
        <label for="slug">Slug Role</label>
        <span id="slug-hint" class="hint"><?= $isCore ? 'Slug role bawaan tidak dapat diubah.' : 'Huruf kecil tanpa spasi (otomatis dari nama jika dikosongkan).' ?></span>
        <input
          type="text"
          id="slug"
          name="slug"
          value="<?= e($slug) ?>"
          <?= $isCore ? 'readonly' : '' ?>
          placeholder="supervisor"
          aria-describedby="slug-hint"
        >
      </div>

      <div class="field field-full">
        <label for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="3" placeholder="Jelaskan tanggung jawab role ini..."><?= e($description) ?></textarea>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $editing ? 'Perbarui Role' : 'Simpan Role' ?></button>
      <a href="<?= e(url('/modules/rbac/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
