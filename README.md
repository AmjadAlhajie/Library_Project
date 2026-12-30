# LibraryHub Laravel Backend

## Requirements

- PHP 8.2+
- Composer
- SQLite (active local database; MySQL is also supported)
- Node.js/npm for Laravel assets

## Local setup

```powershell
cd C:\project_for_college\back_end\Library
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

For this project, set these values in `.env` (the checked-in template defaults to MySQL):

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Generate an application key only for a new `.env` with an empty `APP_KEY`; do not replace an existing key. For an existing installation, inspect `php artisan migrate:status` and make a verified backup before any schema changes. Never run `migrate:fresh` or `db:wipe`.

For a new `.env` only, this safely generates the key when it is empty:

```powershell
if (Select-String -Path .env -Pattern '^APP_KEY=$' -Quiet) { php artisan key:generate }
```

For a new, empty local database only, create the SQLite file if it does not exist, then apply migrations, seed the demo catalogue, publish storage, and copy book covers:

```powershell
if (!(Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null }
php artisan migrate
php artisan db:seed --class="Database\Seeders\CategorySeeder"
php artisan db:seed --class="Database\Seeders\BookSeeder"
New-Item -ItemType Directory -Force storage\app\public\books_photos | Out-Null
Copy-Item ..\..\front_end\libraryhub_project\assets\images\books\*.jpg storage\app\public\books_photos\
if (!(Test-Path public\storage)) { php artisan storage:link }
```

These commands are for a fresh local database, not the teammate's database or an existing database with customer records. `BookSeeder` uses `firstOrCreate` and does not refresh existing records.

## Database

The current local database is SQLite at `database/database.sqlite`; all 20 migrations are applied. Create a unique, restorable backup before any database write:

```powershell
Copy-Item database\database.sqlite database\database.sqlite.backup-YYYYMMDD-HHMMSS.bak
```

The verified final local backup is `database\database.sqlite.backup-final-20261229-2319.bak`. It contains existing local records; do not publish or share it. Laravel migrations provide the schema; no data export is included.

Check applied migrations with:

```powershell
php artisan migrate:status
```

## Customer API

- `POST /api/register`
- `POST /api/verify-email-otp`
- `POST /api/resend-email-otp`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/books/all`
- `GET /api/books/search?q=...`
- `GET /api/books/search/{title}` (legacy title search)
- `GET /api/books/{id}`
- `GET /api/categories`
- `GET /api/categories/{id}/books`
- Cart and favorites routes
- `POST /api/confirmOrder`
- `GET /api/orders`
- Profile and notification routes
- `GET /api/notifications/unread-count`
- `GET /api/wallet`
- `GET /api/wallet/transactions`
- `POST /api/confirmOrder` with optional `{"payment_method":"wallet"}`
- Admin reports: `/api/admin/reports/borrowing`, `/api/admin/reports/most-borrowed`, `/api/admin/reports/revenue`

Book search accepts `q`, `title`, `author`, `category`, and `id`. It also supports book ID in `id`.

Customer authentication uses Sanctum. Email OTP is required for customers, but Admin authentication is separate.

## Admin dashboard

Start the web server and open `http://127.0.0.1:8000/admin/login`. The dashboard uses a separate Admin guard and phone/password login; customer accounts do not grant Admin access.

- Available books: add, edit, delete and view
- Borrowing orders: filter, view details and update statuses
- Borrowing status: preparing, sent, received
- Payment status: paid or unpaid (stored as `paid` / `pending`)
- Date-filtered reports for borrowed books and borrowing orders

The current database already contains Admin accounts; use the existing credentials for the Admin dashboard. For a new installation only, an Admin can be created without changing existing accounts by running the interactive seeder:

```powershell
php artisan db:seed --class="Database\Seeders\AdminSeeder"
```

It prompts for the name, a unique phone number, and a hidden password; it refuses a phone number already assigned to an Admin and leaves existing accounts unchanged. Admin API routes use separate Sanctum Admin authentication.

## Email and return reminders

The local queue uses the database connection, so run a worker in a separate terminal. SMTP is configured locally, but real Gmail delivery must be verified with the configured account.

Start the queue worker in a separate terminal:

```powershell
php artisan queue:work
```

Run the daily reminder scheduler in another terminal with `php artisan schedule:work`. For deployment, run `php artisan schedule:run` every minute through the host scheduler.

Notifications are stored in Laravel's database and shown in the Flutter application's notification inbox. Push notifications and Firebase Cloud Messaging are not used.

## Start the local services

Open separate PowerShell terminals from this folder:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
php artisan queue:work
```

```powershell
php artisan schedule:work
```

The API base path is `http://<host>:8000/api`; use `10.0.2.2` from an Android emulator, or `adb reverse tcp:8000 tcp:8000` plus `127.0.0.1` from a USB-connected Android device.
