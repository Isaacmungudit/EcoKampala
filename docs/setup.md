# Setup and deployment

## What this project is

EcoKampala is a PHP web application with a MySQL/MariaDB database and a same-origin PHP session API. It has resident and collector screens plus an initial administrator portal. This package is source code, not a deployed service. PHP and MySQL must run on a server; a later Android WebView APK must connect to the server over public HTTPS.

The app currently assumes it is installed at `/projects/ecokampala` under the web root. Keep that path unless API route bases, redirects, asset links, and frontend paths are deliberately updated and retested. For mobile use, set `APP_URL` to the public HTTPS URL including this path, for example `https://your-domain.example/projects/ecokampala`.

## Requirements

- PHP 8.1+ with PDO MySQL, fileinfo, and sessions.
- MySQL 8+ or MariaDB 10.5+.
- Apache with `mod_rewrite`/`.htaccess` support, or equivalent Nginx routing and access restrictions.
- HTTPS with a valid certificate for production/mobile use.

## Fresh local installation

1. Extract the project under the document root as `projects/ecokampala/`.
2. Copy `.env.example` to `.env`. Set `APP_ENV=development`, a local `APP_URL`, `APP_FORCE_HTTPS=0`, and credentials for a new local development database. The project-local `.env` is intentionally used in preference to conflicting global Apache `DB_*` variables.
3. Create an empty DB and dedicated app account. Example MariaDB commands (replace the password with a unique private value and use that same value in `.env`):

   ```sql
   CREATE DATABASE ecokampala CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'ecokampala_app'@'YOUR_IP_ADDRESS' IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_PASSWORD';
   GRANT SELECT, INSERT, UPDATE, DELETE ON ecokampala.* TO 'ecokampala_app'@'YOUR_IP_ADDRESS';
   ```

4. Apply `database/schema.sql`, then `database/seeds/seed.sql` only to that fresh local database. The seed contains fictitious demo accounts, depots, contacts, schedules, and rewards. The `php database/setup.php` helper only applies the demo seed when `APP_ENV=development`.
5. Ensure `uploads/` is writable by the web-server account; do not make the whole project writable.
6. Open `http://localhost/projects/ecokampala/`.

Seeded local demo sign-ins use `Password123!`: resident `+256700000001`, collector `+256700000002`, depot operator `+256700000003`, admin `+256700000004`, and authority `+256700000005`. These are development/demo credentials only; never use them in production. All five roles have sign-in portals (authority is read-only). Remove or replace all demo accounts/data before production.

## Apache access protection

The root `.htaccess` denies `.env`, Git metadata, `README.md`, SQL/Markdown/log/backup files, `database/`, `docs/`, `includes/`, API config/utils, and direct HTTP access to the deliverable PDF and design PNG. These rules only work when Apache honors `.htaccess`.

Ensure the virtual host or main Apache configuration includes equivalent protection:

```apache
<Directory /var/www/html/projects/ecokampala>
    AllowOverride All
    Options -Indexes
    <FilesMatch "(?i)^(?:\.env(?:\..*)?|\.git.*|\.ht.*|README(?:\..*)?|EcoKampala Merged Deliverable\.pdf|figma-eco\.png|.*\.(?:sql|md|log|bak|old|orig|sql\.gz))$">
        Require all denied
    </FilesMatch>
</Directory>

<DirectoryMatch "^/var/www/html/projects/ecokampala/(?:\.git|database|docs|includes|api/v1/(?:config|utils))(?:/|$)">
    Require all denied
</DirectoryMatch>
```

If policy forbids `AllowOverride All`, use the narrowest override that permits these rules (for example `AllowOverride AuthConfig FileInfo Options Limit`) and keep the server-level denies. Reload Apache after changes. Verify that requests for `.env`, `.git/config`, `README.md`, `database/setup.php`, `docs/setup.md`, `api/v1/config/database.php`, and the deliverable files return `403` or `404`, never `200`.

## Updating an existing installation

Follow [`update-existing-kali-install.md`](update-existing-kali-install.md) when replacing a project folder. Preserve its `.env` file and database. For an existing database that predates the current schema additions, take a backup, then apply the appropriate additive migrations:

```bash
sudo mariadb ecokampala < database/migrations/20261210_depot_verifiers.sql
sudo mariadb ecokampala < database/migrations/20261210_admin_audit_log.sql
```

The verifier migration is only needed if `depot_verifiers` does not already exist. The audit migration is required for admin report assignment and schedule write actions. Do not re-import seed data or rerun fresh-install scripts on an existing/production DB.

## Production deployment

1. Provision a PHP/MySQL host and domain; create a production database and least-privilege application account. Use separate DBA credentials for schema changes where possible.
2. Deploy the clean source under `/projects/ecokampala/`. Configure API/front-controller routing, an HTTP-to-HTTPS redirect at Apache/Nginx or the load balancer, and deny direct access to `.env`, `database/`, and private files. Preserve `uploads/.htaccess` protections.
3. Create `.env` from `.env.example` with `APP_ENV=production`, public HTTPS `APP_URL`, `APP_FORCE_HTTPS=1`, and unique production database credentials. Keep `.env` out of source control and public archives. Rotate any credentials included in the original upload.
4. Apply `database/schema.sql` only to a new database. On an existing DB, back it up and review/apply required migrations. Assign real verifier users to real depots in `depot_verifiers`.
5. Replace demo depots, schedules, accounts, rates, and placeholder civic/support contacts with data verified by responsible organizations.
6. Confirm uploads are writable but not executable, secure cookies are enabled, errors are logged privately, and database backups are configured.
7. Run the production smoke checks in `docs/testing.md` with non-demo accounts.

## Integration limits

SMS delivery is not connected. Production registration, password reset, and mobile-number change deliberately fail closed until an SMS provider and delivery/verification adapter are selected and configured. Never use `APP_ENV=development` in production to bypass this; development OTPs are exposed for local testing.

Voice calls, push notifications, and mobile-money payments are not integrated. UI preference or payment/tip choices do not dispatch real services. Admin and dedicated depot-operator portals are not implemented beyond the admin functions listed in the README. Seed contact numbers and operational details are demo/placeholders and must be independently verified.

## Android APK follow-up

After the website is hosted at a stable public HTTPS URL, configure a WebView wrapper to that exact URL (including `/projects/ecokampala/`), test sign-in/session cookies, links, camera/photo uploads and network failures on Android devices, then build and sign the APK. A phone cannot reach a local `localhost` or this sandbox.
