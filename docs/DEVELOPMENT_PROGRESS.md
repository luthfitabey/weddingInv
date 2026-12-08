# Development Progress

## Batch 06 — UI/UX Friendly Landing Page Redesign & Refinement

**Status: implementasi selesai; seluruh test suite lulus (137 test, 1.128 assertion). Visual QA browser belum dijalankan pada batch ini (tidak tersedia browser automation di lingkungan kerja).**

### Audit UX yang ditemukan

- **Critical**: banyak variabel CSS semantik (`--ivory`, `--ink`, `--gold`, `--gold-dark`, `--muted`, `--white`, `--beige`, `--champagne`, `--radius`, `--transition-fast`, `--success`, `--danger`) dipakai tetapi tidak pernah didefinisikan sehingga warna teks, aksen, dan transisi di seluruh halaman publik gagal dirender sesuai palet.
- **Critical**: `AdminCmsController::updateHomepage` memvalidasi section terhadap daftar hard-coded yang tidak memuat `management`, sehingga menyimpan urutan homepage dari admin selalu menolak/menghapus section management showcase.
- **Critical**: section statistik menampilkan kartu palsu ("Ulasan Positif —"), merender nilai `null` sebagai `0`, dan row statistik berada di luar `.container`.
- **High**: urutan section default belum mengikuti user journey (social proof setelah management); navbar memiliki 6 menu tanpa active state; menu mobile homepage berlatar terang namun link berwarna putih; rasio kartu template tidak konsisten desktop/mobile; panel preview management showcase berada di bawah daftar 7 fitur pada mobile; features hanya 4 butir dengan Amplop Digital absen; scroll cue hero menunjuk anchor yang bisa hilang saat section CMS dinonaktifkan.
- **Medium**: pilihan bisnis (template gratis / pembelian individual / paket premium) tidak dijelaskan di section harga homepage; tombol 42px di bawah target sentuh 44px; footer belum menampilkan WhatsApp dari pengaturan; link kategori template bergaya teks biasa.

### Perubahan

- `app/Services/PublicCmsService.php` — urutan default homepage mengikuti journey: hero → stats → brand → management → features → templates → showcase → how-to → pricing → portfolio → testimonials → faq → final-cta; normalizer memetakan dua default lama ke default baru tanpa menyentuh urutan kustom admin; method publik `allowedHomeSections()`; cache key dinaikkan ke v4.
- `app/Http/Controllers/AdminCmsController.php` + `resources/views/admin/cms/index.blade.php` — validasi dan teks bantuan memakai daftar section terpusat (termasuk `management`).
- `database/seeders/WebsiteSettingsSeeder.php` — urutan section seed mengikuti default baru.
- `resources/views/layouts/public.blade.php` — menu 5 item (Beranda, Fitur, Template, Harga, FAQ) dengan `aria-current`/active state; footer menambah tautan WhatsApp yang dinormalisasi seperti halaman kontak.
- Section homepage — `hero` (scroll cue dinamis mengikuti section aktif), `stats` (hanya angka nyata > 0, section disembunyikan bila kosong, berada di dalam container), `features` (6 kelompok manfaat), `pricing` (explainer tiga pilihan bisnis, tanpa mengubah logika harga/checkout).
- `public/css/site.css` — alias variabel semantik dipetakan ke palet Elegant Champagne; target sentuh tombol 44px; kartu template ber-rasio 4:5 konsisten; grid fitur 3×2 dengan garis 1px; management showcase mobile (preview di atas + chip fitur horizontal snap-scroll); menu mobile homepage open-state berlatar terang dengan link gelap; chip filter kategori; style active/scrollspy navbar.
- `public/js/home.js` — scrollspy menu navigasi dan penutupan menu mobile otomatis setelah tautan dipilih.
- Test — `PublicCmsTest` menambah verifikasi urutan journey default dan stats tersembunyi tanpa data; `AdminManagementTest` menambah regresi penyimpanan section `management` lewat admin.

### Verifikasi Batch 06

- `php artisan test` — 137 test lulus, 1.128 assertion (1 risky test existing, tidak terkait perubahan).
- PHP lint semua file yang diubah, `node --check public/js/home.js`, `php artisan view:cache`, dan Pint lulus.
- Tidak ada perubahan pada autentikasi, permission, migrasi, checkout, harga, voucher, atau template undangan pelanggan.
- Browser visual QA (desktop/mobile) belum dilakukan pada batch ini; verifikasi visual manual disarankan sebelum rilis.

## Batch 05.5 — Premium Public Landing Page

**Status: implementasi selesai; uji layout browser lulus pada database sementara, tetapi data katalog dan video aktual belum tersedia untuk uji visual penuh.**

- Mengganti hero placeholder dengan layout editorial responsif, navbar transparan yang menjadi solid saat scroll, CTA register/dashboard, section CMS brand/features/template/showcase/how-to/pricing/testimonials/FAQ/final CTA, dan footer legal yang sudah ada.
- Katalog homepage mengambil template aktif berstatus published, kategori aktif, thumbnail yang benar-benar ada, status/harga template aktual, serta link ke detail atau preview yang tersedia. Paket dan harga memakai data paket aktif dan `current_price`.
- Hero akan memakai video lokal `public/assets/videos/hero-wedding.mp4` jika tersedia, tanpa audio; video hanya dimuat pada desktop yang mengizinkan motion/data. Poster memakai `public/assets/images/hero-poster.webp` atau banner CMS yang memiliki file; fallback terakhir adalah artwork lokal yang sudah ada. Repository belum menyediakan footage wedding berlisensi atau poster foto, jadi video belum dapat diputar sampai aset tersebut ditambahkan.
- Poster hero di-preload melalui `<link rel="preload" as="image">` (pada `@push('styles')` section hero) sehingga LCP hero teroptimasi. Navbar benar-benar transparan di atas video hero pada state awal dan berubah solid (background ivory + bayangan) saat halaman digulir (`is-scrolled`), dengan tautan navigasi berwarna putih di atas video dan gelap setelah discroll. Video tidak muat otomatis pada mobile, koneksi hemat data, atau `prefers-reduced-motion`.
- Showcase memakai halaman preview template aktual jika tersedia, bukan gambar dashboard/editor yang direka. Belum tersedia screenshot aplikasi aktual untuk dashboard/editor/manajemen tamu pada source assets.
- FAQ CMS aktif tetap digunakan; FAQ faktual bawaan hanya tampil bila belum ada konten. Testimoni menampilkan record CMS aktif atau brand statement tanpa klaim/testimoni fiktif.
- CMS dapat mengatur urutan section; pilihan `brand`, `showcase`, dan `final-cta` ditambahkan.

### Verifikasi Batch 05.5

- `php artisan test` — 134 test lulus, 1,117 assertion; runner tetap melaporkan satu risky test existing. `PublicCmsTest` (landing page): 16/16 test lulus, 92 assertion, memverifikasi halaman root, salinan cache, urutan section, katalog terbit, detail template, kontak, dan metadata publik.
- `php artisan view:cache` berhasil; `node --check public/js/home.js`, PHP lint, Pint pada file PHP terkait, route list publik, dan `git diff --check` lulus.
- Browser diuji memakai database SQLite sementara tanpa seed (MariaDB lokal menolak koneksi). Pada 1440, 1280, 768, 390, dan 360 px: tidak ada horizontal overflow, tepat satu H1, tidak ada gambar gagal dimuat atau page error. Mobile menu dapat dibuka dan ditutup; reduced-motion menjaga konten terlihat dan tidak memuat video.
- Screenshot hero desktop/mobile ditangkap dalam sesi browser, tetapi tidak diekspor sebagai file. Browser database kosong, sehingga kartu katalog/paket nyata dan tampilan dengan data production tidak diverifikasi secara visual; feature tests memeriksa data dan link template.
- Database sementara dibersihkan sesudah uji. Tidak menjalankan migrasi pada database aplikasi, tidak mengubah data demo/production, dan tidak membuat commit/push.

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
- Editor memiliki alur database-backed untuk data undangan, dynamic editable components, media/music, autosave, draft preview, publikasi, RSVP/wishes, dan berbagi tautan.
- Menambahkan feature flow test dari registrasi dan verifikasi sampai checkout/webhook, pembuatan undangan, edit data utama/lokasi, tautan tamu personal, RSVP, ucapan, dan rekap.
- Menambahkan command bootstrap super-admin production `php artisan app:create-super-admin`; password dimasukkan melalui prompt tersembunyi, bukan argumen command.
- Memperbarui README serta panduan lokal Windows/XAMPP, skema database, role/permission, pembayaran, deployment, backup/recovery, dan laporan audit.

### Kustomisasi visual berbasis template

- Lima template registry statis menyediakan schema visual untuk palet warna, font, layout cover, dekorasi, section, serta urutan section; template dinamis membatasi pilihan ke warna dan tipografi.
- Schema template disimpan di `templates.visual_config`; undangan baru menyimpan snapshot schema bersama nilai tema agar perubahan konfigurasi template tidak mengubah editor undangan lama.
- Backend memvalidasi definisi schema dan nilai user terhadap key, tipe, palet, opsi, section, serta urutan yang diizinkan. Editor menyediakan kontrol schema-driven dan preview langsung.
- Template legacy yang tidak memiliki registry key tidak menampilkan opsi visual yang tidak didukung, tetapi tetap dapat membuat undangan. Registry key eksplisit yang tidak terdaftar tetap ditolak.
- Browser memeriksa tampilan editor dan preview visual pada desktop/tablet/mobile, serta interaksi live preview dengan request penyimpanan sengaja dibatalkan. Penyimpanan perubahan visual melalui browser belum diverifikasi.

### Validasi Batch 05

- `php artisan test` — **131 test lulus, 1,101 assertion**; test memakai SQLite in-memory dari `phpunit.xml`, bukan MariaDB dari `.env`. Runner melaporkan satu risky test, `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`, yang lulus 7 assertion tetapi meninggalkan output buffer terbuka.
- `php artisan view:cache` — berhasil.
- Pint pada file PHP terkait perubahan visual — lulus.
- `node --check resources/js/app.js` dan `node --check vite.config.js` — lulus.
- `php artisan migrate:status` — seluruh 21 migration berstatus `Ran`; tidak ada migration yang dijalankan pada verifikasi ini.
- `git diff --check` — berhasil.

### Release blockers dan batasan bukti

- **Jangan deploy sebagai production dulu.** Midtrans baru diuji melalui HTTP fake, bukan transaksi merchant sandbox/live dengan callback HTTPS; SMTP/queue belum diverifikasi melalui provider.
- Alur browser untuk edit dan penyimpanan perubahan visual belum diuji end-to-end dengan data yang dipersist. Foto gallery contoh pada data demo juga merujuk ke path yang tidak tersedia di public storage.
- Rekonsiliasi statement bank/Midtrans eksternal, backup otomatis beserta restore drill, dan load/performance profiling staging belum tersedia.
- Feature test menggunakan SQLite; status migration pada MariaDB lokal terverifikasi, tetapi eksekusi migrasi di database MySQL/MariaDB bersih dan concurrency nyata (termasuk race condition withdrawal) belum diuji.
- Tidak ada browser-based E2E atau penetration test eksternal; feature tests dan source review bukan pengganti keduanya.
- Route inventory Batch 05: 160 route pada production dan 212 pada local, dengan route mockup hanya tersedia di local. Migration visual baru: `2026_12_03_080000_add_visual_config_to_templates.php`; status database lokal kini 21/21 migration `Ran`.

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

## Invitation Editor Completion Follow-up

The user editor already has database-backed forms for legacy template sections, dynamic-template editable fields, media uploads, per-tab autosave, draft preview, publishing, RSVP/wishes, and music selection. This follow-up adds a content-completeness gate before publishing static invitations, saves dirty editor tabs before submitting publication, exposes copy-link and WhatsApp sharing for published invitations, and fills missing optional couple-profile values safely in the public renderer.

Story and gallery rows can also be reordered in the editor. No migration or route changes were required.

## Invitation Editor Runtime and Media Follow-up

- Image uploads are checked for image MIME and extension and remain subject to the existing 5 MB image / 15 MB audio limits. When GD can safely decode JPEG/PNG/WebP, images are resized to a 2,400 px maximum edge and re-encoded only when the result is smaller; unsupported/oriented/large-decoded images retain their uploaded bytes. Public invitation images below the initial cover use lazy loading and async decoding; the opening cover uses high fetch priority.
- Replaced media is deleted only when it is within the invitation's media directory and no relational or invitation-content reference remains. Existing gallery quota enforcement applies when gallery entries are saved. Package snapshots do not define a general media-count or upload-size entitlement, so no additional quotas were invented; covers/story images are not incorrectly counted against the gallery quota.
- The runtime has GD WebP encode/decode support, but conversion to WebP, thumbnails, and responsive `srcset` variants are not implemented. At the end of Batch 04.1, browser/runtime checks were blocked by the stopped local MySQL server; the subsequent Batch 04.2 verification is recorded below.
- Validation: `php artisan test` — 128 tests passed, 1,075 assertions; runner reported one risky test (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`). Invitation editor focused tests passed (12 tests, 147 assertions). Pint on changed PHP files, editor JavaScript syntax check, and `git diff --check` passed.

Remaining work includes product decisions/configuration for media-count and upload-size entitlement limits, complete template-defined section visibility/layout controls, video media where supported, and browser-based mobile/desktop screenshots and end-to-end testing.

## Batch 04.2 — Database Runtime and Browser Verification

- Initial check found no MySQL/MariaDB Windows service, server process, or listener on port 3306. XAMPP MariaDB 10.4.32 is installed and its existing `weddinginv` datadir is present. During this audit an XAMPP Control Panel-managed MariaDB process came online; the direct second-start attempt reported that InnoDB `ibdata1` was not writable. Do not start a second server against the same datadir. No file permissions, database data, environment values, or migrations were changed.
- `.env` database settings and `config/database.php` resolve to the same MySQL host/port/database. Once the XAMPP-managed server was active, TCP/authentication and Laravel connectivity succeeded. `php artisan migrate:status` reports all 20 migrations `Ran`. Critical invitation, editor, guest, subscription, and ledger tables use InnoDB; MariaDB reports JSON columns as `LONGTEXT` (its JSON alias). No migration was executed because none was pending and no backup was confirmed.
- Browser verification with an existing local demo account: login, user dashboard, public template catalogue (5 entries), template library, invitation list, all 16 editor tabs, editor preview iframe and owner preview route, guest/RSVP/wishes dashboards, and published public invitation returned successfully. The published slug returns HTTP 200 without login; the existing draft slug returns HTTP 404. The cover-open interaction and countdown were observed working.
- DOM measurements at 1440, 768, and 390 CSS px reported no document horizontal overflow on the public invitation and editor. Mobile touch testing found the open sidebar covered its hamburger toggle; the mobile topbar now layers above the drawer, and opening/closing it plus selecting an editor tab was verified at 390 CSS px. Dashboard, editor, preview, template catalogue, public desktop, and public mobile screenshot captures were generated in the session. No invitation/business fields, invitation statuses, RSVP/wishes, or uploads were changed; login may have updated session state.
- Public-media limitation found: all four gallery rows on the demo published invitation reference `mockup-assets/pattern.svg`, which exists under `public/mockup-assets` but not under `storage/app/public`; `/storage/mockup-assets/pattern.svg` returns HTTP 403. Thus gallery photo rendering is not verified and those demo gallery images are broken. The demo public invitation has no audio player, and there is no guest token/RSVP form for this sample; these submission/playback flows were not browser-tested.
- Validation: `php artisan test` — 128 tests passed, 1,075 assertions; Pint, editor JavaScript syntax, and `git diff --check` passed. PHPUnit reports `PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap` as risky because the test/tested code left an output buffer open; it still passed all 7 assertions.

Batch 05 can proceed for development work now that MySQL and basic user/public routes are available. It is not a production-readiness sign-off: upload/autosave/RSVP persistence was not exercised in the browser, seeded gallery media is broken, and migration execution on a clean MySQL database plus MySQL concurrency behavior remain unverified.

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
