# Batch 05 — Integration, QA & Deployment Audit

## Batch 05.5 — Public Landing Page Update

Homepage publik telah mendapat hero editorial dengan integrasi video lokal opsional, fallback poster/banner, CTA yang memakai route aplikasi, section CMS tambahan, katalog/paket dari sumber database, serta motion yang menghormati reduced-motion dan koneksi mobile. Navbar benar-benar transparan di atas video hero dan berubah solid saat halaman digulir; poster hero di-preload melalui `<link rel="preload" as="image">`. Tidak ada aset video wedding lokal saat implementasi (tidak dibuat file palsu), sehingga perilaku autoplay belum dapat diverifikasi; struktur siap terima `public/assets/videos/hero-wedding.mp4` dan `public/assets/images/hero-poster.webp`. Footage dan poster foto berlisensi masih dibutuhkan.

`php artisan test` lulus (134 test, 1,117 assertion; satu risky test existing). `PublicCmsTest` (landing page): 16/16 test lulus, 92 assertion. `view:cache`, JavaScript syntax, PHP lint/Pint, route list, dan `git diff --check` lulus. Browser checks memakai SQLite sementara tanpa data seed: pada 1440/1280/768/390/360 tidak ada horizontal overflow, gambar gagal, atau page error; mobile menu dan reduced-motion diperiksa. Database MariaDB lokal `127.0.0.1:3306` menolak koneksi, sehingga data katalog/paket aktual tidak diuji visual di browser. Screenshot hero desktop/mobile ditangkap di sesi, tidak diekspor sebagai file. Preview showcase memakai route template aktual bila tersedia; screenshot dashboard/editor/manajemen tamu belum tersedia di aset repository dan tidak direka.

## Status ringkas

**Status rilis: belum siap production.** Automated tests lulus dan alur user mencakup checkout Snap yang disimulasikan, webhook, pembuatan undangan, editor database-backed, tamu, RSVP, ucapan, serta kustomisasi visual berbasis schema template. Batch 04.2 verified the local XAMPP MariaDB runtime and basic desktop/mobile browser routes; current `php artisan migrate:status` reports 21/21 migrations `Ran`. Full browser mutations/uploads/RSVP, clean-MySQL migration execution, and production checks remain outstanding. Gallery images in the existing demo record currently return HTTP 403 because its stored placeholder paths do not exist on the public storage disk.

## Matriks fitur

Status berdasarkan implementasi dan test saat ini; `Partial` berarti sebagian alur atau bukti operational belum tersedia. Tidak ada kategori `Failed test` setelah suite akhir.

| Modul | Status | Bukti / batasan |
|---|---|---|
| Public website, CMS pages, catalogue | Complete | Data CMS/template dari DB; homepage diuji |
| Authentication, profile, email verification | Complete | Laravel session/password broker; tests registrasi/login/reset/verification/profile |
| User dashboard | Partial | Fitur undangan/order/profile tersedia; landing dashboard role masih generik |
| Invitation editor | Partial | Legacy tabs, dynamic editable fields, media/music, autosave, draft preview, publishing, RSVP/wishes, and sharing are connected; publishing validates required content. JPEG/PNG/WebP optimization and safe cleanup are covered by tests. Browser checked all 16 tabs and owner preview, but did not submit changes/uploads. Visual customization is schema-driven and backend-validated; browser live preview interactions were checked with saves aborted, not persisted. No general media-count/upload-size entitlement fields exist. |
| Template visual customization | Partial | Five static template schemas expose supported colors, fonts, cover options, decorations, and sections; dynamic templates expose colors/fonts only. Schema snapshots preserve existing invitations. Automated validation and editor tests pass; persisted browser save and full-template visual review remain outstanding. |
| Template registry dan lima template | Complete | Registry key allowlist, renderer bersama, test render 5 template |
| Guest management dan personal token | Complete | CRUD/ownership, spreadsheet, QR, visit tracking, check-in diuji |
| RSVP dan wishes | Complete | Token per undangan, rate limit, moderation, rekap/export dan escaping diuji |
| QR/check-in | Complete | QR SVG lokal, check-in token dan duplikasi diuji |
| Checkout/Midtrans Snap | Partial | Snap request server-side dan alur webhook diuji dengan HTTP fake; belum dites terhadap akun sandbox/live merchant |
| Premium subscription | Partial (feature tests) | Pending/active/expired/cancelled, verified payment, same-package renewal, duration, dan expiry command diuji; recurring billing/user cancellation tidak didukung |
| Package quotas | Partial (feature tests) | Invitation/template quota dipertahankan; guest/gallery quota aktif diuji per invitation. Gallery quota is checked when saving gallery records; there is no package entitlement for general media count or upload size. |
| Webhook/revenue ledger | Complete (code/tests) | Signature, nominal exact, idempotency, fraud challenge/accept, paid status monotonic diuji; tetap perlu sandbox verification |
| Manual payment | Complete | Bukti privat, owner/admin access, single verification dan ledger diuji |
| Admin dashboard/user/templates/packages/vouchers/orders/CMS | Complete (feature tests) | Query DB, permission, transaksi/manual verification, settings/CMS diuji |
| Accounting ledger/expense/withdrawal | Complete (feature tests) | Balancing, reversal, idempotency, locking in code, approval/history dan export diuji |
| Reconciliation | Partial | Internal order/payment/webhook/ledger; belum ada statement import/API bank atau Midtrans |
| Super Admin roles/permissions/admin/security | Complete (feature tests) | Spatie, cache clear, least-privilege dan super-admin protection |
| Notifications | Partial | Laravel notifications ada; `.env.example` mailer `log`, SMTP delivery belum diverifikasi |
| Production backup/recovery | Not implemented | Runbook tersedia; belum ada automated backup provider/job atau restore evidence |
| Production deployment/monitoring | Partial | Checklist tersedia; production environment dan monitoring belum dikonfigurasi |

## Batch 04.2 runtime verification

The local database initially refused connections because no MySQL/MariaDB process or listener was running. XAMPP MariaDB 10.4.32 and the existing `weddinginv` datadir are installed; while auditing, the XAMPP Control Panel-managed server became available. Database settings in `.env` and `config/database.php` agree. The latest `php artisan migrate:status` reports 21/21 migrations `Ran`; no migration was executed during the latest verification. Critical tables use InnoDB. MariaDB exposes Laravel JSON columns as `LONGTEXT` (the MariaDB JSON alias). The manual second-start attempt reported InnoDB `ibdata1` not writable, so only one XAMPP-managed process should use this datadir; permissions were not changed.

Browser checked demo login, dashboard, template catalogue/library, invitation list, all 16 editor tabs, preview, guest/RSVP/wishes dashboards, cover opening, countdown, and a published public invitation (HTTP 200). The existing draft public slug returns 404. At CSS viewport widths 1440, 768, and 390, editor/public document metrics showed no horizontal overflow. A mobile-nav stacking issue that blocked the hamburger after opening the sidebar was fixed; open/close and editor-tab selection were verified at 390 CSS px. Screenshot captures for dashboard, editor, preview, template catalogue, public desktop, and public mobile were generated in-session; screenshot framing is limited by the attached browser viewport. No invitation/business fields, status, uploads, RSVP, or wishes were changed.

The demo published invitation's four gallery rows use `mockup-assets/pattern.svg`, which exists in `public/mockup-assets` but not `storage/app/public`; `/storage/mockup-assets/pattern.svg` returns 403. The public page has no audio player and the sample has no guest token, so audio playback and RSVP submission were not browser-verified. Upload/autosave persistence was not exercised in the browser. The browser check is not a clean-database migration test or production sign-off.

## End-to-end and automated tests

`php artisan test` memakai SQLite in-memory (`phpunit.xml`) dan aman dari database `.env`. Test feature mencakup registrasi/verifikasi/login, checkout Snap fake, webhook/idempotency/ledger, seluruh tab editor, database persistence, media/music, dynamic templates, publish validation, invitation preview/public rendering, personal guest link, RSVP/wishes/rekap, admin, accounting, super-admin, authorization, file privacy dan exports. Latest suite: 131 tests dan 1,101 assertions lulus; runner melaporkan satu risky test (`PublicCmsTest::test_published_legal_pages_render_and_are_in_sitemap`) karena output buffer tetap terbuka, meski 7 assertion pada test tersebut lulus. Browser checks terbatas pada data dan interaksi yang disebut di atas, bukan pengganti browser write-flow atau live-payment tests.

Batch 05 visual customization automated checks: `InvitationEditorTest` and `DynamicTemplateManagementTest` cover template-specific schemas, validation, snapshots, and rendering. The complete suite passes. Pint checks the changed PHP files, `node --check` passes for `resources/js/app.js` and `vite.config.js`, Blade view compilation succeeds, and `git diff --check` passes. Visual live preview was inspected at 1440/768/390 CSS px; browser PUTs were deliberately aborted, so persisted visual changes were not verified in browser.

Hasil suite akhir dan pemeriksaan lint/build dicatat di `docs/DEVELOPMENT_PROGRESS.md`. Database MariaDB lokal tersedia dan seluruh migration tercatat `Ran`, tetapi eksekusi migrasi pada database bersih belum diverifikasi.

## Security audit

| Area | Finding |
|---|---|
| SQL injection | Query memakai Eloquent/parameter binding; raw aggregate expressions berisi SQL constants, bukan user input. |
| XSS | Blade output escaping digunakan; tidak ditemukan raw `{!! ... !!}` pada Blade scan. Wishes test memverifikasi tag `<script>` di-escape. |
| CSRF | Route mutasi memakai middleware `web`; hanya `POST /webhooks/midtrans` dikecualikan dan diverifikasi dengan signature gateway. |
| IDOR | Invitation/order di-check berdasarkan pemilik; guest token dibatasi ke invitation. Feature tests menguji lintas-owner. |
| Mass assignment | Controller memvalidasi atribut; model menggunakan fillable. Role tidak diambil dari form profil. |
| File upload | Invitation image MIME/extension validation and 5 MB image / 15 MB audio limits are enforced. Supported JPEG/PNG/WebP may be resized to a 2,400 px maximum edge and re-encoded only when smaller; existing image bytes are kept when optimization is unsupported/not beneficial. Replaced invitation media is removed only after reference checks. Finance evidence remains on private storage; web server must not expose `storage/app/private`. |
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
- Invitation image resize/compression and lazy loading are implemented; CDN, thumbnails, responsive `srcset` variants, and a cross-module image pipeline are not implemented. Local MariaDB runtime and selected browser routes were verified in Batch 04.2; clean-MySQL migration execution, concurrency/performance, and full browser write flows remain unverified.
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

`php artisan route:list --except-vendor` adalah daftar authoritative. Audit menghitung 160 route pada `APP_ENV=production` dan 212 pada `local`; additional mockup routes dimuat hanya di local. Latest migration status: 21/21 `Ran`, including `2026_12_03_080000_add_visual_config_to_templates.php`; no fresh-database migration execution was performed. Route groups:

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

**Not production-ready yet.** Before release: complete remaining editor media/layout controls and browser verification, run a real Midtrans sandbox transaction with a reachable HTTPS webhook, verify SMTP/queue behavior, test database concurrency on the target engine, set up and restore-test backups, configure TLS/reverse proxy/log monitoring, and profile staging workloads. Production mode must only be enabled with production Midtrans credentials.

## Batch 02 — Commerce Completion

The local changes add a database-backed subscription lifecycle, manual same-package renewal, hourly expiry processing, package description snapshots, active-package guest/gallery quotas, and dashboard subscription history. Existing template purchase, manual payment, voucher, webhook, and ledger flows remain in place.

Batch 02 verification: the targeted commerce tests pass (40 tests, 284 assertions), the full suite passes (106 tests, 779 assertions; one risky test is reported), Pint and `git diff --check` pass, and Blade view compilation succeeds. MySQL/production migrations and live payment-provider flows were not run.

Baseline commerce tests passed (18 tests, 153 assertions). No live Midtrans transaction, production migration, deployment, commit, or push was performed.

Known release limitations: free-form package feature labels do not enforce backend capabilities; recurring billing, user cancellation, package changes while active, and refunds are not implemented. A provider success notification arriving after local order expiry currently leaves the order/payment expired, grants no access, and does not create a revenue journal; define reconciliation/refund/liability handling before production. See `docs/PACKAGE_CHECKOUT_DESIGN.md` and `docs/PAYMENTS.md`.
