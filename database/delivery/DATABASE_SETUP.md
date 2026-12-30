# LibraryHub Database Setup

## Engine

LibraryHub currently uses SQLite. The intended Laravel database configuration is:

```env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/library/database/database.sqlite
```

On Windows, an absolute path is recommended, for example:

```env
DB_DATABASE=C:\project_for_college\back_end\Library\database\database.sqlite
```

The delivered SQL files are SQLite SQL. Do not import them into MySQL or PostgreSQL without a database-specific conversion.

## Recreate with migrations

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database\database.sqlite -Force
php artisan migrate
php artisan db:seed
```

If no migration should be rerun, only use migrations on a new database. The application migrations are the primary schema mechanism.

## Recreate with SQL

1. Create an empty SQLite database file:

```powershell
New-Item -ItemType File -Path database\libraryhub-import.sqlite -Force
```

2. Import the schema:

```powershell
sqlite3 database\libraryhub-import.sqlite ".read database/delivery/libraryhub_schema.sql"
```

If `sqlite3` is unavailable, PHP PDO or a compatible SQLite administration tool can execute `libraryhub_schema.sql`.

3. Set `.env`:

```env
DB_CONNECTION=sqlite
DB_DATABASE=C:\full\path\to\database\libraryhub-import.sqlite
```

4. Optionally seed non-sensitive sample content:

```powershell
sqlite3 database\libraryhub-import.sqlite ".read database/delivery/libraryhub_seed_data.sql"
```

## Required Laravel variables

```env
APP_KEY=
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=log
FIREBASE_CREDENTIALS=
QUEUE_CONNECTION=database
```

Configure real SMTP variables only for OTP email delivery. Firebase credentials are required only for external push notifications.

## Create an Admin

Do not put a real password in source control:

```powershell
php artisan library:create-admin --phone="+10000000000" --email="admin@example.com"
```

The command prompts for a secure password when `--password` is omitted.

## Troubleshooting

- **Database file not found:** ensure the file exists and the `.env` path is absolute and correct.
- **Foreign key or migration failure:** use a brand-new database file and run migrations without `migrate:fresh`.
- **OTP email not sent:** use a real SMTP configuration or `MAIL_MAILER=log` only for local development.
- **Push notifications absent:** configure Firebase and a valid server credential file; in-app notifications do not require Firebase.
