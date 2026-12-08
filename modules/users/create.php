<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('user.create');

$pdo = db();
$roles = $pdo->query('SELECT id, name FROM roles ORDER BY id ASC')->fetchAll();

$error = '';
$name = '';
$email = '';
$phone = '';
$roleId = (int) ($roles[0]['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $roleId = (int) ($_POST['role_id'] ?? 0);
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $password === '' || $roleId <= 0) {
        $error = 'Nama, email, role, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'Email sudah digunakan oleh user lain.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (role_id, name, email, phone, password) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$roleId, $name, $email, $phone !== '' ? $phone : null, $hash]);
            set_flash('success', 'User baru berhasil ditambahkan.');
            redirect('/modules/users/index.php');
        }
    }
}

$pageTitle = 'Tambah User';
$activeMenu = 'users';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Form Tambah User</h2>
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
        <input type="tel" id="phone" name="phone" value="<?= e($phone) ?>" autocomplete="tel" placeholder="08xxxxxxxxxx">
      </div>

      <div class="field">
        <label for="role_id">Role</label>
        <select id="role_id" name="role_id" required>
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $roleId ? 'selected' : '' ?>>
              <?= e($r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field field-full">
        <label for="password">Password</label>
        <span id="password-hint" class="hint">Minimal 6 karakter</span>
        <div class="password-wrap">
          <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password" aria-describedby="password-hint" data-error="password-error">
          <button type="button" class="toggle-password" data-toggle-password="password" aria-pressed="false">Tampilkan</button>
        </div>
        <div id="password-error" class="error-msg">Password minimal 6 karakter.</div>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Simpan User</button>
      <a href="<?= e(url('/modules/users/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
