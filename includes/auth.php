<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const CORE_ROLE_SLUGS = ['admin', 'operator', 'customer'];

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        set_flash('error', 'Sesi formulir tidak valid atau kadaluarsa. Silakan coba lagi.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('/index.php');
        header('Location: ' . $referer);
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Mengambil data user yang sedang login beserta Role & daftar Permission terbaru dari database
 * sehingga perubahan RBAC oleh Admin langsung berlaku secara real-time.
 */
function current_user(): ?array
{
    static $loaded = false;
    static $cachedUser = null;

    if ($loaded) {
        return $cachedUser;
    }
    $loaded = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.role_id, u.name, u.email, u.phone, r.name AS role_name, r.slug AS role_slug
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = ?'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    $permStmt = db()->prepare(
        'SELECT p.slug
         FROM role_permissions rp
         INNER JOIN permissions p ON p.id = rp.permission_id
         WHERE rp.role_id = ?'
    );
    $permStmt->execute([(int) $user['role_id']]);
    $user['permissions'] = $permStmt->fetchAll(PDO::FETCH_COLUMN);

    $cachedUser = $user;
    return $cachedUser;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        redirect('/modules/auth/login.php');
    }
}

function has_permission(string $permissionSlug): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    return in_array($permissionSlug, $user['permissions'], true);
}

function has_any_permission(array $permissionSlugs): bool
{
    foreach ($permissionSlugs as $slug) {
        if (has_permission($slug)) {
            return true;
        }
    }
    return false;
}

function require_permission(string $permissionSlug): void
{
    require_login();
    if (!has_permission($permissionSlug)) {
        render_forbidden($permissionSlug);
    }
}

function require_any_permission(array $permissionSlugs): void
{
    require_login();
    if (!has_any_permission($permissionSlugs)) {
        render_forbidden(implode(' / ', $permissionSlugs));
    }
}

function render_forbidden(string $requiredPermission): never
{
    http_response_code(403);
    $pageTitle = 'Akses Ditolak (403)';
    $activeMenu = '';
    require __DIR__ . '/header.php';
    ?>
    <section class="card forbidden-card">
      <div class="forbidden-code">403</div>
      <h1>Akses Ditolak</h1>
      <p class="muted">
        Role Anda saat ini (<strong><?= e(current_user()['role_name'] ?? '-') ?></strong>) tidak memiliki hak akses
        <code><?= e($requiredPermission) ?></code> untuk membuka halaman atau melakukan aksi ini.
      </p>
      <div class="form-actions">
        <a href="<?= e(url('/index.php')) ?>" class="btn btn-primary">Kembali ke Dashboard</a>
      </div>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}
