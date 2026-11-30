# Roles dan Permissions

Role dan permission disimpan oleh package Spatie Permission; tidak ada tabel role kustom.

## Role bawaan

| Role | Cakupan |
|---|---|
| `super-admin` | Administrasi permission, user admin, security, approval withdrawal/expense, audit; tidak dapat dihapus/diturunkan melalui alur biasa |
| `admin` | Dashboard, user, template/kategori, paket/voucher, orders/payments, CMS, settings, audit sesuai permission |
| `accounting` | Revenue, expense, ledger, reconciliation, reports, withdrawal request/manage |
| `user` | Profil, pembelian, editor dan pengelolaan undangan sendiri |

Route admin mengharuskan autentikasi, akun aktif, verifikasi email, role admin/super-admin, dan permission khusus route. Route Accounting mewajibkan role accounting/super-admin dan `accounting.view`; mutasi tambahan memerlukan `accounting.manage`. Route Super Admin memakai `super-admin` serta permission terkait. Data undangan/order privat juga diperiksa berdasarkan pemilik.

Permissions bawaan meliputi:

`dashboard.view`, `users.view`, `users.manage`, `templates.view`, `templates.manage`, `packages.manage`, `vouchers.manage`, `orders.view`, `orders.manage`, `payments.verify`, `cms.manage`, `settings.manage`, `accounting.view`, `accounting.manage`, `withdrawals.approve`, `withdrawals.manage`, `security.manage`, dan `audit.view`.

## Bootstrap/operator

Untuk instalasi production baru:

```powershell
php artisan db:seed --force
php artisan app:create-super-admin
```

Command kedua membutuhkan terminal interaktif, meminta password tersembunyi dan konfirmasi, membuat email verified, serta memberi seluruh permission yang telah di-seed kepada role `super-admin`. Jalankan hanya oleh operator deployment tepercaya. Jangan simpan password admin pada source, seeder, command argument, atau log.

Perubahan role/permission melalui UI Super Admin memperbarui cache Spatie. Jika data permission diubah langsung melalui SQL/Tinker, jalankan:

```powershell
php artisan permission:cache-reset
```
