<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT id, password FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            set_flash('success', 'Berhasil masuk ke ' . APP_NAME . '.');
            redirect('/index.php');
        } else {
            $error = 'Email atau password tidak sesuai.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — <?= e(APP_NAME) ?></title>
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

      <h1 class="auth-heading">Masuk ke akun Anda</h1>
      <p class="auth-lead">Kelola jadwal lapangan dan pemesanan dalam satu sistem.</p>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="">
        <?= csrf_field() ?>

        <div class="field">
          <label for="email">Email</label>
          <input
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            required
            autocomplete="username"
            spellcheck="false"
            enterkeyhint="next"
            data-error="email-error"
          >
          <div id="email-error" class="error-msg">Masukkan alamat email yang valid.</div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="password-wrap">
            <input
              type="password"
              id="password"
              name="password"
              required
              autocomplete="current-password"
              enterkeyhint="done"
              data-error="password-error"
            >
            <button type="button" class="toggle-password" data-toggle-password="password" aria-pressed="false">
              Tampilkan
            </button>
          </div>
          <div id="password-error" class="error-msg">Password wajib diisi.</div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
      </form>

      <div class="auth-footer">
        Belum punya akun penyewa? <a href="<?= e(url('/modules/auth/register.php')) ?>">Daftar akun baru</a>
      </div>
    </div>
  </section>

  <?php require __DIR__ . '/../../includes/auth_showcase.php'; ?>
</main>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js" defer></script>
<script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</body>
</html>
