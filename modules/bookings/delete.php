<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('booking.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/modules/bookings/index.php');
}

verify_csrf();
$id = (int) ($_POST['id'] ?? 0);
$user = current_user();
$canViewAll = has_permission('booking.view_all');

$pdo = db();
$stmt = $pdo->prepare('SELECT id, user_id, booking_code, status FROM bookings WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Data booking tidak ditemukan.');
    redirect('/modules/bookings/index.php');
}

if (!$canViewAll && ((int) $booking['user_id'] !== (int) $user['id'] || $booking['status'] !== 'pending')) {
    set_flash('error', 'Anda hanya dapat menghapus booking milik sendiri yang masih berstatus Pending.');
    redirect('/modules/bookings/index.php');
}

$del = $pdo->prepare('DELETE FROM bookings WHERE id = ?');
$del->execute([$id]);

set_flash('success', 'Booking ' . $booking['booking_code'] . ' berhasil dihapus.');
redirect('/modules/bookings/index.php');
