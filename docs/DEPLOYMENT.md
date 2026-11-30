# Deployment Checklist

## Prasyarat rilis

- PHP 8.3+, Composer, MySQL/MariaDB, Node/npm sesuai engine dependency.
- Domain HTTPS aktif; web server document root hanya ke folder `public`.
- SMTP/provider email aktif dan diuji untuk verifikasi/reset password.
- Koneksi database production dan storage privat/public telah disiapkan.
- Kredensial Midtrans production yang benar telah diverifikasi oleh pemilik merchant.
- Backup dan recovery runbook telah diuji di staging.

Belum ada file `.env` deployment atau live credentials di repository. Jangan klaim rilis production siap hanya berdasarkan test lokal; lakukan checklist di [RELEASE_AUDIT.md](RELEASE_AUDIT.md).

## Konfigurasi environment

Isi `.env` di server rahasia, bukan repository:

| Variable | Production |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | URL HTTPS canonical |
| `APP_KEY` | hasil `php artisan key:generate` pada instalasi; lindungi dan backup terpisah |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | user DB khusus dengan hak minimum |
| `SESSION_DRIVER` | `database` (tabel `sessions` tersedia) atau Redis; jangan pakai `array` |
| `SESSION_ENCRYPT` | `true` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_HTTP_ONLY` | `true` |
| `SESSION_SAME_SITE` | `lax` kecuali desain lintas situs mengharuskan lain |
| `CACHE_STORE` | Redis/database sesuai infrastruktur, bukan `array` |
| `QUEUE_CONNECTION` | `database` atau Redis jika memakai worker; `jobs` table tersedia |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | SMTP/provider yang diuji; jangan gunakan `log` untuk email produksi |
| `FILESYSTEM_DISK` | `local` atau storage private/public yang dirancang; file bukti ke disk privat |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY` | key production dari merchant dashboard, simpan sebagai secret |
| `MIDTRANS_IS_PRODUCTION` | tetap `false` saat verifikasi sandbox; ubah ke `true` hanya bersama key production |
| `AWS_*` | hanya bila disk S3 benar-benar diaktifkan |

Jangan pernah memakai key sandbox saat `MIDTRANS_IS_PRODUCTION=true`. Jangan commit `.env`, key, password, webhook secret, atau backup.

## Rilis aplikasi

1. Deploy kode dan dependencies; jangan expose root project.
2. Buat backup database dan storage sebelum migrasi.
3. Jalankan:

   ```powershell
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan down
   php artisan migrate --force
   php artisan db:seed --force
   php artisan app:create-super-admin
   php artisan storage:link
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan up
   ```

   Jalankan pembuatan super-admin hanya saat bootstrap pertama/oleh operator tepercaya. Command meminta password secara tersembunyi.

4. Pastikan folder `storage` dan `bootstrap/cache` writable oleh user web/worker. Jangan membuat `storage/app/private` dapat diakses langsung oleh web server.
5. Pastikan file `public/hot` tidak ada dalam artifact production. Deploy hasil build `public/build`.
6. Verifikasi `/up`, homepage, login, mail verification/reset, checkout sandbox, webhook test, manual proof private, upload image, dashboard role, logs, dan backup restore.

Sebelum migrasi, cek kompatibilitas schema pada staging. Jangan jalankan `migrate:fresh` pada production.

## Queue, scheduler, cache, dan session

- `jobs` dan `failed_jobs` tersedia. Jika `QUEUE_CONNECTION=database` atau Redis, jalankan worker terawasi (Supervisor/systemd/Windows service manager) dengan restart saat deploy, misalnya `php artisan queue:work --sleep=3 --tries=3 --timeout=90`.
- Environment contoh memakai `QUEUE_CONNECTION=sync`; tidak semua notification/job saat ini di-queue. Uji perubahan jika mengganti driver.
- Belum ada tugas aplikasi yang dijadwalkan dalam `routes/console.php`; jika scheduler dipakai kemudian, tambahkan tugas terjadwal dan jalankan `php artisan schedule:run` setiap menit dari cron/task scheduler.
- Tabel `sessions` disediakan; gunakan cookie Secure + HttpOnly melalui HTTPS dan lindungi `APP_KEY`.
- Jalankan `php artisan optimize:clear` saat mengganti konfigurasi, lalu buat cache configuration/routes/views setelah deploy.

## Logging dan incident response

Atur `LOG_CHANNEL`/`LOG_LEVEL` untuk collector yang dipantau; batasi akses log dan masa simpan. Jangan catat password, token, API key, signature, nomor rekening lengkap, atau payload file. Siapkan alarm untuk exception payment, failed jobs, login gagal, backup gagal, dan selisih reconciliation.
