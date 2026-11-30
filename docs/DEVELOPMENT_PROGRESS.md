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
