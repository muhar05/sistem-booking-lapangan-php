<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('field.create');

$error = '';
$name = '';
$sportType = '';
$price = '';
$status = 'tersedia';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $sportType = trim((string) ($_POST['sport_type'] ?? ''));
    $price = trim((string) ($_POST['price_per_hour'] ?? ''));
    $status = (string) ($_POST['status'] ?? 'tersedia');
    $description = trim((string) ($_POST['description'] ?? ''));

    if ($name === '' || $sportType === '' || $price === '') {
        $error = 'Nama lapangan, jenis olahraga, dan harga per jam wajib diisi.';
    } elseif (!ctype_digit($price) || (int) $price <= 0) {
        $error = 'Harga per jam harus berupa angka lebih dari 0.';
    } elseif (!in_array($status, ['tersedia', 'maintenance'], true)) {
        $error = 'Status lapangan tidak valid.';
    } else {
        $upload = handle_field_image_upload($_FILES['image'] ?? []);
        if ($upload['error'] !== null) {
            $error = $upload['error'];
        } else {
            $stmt = db()->prepare(
                'INSERT INTO fields (name, sport_type, price_per_hour, status, image_path, description) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $sportType, (int) $price, $status, $upload['path'], $description !== '' ? $description : null]);
            set_flash('success', 'Data lapangan berhasil ditambahkan.');
            redirect('/modules/fields/index.php');
        }
    }
}

$pageTitle = 'Tambah Lapangan';
$activeMenu = 'fields';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Form Tambah Lapangan</h2>
    <a href="<?= e(url('/modules/fields/index.php')) ?>" class="btn btn-secondary btn-sm">Kembali</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="name">Nama Lapangan</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required placeholder="Contoh: Lapangan Futsal C" data-error="name-error">
        <div id="name-error" class="error-msg">Nama lapangan wajib diisi.</div>
      </div>

      <div class="field">
        <label for="sport_type">Jenis Olahraga</label>
        <input type="text" id="sport_type" name="sport_type" value="<?= e($sportType) ?>" required placeholder="Futsal, Badminton, Basket, Mini Soccer" data-error="sport-error">
        <div id="sport-error" class="error-msg">Jenis olahraga wajib diisi.</div>
      </div>

      <div class="field">
        <label for="price_per_hour">Harga Sewa / Jam (Rp)</label>
        <input type="number" id="price_per_hour" name="price_per_hour" value="<?= e($price) ?>" min="1000" step="1000" required inputmode="numeric" placeholder="150000" data-error="price-error">
        <div id="price-error" class="error-msg">Masukkan harga per jam minimal Rp 1.000.</div>
      </div>

      <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status" required>
          <option value="tersedia" <?= $status === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
          <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
        </select>
      </div>

      <div class="field field-full">
        <label for="image">Foto Lapangan (Opsional)</label>
        <span id="image-hint" class="hint">Format JPG, PNG, atau WebP, ukuran maksimal 2 MB.</span>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="image-hint">
      </div>

      <div class="field field-full">
        <label for="description">Deskripsi / Fasilitas</label>
        <textarea id="description" name="description" rows="3" placeholder="Tuliskan jenis lantai, ukuran, atau fasilitas lapangan..."><?= e($description) ?></textarea>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Simpan Lapangan</button>
      <a href="<?= e(url('/modules/fields/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
