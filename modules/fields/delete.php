<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('field.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/modules/fields/index.php');
}

verify_csrf();
$id = (int) ($_POST['id'] ?? 0);

$pdo = db();
$check = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE field_id = ?');
$check->execute([$id]);

if ((int) $check->fetchColumn() > 0) {
    set_flash('error', 'Lapangan tidak dapat dihapus karena masih memiliki riwayat data booking.');
    redirect('/modules/fields/index.php');
}

$fieldStmt = $pdo->prepare('SELECT image_path FROM fields WHERE id = ? LIMIT 1');
$fieldStmt->execute([$id]);
$fieldRow = $fieldStmt->fetch();

$stmt = $pdo->prepare('DELETE FROM fields WHERE id = ?');
$stmt->execute([$id]);

if ($fieldRow && !empty($fieldRow['image_path'])) {
    delete_uploaded_field_image($fieldRow['image_path']);
}

set_flash('success', 'Data lapangan berhasil dihapus.');
redirect('/modules/fields/index.php');
