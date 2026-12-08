<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('booking.update');

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Data booking tidak ditemukan.');
    redirect('/modules/bookings/index.php');
}

$fields = $pdo->query('SELECT id, name, sport_type, price_per_hour, status FROM fields ORDER BY name ASC')->fetchAll();
$users = $pdo->query('SELECT u.id, u.name, r.name AS role_name FROM users u INNER JOIN roles r ON r.id = u.role_id ORDER BY u.name ASC')->fetchAll();

$error = '';
$selectedUserId = (int) $booking['user_id'];
$fieldId = (int) $booking['field_id'];
$bookingDate = $booking['booking_date'];
$startTime = format_time_short($booking['start_time']);
$endTime = format_time_short($booking['end_time']);
$status = $booking['status'];
$notes = (string) ($booking['notes'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selectedUserId = (int) ($_POST['user_id'] ?? $booking['user_id']);
    $fieldId = (int) ($_POST['field_id'] ?? 0);
    $bookingDate = trim((string) ($_POST['booking_date'] ?? ''));
    $startTime = trim((string) ($_POST['start_time'] ?? ''));
    $endTime = trim((string) ($_POST['end_time'] ?? ''));
    $status = (string) ($_POST['status'] ?? 'pending');
    $notes = trim((string) ($_POST['notes'] ?? ''));

    $fieldStmt = $pdo->prepare('SELECT * FROM fields WHERE id = ? LIMIT 1');
    $fieldStmt->execute([$fieldId]);
    $fieldRow = $fieldStmt->fetch();

    if (!$fieldRow) {
        $error = 'Lapangan tidak ditemukan.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        $error = 'Format tanggal booking tidak valid.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $startTime) || !preg_match('/^\d{2}:\d{2}$/', $endTime)) {
        $error = 'Jam mulai dan jam selesai tidak valid.';
    } elseif (strtotime($endTime) <= strtotime($startTime)) {
        $error = 'Jam selesai harus lebih besar dari jam mulai.';
    } elseif (!in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
        $error = 'Status booking tidak valid.';
    } else {
        $startSql = $startTime . ':00';
        $endSql = $endTime . ':00';

        $hasConflict = false;
        if ($status !== 'cancelled') {
            $conflictStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM bookings
                 WHERE field_id = ?
                   AND booking_date = ?
                   AND status <> 'cancelled'
                   AND id <> ?
                   AND start_time < ?
                   AND end_time > ?"
            );
            $conflictStmt->execute([$fieldId, $bookingDate, $id, $endSql, $startSql]);
            $hasConflict = (int) $conflictStmt->fetchColumn() > 0;
        }

        if ($hasConflict) {
            $error = 'Jadwal bentrok dengan booking lain pada lapangan dan jam tersebut.';
        } else {
            $hours = (strtotime($endSql) - strtotime($startSql)) / 3600;
            $totalPrice = (int) round($hours * (int) $fieldRow['price_per_hour']);

            $update = $pdo->prepare(
                'UPDATE bookings
                 SET user_id = ?, field_id = ?, booking_date = ?, start_time = ?, end_time = ?, total_price = ?, status = ?, notes = ?
                 WHERE id = ?'
            );
            $update->execute([
                $selectedUserId,
                $fieldId,
                $bookingDate,
                $startSql,
                $endSql,
                $totalPrice,
                $status,
                $notes !== '' ? $notes : null,
                $id,
            ]);

            set_flash('success', 'Data booking ' . $booking['booking_code'] . ' berhasil diperbarui.');
            redirect('/modules/bookings/index.php');
        }
    }
}

$pageTitle = 'Edit Booking';
$activeMenu = 'bookings';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Edit Booking: <?= e($booking['booking_code']) ?></h2>
    <a href="<?= e(url('/modules/bookings/index.php')) ?>" class="btn btn-secondary btn-sm">Kembali</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="user_id">Pemesan</label>
        <select id="user_id" name="user_id" required>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int) $u['id'] ?>" <?= (int) $u['id'] === $selectedUserId ? 'selected' : '' ?>>
              <?= e($u['name']) ?> (<?= e($u['role_name']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="field_id">Lapangan</label>
        <select id="field_id" name="field_id" required>
          <?php foreach ($fields as $f): ?>
            <option
              value="<?= (int) $f['id'] ?>"
              data-price="<?= (int) $f['price_per_hour'] ?>"
              <?= (int) $f['id'] === $fieldId ? 'selected' : '' ?>
            >
              <?= e($f['name']) ?> — <?= e($f['sport_type']) ?> (<?= e(format_rupiah((int) $f['price_per_hour'])) ?>/jam)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="booking_date">Tanggal Main</label>
        <input type="date" id="booking_date" name="booking_date" value="<?= e($bookingDate) ?>" required>
      </div>

      <div
        class="field field-full slot-panel"
        id="slot-availability"
        data-slots-url="<?= e(url('/modules/bookings/slots.php')) ?>"
        data-exclude-id="<?= (int) $id ?>"
      >
        <div class="slot-panel-head">
          <span class="slot-panel-title">Ketersediaan jam main (jadwal booking lain)</span>
          <div class="slot-legend" aria-hidden="true">
            <span><i class="slot-dot is-free"></i> Tersedia</span>
            <span><i class="slot-dot is-selected"></i> Dipilih</span>
            <span><i class="slot-dot is-booked"></i> Terisi</span>
          </div>
        </div>
        <div id="slot-grid" class="slot-grid" aria-live="polite"></div>
      </div>

      <div class="field">
        <label for="start_time">Jam Mulai</label>
        <select id="start_time" name="start_time" required>
          <?php for ($h = 6; $h <= 22; $h++): ?>
            <?php $slot = sprintf('%02d:00', $h); ?>
            <option value="<?= $slot ?>" <?= $startTime === $slot ? 'selected' : '' ?>><?= $slot ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="field">
        <label for="end_time">Jam Selesai</label>
        <select id="end_time" name="end_time" required>
          <?php for ($h = 7; $h <= 23; $h++): ?>
            <?php $slot = sprintf('%02d:00', $h); ?>
            <option value="<?= $slot ?>" <?= $endTime === $slot ? 'selected' : '' ?>><?= $slot ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="field">
        <label for="status">Status Booking</label>
        <select id="status" name="status" required>
          <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
          <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
          <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
          <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
      </div>

      <div class="field field-full">
        <label for="notes">Catatan</label>
        <textarea id="notes" name="notes" rows="2"><?= e($notes) ?></textarea>
      </div>
    </div>

    <div class="summary-box">
      <div>
        <span class="muted">Durasi:</span>
        <strong id="booking-duration-preview">-</strong>
      </div>
      <div>
        <span class="muted">Estimasi Total:</span>
        <span class="summary-price" id="booking-price-preview">Rp 0</span>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Perbarui Booking</button>
      <a href="<?= e(url('/modules/bookings/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
