# Mockup Frontend Elea's Invitation

## Status

Dokumen ini diperbarui pada akhir setiap batch.

- Batch 1: fondasi route, data dummy, layout, komponen, dan indeks halaman mockup.
- Batch 2: halaman situs publik, katalog dan detail template, pricing, kontak, auth, legal, error, serta alur pembayaran.
- Batch 3: lima template undangan publik dengan kontrak data bersama, cover tamu, acara, cerita, galeri, RSVP, ucapan, amplop digital, dan musik.
- Batch 4: dashboard user responsif, editor undangan 15 tab dengan live preview, undangan, tamu, RSVP, ucapan, pembayaran, dan profil.
- Batch 5: dashboard AdminLTE, user, template, kategori, paket, voucher, transaksi, CMS, pengaturan, dan log.
- Batch 6: dashboard Accounting terpisah, pendapatan, pengeluaran, rekonsiliasi, penarikan, ledger, laporan, role, kelola admin, antrian penarikan, audit, dan keamanan.

## Implementasi Produksi — Batch 1

Batch 1 menambahkan skema database publik/CMS, model, factory/seeder, service cache, request kontak, route nyata, dan view produksi yang memakai data database.

Halaman produksi utama:

- `/`, `/templates`, `/templates/{slug}`
- `/pricing`, `/portfolio`, `/faq`, `/contact`
- `/terms`, `/privacy`
- `/sitemap.xml`, `/robots.txt`

Perintah setup:

```sh
php artisan migrate --force
php artisan db:seed --force
php artisan test
```

## Implementasi Produksi — Batch 2

Batch 2 menambahkan registry lima template, renderer tunggal, factory preview, route preview, dan CRUD admin template/kategori.

Peta route produksi utama:

- `/preview/template/{slug}`
- `/admin/templates`
- `/admin/template-categories`

Template registry didefinisikan di `config/invitation_templates.php`. Hanya registry key yang terdaftar dapat dirender. Renderer menolak key tidak dikenal dan tidak mengeksekusi file PHP dari input pengguna.

## Implementasi Produksi — Batch 3

Batch 3 menambahkan skema order/pembayaran, enum status, voucher, aktivasi akses permanen, webhook Midtrans dengan signature dan idempotensi, pembayaran manual privat, invoice, dan daftar pembayaran.

Route utama:

- `/checkout/{slug}`
- `/orders/{order}/instruction`
- `/orders/{order}/manual`
- `/orders/{order}/status`
- `/orders/{order}/invoice`
- `/payments`
- `POST /webhooks/midtrans`

Bukti pembayaran manual disimpan pada disk `local` pada path `payment-proofs/{order_id}` dan tidak boleh dilayani sebagai aset publik.

## Konfigurasi Database

Lingkungan pengembangan memakai MySQL:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=weddinginv
DB_USERNAME=root
DB_PASSWORD=
```

MySQL XAMPP harus aktif sebelum menjalankan migrasi atau server Laravel.

## Data demo lokal

Jalankan `php artisan migrate --seed` untuk menyiapkan CMS dan data demo. Seeder menggunakan stable key dan tidak menghapus data; seeder katalog/CMS/demo memakai `firstOrCreate`, sehingga perubahan password/status akun demo maupun perubahan master data yang sudah ada tidak di-reset pada run berikutnya. Data demo—termasuk akun, transaksi, voucher, undangan, portofolio, testimoni, dan pesan kontak—hanya dibuat pada environment `local` atau `testing`. Lihat [DATABASE_SEEDER.md](DATABASE_SEEDER.md) untuk konfigurasi akun operator dan catatan production.

Akun lokal yang dibuat untuk pemeriksaan:

| Peran | Email | Kata sandi |
|---|---|---|
| Super Admin | `demo.superadmin@example.test` | `Demo12345!` |
| Admin | `demo.admin@example.test` | `Demo12345!` |
| Accounting | `demo.accounting@example.test` | `Demo12345!` |
| User | `demo.user@example.test` | `Demo12345!` |

Undangan contoh yang sudah dipublikasikan dapat dilihat di `/invitation/demo-aditya-kirana?to=Nadya`. Akun demo dapat digunakan melalui halaman login produksi. Registrasi meminta verifikasi email; akun demo sudah ditandai terverifikasi. Halaman login, daftar, lupa/reset kata sandi, verifikasi email, profil, dan ubah kata sandi memakai session auth Laravel. Akses dashboard mockup dibatasi berdasarkan role akun.

## Implementasi Produksi — Batch 4

Batch 4 menambahkan model undangan dan konten, editor per tab, publish/unpublish, Policy kepemilikan, cache publik per slug, dan render publik `/invitation/{slug}?to=Nama+Tamu`.

Route utama:

- `/dashboard/invitations`
- `/dashboard/invitations/{invitation}/editor`
- `PUT /dashboard/invitations/{invitation}/tabs/{tab}`
- `POST /dashboard/invitations/{invitation}/publish`
- `POST /dashboard/invitations/{invitation}/unpublish`
- `DELETE /dashboard/invitations/{invitation}`
- `/invitation/{slug}?to=Nama+Tamu`

## Peta halaman

- `/` - landing page publik.
- `/mockup/...` - halaman yang diimplementasikan bertahap per batch.
- `/mockup/invitation/{slug}` - template undangan dari lima slug terdaftar.

## Komponen Blade

- `x-page-header`
- `x-stat-card`
- `x-status-badge`
- `x-empty-state`
- `x-form-field`

## Konvensi

- Semua route mockup hanya dimuat pada environment `local`.
- Data dummy terpusat di `app/Support/MockupData.php`.
- Layout situs publik menggunakan `resources/views/layouts/public.blade.php`.
- Warna identitas didefinisikan sebagai CSS variable di `public/css/site.css`.
- Teks aksi backend menampilkan toast mockup melalui atribut `data-mockup-action`.

## Migrasi ke data database

Ganti pemanggilan `MockupData` pada `MockupController` dengan query atau service repository pada tahap backend. Pertahankan bentuk array atau ubah menjadi DTO hanya jika seluruh view/template sudah menyesuaikan kontrak data.
## Audit QA — Perbaikan Critical

- Route admin template dilindungi permission `templates.manage`.
- Role dan permission menggunakan Spatie; role yang tersedia: `super-admin`, `admin`, `accounting`, `user`.
- Konfigurasi Midtrans dibaca dari `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `MIDTRANS_IS_PRODUCTION`.
- Webhook gagal/expired tidak boleh menggulung order yang sudah paid.
- Test permission dan status webhook ditambahkan.

## Implementasi Autentikasi & Profil — Batch 01

- Login, registrasi, logout, reset kata sandi, dan verifikasi email menggunakan guard session, password broker, signed URL, dan notifikasi Laravel.
- Registrasi mewajibkan WhatsApp, konfirmasi kata sandi, serta persetujuan syarat dan kebijakan privasi; akun baru aktif dengan role `user`.
- Role dashboard memakai Spatie Permission. Fitur pembelian, editor undangan, dan area admin mewajibkan email terverifikasi.
- Profil menyediakan pengubahan nama/email/WhatsApp, foto profil, dan kata sandi; perubahan email meminta verifikasi ulang. Role tidak dapat diubah dari profil.
- Kolom tambahan `whatsapp`, `profile_photo_path`, dan `is_active` ditambahkan melalui migration baru.
- Akun demo lokal/testing aktif dan terverifikasi; password tetap `Demo12345!`.

