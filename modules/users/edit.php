<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('user.update');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$editUser = $stmt->fetch();

if (!$editUser) {
    set_flash('error', 'Data user tidak ditemukan.');
    redirect('/modules/users/index.php');
}

$roles = $pdo->query('SELECT id, name, slug FROM roles ORDER BY id ASC')->fetchAll();
$isSelf = ((int) $editUser['id'] === (int) current_user()['id']);

$error = '';
$name = $editUser['name'];
$email = $editUser['email'];
$phone = (string) ($editUser['phone'] ?? '');
$roleId = (int) $editUser['role_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    // Proteksi self-lockout: akun yang sedang login tidak boleh mengubah role dirinya sendiri
    $roleId = $isSelf ? (int) $editUser['role_id'] : (int) ($_POST['role_id'] ?? 0);
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $roleId <= 0) {
        $error = 'Nama, email, dan role wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $check->execute([$email, $id]);

        if ($check->fetch()) {
            $error = 'Email sudah digunakan oleh user lain.';
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $pdo->prepare('UPDATE users SET role_id = ?, name = ?, email = ?, phone = ?, password = ? WHERE id = ?');
                $upd->execute([$roleId, $name, $email, $phone !== '' ? $phone : null, $hash, $id]);
            } else {
                $upd = $pdo->prepare('UPDATE users SET role_id = ?, name = ?, email = ?, phone = ? WHERE id = ?');
                $upd->execute([$roleId, $name, $email, $phone !== '' ? $phone : null, $id]);
            }

            set_flash('success', 'Data user berhasil diperbarui.');
            redirect('/modules/users/index.php');
        }
    }
}

$pageTitle = 'Edit User';
$activeMenu = 'users';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Edit User: <?= e($editUser['name']) ?></h2>
    <a href="<?= e(url('/modules/users/index.php')) ?>" class="btn btn-secondary btn-sm">Kembali</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="name">Nama Lengkap</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required autocomplete="name" data-error="name-error">
        <div id="name-error" class="error-msg">Nama lengkap wajib diisi.</div>
      </div>

      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" spellcheck="false" data-error="email-error">
        <div id="email-error" class="error-msg">Masukkan alamat email yang valid.</div>
      </div>

      <div class="field">
        <label for="phone">Nomor HP</label>
        <input type="tel" id="phone" name="phone" value="<?= e($phone) ?>" autocomplete="tel">
      </div>

      <div class="field">
        <label for="role_id">Role</label>
        <?php if ($isSelf): ?>
          <span id="role-hint" class="hint">Role akun yang sedang Anda gunakan tidak dapat diubah sendiri.</span>
        <?php endif; ?>
        <select id="role_id" name="role_id" required <?= $isSelf ? 'disabled aria-describedby="role-hint"' : '' ?>>
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $roleId ? 'selected' : '' ?>>
              <?= e($r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field field-full">
        <label for="password">Password Baru (Opsional)</label>
        <span id="password-hint" class="hint">Kosongkan jika tidak ingin mengganti password. Minimal 6 karakter jika diisi.</span>
        <div class="password-wrap">
          <input type="password" id="password" name="password" minlength="6" autocomplete="new-password" aria-describedby="password-hint">
          <button type="button" class="toggle-password" data-toggle-password="password" aria-pressed="false">Tampilkan</button>
        </div>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Perbarui User</button>
      <a href="<?= e(url('/modules/users/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
