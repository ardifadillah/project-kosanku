# Kosanku

Aplikasi manajemen kos berbasis Laravel. Admin dapat mengelola kamar, penghuni,
akun login penghuni, serta pembayaran bulanan. Penghuni dapat melihat kamar,
status tagihan, tunggakan, dan riwayat pembayarannya.

## Fitur

- Login dengan dua peran: **admin** dan **penghuni**.
- Manajemen kamar: tambah, edit, hapus, status kamar, harga, dan fasilitas.
- Manajemen penghuni: data penghuni, kamar, dan tanggal masuk.
- Akun login penghuni: buat akun, reset password, dan hapus akun dari menu admin.
- Pembayaran bulanan otomatis dialokasikan ke periode tagihan, termasuk
  pembayaran di muka dan kelebihan bayar.
- Perhitungan tunggakan, jatuh tempo, masa toleransi, dan status lunas.
- Dashboard admin dengan data asli: kamar, penghuni belum bayar, pemasukan
  bulan ini, dan daftar penghuni yang perlu ditagih.
- Area penghuni dengan sidebar: dashboard, kamar saya, riwayat pembayaran,
  data saya, dan informasi kos.
- Pengaturan akun untuk admin & penghuni: ganti email (dengan konfirmasi
  password) dan ganti password melalui link reset bertoken.
- Manajemen informasi: admin dapat menambah, mengubah, menerbitkan, dan
  menghapus pengumuman/informasi seputar kos.
- Penghuni hanya dapat melihat informasi yang sudah diterbitkan.

## Teknologi

- Laravel 13
- PHP 8.3+ (project ini dijalankan dengan PHP 8.5 dari XAMPP)
- MySQL
- Blade (tanpa framework CSS/JS tambahan)

## Menjalankan Project

1. Pastikan MySQL sudah berjalan dan buat database bernama `kosanku`.
2. Sesuaikan konfigurasi database di `.env`:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kosanku
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. Install dependency dan siapkan aplikasi:

   ```bash
   composer install
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Jalankan server:

   ```bash
   php artisan serve
   ```

5. Buka `http://localhost:8000`.

Jika `php` belum ada di PATH pada Windows dengan XAMPP, gunakan:

```powershell
C:\xampp\php\php.exe artisan serve
```

## Akun Admin Awal

Seeder **tidak** lagi menyimpan password di dalam kode. Isi dulu di `.env`:

```dotenv
ADMIN_NAME="Admin Kosanku"
ADMIN_EMAIL=admin@domain-anda.com
ADMIN_PASSWORD=password-kuat-minimal-12-karakter
```

`ADMIN_EMAIL` **wajib diisi** — tidak ada email default di dalam kode;
`db:seed` akan gagal dengan pesan error bila kosong. Jangan biarkan alamat
placeholder di lingkungan produksi karena akun ini memiliki hak admin penuh.

Lalu jalankan `php artisan db:seed`. Jika `ADMIN_PASSWORD` dikosongkan, seeder
membuat password acak dan menampilkannya sekali di terminal. Segera ganti
password tersebut melalui menu **Pengaturan Akun**.

Nilai di `.env` hanya dipakai **saat akun dibuat**. Setelah itu kredensial
hidup di database: gunakan menu **Pengaturan Akun** (`/akun`) atau tinker untuk
mengganti email/password, lalu sinkronkan kembali `ADMIN_EMAIL` di `.env`
supaya seeder berikutnya tidak membuat akun admin baru.

Akun penghuni tidak dibuat otomatis. Admin dapat membuatkannya melalui menu
**Penghuni** dengan mengisi email dan password pada form tambah/edit penghuni.

## Perintah Berguna

```bash
# Menjalankan seluruh test
php artisan test

# Merapikan format kode
vendor/bin/pint

# Membuat ulang database beserta data awal
php artisan migrate:fresh --seed

# Memeriksa kerentanan dependency
composer audit
```

## Keamanan

Ringkasan kontrol keamanan (rate limit login, password minimal 12 karakter,
bukti transfer di disk privat, konfirmasi email, header keamanan, audit log
`auth_logs`/`activity_logs`, sanitasi CSV) beserta checklist deployment ada di
`.agent/keamanan.md`.

Sebelum rilis produksi:

1. `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`.
2. `SESSION_SECURE_COOKIE=true` dan `SESSION_ENCRYPT=true`.
3. `composer install --no-dev --optimize-autoloader` + `php artisan config:cache`.
4. Jalankan `composer audit` dan pastikan tidak ada advisory.
5. Jangan commit `.env`; gunakan pengelola rahasia milik server.

## Struktur Utama

- `app/Http/Controllers/AdminDashboardController.php` — data dashboard admin.
- `app/Http/Controllers/PenghuniAreaController.php` — halaman area penghuni.
- `app/Http/Controllers/InformasiController.php` — CRUD informasi kos.
- `app/Http/Controllers/PembayaranController.php` — pencatatan dan alokasi pembayaran.
- `app/Services/TagihanService.php` — perhitungan status tagihan dan tunggakan.
- `resources/views/layouts/penghuni.blade.php` — layout dan sidebar penghuni.
- `resources/views/admin/` — halaman admin.
- `resources/views/penghuni/` — halaman penghuni.
