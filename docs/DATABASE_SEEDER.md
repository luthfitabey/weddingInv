# Database Seeders and Initial Setup

## What is seeded

`DatabaseSeeder` runs the following seeders in dependency order:

1. `RolePermissionSeeder` creates the four Spatie roles and the application's permissions.
2. `UserSeeder` runs only when at least one initial-account email or password is configured.
3. `TemplateCategorySeeder` adds the design-style and event categories.
4. `InvitationTemplateSeeder` adds the five registered invitation templates.
5. `PackageSeeder` adds the sample package catalog and features.
6. `PublicCmsSeeder` adds a starter banner, FAQs, and unpublished Terms/Privacy pages.
7. `WebsiteSettingsSeeder` adds brand, SEO, and homepage defaults without mail/payment secrets.
8. `DemoDataSeeder` runs only in `local` and `testing`.

The chart of accounts is created by the financial-ledger migration; it is not seeded a second time. Seeders use stable keys and `firstOrCreate` so rerunning them does not duplicate their records or overwrite ordinary catalog, CMS, settings, or demo-user edits. Demo rows include sample users, a voucher, orders/payments, invitations, portfolio/testimonials, and contact messages; they are not production fixtures.

The built-in role baseline is assigned when a non-super-admin role is first created. Existing admin/accounting permission assignments are preserved on reruns, while `super-admin` receives all current web permissions. Use the Super Admin UI to make ongoing role changes. The permission cache is cleared around seeding.

An existing template is deactivated if its configured registry view no longer exists. No uploaded template code is seeded or executed.

## Local setup

From the project root, after configuring `.env` and creating the database:

```powershell
php artisan migrate
php artisan db:seed
```

Running `php artisan db:seed` again is safe. Demo data is created only when `APP_ENV` is `local` or `testing`. `.env.example` includes the existing demo password for local use only; change it before sharing a development environment.

Run the seeder tests without touching the configured MySQL database:

```powershell
php artisan test --filter=DatabaseSeederTest
```

The PHPUnit configuration uses SQLite in-memory.

## Initial operator accounts

The example `.env` leaves all `APP_SEED_*` account values blank. With all six credentials blank, `UserSeeder` is skipped. Do not commit credentials.

There are two supported bootstrap approaches:

### Recommended: interactive super-admin command

After migrations and role seeding, create the first production operator with a hidden, confirmed password prompt:

```powershell
php artisan db:seed --force
php artisan app:create-super-admin
```

Run the command from a trusted interactive terminal. Do not put the password in command arguments, source code, logs, or shell history.

### Environment-configured operator accounts

If the deployment specifically needs all three initial operator accounts, set all email/password pairs in the deployment environment before seeding:

- `APP_SEED_SUPER_ADMIN_EMAIL` and `APP_SEED_SUPER_ADMIN_PASSWORD`
- `APP_SEED_ADMIN_EMAIL` and `APP_SEED_ADMIN_PASSWORD`
- `APP_SEED_ACCOUNTING_EMAIL` and `APP_SEED_ACCOUNTING_PASSWORD`

Passwords must be at least 12 characters with uppercase, lowercase, numeric, and symbol characters. All three email addresses must be distinct. If any account credential is supplied, all six values become required; invalid or incomplete configuration aborts seeding. The seeder creates active, verified accounts and hashes passwords. On reruns, it does not reset an existing account's password/status. It also refuses to promote an existing user who does not already have the configured role.

Use one bootstrap method, not both. Remove the environment passwords after successful setup unless they are deliberately retained for idempotent re-seeding.

## Sample catalog and production safety

The `APP_SEED_TEMPLATE_PRICE_*` and `APP_SEED_PACKAGE_PRICE_*` values in `.env.example` are sample prices in IDR. Review them before making the catalog public. Seeders do not update a catalog row that already exists, so change existing prices through the admin interface rather than expecting a later seed to apply new defaults.

The production `DatabaseSeeder` still creates the baseline role/permission data, catalog, starter CMS rows, and non-secret settings. It does **not** create demo users, orders, vouchers, invitations, portfolios, testimonials, or demo ledger entries. Legal pages are deliberately unpublished starter text and must be reviewed before publication. Contact, social, mail-sender, and payment settings remain blank/disabled until configured.

Never use `migrate:fresh` or `db:wipe` on a database containing application data. Back up before production migrations; see [Backup and Recovery](BACKUP_AND_RECOVERY.md).
