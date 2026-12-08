<?php
declare(strict_types=1);

$showcaseFields = [];
try {
    $stmt = db()->query(
        "SELECT id, name, sport_type, price_per_hour, image_path, description
         FROM fields
         WHERE status = 'tersedia'
         ORDER BY id ASC
         LIMIT 5"
    );
    $showcaseFields = $stmt->fetchAll();
} catch (Throwable $e) {
    $showcaseFields = [];
}

if (empty($showcaseFields)) {
    $showcaseFields = [[
        'id'             => 1,
        'name'           => 'Lapangan Futsal A (Sintetis)',
        'sport_type'     => 'Futsal',
        'price_per_hour' => 150000,
        'image_path'     => 'uploads/fields/futsal-a.jpg',
        'description'    => 'Cek ketersediaan lapangan dan kunci jam main tanpa bentrok jadwal.',
    ]];
}

$totalTersedia = count($showcaseFields);
$slidesJson = [];
foreach ($showcaseFields as $sf) {
    $slidesJson[] = [
        'name'  => $sf['name'],
        'sport' => $sf['sport_type'],
        'price' => format_rupiah((int) $sf['price_per_hour']),
        'desc'  => $sf['description'] ?: 'Lapangan siap dipesan sesuai jadwal operasional.',
        'image' => field_image_url($sf['image_path']) ?: url('/uploads/fields/futsal-a.jpg'),
    ];
}
$firstSlide = $slidesJson[0];
?>
<aside
  class="auth-visual-pane"
  id="auth-showcase"
  data-slides="<?= e(json_encode($slidesJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
  aria-label="Pratinjau lapangan"
>
  <div class="showcase-backdrop" id="showcase-bg" style="background-image: url('<?= e($firstSlide['image']) ?>');"></div>
  <div class="showcase-scrim" aria-hidden="true"></div>

  <div class="showcase-top">
    <div class="showcase-pill-group" role="group" aria-label="Pilih cabang olahraga">
      <?php foreach ($slidesJson as $idx => $slide): ?>
        <button
          type="button"
          class="showcase-pill <?= $idx === 0 ? 'is-active' : '' ?>"
          data-slide-index="<?= $idx ?>"
          aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"
        >
          <?= e($slide['sport']) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="showcase-controls">
      <button type="button" class="showcase-ctrl-btn" id="showcase-prev" aria-label="Lapangan sebelumnya">
        <i data-lucide="chevron-left" class="icon icon-sm" aria-hidden="true"></i>
      </button>
      <button type="button" class="showcase-ctrl-btn" id="showcase-pause" aria-label="Jeda pergantian otomatis" aria-pressed="false">
        <i data-lucide="pause" class="icon icon-sm" aria-hidden="true"></i>
      </button>
      <button type="button" class="showcase-ctrl-btn" id="showcase-next" aria-label="Lapangan berikutnya">
        <i data-lucide="chevron-right" class="icon icon-sm" aria-hidden="true"></i>
      </button>
    </div>
  </div>

  <div class="showcase-bottom">
    <div class="showcase-editorial">
      <h2 class="showcase-title" id="showcase-title"><?= e($firstSlide['name']) ?></h2>
      <p class="showcase-desc" id="showcase-desc"><?= e($firstSlide['desc']) ?></p>

      <div class="showcase-meta-row">
        <div>
          <span class="showcase-price" id="showcase-price"><?= e($firstSlide['price']) ?></span>
          <span class="showcase-unit">/ jam</span>
        </div>
        <span class="showcase-counter" id="showcase-counter">1 / <?= $totalTersedia ?></span>
      </div>

      <div class="showcase-progress" aria-hidden="true">
        <div class="showcase-progress-bar" id="showcase-progress-bar"></div>
      </div>
    </div>
  </div>
</aside>
