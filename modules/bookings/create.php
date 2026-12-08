<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('booking.create');

$user = current_user();
$canSelectUser = has_permission('booking.view_all');
$pdo = db();

$fields = $pdo->query("SELECT id, name, sport_type, price_per_hour FROM fields WHERE status = 'tersedia' ORDER BY name ASC")->fetchAll();
$users = $canSelectUser
    ? $pdo->query('SELECT u.id, u.name, u.email, r.name AS role_name FROM users u INNER JOIN roles r ON r.id = u.role_id ORDER BY u.name ASC')->fetchAll()
    : [];

$error = '';
$selectedUserId = (int) $user['id'];
$fieldId = (int) ($_GET['field_id'] ?? 0);
$bookingDate = date('Y-m-d');
$startTime = '18:00';
$endTime = '19:00';
$status = 'pending';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selectedUserId = $canSelectUser ? (int) ($_POST['user_id'] ?? $user['id']) : (int) $user['id'];
    $fieldId = (int) ($_POST['field_id'] ?? 0);
    $bookingDate = trim((string) ($_POST['booking_date'] ?? ''));
    $startTime = trim((string) ($_POST['start_time'] ?? ''));
    $endTime = trim((string) ($_POST['end_time'] ?? ''));
    $status = $canSelectUser ? (string) ($_POST['status'] ?? 'pending') : 'pending';
    $notes = trim((string) ($_POST['notes'] ?? ''));

    $fieldStmt = $pdo->prepare("SELECT * FROM fields WHERE id = ? AND status = 'tersedia' LIMIT 1");
    $fieldStmt->execute([$fieldId]);
    $fieldRow = $fieldStmt->fetch();

    if (!$fieldRow) {
        $error = 'Pilih lapangan yang berstatus tersedia.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        $error = 'Format tanggal booking tidak valid.';
    } elseif (!$canSelectUser && $bookingDate < date('Y-m-d')) {
        $error = 'Tanggal main tidak boleh sebelum hari ini.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $startTime) || !preg_match('/^\d{2}:\d{2}$/', $endTime)) {
        $error = 'Jam mulai dan jam selesai wajib dipilih.';
    } elseif (strtotime($endTime) <= strtotime($startTime)) {
        $error = 'Jam selesai harus lebih besar dari jam mulai.';
    } elseif (!in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
        $error = 'Status booking tidak valid.';
    } else {
        $startSql = $startTime . ':00';
        $endSql = $endTime . ':00';

        // Validasi anti bentrok jadwal
        $conflictStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE field_id = ?
               AND booking_date = ?
               AND status <> 'cancelled'
               AND start_time < ?
               AND end_time > ?"
        );
        $conflictStmt->execute([$fieldId, $bookingDate, $endSql, $startSql]);

        if ((int) $conflictStmt->fetchColumn() > 0) {
            $error = 'Jadwal bentrok! Lapangan tersebut sudah dibooking pada rentang jam yang dipilih.';
        } else {
            $hours = (strtotime($endSql) - strtotime($startSql)) / 3600;
            $totalPrice = (int) round($hours * (int) $fieldRow['price_per_hour']);
            $bookingCode = 'AB-' . date('Ymd', strtotime($bookingDate)) . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            $insert = $pdo->prepare(
                'INSERT INTO bookings (booking_code, user_id, field_id, booking_date, start_time, end_time, total_price, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $bookingCode,
                $selectedUserId,
                $fieldId,
                $bookingDate,
                $startSql,
                $endSql,
                $totalPrice,
                $status,
                $notes !== '' ? $notes : null,
            ]);

            set_flash('success', 'Booking berhasil dibuat dengan kode ' . $bookingCode . '.');
            redirect('/modules/bookings/index.php');
        }
    }
}

$pageTitle = 'Buat Booking';
$activeMenu = 'bookings';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Form Booking Lapangan</h2>
    <a href="<?= e(url('/modules/bookings/index.php')) ?>" class="btn btn-secondary btn-sm">Kembali</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if (empty($fields)): ?>
    <p class="muted">Saat ini belum ada lapangan dengan status tersedia.</p>
  <?php else: ?>
    <form method="post" action="">
      <?= csrf_field() ?>
      <div class="form-grid">
        <?php if ($canSelectUser): ?>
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
        <?php endif; ?>

        <div class="field">
          <label for="field_id">Lapangan</label>
          <select id="field_id" name="field_id" required>
            <option value="" data-price="0">-- Pilih Lapangan --</option>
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
          <input
            type="date"
            id="booking_date"
            name="booking_date"
            value="<?= e($bookingDate) ?>"
            <?= !$canSelectUser ? 'min="' . e(date('Y-m-d')) . '"' : '' ?>
            required
          >
        </div>

        <div
          class="field field-full slot-panel"
          id="slot-availability"
          data-slots-url="<?= e(url('/modules/bookings/slots.php')) ?>"
          data-exclude-id="0"
        >
          <div class="slot-panel-head">
            <span class="slot-panel-title">Ketersediaan jam main</span>
            <div class="slot-legend" aria-hidden="true">
              <span><i class="slot-dot is-free"></i> Tersedia</span>
              <span><i class="slot-dot is-selected"></i> Dipilih</span>
              <span><i class="slot-dot is-booked"></i> Terisi</span>
            </div>
          </div>
          <div id="slot-grid" class="slot-grid" aria-live="polite">
            <span class="muted" style="font-size:0.84rem;">Pilih lapangan dan tanggal untuk melihat slot jam yang tersedia.</span>
          </div>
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

        <?php if ($canSelectUser): ?>
          <div class="field">
            <label for="status">Status Booking</label>
            <select id="status" name="status" required>
              <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
              <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
              <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
              <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
          </div>
        <?php endif; ?>

        <div class="field field-full">
          <label for="notes">Catatan (Opsional)</label>
          <textarea id="notes" name="notes" rows="2" placeholder="Contoh: Nama tim atau kebutuhan tambahan..."><?= e($notes) ?></textarea>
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
        <button type="submit" class="btn btn-primary">Simpan Booking</button>
        <a href="<?= e(url('/modules/bookings/index.php')) ?>" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
