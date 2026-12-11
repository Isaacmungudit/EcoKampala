# EcoKampala

EcoKampala is a responsive PHP/MySQL waste-management web application for Kampala, with a same-origin PHP session API. It helps residents report waste problems, follow collection schedules, find disposal points, and earn EcoPoints, while giving collectors, depot operators, administrators, and authority users the tools to coordinate and oversee waste services.

This repository contains source code, not a deployed service. Production hosting, verified operational data, SMS delivery, and third-party integrations still need to be supplied and configured.

## Project overview

### The problem it solves

Missed pickups, illegal dumping, overflowing bins, and unsafe e-waste disposal are difficult to report and coordinate. EcoKampala brings reporting, collection schedules, depot information, recycling rewards, and operational oversight into one application.

### Main features

- Zone-based pickup schedules, alerts, and a cached schedule view.
- Waste issue reports with photos, status tracking, and collector resolution.
- Depot locator with accepted materials, opening hours, and sorting guides.
- EcoPoints, rewards catalog, and redemption requests.
- Collector routes, stop updates, assigned reports, delay notices, and drop-off verification.
- Depot-operator verification and history for assigned depots.
- Administrator dashboard, user management, report assignment, schedule management, depot/verifier management, and audit logging.
- Read-only authority portal for oversight.
- Mobile-friendly interface with English and Luganda text.

### Intended users

- Residents and households using collection and recycling services.
- Collection crews and collectors.
- Depot operators and recycling-point staff.
- Administrators and municipal/authority oversight users.

The application currently assumes it is installed at `/projects/ecokampala` under the web root. Keep that path unless you deliberately update and retest the hardcoded API routes, redirects, and asset paths. A downloadable Android WebView APK is a follow-up after the backend is hosted at a stable public HTTPS URL; a phone cannot connect to a sandbox's `localhost`.

## Technologies and requirements

| Layer | Used by the project |
|---|---|
| Backend | PHP 8.1+ |
| Database | MySQL 8+ or MariaDB 10.5+, `utf8mb4` |
| Web server | Apache 2.4+ with `mod_rewrite` and `.htaccess` support, or equivalent Nginx rules |
| API | Same-origin JSON API under `/api/v1` |
| Authentication | PHP sessions, CSRF tokens, and password hashes |
| Frontend | Responsive HTML, CSS, and vanilla JavaScript |
| Runtime dependencies | No Composer or npm packages |

Required PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring`, `session`, and `json`. The `curl` extension is required only if you connect the optional SMS adapter.

You also need Git, write access to the web-root project directory, and database administrator access for the initial schema import. Production and mobile use require HTTPS with a valid certificate.

On Debian/Ubuntu/Kali, install the main packages with:

```bash
sudo apt update
sudo apt install apache2 mariadb-server libapache2-mod-php php-cli php-mysql php-mbstring git
# Optional, only when using the SMS gateway adapter:
sudo apt install php-curl
```

## Installation

Follow these steps for a fresh local installation. Use a disposable database and demo data only for local development.

### 1. Clone the repository

```bash
sudo mkdir -p /var/www/html/projects
sudo chown "$USER":"$USER" /var/www/html/projects
cd /var/www/html/projects
git clone https://github.com/Isaacmungudit/EcoKampala.git ecokampala
cd ecokampala
```

If you use a fork or a different document root, clone into a directory named `ecokampala` under a `projects` directory so the URL path matches the application's hardcoded `/projects/ecokampala` paths.

### 2. Configure the project directory

Make the upload directory writable by the Apache user without making the whole project writable:

```bash
sudo chown -R www-data:www-data uploads
sudo find uploads -type d -exec chmod 750 {} \;
sudo find uploads -type f -exec chmod 640 {} \;
```

Adjust `www-data` if your distribution uses a different Apache user. Ensure Apache allows the project's `.htaccess` rules; see [Apache access protection](docs/setup.md#apache-access-protection) for the recommended configuration.

### 3. Create the database and application user

Start MariaDB if it is not already running:

```bash
sudo systemctl enable --now mariadb
sudo mariadb
```

Then run the following SQL. Replace the placeholder password with a unique value and use the same password in `.env`. If your `DB_HOST` is `localhost` rather than `YOUR_IP_ADDRESS`, create the user with `'ecokampala_app'@'localhost'` instead.

```sql
CREATE DATABASE ecokampala CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ecokampala_app'@'YOUR_IP_ADDRESS' IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE ON ecokampala.* TO 'ecokampala_app'@'YOUR_IP_ADDRESS';
FLUSH PRIVILEGES;
EXIT;
```

The application account deliberately has data privileges only. Use the MariaDB administrator for the initial schema import.

### 4. Import the database schema

```bash
cd /var/www/html/projects/ecokampala
sudo mariadb ecokampala < database/schema.sql
```

For a fresh local database, you may then import the demo seed:

```bash
sudo mariadb ecokampala < database/seeds/seed.sql
```

The seed is **development/demo data only**. It contains fictitious accounts, phones, emails, addresses, depots, schedules, and rewards. Never import it into a production database. Direct SQL import always inserts the seed; the `setup.php` helper described below enforces the development-only check.

### 5. Create the `.env` file

```bash
cp .env.example .env
```

Edit `.env` with your local values. A typical local development configuration is:

```dotenv
APP_ENV=development
APP_URL=http://localhost/projects/ecokampala
APP_FORCE_HTTPS=0
DB_HOST=YOUR_IP_ADDRESS
DB_PORT=PORT_NUMBER
DB_NAME=ecokampala
DB_USER=ecokampala_app
DB_PASS=REPLACE_WITH_THE_SAME_UNIQUE_PASSWORD
SESSION_NAME=ecokampala_session
SMS_GATEWAY_URL=
SMS_API_KEY=
SMS_SENDER=EcoKampala
```

`APP_ENV=development` is required for demo seeding through `php database/setup.php`, and it enables local development OTP codes. Never use development mode in production.

Keep `.env` private and out of Git. The repository's `.gitignore` already excludes it. The PHP/Apache user must be able to read `.env`, but do not make it world-readable.

### 6. Run migrations or the setup helper

A fresh database created from `database/schema.sql` already includes the current tables, so no migrations are needed.

The optional setup helper applies the schema and then seeds demo data only when `APP_ENV=development`:

```bash
php database/setup.php
```

The database user in `.env` must have permission to create/alter tables for this helper. If you created the runtime account with data-only privileges as shown above, use the SQL import in step 4 instead.

For an existing database, do not re-import the schema or seed. Back up the database and apply the additive migrations that are relevant:

```bash
sudo mariadb ecokampala < database/migrations/20261210_depot_verifiers.sql
sudo mariadb ecokampala < database/migrations/20261210_admin_audit_log.sql
```

`depot_verifiers` is only needed if that table is missing. `admin_audit_log` is required for admin report-assignment and schedule write actions.

### 7. Start Apache and open the application

```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
sudo systemctl status apache2
```

Open:

```text
http://localhost/projects/ecokampala/
```

If you use a different hostname, replace `localhost` with your host. If Apache does not honor `.htaccess`, enable `AllowOverride` for the project directory as described in [the setup guide](docs/setup.md#apache-access-protection).

## Administrator login and demo accounts

### Administrator login

EcoKampala does not use usernames. Sign in with the account's mobile number and password.

| Field | Value |
|---|---|
| Login identifier | `+256700000004` |
| Role | `admin` |
| Password | `Password123!` |

**DEVELOPMENT/DEMO ONLY.** The seeded administrator is for a disposable local database. The email `admin@example.test` is profile/reference data and is **not** accepted as a login identifier. Never use these credentials in production.

### Demo accounts

All seeded accounts use `Password123!`. They are test-only and must be removed or changed before production. The seed uses fictitious identities, phone numbers, addresses, and `.test` email addresses; never treat them as real contact data.

| Role | Login mobile | Email | Portal |
|---|---|---|---|
| Resident | `+256700000001` | `resident@example.test` | Resident portal |
| Collector | `+256700000002` | `collector@example.test` | Collector portal |
| Depot operator | `+256700000003` | `depot.operator@example.test` | Depot portal |
| Admin | `+256700000004` | `admin@example.test` | Admin portal |
| Authority | `+256700000005` | `authority@example.test` | Read-only authority portal |

Public registration creates resident accounts. Administrators provision collector, depot-operator, authority, and additional admin accounts. Accounts with `pending` or `suspended` status cannot sign in.

### Seed demo data safely

1. Use a fresh, disposable local database.
2. Set `APP_ENV=development` in `.env`.
3. Import `database/schema.sql`, then `database/seeds/seed.sql` only into that local database, or run `php database/setup.php`.
4. Sign in with a demo account and change its password.
5. Remove or replace all demo accounts and data before any real deployment.

Do not run the seed against an existing or production database. The seed SQL file itself has no runtime environment check, so the direct import is only safe on a disposable local database. The `setup.php` helper is safer because it skips seeding unless `APP_ENV=development`.

### Change the demo password

The application does not currently have a separate administrator password-change screen. To change the seeded admin password locally:

1. Sign out of the admin portal.
2. Open `/projects/ecokampala/pages/forgot-password.php`.
3. Enter `+256700000004` and request a reset code.
4. In development mode, the reset code is shown on the page. Use it to set a new password of at least 8 characters.
5. Sign in again with the new password.

In production, password reset requires a configured SMS gateway. Without one, OTP-dependent flows deliberately fail closed. A database administrator can also replace `users.password_hash` with a value generated by PHP's `password_hash()` function.

## User roles

| Role | Main capabilities |
|---|---|
| Resident | View home, pickup schedule and alerts; submit waste reports with photos; track reports; find depots and sorting guides; view/redeem rewards; rate a collector; view contacts and call history; manage notifications, profile, zone and preferences. |
| Collector | View today's route and stops; mark stops collected or report a problem; view and resolve assigned reports; verify drop-offs at assigned depots; post delay notices; view profile. |
| Depot operator | View assigned-depot summary; verify resident drop-offs and award points; review verification history. |
| Administrator | View dashboard counts and recent activity; search, filter, create and update users; assign reports to active crews; create/cancel future pickup schedules; review depots/materials; assign/remove depot verifiers. Admin writes are recorded in `admin_audit_log`. |
| Authority | Read-only oversight of summaries, reports, operations, and depots. |

Administrators do not change depot rates, rewards, points, or resolve reports from the admin portal. Assigned collectors resolve reports through their own workflow. Depot operators can verify only at depots assigned to them unless the user is an administrator.

## Troubleshooting

| Problem | What to check |
|---|---|
| `Missing required database configuration` | `.env` is missing one of `DB_HOST`, `DB_NAME`, `DB_USER`, or `DB_PASS`. |
| `Connection refused` or `SQLSTATE[HY000] [2002]` | MariaDB is running, and `DB_HOST`/`DB_PORT` are correct. |
| `Access denied for user` | The database password and user host match `.env`. A user created for `YOUR_IP_ADDRESS` will not authenticate as `localhost`, and vice versa. |
| `Table ... doesn't exist` | Import `database/schema.sql`. For an existing database, apply the relevant migration instead of re-importing the seed. |
| Admin login fails | Use the mobile number `+256700000004`, not the email. Confirm the account is `active` and the password is `Password123!` in the disposable demo database. |
| `Seed skipped: demo seed is development-only` | Set `APP_ENV=development` in `.env` and use a disposable local database. |
| Demo seed import is rejected by the runtime account | The account has data-only privileges. Import the schema/seed with the MariaDB administrator, or run `php database/setup.php` with a user that can create/alter tables. |
| `403` for `.env`, README, docs, PDF or PNG | This is expected; these paths are intentionally blocked by `.htaccess` or server rules. If normal CSS/JS is also blocked, check `AllowOverride` and `mod_rewrite`. |
| File uploads fail | `uploads/` must be writable by the Apache/PHP user. Do not make the whole project writable or executable. |
| Login loop or session not saved over local HTTP | Set `APP_FORCE_HTTPS=0` for local development and clear old cookies. Use HTTPS in production. |
| OTP or password reset says SMS is unavailable | Configure `SMS_GATEWAY_URL` and `SMS_API_KEY`, or use development mode for local testing only. |
| Apache displays PHP source or returns 500 | Install/enable the Apache PHP module, check the PHP version and extensions, and inspect the Apache/PHP error log. |

## Security

- Never publish or commit `.env`. Use `.env.example` as the template. The original uploaded archive included a real `.env` and a hardcoded database-password fallback; rotate the old database password.
- Never use demo credentials in production. Remove or replace every demo account, contact, depot, rate, schedule, and reward before a real deployment.
- Demo seeding is development-only. `php database/setup.php` refuses to seed unless `APP_ENV=development`; the direct seed SQL must only be used on a disposable local database.
- Use `APP_ENV=production`, `APP_FORCE_HTTPS=1`, HTTPS, strong unique database credentials, and a least-privilege database account in production.
- Keep the `.htaccess` rules or equivalent server-level denies for `.git/`, `.env`, private documentation, configuration, and deliverable files. These rules block web access; they do not remove files from Git, so review PDFs and design assets before publishing the repository.
- Configure an SMS gateway before relying on registration, password reset, or mobile-number changes in production. Otherwise these OTP-dependent flows intentionally fail closed.
- Voice calls, push notifications, and mobile-money payments are not integrated. UI preferences, tips, or payment references do not dispatch real services.
- Back up the database before schema changes or migrations, keep error logs private, and replace all placeholder civic/contact data with information verified by responsible organizations.

## Scope and integration limits

- This is source code, not a hosted service. Production hosting, HTTPS, backups, and verified operational data are not included.
- SMS is not connected. Development mode can show test OTP codes; production requires an SMS provider.
- Voice, push notifications, and mobile-money payments are not implemented.
- The Android WebView APK is a follow-up after the backend is hosted at a stable public HTTPS URL.

## Project structure

| Path | Purpose |
|---|---|
| `index.php` | Entry point; redirects signed-in users to their role's portal. |
| `pages/` | Server-rendered resident, collector, depot, admin, authority, and authentication pages. |
| `api/v1/` | Same-origin JSON API, router, controllers, and shared utilities. |
| `includes/` | Shared layout, navigation, and English/Luganda translation strings. |
| `assets/` | Application CSS and JavaScript. |
| `database/` | Schema, demo seed, additive migrations, and the optional setup helper. |
| `uploads/` | User-uploaded profile and report photos; writable but non-executable. |
| `docs/` | Detailed setup, database, API, testing, and project-decision documentation. |
| `.env.example` | Safe configuration template; copy it to `.env`. |
| `.htaccess` | Apache rules that block private paths, configuration, and deliverables. |

## Contributing

1. Fork the repository and create a focused branch, for example `feature/report-filter`.
2. Follow the existing PHP, CSS, and vanilla JavaScript conventions.
3. Keep the `/projects/ecokampala` path unless you update and retest every hardcoded route and asset path.
4. Copy `.env.example` to `.env` for local work; never commit `.env`, uploads, real personal data, or production credentials.
5. Run `php -l` on changed PHP files and `node --check` on changed JavaScript files. There is no automated test suite yet; see [`docs/testing.md`](docs/testing.md) for the current checks.
6. Update the relevant documentation when behavior, setup, or security changes.
7. Do not weaken the demo-data warnings, `.htaccess` protections, or production security checks.
8. Open a pull request with a short summary, test notes, and any deployment or data considerations.

## Documentation

- [`docs/setup.md`](docs/setup.md) — local setup, production deployment, migrations, SMS and APK prerequisites.
- [`docs/update-existing-kali-install.md`](docs/update-existing-kali-install.md) — careful update steps for an existing Kali installation.
- [`docs/database.md`](docs/database.md) — schema and data integrity rules.
- [`docs/api.md`](docs/api.md) — API routes and security conventions.
- [`docs/testing.md`](docs/testing.md) — tests run and production smoke-test plan.
- [`docs/screen_inventory.md`](docs/screen_inventory.md) — implemented screen status.
- [`docs/requirements_gap_report.md`](docs/requirements_gap_report.md) and [`docs/open_project_decisions.md`](docs/open_project_decisions.md) — known requirements gaps and open decisions.
