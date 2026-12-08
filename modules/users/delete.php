<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('user.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/modules/users/index.php');
}

verify_csrf();
$id = (int) ($_POST['id'] ?? 0);

if ($id === (int) current_user()['id']) {
    set_flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
    redirect('/modules/users/index.php');
}

$stmt = db()->prepare('DELETE FROM users WHERE id = ?');
$stmt->execute([$id]);

set_flash('success', 'Data user berhasil dihapus.');
redirect('/modules/users/index.php');
