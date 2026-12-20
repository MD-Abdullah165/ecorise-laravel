# EcoRise

EcoRise is a Laravel 12 application for environmental crowdfunding in Bangladesh. Members can browse and save campaigns, make sandbox donations, and print receipts. Administrators manage campaigns and member accounts, review donations, and export payment records.

## Screenshots

[Browse the feature gallery](docs/screenshots/README.md).

![EcoRise homepage](docs/screenshots/public/homepage.jpg)

![Admin collection reports](docs/screenshots/admin/reports/campaign-totals.jpg)

## Local setup

Use PHP 8.2 or later, Composer, and MySQL or MariaDB. EcoRise uses Blade and plain CSS, so there is no frontend build step.

1. Create an empty database. Copy `.env.example` to `.env` and set the `DB_*` values for that database. On PowerShell, use `Copy-Item .env.example .env`.
2. Run the commands below from the project directory.

```sh
composer install
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan ecorise:create-admin admin@example.com
php artisan serve
```

Open [http://localhost:8000](http://localhost:8000). The administrator command prompts for a name and password. To add sample campaigns on a development database, run `php artisan db:seed`. Sample data does not create accounts or payment records.

For an existing installation, keep its `.env` and application key. Back up the database before applying new migrations. Archived campaigns keep their donation history and can be restored by an administrator.

## Checkout and reports

Checkout uses **bKash Sandbox**. Set the `BKASH_SANDBOX_*` values in your local `.env` to enable test payments. Sandbox payments stay out of funding totals in the main application. A separate instance configured with the `bkash-demo` environment can use its own database and include test donations in demo totals. [bKash Demo Merchant Portal](https://merchantdemo.sandbox.bka.sh/)

The donation register filters by campaign, payment reference, status, and date. Its CSV export contains transaction references, record IDs, and available phone numbers. Members can print receipts for their own completed payments.

Administrators can open **Reports** to view completed BDT collections by campaign and day, using the local display time zone. The report separates recorded collections from sandbox test payments. It includes payment references and phone numbers, and supports downloads as a three-sheet Excel workbook or a PDF. Older records use the original donation date and, when available, the member's current contact number. New donations retain the contact supplied at checkout and the verified wallet number when it is provided by bKash.

The Excel exporter requires PHP's ZIP and XMLReader extensions (in addition to the application's existing PHP requirements).

## Tests

```sh
php vendor/bin/pint --test
php vendor/bin/phpunit
composer audit --locked
```

Tests use SQLite in memory by default. For MySQL testing, set `DB_CONNECTION=mysql` and point `DB_DATABASE` to a dedicated test database. The suite rebuilds its schema.

## Deployment

Serve `public/` over HTTPS. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to the HTTPS address, and `SESSION_SECURE_COOKIE=true`. Store credentials outside version control and preserve `storage/app/public` across releases. [Laravel deployment guide](https://laravel.com/docs/12.x/deployment)

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Create the administrator interactively. Configure SMTP before enabling `PASSWORD_RESET_ENABLED`. Live payments require a separate production bKash integration. The `/up` route is available for health checks.
