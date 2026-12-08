<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

define('APP_NAME', 'ArenaBook');
define('APP_TAGLINE', 'Sistem Informasi Booking Lapangan');

// Deteksi otomatis Base URL agar langsung jalan di root domain, subdomain, VPS, maupun subfolder shared hosting
$envBase = getenv('APP_BASE_URL');
if ($envBase !== false && $envBase !== '') {
    $basePath = rtrim($envBase, '/');
} else {
    $projectRoot = realpath(dirname(__DIR__));
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $basePath = '';
    if ($projectRoot && $docRoot && str_starts_with($projectRoot, $docRoot)) {
        $basePath = str_replace('\\', '/', substr($projectRoot, strlen($docRoot)));
    }
    $basePath = rtrim($basePath, '/');
}

define('BASE_URL', $basePath);

function url(string $path = '/'): string
{
    $normalized = '/' . ltrim($path, '/');
    return BASE_URL . $normalized;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_time_short(string $time): string
{
    return substr($time, 0, 5);
}

function status_badge(string $status): string
{
    $map = [
        'tersedia'    => ['Tersedia', 'badge-success'],
        'maintenance' => ['Maintenance', 'badge-warning'],
        'pending'     => ['Pending', 'badge-warning'],
        'confirmed'   => ['Confirmed', 'badge-info'],
        'completed'   => ['Completed', 'badge-success'],
        'cancelled'   => ['Cancelled', 'badge-danger'],
    ];

    $info = $map[$status] ?? [ucfirst($status), 'badge-neutral'];
    return '<span class="badge ' . $info[1] . '"><span class="status-dot" aria-hidden="true"></span>' . e($info[0]) . '</span>';
}

function field_image_url(?string $path): ?string
{
    $path = trim((string) $path);
    if ($path === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $clean = ltrim($path, '/');
    $full = dirname(__DIR__) . '/' . $clean;
    $ver = is_file($full) ? '?v=' . filemtime($full) : '';
    return url('/' . $clean) . $ver;
}

/**
 * Validasi & simpan upload foto lapangan (JPG, PNG, WebP maksimal 2 MB).
 * Mengembalikan ['path' => ?string, 'error' => ?string].
 */
function handle_field_image_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Gagal mengunggah gambar lapangan. Silakan coba lagi.'];
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['path' => null, 'error' => 'Ukuran gambar maksimal 2 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['path' => null, 'error' => 'Format gambar harus JPG, PNG, atau WebP.'];
    }

    $uploadDir = dirname(__DIR__) . '/uploads/fields';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'field_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dest = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $dest)) {
        return ['path' => null, 'error' => 'Gagal menyimpan file gambar di server.'];
    }

    return ['path' => 'uploads/fields/' . $filename, 'error' => null];
}

/**
 * Hapus file foto hasil upload custom (format field_*.ext) agar tidak meninggalkan file yatim.
 * Gambar dummy bawaan tidak ikut terhapus.
 */
function delete_uploaded_field_image(?string $path): void
{
    $path = trim((string) $path);
    if (!preg_match('#^uploads/fields/field_[a-zA-Z0-9_]+\.(jpg|png|webp)$#', $path)) {
        return;
    }

    $baseDir = realpath(dirname(__DIR__) . '/uploads/fields');
    $fullPath = realpath(dirname(__DIR__) . '/' . $path);
    if ($baseDir && $fullPath && str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}
