<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_any_permission(['booking.view_all', 'booking.view_own']);

$user = current_user();
$canViewAll = has_permission('booking.view_all');
$canUpdate = has_permission('booking.update');
$canDelete = has_permission('booking.delete');

$status = trim((string) ($_GET['status'] ?? ''));
$date = trim((string) ($_GET['date'] ?? ''));

$where = [];
$params = [];

if (!$canViewAll) {
    $where[] = 'b.user_id = ?';
    $params[] = $user['id'];
}

if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
    $where[] = 'b.status = ?';
    $params[] = $status;
}

if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $where[] = 'b.booking_date = ?';
    $params[] = $date;
}

$sql = 'SELECT b.*, f.name AS field_name, f.sport_type, u.name AS customer_name
        FROM bookings b
        INNER JOIN fields f ON f.id = b.field_id
        INNER JOIN users u ON u.id = b.user_id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = $canViewAll ? 'Booking Lapangan' : 'Booking Saya';
$pageSubtitle = $canViewAll
    ? 'Kelola jadwal pemesanan seluruh lapangan dan perbarui status konfirmasi.'
    : 'Daftar pemesanan lapangan yang Anda buat beserta status konfirmasinya.';
$pageActionsHtml = has_permission('booking.create')
    ? '<a href="' . e(url('/modules/bookings/create.php')) . '" class="btn btn-primary">Buat booking</a>'
    : '';
$activeMenu = 'bookings';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="toolbar">
    <form method="get" action="" class="filter-form">
      <input type="date" name="date" value="<?= e($date) ?>" aria-label="Filter tanggal booking">
      <select name="status" aria-label="Filter status booking">
        <option value="">Semua status</option>
        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
        <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
        <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
      </select>
      <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
      <?php if ($status !== '' || $date !== ''): ?>
        <a href="<?= e(url('/modules/bookings/index.php')) ?>" class="btn btn-ghost btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if (empty($bookings)): ?>
    <div class="empty-state">
      <p>Belum ada data booking yang sesuai dengan filter.</p>
      <?php if (has_permission('booking.create')): ?>
        <a href="<?= e(url('/modules/bookings/create.php')) ?>" class="btn btn-primary btn-sm">Buat booking</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div tabindex="0" role="region" aria-labelledby="bookings-table-caption" class="table-wrapper">
      <table class="data-table is-stackable">
        <caption id="bookings-table-caption">Daftar transaksi booking (<?= count($bookings) ?> data)</caption>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Lapangan</th>
            <?php if ($canViewAll): ?>
              <th>Pemesan</th>
            <?php endif; ?>
            <th>Tanggal</th>
            <th>Jam main</th>
            <th>Total harga</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <?php
              $allowDeleteThis = $canDelete && ($canViewAll || ((int) $b['user_id'] === (int) $user['id'] && $b['status'] === 'pending'));
            ?>
            <tr>
              <th class="code-cell"><?= e($b['booking_code']) ?></th>
              <td data-label="Lapangan">
                <?= e($b['field_name']) ?><br>
                <span class="muted" style="font-size:0.8rem;"><?= e($b['sport_type']) ?></span>
              </td>
              <?php if ($canViewAll): ?>
                <td data-label="Pemesan"><?= e($b['customer_name']) ?></td>
              <?php endif; ?>
              <td data-label="Tanggal" class="num-cell"><?= e($b['booking_date']) ?></td>
              <td data-label="Jam main" class="num-cell"><?= e(format_time_short($b['start_time'])) ?> – <?= e(format_time_short($b['end_time'])) ?></td>
              <td data-label="Total harga" class="num-cell"><?= e(format_rupiah((int) $b['total_price'])) ?></td>
              <td data-label="Status"><?= status_badge($b['status']) ?></td>
              <td data-label="Aksi">
                <div class="actions-inline">
                  <?php if ($canUpdate): ?>
                    <a href="<?= e(url('/modules/bookings/edit.php?id=' . (int) $b['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <?php endif; ?>
                  <?php if ($allowDeleteThis): ?>
                    <form method="post" action="<?= e(url('/modules/bookings/delete.php')) ?>" class="inline-form" data-confirm="Hapus booking '<?= e($b['booking_code']) ?>'?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  <?php elseif (!$canUpdate): ?>
                    <span class="muted">-</span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
