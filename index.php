<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_permission('dashboard.view');

$user = current_user();
$canViewAllBookings = has_permission('booking.view_all');
$pdo = db();

$totalFields = (int) $pdo->query('SELECT COUNT(*) FROM fields')->fetchColumn();
$availableFields = (int) $pdo->query("SELECT COUNT(*) FROM fields WHERE status = 'tersedia'")->fetchColumn();

if ($canViewAllBookings) {
    $totalBookings = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
    $pendingBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
    $recentStmt = $pdo->query(
        'SELECT b.id, b.booking_code, b.booking_date, b.start_time, b.end_time, b.total_price, b.status,
                f.name AS field_name, u.name AS customer_name
         FROM bookings b
         INNER JOIN fields f ON f.id = b.field_id
         INNER JOIN users u ON u.id = b.user_id
         ORDER BY b.created_at DESC, b.id DESC
         LIMIT 5'
    );
    $recentBookings = $recentStmt->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $totalBookings = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$user['id']]);
    $pendingBookings = (int) $stmt->fetchColumn();

    $recentStmt = $pdo->prepare(
        'SELECT b.id, b.booking_code, b.booking_date, b.start_time, b.end_time, b.total_price, b.status,
                f.name AS field_name, u.name AS customer_name
         FROM bookings b
         INNER JOIN fields f ON f.id = b.field_id
         INNER JOIN users u ON u.id = b.user_id
         WHERE b.user_id = ?
         ORDER BY b.created_at DESC, b.id DESC
         LIMIT 5'
    );
    $recentStmt->execute([$user['id']]);
    $recentBookings = $recentStmt->fetchAll();
}

$pageTitle = 'Dashboard';
$pageSubtitle = $canViewAllBookings
    ? 'Ringkasan ketersediaan lapangan dan transaksi booking terbaru.'
    : 'Pantau ketersediaan lapangan dan status jadwal booking Anda.';
$pageActionsHtml = has_permission('booking.create')
    ? '<a href="' . e(url('/modules/bookings/create.php')) . '" class="btn btn-primary">Buat booking</a>'
    : '';
$activeMenu = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<section class="kpi-grid" aria-label="Ringkasan statistik">
  <div class="kpi-tile">
    <div>
      <div class="kpi-value"><?= $totalFields ?></div>
      <div class="kpi-label">Total lapangan</div>
    </div>
    <span class="kpi-icon is-brand" aria-hidden="true">
      <i data-lucide="trophy" class="icon icon-lg"></i>
    </span>
  </div>

  <div class="kpi-tile">
    <div>
      <div class="kpi-value"><?= $availableFields ?></div>
      <div class="kpi-label">Lapangan tersedia</div>
    </div>
    <span class="kpi-icon is-success" aria-hidden="true">
      <i data-lucide="check-circle-2" class="icon icon-lg"></i>
    </span>
  </div>

  <div class="kpi-tile">
    <div>
      <div class="kpi-value"><?= $totalBookings ?></div>
      <div class="kpi-label"><?= $canViewAllBookings ? 'Total booking' : 'Booking saya' ?></div>
    </div>
    <span class="kpi-icon is-brand" aria-hidden="true">
      <i data-lucide="calendar-days" class="icon icon-lg"></i>
    </span>
  </div>

  <div class="kpi-tile">
    <div>
      <div class="kpi-value"><?= $pendingBookings ?></div>
      <div class="kpi-label">Menunggu konfirmasi</div>
    </div>
    <span class="kpi-icon is-warning" aria-hidden="true">
      <i data-lucide="clock" class="icon icon-lg"></i>
    </span>
  </div>
</section>

<section class="card">
  <div class="card-header">
    <h2 class="card-title"><?= $canViewAllBookings ? 'Booking terbaru' : 'Booking terbaru saya' ?></h2>
    <?php if (has_any_permission(['booking.view_all', 'booking.view_own'])): ?>
      <a href="<?= e(url('/modules/bookings/index.php')) ?>" class="btn btn-secondary btn-sm">Lihat semua booking</a>
    <?php endif; ?>
  </div>

  <?php if (empty($recentBookings)): ?>
    <div class="empty-state">
      <p>Belum ada transaksi booking yang tercatat.</p>
      <?php if (has_permission('booking.create')): ?>
        <a href="<?= e(url('/modules/bookings/create.php')) ?>" class="btn btn-primary btn-sm">Buat booking pertama</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div tabindex="0" role="region" aria-labelledby="recent-bookings-caption" class="table-wrapper">
      <table class="data-table is-stackable">
        <caption id="recent-bookings-caption">5 transaksi booking terakhir</caption>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Lapangan</th>
            <?php if ($canViewAllBookings): ?>
              <th>Pemesan</th>
            <?php endif; ?>
            <th>Tanggal</th>
            <th>Jam main</th>
            <th>Total harga</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentBookings as $row): ?>
            <tr>
              <th class="code-cell"><?= e($row['booking_code']) ?></th>
              <td data-label="Lapangan"><?= e($row['field_name']) ?></td>
              <?php if ($canViewAllBookings): ?>
                <td data-label="Pemesan"><?= e($row['customer_name']) ?></td>
              <?php endif; ?>
              <td data-label="Tanggal" class="num-cell"><?= e($row['booking_date']) ?></td>
              <td data-label="Jam main" class="num-cell"><?= e(format_time_short($row['start_time'])) ?> – <?= e(format_time_short($row['end_time'])) ?></td>
              <td data-label="Total harga" class="num-cell"><?= e(format_rupiah((int) $row['total_price'])) ?></td>
              <td data-label="Status"><?= status_badge($row['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
