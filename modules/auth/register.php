<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$error = '';
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $pdo = db();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'Email sudah terdaftar. Gunakan email lain atau masuk dengan akun yang ada.';
        } else {
            $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = 'customer' LIMIT 1");
            $roleStmt->execute();
            $customerRoleId = $roleStmt->fetchColumn();

            if (!$customerRoleId) {
                $error = 'Role Customer belum tersedia di database.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $insert = $pdo->prepare(
                    'INSERT INTO users (role_id, name, email, phone, password) VALUES (?, ?, ?, ?, ?)'
                );
                $insert->execute([(int) $customerRoleId, $name, $email, $phone !== '' ? $phone : null, $hash]);

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $pdo->lastInsertId();
                set_flash('success', 'Akun berhasil dibuat. Anda masuk sebagai Customer.');
                redirect('/index.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar akun — <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('/assets/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
</head>
<body>
<main class="auth-split">
  <section class="auth-form-pane">
    <div class="auth-form-inner">
      <div class="auth-brand">
        <img src="<?= e(url('/assets/logo.svg')) ?>" alt="" width="38" height="28" class="brand-logo" aria-hidden="true">
        <span class="brand-name">Arena<span class="brand-name-light">Book</span></span>
      </div>

      <h1 class="auth-heading">Buat akun penyewa</h1>
      <p class="auth-lead">Daftar untuk memesan lapangan dan memantau jadwal main Anda.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="">
        <?= csrf_field() ?>

        <div class="field">
          <label for="name">Nama lengkap</label>
          <input
            type="text"
            id="name"
            name="name"
            value="<?= e($name) ?>"
            required
            autocomplete="name"
            enterkeyhint="next"
            data-error="name-error"
          >
          <div id="name-error" class="error-msg">Nama lengkap wajib diisi.</div>
        </div>

        <div class="field">
          <label for="email">Email</label>
          <span id="email-hint" class="hint">Format: nama@contoh.com</span>
          <input
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            required
            autocomplete="email"
            spellcheck="false"
            enterkeyhint="next"
            aria-describedby="email-hint"
            data-error="email-error"
          >
          <div id="email-error" class="error-msg">Masukkan alamat email yang valid.</div>
        </div>

        <div class="field">
          <label for="phone">Nomor HP</label>
          <input
            type="tel"
            id="phone"
            name="phone"
            value="<?= e($phone) ?>"
            autocomplete="tel"
            enterkeyhint="next"
            placeholder="08xxxxxxxxxx"
          >
        </div>

        <div class="field">
          <label for="password">Password</label>
          <span id="password-hint" class="hint">Minimal 6 karakter</span>
          <div class="password-wrap">
            <input
              type="password"
              id="password"
              name="password"
              required
              minlength="6"
              autocomplete="new-password"
              enterkeyhint="done"
              aria-describedby="password-hint"
              data-error="password-error"
            >
            <button type="button" class="toggle-password" data-toggle-password="password" aria-pressed="false">
              Tampilkan
            </button>
          </div>
          <div id="password-error" class="error-msg">Password minimal 6 karakter.</div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Daftar akun</button>
      </form>

      <div class="auth-footer">
        Sudah punya akun? <a href="<?= e(url('/modules/auth/login.php')) ?>">Masuk di sini</a>
      </div>
    </div>
  </section>

  <?php require __DIR__ . '/../../includes/auth_showcase.php'; ?>
</main>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js" defer></script>
<script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</body>
</html>
