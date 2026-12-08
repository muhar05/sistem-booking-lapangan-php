<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('field.view');

$search = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(name LIKE ? OR sport_type LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if (in_array($status, ['tersedia', 'maintenance'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$sql = 'SELECT * FROM fields';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$fields = $stmt->fetchAll();

$pageTitle = 'Daftar Lapangan';
$pageSubtitle = 'Pilih lapangan olahraga favorit Anda atau kelola tarif dan status ketersediaan.';
$pageActionsHtml = has_permission('field.create')
    ? '<a href="' . e(url('/modules/fields/create.php')) . '" class="btn btn-primary">Tambah lapangan</a>'
    : '';
$activeMenu = 'fields';
require __DIR__ . '/../../includes/header.php';
?>

<section class="filter-bar" aria-label="Filter lapangan">
  <form method="get" action="" class="filter-form">
    <input
      type="search"
      name="q"
      value="<?= e($search) ?>"
      placeholder="Cari futsal, badminton, basket..."
      aria-label="Cari lapangan"
    >
    <select name="status" aria-label="Filter status lapangan">
      <option value="">Semua status</option>
      <option value="tersedia" <?= $status === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
      <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
    </select>
    <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
    <?php if ($search !== '' || $status !== ''): ?>
      <a href="<?= e(url('/modules/fields/index.php')) ?>" class="btn btn-ghost btn-sm">Reset</a>
    <?php endif; ?>
  </form>
  <span class="muted" style="font-size:0.85rem;font-weight:600;"><?= count($fields) ?> lapangan</span>
</section>

<?php if (empty($fields)): ?>
  <section class="card">
    <div class="empty-state">
      <p>Belum ada lapangan yang sesuai dengan filter.</p>
      <?php if (has_permission('field.create')): ?>
        <a href="<?= e(url('/modules/fields/create.php')) ?>" class="btn btn-primary btn-sm">Tambah lapangan</a>
      <?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <section class="venue-grid" aria-label="Katalog lapangan olahraga">
    <?php foreach ($fields as $field): ?>
      <?php $imgUrl = field_image_url($field['image_path'] ?? null); ?>
      <article class="venue-card">
        <div class="venue-media">
          <?php if ($imgUrl): ?>
            <img
              src="<?= e($imgUrl) ?>"
              alt="<?= e($field['name']) ?>"
              width="480"
              height="300"
              loading="lazy"
              class="venue-img"
            >
          <?php else: ?>
            <div class="venue-media-placeholder" aria-hidden="true">
              <i data-lucide="image" class="icon icon-lg"></i>
            </div>
          <?php endif; ?>

          <div class="venue-media-badges">
            <?= status_badge($field['status']) ?>
            <span class="sport-tag"><?= e($field['sport_type']) ?></span>
          </div>
        </div>

        <div class="venue-body">
          <h2 class="venue-title"><?= e($field['name']) ?></h2>
          <p class="venue-desc"><?= e($field['description'] ?: 'Lapangan olahraga siap digunakan sesuai jadwal operasional.') ?></p>
          <div class="venue-price-row">
            <span class="venue-price"><?= e(format_rupiah((int) $field['price_per_hour'])) ?></span>
            <span class="venue-price-unit">/ jam</span>
          </div>
        </div>

        <div class="venue-footer">
          <?php if (has_permission('booking.create') && $field['status'] === 'tersedia'): ?>
            <a href="<?= e(url('/modules/bookings/create.php?field_id=' . (int) $field['id'])) ?>" class="btn btn-primary btn-sm btn-book">Booking sekarang</a>
          <?php elseif ($field['status'] === 'maintenance'): ?>
            <span class="muted" style="font-size:0.82rem;font-weight:600;">Sedang perawatan</span>
          <?php endif; ?>

          <div class="actions-inline">
            <?php if (has_permission('field.update')): ?>
              <a href="<?= e(url('/modules/fields/edit.php?id=' . (int) $field['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
            <?php endif; ?>
            <?php if (has_permission('field.delete')): ?>
              <form method="post" action="<?= e(url('/modules/fields/delete.php')) ?>" class="inline-form" data-confirm="Hapus lapangan '<?= e($field['name']) ?>'?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $field['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
