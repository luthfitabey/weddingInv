# Instalasi Lokal (Windows/XAMPP)

## Prasyarat

- PHP 8.3+ dari XAMPP dan Composer
- MySQL/MariaDB dari XAMPP
- Node.js/npm yang memenuhi engine Vite pada `package-lock.json`
- Extension PHP yang dibutuhkan Composer: verifikasi dengan `composer check-platform-reqs`

Pastikan folder PHP XAMPP dan Composer tersedia di `PATH`. Periksa:

```powershell
php -v
composer --version
node --version
npm --version
```

## Setup

1. Letakkan repository, misalnya di `C:\xampp\htdocs\weddingInv`.
2. Jalankan MySQL dari XAMPP. Buat database `weddinginv` dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci` melalui phpMyAdmin.
3. Dari root project:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Atur `.env` untuk lokal. Contoh MySQL XAMPP:

   ```dotenv
   APP_NAME="Elora's Invitation"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=weddinginv
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Jangan menyalin contoh password ini ke server bersama. Gunakan user DB khusus dengan password kuat pada deployment.

5. Pasang dependency, buat application key, migrasikan database, dan isi data demo lokal:

   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate --seed
   ```

6. Pasang dependency frontend dan buat asset:

   ```powershell
   npm ci
   npm run build
   ```

7. Buat symbolic link untuk foto profil dan gambar CMS:

   ```powershell
   php artisan storage:link
   ```

8. Jalankan server lokal:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

Buka `http://127.0.0.1:8000`. Untuk Apache XAMPP, arahkan `DocumentRoot` ke folder `weddingInv\public`, aktifkan `mod_rewrite`, dan izinkan `.htaccess`. Jangan jadikan root repository sebagai document root.

## Data demo dan akun operator

`DatabaseSeeder` menyiapkan role/permission, katalog, CMS awal, dan pengaturan non-secret. Seeder memakai stable key agar aman dijalankan ulang tanpa menggandakan record atau mereset perubahan katalog/CMS yang sudah ada. `DemoDataSeeder` hanya membuat akun/transaksi demo pada environment `local` atau `testing`; data tersebut tidak dibuat di production. Detail daftar data dan perilaku idempotensi ada di [DATABASE_SEEDER.md](DATABASE_SEEDER.md).

Untuk production, migrasikan dan isi data katalog tanpa demo, lalu pilih salah satu cara bootstrap operator:

```powershell
php artisan migrate --force
php artisan db:seed --force
php artisan app:create-super-admin
```

Command operator membutuhkan terminal interaktif; password dibaca secara tersembunyi, divalidasi, di-hash, dan tidak menerima password sebagai argument command. Alternatifnya, `UserSeeder` dapat membuat akun awal super-admin/admin/accounting dengan semua variabel `APP_SEED_*` terisi; gunakan hanya pada deployment tepercaya dan jangan commit nilainya. Jangan mengaktifkan environment `local` di production.

## Testing

```powershell
php artisan test
```

`phpunit.xml` mengatur `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`. Feature tests memakai `RefreshDatabase`; jangan mengubah konfigurasi test menjadi database development/production. `php artisan migrate:status` dijalankan langsung tidak memakai override PHPUnit dan dapat membaca koneksi `.env`; jangan menggunakannya sebagai bukti test memakai database terisolasi.

## Email dan pembayaran

Untuk lokal tanpa mail server, `.env.example` memakai mailer `log`; periksa notifikasi di `storage\logs`. Transaksi Snap harus memakai kunci sandbox dan `MIDTRANS_IS_PRODUCTION=false`. Tanpa `MIDTRANS_SERVER_KEY`, checkout Midtrans menampilkan pesan konfigurasi dan menyimpan order pending; transfer manual tetap tersedia jika diaktifkan.
