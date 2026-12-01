# Development Progress

## Batch 01 — Authentication & User Profile

**Status: selesai.** Tidak ada pekerjaan dari batch berikutnya yang dimulai.

### Implementasi

- Menghubungkan halaman login, registrasi, lupa/reset password, verifikasi email, profil, dan ubah password ke Laravel session authentication.
- Memakai Laravel password broker dan notifikasi bawaan untuk reset kata sandi serta verifikasi alamat email.
- Registrasi memvalidasi nama, email unik, WhatsApp, password terkonfirmasi, dan persetujuan Terms/Privacy; password di-hash, akun aktif, dan role default `user`.
- Login mendukung remember me, regenerasi session, pesan kredensial yang generik, dan pembatasan percobaan per email/IP serta per IP.
- Logout meng-invalidate session dan membuat ulang CSRF token. Cookie session memakai HttpOnly/SameSite dan secure default di production.
- Role dashboard `super-admin`, `admin`, `accounting`, dan `user` memakai Spatie Permission. Route dashboard dan fitur sensitif memvalidasi role/status aktif; fitur pembelian, editor, dan admin mewajibkan verifikasi email.
- Profil memuat tanggal bergabung dan status verifikasi. Perubahan email menghapus status verifikasi lama dan mengirim notifikasi ke email baru; foto dibatasi ke JPG/JPEG/PNG/WEBP max 2 MB; tidak ada input role.
- Migration menambahkan `whatsapp`, `profile_photo_path`, dan `is_active`. Seeder akun demo menyiapkan akun aktif dan terverifikasi.

### Validasi

- Feature tests mencakup registrasi, email duplikat, login/gagal login/rate limit, logout, forgot/reset password, verifikasi dan resend, role redirect, penolakan akses admin, update profil/email, upload foto valid/tidak valid, serta ubah password.
- Test terarah: `php artisan test --filter=AuthenticationAndProfileTest` — 14 test lulus.
- Test suite penuh: `php artisan test` — 41 test lulus, 175 assertion.
- Blade: `php artisan view:cache` berhasil.
- Format PHP: Pint diterapkan pada file PHP yang berubah.

### Batasan operasional

- Konfigurasikan mailer Laravel di production untuk mengirim email verifikasi/reset. `.env.example` saat ini menggunakan mailer `log`.
- Foto profil disimpan di disk `public`; siapkan symbolic link `public/storage` pada deployment.

## Batch 02 — Guest Management, RSVP & Digital Guest Book

**Status: selesai.** Pengelolaan tamu, RSVP, dan ucapan terhubung ke database serta halaman undangan publik untuk kelima template.

### Implementasi

- Menambahkan relasi tamu dan ucapan pada undangan, tanpa membuat tabel RSVP terpisah; status RSVP disimpan pada record tamu. Data acara dan konten undangan tetap memakai model yang sudah tersedia.
- Dashboard tamu menyediakan CRUD, pencarian, filter kategori/RSVP/pengiriman, pagination, bulk delete/update, tautan personal, regenerasi token, dan QR.
- Tautan personal memakai token acak 64 karakter yang dicari dalam undangan terkait; nama pada query hanya untuk personalisasi tampilan. Kunjungan dicatat tanpa mengekspos data kontak tamu.
- Impor XLSX memakai preview, validasi baris, deteksi duplikat nama/nomor ternormalisasi, batas 5 MB/500 baris, dan laporan hasil; ekspor tamu/RSVP mengikuti filter. Nilai ekspor ditulis sebagai teks agar tidak dieksekusi sebagai formula.
- QR dihasilkan sebagai SVG lokal. Check-in memvalidasi token dalam undangan pemilik, mencatat waktu, dan menolak check-in ganda kecuali pemilik berwenang dengan role admin melakukan override.
- RSVP publik hanya memperbarui tamu yang cocok dengan token undangan; RSVP dan ucapan dapat dinonaktifkan per undangan. Pengiriman publik dibatasi rate limit. Ucapan baru berstatus pending; hanya ucapan approved yang ditampilkan dan Blade melakukan escaping output.
- Dashboard menampilkan rekap RSVP dan menyediakan filter, moderasi, penghapusan, serta ekspor. Kelima template memakai kontrak data InvitationRenderer yang sama.
- Form mockup tamu, RSVP, ucapan, pengaturan, impor, QR, dan check-in dihubungkan ke route serta controller Laravel.
- Menggunakan `phpoffice/phpspreadsheet` untuk XLSX dan `endroid/qr-code` untuk QR tanpa endpoint pihak ketiga.

### Validasi

- Feature tests mencakup CRUD dan otorisasi pemilik, deteksi duplikat, impor/ekspor, workbook tidak valid, token dan tracking, RSVP token, moderasi/XSS/rate limit, pengaturan, QR/check-in, serta integrasi kelima template.
- Test terarah: `php artisan test --filter=InvitationGuestManagementTest` — 14 test lulus.
- Test suite penuh: `php artisan test` — 55 test lulus, 296 assertion.
- Pint pada seluruh file PHP yang berubah di Batch 02 — lulus.
- Blade: `php artisan view:cache` berhasil; cache hasil kompilasi dibersihkan sesudahnya.
- Composer: `composer validate --no-check-publish` — manifest dan lock valid.
- `pint --test app database routes resources tests` masih menemukan format yang sudah ada pada file lain di luar Batch 02; file tersebut tidak diubah.

## Batch 03 — Admin Dashboard & Management System

**Status: selesai.** Menu administrasi utama kini menggunakan data database dan tindakan backend yang dilindungi autentikasi, status akun, role, dan permission.

### Implementasi

- Dashboard memakai statistik aktual user, undangan, order, pendapatan, template terpopuler, serta grafik yang dapat difilter berdasarkan periode.
- Manajemen user mendukung pencarian, filter, detail, aktivasi/nonaktifkan/suspend, serta pengiriman tautan reset password melalui broker Laravel. Route admin tidak memberi kemampuan untuk mengubah role; admin tidak dapat menaikkan role dirinya sendiri.
- CRUD template dan kategori yang tersedia dipertahankan dan dilengkapi pengaturan featured/popular, status, preview, serta perlindungan terhadap penghapusan template yang sudah tercatat pada transaksi.
- Manajemen paket mencakup harga, durasi, fitur, kuota akses, status, urutan, dan harga promosi. Item order menyimpan snapshot informasi produk dan harga sehingga perubahan katalog tidak mengubah transaksi historis.
- Voucher mendukung diskon, syarat transaksi, periode, kuota global/per-user, serta eligibility kategori/template. Checkout mengunci voucher dan mereservasi kuota secara transaksional; redemption dihitung setelah pembayaran sukses dan reservasi dilepas untuk pembayaran gagal/kedaluwarsa.
- Manajemen order/payment mencakup pencarian, filter, detail, invoice dari snapshot order, dan riwayat status. Bukti pembayaran manual disimpan privat; verifikasi/penolakan menggunakan penguncian transaksi, mencatat petugas/waktu/alasan, dan tidak dapat diproses dua kali.
- Integrasi Midtrans tetap memvalidasi signature, nominal, dan idempotensi. Notifikasi terlambat tidak menurunkan status order yang sudah paid.
- CMS mengelola konten homepage, hero/banner, FAQ, portofolio, testimoni, halaman, pesan kontak, urutan section, dan metadata SEO. Pengaturan brand, kontak, sosial, email, metode pembayaran, dan SEO juga tersedia.
- Kredensial pembayaran tidak ditampilkan dalam plaintext. Mutasi admin yang berhasil dicatat dalam audit log tanpa menyimpan payload sensitif.
- Route mockup admin diarahkan ke fitur database; menu CRUD template tetap menggunakan TemplateRegistry dan InvitationRenderer yang tersedia.

### Validasi

- Feature tests mencakup statistik dashboard, pengelolaan user dan pembatasan permission, paket/voucher, reservasi kuota, transaksi dan pembayaran manual, webhook, CMS, pengaturan, dan audit.
- Test terarah `php artisan test --filter=AdminManagementTest` — 6 test lulus, 52 assertion.
- Test terarah `php artisan test --filter=PaymentWebhookTest` — 8 test lulus, 34 assertion.
- Test suite penuh `php artisan test` — 61 test lulus, 352 assertion.
- Pint pada seluruh file PHP yang berubah di Batch 03 — lulus. `pint --test` tanpa pembatasan file masih melaporkan format pre-existing pada file di luar Batch 03; file tersebut tidak diubah.
- Blade: `php artisan view:cache` berhasil.
- Composer: `composer validate --no-check-publish` — manifest valid.

## Batch 05 — Integration, QA & Deployment

**Status: audit selesai; belum siap production.** Alur aplikasi utama telah ditinjau dan diuji dengan test suite, tetapi kesiapan produksi masih menunggu verifikasi layanan eksternal dan kontrol operasional yang dicatat pada `docs/RELEASE_AUDIT.md`.

### Integrasi dan audit

- Memperbaiki penempatan konfigurasi Midtrans agar nilai `services.midtrans.*` membaca environment dengan benar.
- Checkout kini membuat transaksi Snap dari backend, menyimpan token/redirect secara privat, memvalidasi host redirect, dan menyediakan retry untuk transaksi pending. Webhook tetap menjadi sumber status transaksi; nominal, signature, idempotensi, dan `fraud_status=accept` untuk capture diperiksa sebelum status paid.
- Editor menyimpan data utama serta lokasi acara ke database. Data lokasi tampil kembali pada undangan publik. Tab editor lain secara eksplisit ditandai masih mockup dan tidak menampilkan aksi simpan palsu.
- Menambahkan feature flow test dari registrasi dan verifikasi sampai checkout/webhook, pembuatan undangan, edit data utama/lokasi, tautan tamu personal, RSVP, ucapan, dan rekap.
- Menambahkan command bootstrap super-admin production `php artisan app:create-super-admin`; password dimasukkan melalui prompt tersembunyi, bukan argumen command.
- Memperbarui README serta panduan lokal Windows/XAMPP, skema database, role/permission, pembayaran, deployment, backup/recovery, dan laporan audit.

### Validasi Batch 05

- `php artisan test` — **76 test lulus, 551 assertion**; mencakup alur bisnis terintegrasi dan regresi authentication, guest, admin, payment, accounting, serta super-admin. Test memakai SQLite in-memory dari `phpunit.xml`, bukan database MySQL dari `.env`.
- `php artisan view:cache` — berhasil.
- Pint pada file PHP Batch 05 — berhasil.
- `composer validate --no-check-publish` — manifest valid. Composer menampilkan deprecation notice internal untuk `$http_response_header`, bukan kegagalan validasi.
- `npm run build` — berhasil; Vite menampilkan peringatan opsional bahwa `fontaine` tidak terpasang, tetapi aset berhasil dibangun.
- `git diff --check` — berhasil.

### Release blockers dan batasan bukti

- **Jangan deploy sebagai production dulu.** Midtrans baru diuji melalui HTTP fake, bukan transaksi merchant sandbox/live dengan callback HTTPS; SMTP/queue belum diverifikasi melalui provider.
- Editor 15-tab masih parsial: hanya data utama dan lokasi acara yang berfungsi penuh pada UI; foto upload, data pasangan, cerita, galeri, musik, gift accounts, RSVP/wishes settings, tampilan, dan SEO belum seluruhnya memiliki form terhubung.
- Rekonsiliasi statement bank/Midtrans eksternal, backup otomatis beserta restore drill, dan load/performance profiling staging belum tersedia.
- Pengujian penuh berjalan di SQLite. MySQL lokal tidak menerima koneksi saat dicoba, sehingga migrasi/concurrency di engine target (termasuk race condition withdrawal) perlu divalidasi pada staging MySQL.
- Tidak ada browser-based E2E atau penetration test eksternal; feature tests dan source review bukan pengganti keduanya.
- Route inventory Batch 05: 160 route pada production dan 212 pada local, dengan route mockup hanya tersedia di local. Migration baru: `2026_11_30_120000_add_midtrans_snap_fields_to_payments_table.php` (menjadi total 12 migration pada audit ini).

## Batch 04 — Accounting & Super Admin

**Status: selesai.** Modul keuangan memakai jurnal berpasangan yang seimbang dan transaksi pembayaran tervalidasi. Akses role, approval, dan aktivitas super-admin dilindungi permission serta dicatat untuk audit.

### Implementasi Accounting

- Menambahkan chart of accounts dan tabel ledger/jurnal beserta baris debit-kredit, pengeluaran, withdrawal, histori status, dan hasil rekonsiliasi. Jurnal diposting dalam database transaction, idempotency key dan nomor jurnal unik; jumlah debit/kredit wajib sama. Jurnal posted dan barisnya tidak dapat diedit; koreksi dibuat sebagai jurnal reversal yang seimbang.
- Pembayaran Midtrans tervalidasi dan pembayaran manual yang disetujui memposting satu jurnal pendapatan per payment. Webhook berulang tidak menggandakan revenue; payload payment log dibatasi ke field yang diperlukan dan tidak menyimpan signature.
- Dashboard, pendapatan, ledger, dan laporan menarik angka dari jurnal posted beserta reversal. Pendapatan menyimpan informasi referensi order/metode pembayaran. Laporan meliputi pendapatan, pengeluaran, laba/rugi, saldo, transaksi, withdrawal, jurnal, dan rekonsiliasi; filter mendukung harian, mingguan, bulanan, tahunan, dan rentang tanggal. Export XLSX menulis nilai sebagai teks untuk mencegah formula injection.
- Pengeluaran memiliki kategori, nominal, tanggal, deskripsi, bukti privat, petugas, dan status. Accounting dapat menambah/mengedit/cancel pengajuan pending; super-admin menyetujui atau menolak. Approval memeriksa saldo tersedia dan memposting jurnal; pembatalan pengeluaran posted membuat reversal dan seluruh tindakan dicatat.
- Rekonsiliasi membandingkan order/payment, notifikasi settlement Midtrans yang signature-nya telah divalidasi, bukti pembayaran manual, serta jurnal. Hasil dan selisih disimpan beserta catatan pemeriksaan; proses ini hanya melaporkan masalah dan tidak mengubah data keuangan otomatis.
- Withdrawal mengunci akun saldo untuk mencegah pengajuan melebihi saldo yang tersedia. Dana pending/approved/processing dicadangkan; alur super-admin mencakup approve, reject, processing, dan paid dengan bukti transfer privat serta histori. Nomor rekening disimpan terenkripsi dan disembunyikan dari serialisasi model; payout paid memposting jurnal distribusi.

### Implementasi Super Admin & Security

- Super-admin dapat membuat/mengubah/menghapus role khusus, mengatur permission, dan menetapkan role non-super-admin kepada pengguna. Cache Spatie diperbarui setelah perubahan. Role `super-admin`, akun super-admin, dan promosi melalui form assignment dilindungi dari pengubahan/penghapusan.
- Manajemen admin/accounting mendukung pembuatan akun tanpa password plaintext, kirim tautan reset/verifikasi, pengubahan role/status, reset password, dan halaman riwayat aktivitas per admin. Akun super-admin tidak dapat diedit melalui alur ini.
- Audit mencatat login/logout admin dan accounting, percobaan login gagal, perubahan role/permission/settings, verifikasi pembayaran, pengeluaran, withdrawal, serta mutasi admin. Log menyimpan actor/resource/waktu/IP/user-agent dan metadata yang disaring; password, token, secret, nomor rekening, dan signature tidak dimasukkan.
- Security page menampilkan percobaan login gagal dan sesi aktif/revoke hanya saat session driver database tersedia. Batas maksimum percobaan gagal dan jendela rate limit dapat diatur oleh super-admin dan digunakan oleh proses login.
- Route accounting dan super-admin memerlukan autentikasi, akun aktif, verifikasi email, role, dan permission yang sesuai. Redirect dashboard untuk kedua role kini menuju modul aktual, bukan halaman mockup.

### Validasi

- Feature tests Batch 04: `php artisan test --filter=AccountingAndSuperAdminTest` — 8 test lulus, 120 assertion. Cakupan termasuk balancing/idempotency/reversal, revenue webhook/manual, rekonsiliasi tanpa mutasi sumber, approval/cancel pengeluaran, saldo dan status withdrawal, role/permission, perlindungan super-admin, audit, login limiter, halaman, dan export XLSX.
- Test regresi `PaymentWebhookTest` — 8 test lulus, 34 assertion.
- Test regresi `AdminManagementTest` — 6 test lulus, 52 assertion.
- Test suite penuh `php artisan test` — 69 test lulus, 472 assertion.
- Pint pada seluruh file PHP yang berubah di Batch 04 — lulus.
- Blade: `php artisan view:cache` berhasil.
- Composer: `composer validate --no-check-publish` — manifest valid.

## Database Seeders & Initial Setup

**Status: selesai.** Seeders dipisahkan per domain, aman dijalankan ulang, dan data demo dibatasi ke environment `local`/`testing`.

### Implementasi

- `DatabaseSeeder` mengatur urutan role/permission, optional operator accounts, kategori, template, paket, CMS, pengaturan, dan data demo.
- Seeders katalog/CMS/settings menggunakan stable keys dan `firstOrCreate`, sehingga seed ulang tidak menggandakan record atau mereset perubahan yang sudah ada. Harga awal template/paket dapat dikonfigurasi melalui `APP_SEED_*`; nilai di `.env.example` dinyatakan sebagai contoh.
- Role default memakai Spatie. Baseline admin/accounting diberikan saat role dibuat, assignment kustom existing dipertahankan, dan super-admin diberi seluruh permission web yang tersedia.
- `UserSeeder` membutuhkan seluruh konfigurasi akun super-admin/admin/accounting ketika dipakai, memvalidasi password kuat dan email berbeda, meng-hash password, serta tidak mereset state akun. Seeder menolak menaikkan role user existing.
- `DemoDataSeeder` tidak berjalan di production, mempertahankan password/status akun demo existing, memeriksa keberadaan katalog prasyarat, dan menggunakan data finansial demo idempotent. Chart of Accounts tetap dikelola migration ledger agar tidak dibuat ganda.
- Menambahkan [DATABASE_SEEDER.md](DATABASE_SEEDER.md) dan memperbarui README, panduan instalasi, database, mockup, serta progress ini. Panduan mencakup bootstrap production, akun demo, harga contoh, dan halaman legal placeholder yang belum dipublikasikan.

### Validasi

- `php artisan test` — **83 test lulus, 602 assertion**; termasuk 7 test seeder untuk role/permission, cache/data kustom, akun awal, perlindungan promosi role, idempotensi, katalog, dan pengecualian demo production.
- Pint untuk seluruh file PHP seeder terkait dan `DatabaseSeederTest` — lulus.
- `composer validate --no-check-publish` — valid; hanya ada deprecation notice internal Composer untuk `$http_response_header`.
- `php artisan migrate:status` — seluruh 12 migration berstatus `Ran`.
- Pada database MySQL lokal `weddinginv`, `php artisan db:seed --force` dijalankan dua kali. Kedua run berhasil; jumlah baris tetap konsisten pada run kedua: 4 role, 18 permission, 5 template, 3 paket, 4 akun demo, 4 order/payment, 2 undangan, dan 1 jurnal pendapatan demo. Tidak ada akun environment-configured karena seluruh variabel tersebut kosong. Tidak menjalankan `migrate:fresh` atau `db:wipe`.

### Batasan operasional

- Data demo sekarang tersedia pada database lokal. Kredensial `Demo12345!` hanya untuk lingkungan lokal dan tidak boleh digunakan pada deployment.
- Production membutuhkan bootstrap operator melalui command interaktif atau konfigurasi semua pasangan email/password awal; jangan commit atau meninggalkan password bootstrap di environment setelah setup.
- Harga katalog contoh serta placeholder Terms/Privacy wajib ditinjau sebelum publikasi.

## Batch 01 — Public Launch Foundation Fix

**Status: selesai untuk ruang lingkup batch ini.** Tidak ada redesign landing page dan tidak ada implementasi checkout paket.

### Perbaikan

- Menyamakan brand default aplikasi, environment example, CMS defaults, layout publik/dashboard/admin, SEO fallback, email sender fallback, dan seed data menjadi **Elea's Invitation**. Pengaturan admin hanya menerima nama brand kanonis; migration data hanya memperbarui nilai lama yang persis cocok, bukan pengaturan kustom.
- `/terms` dan `/privacy` selalu menampilkan halaman publik. Konten yang belum dipublikasikan atau masih berupa marker draf tidak ditampilkan sebagai kebijakan resmi; consent registrasi menjelaskan status draf. Admin tidak dapat memublikasikan marker draf. Sitemap memasukkan hanya halaman CMS yang dapat diakses publik.
- Tombol detail template menggunakan route preview berdasarkan registry key yang valid dan route checkout template yang sudah tersedia. Preview tanpa registry key ditandai belum tersedia, bukan menghasilkan URL rusak. Login dan penyelesaian verifikasi mempertahankan URL checkout yang dimaksud.
- Harga paket memberi tahu pengguna bahwa pembelian online belum tersedia dan mengarahkan ke katalog template. Rancangan package checkout yang belum mengasumsikan aturan komersial dicatat di [PACKAGE_CHECKOUT_DESIGN.md](PACKAGE_CHECKOUT_DESIGN.md).
- Halaman kontak membaca email dan WhatsApp dari Website Settings, membentuk tautan `wa.me` untuk nomor yang valid, serta menyembunyikan nilai kosong/tidak valid dan mengizinkan email kontak kosong di admin.
- Voucher yang pernah memiliki redemption atau nilai penggunaan akan dinonaktifkan saat penghapusan diminta. Voucher tanpa penggunaan dapat dihapus. Migration baru membatasi penghapusan voucher di level foreign key agar redemption historis tidak terhapus secara cascade.

### File dan migration utama

- Public/legal: `app/Http/Controllers/PublicController.php`, `app/Services/PublicCmsService.php`, `resources/views/public/page.blade.php`, `routes/web.php`, dan `resources/views/mockup/public/auth-register.blade.php`.
- Checkout/contact/brand: `resources/views/public/template-detail.blade.php`, `resources/views/public/pricing.blade.php`, `app/Http/Controllers/ContactController.php`, `app/Http/Controllers/AuthController.php`, konfigurasi aplikasi/mail/session/cache, layout, seeders, dan `.env.example`.
- Voucher: `app/Http/Controllers/AdminCommerceController.php` dan migration `2026_12_01_090000_restrict_voucher_redemption_deletion.php`.
- Data lama: migration `2026_12_01_091000_standardize_public_brand_and_legal_drafts.php` memperbarui nilai brand legacy yang exact-match serta mengembalikan starter legal copy exact-match ke status unpublished.

### Validasi

- Feature tests terarah: `php artisan test --filter='PublicCmsTest|AdminManagementTest'` — 20 test lulus, 140 assertion.
- Suite penuh pada SQLite in-memory (`phpunit.xml`): `php artisan test` — 89 test lulus, 653 assertion, tanpa failure; runner melaporkan satu test risky.
- `php artisan view:cache` berhasil dan compiled views dibersihkan sesudahnya.
- Test hanya memigrasikan database SQLite in-memory. Database development tidak dimigrasikan atau dihapus.

### Belum selesai dan dependency berikutnya

- Legal copy final harus ditinjau/disetujui pemilik sebelum kedua halaman dapat dipublikasikan; saat ini status draf sengaja terlihat.
- Package checkout tetap belum tersedia. Sebelum implementasi diperlukan keputusan durasi/renewal, definisi kuota, entitlement saat kedaluwarsa, promosi, voucher, refund, dan akses fitur. Tabel subscription saat ini belum ditegakkan oleh service entitlement.
- Preview tidak tersedia untuk template tanpa registry key yang terdaftar.
- Tidak ada dependensi package checkout untuk integrasi CMS/contact/template-preview dalam batch berikutnya; gunakan `PACKAGE_CHECKOUT_DESIGN.md` sebagai prasyarat terpisah sebelum CTA pembelian paket ditambahkan.

## Registration Email From Header

**Status: selesai.** Registration flow tidak diubah; mail settings sekarang memiliki fallback aman.

- `ApplyMailSettings` memilih alamat settings hanya jika valid, lalu memakai `config('mail.from.address')` sebagai fallback. Nama pengirim kosong/missing memakai nama dari config. Middleware hanya menerapkan konfigurasi ketika alamat akhir lolos validasi email.
- `WebsiteSettingsSeeder` mengisi `mail.from_name` dan `mail.from_address` dari konfigurasi mail, memperbaiki nilai yang kosong saat seeding ulang, dan mempertahankan sender settings kustom yang sudah terisi. `DatabaseSeeder` sudah memanggil seeder tersebut.
- `config/mail.php` tetap menyediakan alamat fallback valid jika environment tidak mengatur `MAIL_FROM_ADDRESS`. Form admin untuk memperbarui nama/alamat pengirim tetap bekerja.
- Validasi: `MailFromSettingsTest` — 4 test lulus, 15 assertion; test mengirim verification mail dengan array transport dan memeriksa header `From`, fallback/override settings, serta seeding missing/empty/custom values. Suite penuh: 93 test lulus, 668 assertion, tanpa failure; runner masih melaporkan satu test risky yang juga ada pada suite sebelumnya.

## Batch 02 — Commerce Completion

**Status: implementasi dan validasi selesai.** Baseline Stage 0 dan suite penuh lulus; hasil verifikasi akhir dicatat di bawah.

### Implementasi

- Mempertahankan checkout template satuan, voucher, webhook, manual payment, invoice, dan accounting yang sudah tersedia.
- Memperluas akses template gratis melalui entitlement idempotent tanpa membuat order/payment/jurnal fiktif.
- Paket berbayar memerlukan durasi aktif; order menyimpan snapshot paket dan membuat subscription `pending`. Pembayaran tervalidasi mengaktifkannya, kegagalan membatalkan, dan kedaluwarsa memberi status `expired`.
- Perpanjangan manual paket yang sama dimulai sesudah periode aktif/terjadwal terakhir; paket lain menunggu expiry. Hak template dari paket yang diperpanjang ikut diperpanjang, sedangkan pembelian template satuan tidak berubah.
- Menambahkan expiry command terjadwal per jam, serta penegakan kuota tamu dan galeri per undangan dari paket aktif.
- Menampilkan deskripsi paket, status/periode/riwayat subscription dan pemisahan jenis produk di dashboard. Metode checkout Midtrans tidak tersedia ketika Server Key kosong; pengaturan kosong menolak checkout.
- Menambahkan migration `2026_12_01_110000_add_subscription_lifecycle_and_package_description.php`.

### Batasan dan keputusan aman

- Pembelian berbeda paket saat subscription aktif, upgrade/downgrade otomatis, recurring billing, dan refund tidak didukung.
- Fitur paket masih berupa teks administrator; tanpa capability key, label tersebut ditampilkan/disimpan sebagai snapshot, bukan dipakai sebagai aturan authorization.
- Kuota tamu/galeri hanya diterapkan saat ada subscription aktif; data yang sudah tersimpan tidak dihapus saat berakhir.
- Credential Midtrans diperiksa keberadaannya di checkout; key yang tidak kosong tetapi ditolak provider menghasilkan error saat transaksi dibuat.
- Callback pembayaran sukses yang tiba setelah order expired tidak memberikan entitlement maupun jurnal revenue; kebijakan refund/liability/reconciliation masih perlu ditentukan sebelum production.

### Validasi

- Baseline: `php artisan test tests\Feature\BusinessFlowTest.php tests\Feature\PaymentWebhookTest.php` — 18 test lulus, 153 assertion.
- Targeted post-change: `php artisan test tests\Feature\PaymentWebhookTest.php tests\Feature\InvitationGuestManagementTest.php` — 40 test lulus, 284 assertion.
- Full suite: `php artisan test` — 106 test lulus, 779 assertion; runner melaporkan 1 risky test (tidak menyebabkan exit failure).
- `vendor\bin\pint --test` pada seluruh PHP yang berubah dan `git diff --check` — lulus.
- `php artisan schedule:list` menampilkan `subscriptions:expire` setiap jam. Semua test menggunakan SQLite in-memory; migration MySQL/production tidak dijalankan.
