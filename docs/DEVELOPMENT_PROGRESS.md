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
