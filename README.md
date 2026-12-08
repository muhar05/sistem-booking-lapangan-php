# ArenaBook

Aplikasi web sistem informasi booking lapangan olahraga berbasis PHP Native (PDO) dan MySQL. Dibuat untuk memenuhi proyek UAS Pemrograman Web II dengan fokus pada 3 modul CRUD utama, 3 role pengguna, dan pengelolaan Role-Based Access Control (RBAC) berbasis database.

## Fitur utama

- **Data lapangan (`modules/fields/`).** Tambah, lihat, ubah, dan hapus data lapangan olahraga lengkap dengan jenis olahraga, tarif per jam, status ketersediaan (`tersedia` / `maintenance`), deskripsi, dan upload foto (JPG, PNG, atau WebP maksimal 2 MB).
- **Booking lapangan (`modules/bookings/`).** Pemesanan lapangan dengan cek ketersediaan slot jam (`06:00` sampai `22:00`) lewat endpoint `slots.php`, validasi anti bentrok jadwal di server, perhitungan total harga otomatis, perubahan status (`pending`, `confirmed`, `completed`, `cancelled`), dan pembatalan booking.
- **Manajemen user (`modules/users/`).** Tambah, lihat, ubah, dan hapus akun pengguna beserta penetapan role. Dilengkapi proteksi agar akun yang sedang login tidak bisa menghapus atau menurunkan role dirinya sendiri.
- **Manajemen RBAC (`modules/rbac/`).** Tambah, ubah, dan hapus role non-bawaan, lalu atur hak akses setiap role melalui matriks permission. Perubahan tersimpan di database dan langsung berlaku pada request berikutnya.
- **Autentikasi dan keamanan dasar (`modules/auth/`).** Login, registrasi mandiri (otomatis sebagai `Customer`), logout, hashing password dengan `bcrypt`, token CSRF di setiap form `POST`, prepared statements PDO, serta aturan `.htaccess` untuk memblokir akses publik ke `config/`, `database/`, `includes/`, dan eksekusi PHP di `uploads/`.

## Role dan hak akses

Aplikasi menyertakan 3 role bawaan yang izinnya dapat diubah dari halaman **RBAC**:

| Role | Akses default |
|---|---|
| Admin | Akses penuh ke seluruh modul CRUD (Lapangan, Booking, User) dan pengelolaan RBAC. |
| Operator | Mengelola seluruh transaksi Booking serta melihat dan memperbarui data Lapangan. |
| Customer | Melihat daftar Lapangan, membuat Booking baru, melihat riwayat Booking milik sendiri, dan menghapus Booking sendiri yang masih berstatus `Pending`. |

## Struktur database

Skema MySQL berada di `database/arenabook.sql` dan menggunakan 6 tabel relasional (`InnoDB`, `utf8mb4_unicode_ci`):

1. `roles` menyimpan daftar role pengguna.
2. `permissions` menyimpan daftar 15 hak akses granular yang dikelompokkan per modul.
3. `role_permissions` menyimpan relasi many-to-many antara `roles` dan `permissions`.
4. `users` menyimpan data akun pengguna dan relasi `role_id` ke `roles`.
5. `fields` menyimpan data lapangan olahraga, tarif per jam, status, dan `image_path`.
6. `bookings` menyimpan transaksi pemesanan dengan relasi ke `users` dan `fields`.

## Struktur folder

```text
arenabook/
├── assets/         # CSS, JavaScript, logo SVG, favicon
├── config/         # Konfigurasi aplikasi dan koneksi PDO MySQL
├── database/       # File arenabook.sql (skema + data awal)
├── includes/       # Middleware auth/RBAC, header, footer, showcase login
├── modules/
│   ├── auth/       # Login, register, logout
│   ├── bookings/   # CRUD booking + endpoint slots.php
│   ├── fields/     # CRUD lapangan + upload foto
│   ├── rbac/       # CRUD role + matriks permission
│   └── users/      # CRUD user
├── uploads/        # Penyimpanan foto lapangan
├── .htaccess       # Proteksi akses folder internal dan file sensitif
└── index.php       # Halaman dashboard
```

## Cara menjalankan di lokal

Kebutuhan minimum: PHP 8.1+ (dengan ekstensi `pdo_mysql` dan `fileinfo`) serta MySQL 5.7+ atau MariaDB.

1. Clone repository ini:
   ```bash
   git clone https://github.com/muhar05/sistem-booking-lapangan-php.git
   cd sistem-booking-lapangan-php
   ```

2. Buat database MySQL dan import file SQL:
   ```bash
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS arenabook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root arenabook < database/arenabook.sql
   ```

3. Jika kredensial MySQL lokal berbeda dari default (`127.0.0.1`, port `3306`, database `arenabook`, user `root`, password kosong), salin template konfigurasi lalu sesuaikan:
   ```bash
   cp config/database.local.example.php config/database.local.php
   ```
   File `config/database.local.php` sudah masuk `.gitignore` agar kredensial tidak ikut ter-commit.

4. Jalankan server PHP bawaan:
   ```bash
   php -S localhost:8000
   ```

5. Buka `http://localhost:8000` di browser.

## Deploy ke VPS atau shared hosting

1. Upload seluruh isi repository ke direktori web (`public_html` pada cPanel atau document root pada VPS).
2. Buat database MySQL baru di panel hosting, pilih database tersebut di phpMyAdmin, lalu import `database/arenabook.sql`. File SQL tidak berisi `CREATE DATABASE` atau `USE` sehingga aman untuk database ber-prefix cPanel.
3. Buat file `config/database.local.php` dari `config/database.local.example.php` dan isi `DB_HOST`, `DB_NAME`, `DB_USER`, serta `DB_PASS` sesuai hosting.
4. Pastikan folder `uploads/fields/` memiliki izin tulis agar fitur upload foto lapangan berjalan normal.

## Akun demo

Ketiga akun berikut sudah terpasang otomatis saat import `database/arenabook.sql`:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@arenabook.com` | `admin123` |
| Operator | `operator@arenabook.com` | `operator123` |
| Customer | `customer@arenabook.com` | `customer123` |

## Identitas penyusun

- Nama: Muhar Ferdiansyah
- NIM: 231011401057
- Kelas: 07TPLE005
- Mata Kuliah: Pemrograman Web II
