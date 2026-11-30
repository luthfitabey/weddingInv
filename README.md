# Elora's Invitation

Laravel application for digital invitations: public template catalogue, user accounts, invitation editor, guest/RSVP tools, checkout, admin, accounting, and super-admin tools.

## Requirements

- PHP 8.3 or later with Composer
- MySQL/MariaDB for local XAMPP or production
- Node.js and npm for compiling Vite assets

## Quick start

For Windows/XAMPP, follow [docs/INSTALLATION.md](docs/INSTALLATION.md). In short: create a database, copy `.env.example` to `.env`, configure the database, then run:

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan storage:link
php artisan serve
```

The demo accounts/data are restricted to `local` and `testing`. Do not use the demo seeder as a production administrator bootstrap. For production, follow [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) and create an operator with `php artisan app:create-super-admin`.

## Tests

`php artisan test` uses the isolated SQLite in-memory connection declared in `phpunit.xml`; tests do not use the MySQL database from `.env`. See [docs/INSTALLATION.md](docs/INSTALLATION.md#testing).

## Documentation

- [Local installation (Windows/XAMPP)](docs/INSTALLATION.md)
- [Database schema and migrations](docs/DATABASE.md)
- [Database seeding and initial operator setup](docs/DATABASE_SEEDER.md)
- [Roles and permissions](docs/ROLES_AND_PERMISSIONS.md)
- [Checkout and payment flow](docs/PAYMENTS.md)
- [Deployment checklist](docs/DEPLOYMENT.md)
- [Backup and recovery](docs/BACKUP_AND_RECOVERY.md)
- [Batch 05 audit and release status](docs/RELEASE_AUDIT.md)
- [Development progress](docs/DEVELOPMENT_PROGRESS.md)

Do not deploy until the open verification items in the release audit have been completed.
