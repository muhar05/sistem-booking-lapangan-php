<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('rbac.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/modules/rbac/index.php');
}

verify_csrf();
$id = (int) ($_POST['id'] ?? 0);

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, slug FROM roles WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$role = $stmt->fetch();

if (!$role) {
    set_flash('error', 'Role tidak ditemukan.');
    redirect('/modules/rbac/index.php');
}

if (in_array($role['slug'], CORE_ROLE_SLUGS, true)) {
    set_flash('error', 'Role bawaan sistem (' . $role['name'] . ') tidak dapat dihapus.');
    redirect('/modules/rbac/index.php');
}

$check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id = ?');
$check->execute([$id]);
if ((int) $check->fetchColumn() > 0) {
    set_flash('error', 'Role tidak dapat dihapus karena masih digunakan oleh user aktif.');
    redirect('/modules/rbac/index.php');
}

$del = $pdo->prepare('DELETE FROM roles WHERE id = ?');
$del->execute([$id]);

set_flash('success', 'Role ' . $role['name'] . ' berhasil dihapus.');
redirect('/modules/rbac/index.php');
