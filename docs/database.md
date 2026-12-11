# Database

## Engine
- MySQL 8+/MariaDB compatible, InnoDB, utf8mb4.
- Setup: `database/schema.sql`, development/demo seed: `database/seeds/seed.sql` (never import into production), helper: `php database/setup.php`.

## Core tables
- `divisions`, `zones` - location hierarchy.
- `users`, `residents`, `collectors`, `collector_crews` - identity and roles.
- `otp_codes` - verification/reset/mobile-change OTP hashes.
- `pickup_schedules`, `pickup_alerts`, `collection_stops`, `delay_alerts` - collection operations.
- `report_categories`, `waste_reports`, `report_photos` - resident reports and evidence.
- `depots`, `depot_materials`, `dropoff_verifications` - disposal/verification.
- `points_transactions`, `rewards`, `redemptions` - server-side points ledger and redemption.
- `crew_ratings`, `contacts`, `call_logs` - collector/contact interactions.
- `notification_preferences`, `notifications` - preferences and inbox.
- `support_requests` - help/support.

## Integrity rules
- Passwords hashed with PHP `password_hash`; never plain text.
- Points balance derived from `points_transactions`; frontend never writes points.
- Drop-off verification and redemption use DB transactions.
- Residents scoped by authenticated session/user ownership.
- Foreign keys enforce relationships; important fields indexed.

## ERD reconciliation
Repository had no existing ERD/SQL (empty project). This schema covers prompt entities and required support tables; any difference from undocumented "19-table" ERD is recorded in `docs/open_project_decisions.md`.
