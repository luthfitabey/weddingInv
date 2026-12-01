# Batch 05 — Integration, QA & Deployment Audit

## Status ringkas

**Status rilis: belum siap production.** Automated tests lulus dan alur user kini mencakup checkout Snap yang disimulasikan, webhook, pembuatan undangan, tamu, RSVP, dan ucapan. Masih perlu validasi sandbox/live merchant, SMTP, backup/restore, traffic/performance staging, dan beberapa bagian editor yang tetap mockup.

## Matriks fitur

Status berdasarkan implementasi dan test saat ini; `Partial` berarti sebagian alur atau bukti operational belum tersedia. Tidak ada kategori `Failed test` setelah suite akhir.

| Modul | Status | Bukti / batasan |
|---|---|---|
| Public website, CMS pages, catalogue | Complete | Data CMS/template dari DB; homepage diuji |
| Authentication, profile, email verification | Complete | Laravel session/password broker; tests registrasi/login/reset/verification/profile |
| User dashboard | Partial | Fitur undangan/order/profile tersedia; landing dashboard role masih generik |
| Invitation editor | Partial | Data utama dan lokasi acara tersimpan ke database dan ditampilkan di undangan publik; tab lain masih mockup dan tidak autosave |
| Template registry dan lima template | Complete | Registry key allowlist, renderer bersama, test render 5 template |
| Guest management dan personal token | Complete | CRUD/ownership, spreadsheet, QR, visit tracking, check-in diuji |
| RSVP dan wishes | Complete | Token per undangan, rate limit, moderation, rekap/export dan escaping diuji |
| QR/check-in | Complete | QR SVG lokal, check-in token dan duplikasi diuji |
| Checkout/Midtrans Snap | Partial | Snap request server-side dan alur webhook diuji dengan HTTP fake; belum dites terhadap akun sandbox/live merchant |
| Premium subscription | Partial (feature tests) | Pending/active/expired/cancelled, verified payment, same-package renewal, duration, dan expiry command diuji; recurring billing/user cancellation tidak didukung |
| Package quotas | Partial (feature tests) | Invitation/template quota dipertahankan; guest/gallery quota aktif diuji per invitation; capability fitur paket belum terpetakan dari label |
| Webhook/revenue ledger | Complete (code/tests) | Signature, nominal exact, idempotency, fraud challenge/accept, paid status monotonic diuji; tetap perlu sandbox verification |
| Manual payment | Complete | Bukti privat, owner/admin access, single verification dan ledger diuji |
| Admin dashboard/user/templates/packages/vouchers/orders/CMS | Complete (feature tests) | Query DB, permission, transaksi/manual verification, settings/CMS diuji |
| Accounting ledger/expense/withdrawal | Complete (feature tests) | Balancing, reversal, idempotency, locking in code, approval/history dan export diuji |
| Reconciliation | Partial | Internal order/payment/webhook/ledger; belum ada statement import/API bank atau Midtrans |
| Super Admin roles/permissions/admin/security | Complete (feature tests) | Spatie, cache clear, least-privilege dan super-admin protection |
| Notifications | Partial | Laravel notifications ada; `.env.example` mailer `log`, SMTP delivery belum diverifikasi |
| Production backup/recovery | Not implemented | Runbook tersedia; belum ada automated backup provider/job atau restore evidence |
| Production deployment/monitoring | Partial | Checklist tersedia; production environment dan monitoring belum dikonfigurasi |

## End-to-end and automated tests

`php artisan test` memakai SQLite in-memory (`phpunit.xml`) dan aman dari MySQL `.env`. Test feature mencakup registrasi/verifikasi/login, checkout Snap fake, webhook/idempotency/ledger, penyimpanan data utama dan lokasi editor hingga render acara publik, invitation publish, personal guest link, RSVP/wishes/rekap, admin, accounting, super-admin, authorization, file privacy dan exports. Browser-based E2E framework/live-provider tests tidak dikonfigurasi; integrated Laravel feature flow bukan bukti browser/live payment.

Hasil suite akhir dan pemeriksaan lint/build dicatat di `docs/DEVELOPMENT_PROGRESS.md`. Migration schema dan seluruh route diuji/diinventarisasi sesuai catatan progress; database MySQL lokal tidak tersedia untuk verifikasi migrasi langsung.

## Security audit

| Area | Finding |
|---|---|
| SQL injection | Query memakai Eloquent/parameter binding; raw aggregate expressions berisi SQL constants, bukan user input. |
| XSS | Blade output escaping digunakan; tidak ditemukan raw `{!! ... !!}` pada Blade scan. Wishes test memverifikasi tag `<script>` di-escape. |
| CSRF | Route mutasi memakai middleware `web`; hanya `POST /webhooks/midtrans` dikecualikan dan diverifikasi dengan signature gateway. |
| IDOR | Invitation/order di-check berdasarkan pemilik; guest token dibatasi ke invitation. Feature tests menguji lintas-owner. |
| Mass assignment | Controller memvalidasi atribut; model menggunakan fillable. Role tidak diambil dari form profil. |
| File upload | Validasi MIME/ekstensi dan ukuran diterapkan; bukti payment/finance di disk privat, gambar CMS/profile di public disk. Web server tidak boleh expose `storage/app/private`. |
| Privilege escalation | Role/permission middleware, protection super-admin, dan assignment policy diuji. Bootstrap operator menggunakan prompt password tersembunyi. |
| Session/password | Password memakai Laravel `hashed`; session cookie HttpOnly/SameSite dan secure default production. Set `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, HTTPS di production. |
| Webhook spoof/replay | Signature SHA-512 + `hash_equals`, amount exact, row locking, idempotency key dan duplicate notifications diuji. `capture` hanya sukses dengan fraud accept. |
| Sensitive data | Payment log menyaring signature; audit metadata tidak menyimpan password/secret; nomor rekening terenkripsi/hidden. |
| Concurrency | Locking database dipakai untuk payment/voucher/withdrawal; test suite tidak menjalankan proses konkurensi MySQL sesungguhnya. |

Scan source bersifat statis dan bukan penetration test. Belum ada live review reverse proxy/TLS, object storage, production database grants, atau provider controls.

## Performance and data access

- Public invitation eager-loads template, contents, events, stories, gallery, music, dan gift accounts; approved wishes dibatasi 50.
- Daftar user, orders, tamu, RSVP, wishes, CMS, journals, withdrawals, dan transaksi memakai pagination.
- Katalog/CMS memakai cache dengan invalidasi saat konten berubah; query templates/packages eager-load relations.
- Indexes tersedia untuk foreign keys, status, token, email/slug/invoice, ledger date/status, dan kategori RSVP.
- Asset build berhasil; belum ada image resize/CDN pipeline.
- Search wildcard `%query%` dan agregasi dashboard/ledger dapat menjadi bottleneck bila data tumbuh; belum ada profiler/production dataset untuk menyatakan query plans optimal. Ukur `EXPLAIN`, latency, dan query count di staging sebelum penambahan index/refactor.
- `QUEUE_CONNECTION=sync` adalah contoh default; jalankan worker hanya bila driver queue production dikonfigurasi.

## Migrations

1. `0001_01_01_000000_create_users_table.php`
2. `0001_01_01_000001_create_cache_table.php`
3. `0001_01_01_000002_create_jobs_table.php`
4. `2026_11_30_000001_create_public_cms_tables.php`
5. `2026_11_30_000002_create_orders_payments_tables.php`
6. `2026_11_30_000003_create_invitations_tables.php`
7. `2026_11_30_070518_create_permission_tables.php`
8. `2026_11_30_080000_add_profile_and_account_status_to_users_table.php`
9. `2026_11_30_090000_create_invitation_guest_and_wish_tables.php`
10. `2026_11_30_100000_add_admin_management_fields.php`
11. `2026_11_30_110000_create_financial_ledger_tables.php`
12. `2026_11_30_120000_add_midtrans_snap_fields_to_payments_table.php`
13. `2026_12_01_090000_restrict_voucher_redemption_deletion.php`
14. `2026_12_01_091000_standardize_public_brand_and_legal_drafts.php`
15. `2026_12_01_100000_complete_commerce_entitlements.php`
16. `2026_12_01_110000_add_subscription_lifecycle_and_package_description.php`

## Route inventory

`php artisan route:list --except-vendor` adalah daftar authoritative. Audit menghitung 160 route pada `APP_ENV=production` dan 212 pada `local`; additional mockup routes dimuat hanya di local. Route groups:

- Public/health: `/`, `/templates`, `/pricing`, `/portfolio`, `/faq`, `/contact`, `/pages/*`, `/terms`, `/privacy`, `/up`, `/robots.txt`, `/sitemap.xml`.
- Auth/profile: `/login`, `/register`, `/forgot-password`, `/reset-password/*`, `/email/verify*`, `/profile*`, `/dashboard*`.
- Purchase: `/checkout/*`, `/orders/*`, `/payments`.
- Invitation: `/dashboard/invitations/*`, `/invitation/{slug}`, RSVP/wishes.
- Midtrans: `POST /webhooks/midtrans`.
- Admin/Accounting/Super Admin: `/admin/*`, `/accounting/*`, `/super/*`.
- Local-only mockups: `/mockup/*`.

Route-level middleware should be rechecked after adding new mutation endpoints.

## Environment key inventory

Configure as needed from `.env.example`; values are never stored in docs:

- App/runtime: `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, locales.
- Database: `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
- Session/cache/queue: `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`, `CACHE_STORE`, `QUEUE_CONNECTION`.
- Mail: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
- Storage/optional cloud: `FILESYSTEM_DISK`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`.
- Payment: `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`.
- Frontend: `VITE_APP_NAME`.

## Release decision

**Not production-ready yet.** Before release: complete all editor tabs, run a real Midtrans sandbox transaction with a reachable HTTPS webhook, verify SMTP/queue behavior, test database concurrency on the target engine, set up and restore-test backups, configure TLS/reverse proxy/log monitoring, and profile staging workloads. Production mode must only be enabled with production Midtrans credentials.

## Batch 02 — Commerce Completion

The local changes add a database-backed subscription lifecycle, manual same-package renewal, hourly expiry processing, package description snapshots, active-package guest/gallery quotas, and dashboard subscription history. Existing template purchase, manual payment, voucher, webhook, and ledger flows remain in place.

Batch 02 verification: the targeted commerce tests pass (40 tests, 284 assertions), the full suite passes (106 tests, 779 assertions; one risky test is reported), Pint and `git diff --check` pass, and Blade view compilation succeeds. MySQL/production migrations and live payment-provider flows were not run.

Baseline commerce tests passed (18 tests, 153 assertions). No live Midtrans transaction, production migration, deployment, commit, or push was performed.

Known release limitations: free-form package feature labels do not enforce backend capabilities; recurring billing, user cancellation, package changes while active, and refunds are not implemented. A provider success notification arriving after local order expiry currently leaves the order/payment expired, grants no access, and does not create a revenue journal; define reconciliation/refund/liability handling before production. See `docs/PACKAGE_CHECKOUT_DESIGN.md` and `docs/PAYMENTS.md`.
