<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_permission('field.update');

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM fields WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$field = $stmt->fetch();

if (!$field) {
    set_flash('error', 'Data lapangan tidak ditemukan.');
    redirect('/modules/fields/index.php');
}

$error = '';
$name = $field['name'];
$sportType = $field['sport_type'];
$price = (string) $field['price_per_hour'];
$status = $field['status'];
$imagePath = $field['image_path'] ?? null;
$description = (string) ($field['description'] ?? '');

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
            $newImagePath = $upload['path'] ?? $imagePath;
            $update = db()->prepare(
                'UPDATE fields SET name = ?, sport_type = ?, price_per_hour = ?, status = ?, image_path = ?, description = ? WHERE id = ?'
            );
            $update->execute([$name, $sportType, (int) $price, $status, $newImagePath, $description !== '' ? $description : null, $id]);
            if ($upload['path'] !== null && $imagePath !== null && $imagePath !== $upload['path']) {
                delete_uploaded_field_image($imagePath);
            }
            set_flash('success', 'Data lapangan berhasil diperbarui.');
            redirect('/modules/fields/index.php');
        }
    }
}

$currentImageUrl = field_image_url($imagePath);
$pageTitle = 'Edit Lapangan';
$activeMenu = 'fields';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Edit Lapangan: <?= e($field['name']) ?></h2>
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
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required data-error="name-error">
        <div id="name-error" class="error-msg">Nama lapangan wajib diisi.</div>
      </div>

      <div class="field">
        <label for="sport_type">Jenis Olahraga</label>
        <input type="text" id="sport_type" name="sport_type" value="<?= e($sportType) ?>" required data-error="sport-error">
        <div id="sport-error" class="error-msg">Jenis olahraga wajib diisi.</div>
      </div>

      <div class="field">
        <label for="price_per_hour">Harga Sewa / Jam (Rp)</label>
        <input type="number" id="price_per_hour" name="price_per_hour" value="<?= e($price) ?>" min="1000" step="1000" required inputmode="numeric" data-error="price-error">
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
        <label for="image">Foto Lapangan</label>
        <?php if ($currentImageUrl): ?>
          <div class="image-preview-box">
            <img src="<?= e($currentImageUrl) ?>" alt="<?= e($name) ?>" width="150" height="100" class="field-preview-img">
            <span class="hint">Biarkan kosong jika tidak ingin mengganti foto saat ini.</span>
          </div>
        <?php endif; ?>
        <span id="image-hint" class="hint">Format JPG, PNG, atau WebP, ukuran maksimal 2 MB.</span>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="image-hint">
      </div>

      <div class="field field-full">
        <label for="description">Deskripsi / Fasilitas</label>
        <textarea id="description" name="description" rows="3"><?= e($description) ?></textarea>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Perbarui Lapangan</button>
      <a href="<?= e(url('/modules/fields/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
