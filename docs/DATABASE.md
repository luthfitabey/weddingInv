# Database

## Engine dan pengujian

Development/deployment menggunakan konfigurasi koneksi Laravel pada `config/database.php` (MySQL secara default di `.env.example`). PHPUnit mengisolasi test dengan SQLite in-memory dari `phpunit.xml`; jangan mengarahkan suite tersebut ke database berisi data.

## Migrasi

Jalankan `php artisan migrate` pada lokal dan `php artisan migrate --force` saat deployment setelah backup. Migrasi saat ini:

| File | Tabel/perubahan utama |
|---|---|
| `0001_01_01_000000_create_users_table.php` | users, password reset tokens, sessions |
| `0001_01_01_000001_create_cache_table.php` | cache dan cache locks |
| `0001_01_01_000002_create_jobs_table.php` | jobs, batches, failed jobs |
| `2026_11_30_000001_create_public_cms_tables.php` | kategori/template, packages, CMS, settings, testimonials |
| `2026_11_30_000002_create_orders_payments_tables.php` | vouchers, orders/items, payments/logs, template access, subscriptions |
| `2026_11_30_000003_create_invitations_tables.php` | invitations, contents, events, stories, galleries, music, gift accounts |
| `2026_11_30_070518_create_permission_tables.php` | Spatie roles, permissions, assignments |
| `2026_11_30_080000_add_profile_and_account_status_to_users_table.php` | WhatsApp, foto profil, status/suspend akun |
| `2026_11_30_090000_create_invitation_guest_and_wish_tables.php` | tamu, RSVP, QR/check-in metadata, ucapan |
| `2026_11_30_100000_add_admin_management_fields.php` | payment verification, voucher redemption, status history, audit |
| `2026_11_30_110000_create_financial_ledger_tables.php` | accounts, journals/lines, expenses, withdrawals, reconciliation |
| `2026_11_30_120000_add_midtrans_snap_fields_to_payments_table.php` | Snap token dan redirect URL |

## Relasi inti

- `User` memiliki invitations; orders mereferensikan `user_id`. Role/permission menggunakan Spatie.
- `Invitation` memiliki contents/events/stories/galleries/music/gift accounts, guests, dan wishes.
- Status RSVP ada pada `invitation_guests`; token tamu unik dan tidak memakai nama sebagai identitas.
- `Order` menyimpan total dan snapshot `OrderItem`; pembayaran terhubung melalui `Payment` dan `PaymentLog`.
- Pembayaran sukses memberi `user_template_access` dan membuat jurnal revenue idempotent.
- `FinancialJournal` memiliki baris debit/kredit; withdrawal, expense, dan reconciliation menyimpan status/history yang terkait.

Foreign key, unique constraint, dan index untuk status/lookup penting didefinisikan di migration. Sebelum menambah index pada production, ukur query dan cardinality dengan `EXPLAIN` terhadap data staging/production yang representatif.

## Seeders

`DatabaseSeeder` menyiapkan roles/permissions, katalog, CMS, dan settings dengan stable key; lihat [DATABASE_SEEDER.md](DATABASE_SEEDER.md) untuk urutan, environment variables, serta batasan data demo dan bootstrap operator. `DemoDataSeeder` hanya aktif di environment `local`/`testing`; production tidak membuat user demo.

Hindari `migrate:fresh` pada database yang berisi data. Backup dan prosedur recovery dijelaskan di [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md).
