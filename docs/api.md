# EcoKampala API (v1)

Base: `/projects/ecokampala/api/v1` (the application currently assumes the `/projects/ecokampala` install path).
Auth: same-origin PHP session cookie. JSON unless noted; uploads use `multipart/form-data`.
Every unsafe method (`POST`, `PATCH`, `PUT`, `DELETE`) requires `X-CSRF-Token` with the current page's `csrf-token` meta value. Login rotates the token; use the value from the authenticated page afterward.
Errors use `{ "error": { "code": "...", "message": "..." } }`.

## Authentication

- `POST /auth/register`, `POST /auth/verify-otp`, `POST /auth/otp/resend`
- `POST /auth/login` - resident, collector, depot-operator, authority, or active admin login.
- `POST /auth/password/forgot`, `POST /auth/password/reset`, `POST /auth/logout`

Registration, password reset, and mobile-number changes fail closed in production until real SMS delivery/verification is configured. Local development may expose OTP codes for testing.

## Resident endpoints

- `GET /home`
- `GET /notifications`, `PATCH /notifications/{id}/read`, `POST /notifications/read-all`
- `GET /schedule`, `GET /schedule/{id}`, `POST /schedule/{id}/alert`, `DELETE /schedule/{id}/alert`, `GET /sync/schedule`
- `GET /report-categories`, `POST /reports` (multipart `photos[]`), `GET /reports`, `GET /reports/{id}`
- `GET /depots`, `GET /depots/{id}`, `GET /guides`, `GET /guides/{id}`, `GET /disposal-options`
- `GET /rewards/summary`, `GET /rewards/catalog`, `POST /redemptions`, `GET /redemptions`, `GET /points/transactions`, `GET /points/ways-to-earn`, `GET /standings`
- `GET /collector`, `POST /ratings`, `GET /contacts`, `GET /calls`, `POST /calls`
- `GET /me`, `PATCH /me`, `POST /me/photo`, `POST /me/mobile/change`, `POST /me/mobile/verify`
- `GET /divisions`, `GET /zones`, `PUT /me/zone`
- `GET /me/notification-preferences`, `PUT /me/notification-preferences`
- `GET /help/topics`, `POST /support-requests`, `GET /contacts/lc1`, `GET /contacts/kcca`

## Collector endpoints

- `GET /collector/route`, `POST /collector/stops/{id}/status`, `POST /collector/stops/{id}/problem`
- `GET /collector/reports`, `GET /collector/reports/{id}`, `POST /collector/reports/{id}/resolve`
- `POST /collector/delay`, `GET /collector/profile`
- `GET /collector/depot-options` - authorized active depot/material options only
- `POST /collector/dropoffs/verify` - verifies permitted drop-offs and awards points server-side in a DB transaction

## Admin portal endpoints

Every endpoint below requires a fresh active `admin` account. All admin pages also check role/status server-side.

- `GET /admin/summary` - dashboard metrics, current open reports, and recent admin audit events.
- `GET /admin/users?q=&role=&status=` - searchable directory, up to 100 records; read-only.
- `GET /admin/reports?status=` - report queue and active crew options, up to 100 records.
- `PATCH /admin/reports/{id}/assignment` with `{"assigned_crew_id": <id|null>}` - assign/unassign only submitted/assigned reports; active crews only. In-progress/resolved/rejected reports cannot be reassigned here. Collectors resolve their assigned reports.
- `GET /admin/operations` - schedules, active crews, and zones (up to 100 schedules).
- `POST /admin/schedules` with `zone_id`, optional `crew_id`, `pickup_date`, `time_window`, `waste_type`, optional `notes` - create a today/future schedule; crew must be active and compatible with the zone.
- `PATCH /admin/schedules/{id}/status` with `{"status":"cancelled"}` or `{"status":"scheduled"}` - cancel/restore only not-yet-started schedule records.
- `GET /admin/depots` - read-only depot/material/verifier directory.
- `POST /admin/users` with `full_name`, `mobile`, `role`, optional `email`, optional `password`, optional `crew_id` - create an active account; blank password is generated and returned once. Creating a resident also creates the resident profile; creating a collector creates the collector row.
- `PATCH /admin/users/{id}` with `{"role": "...", "status": "..."}` - update role/status. Self-demotion and removing the last active admin are blocked.
- `POST /admin/depots/{id}/verifiers` with `{"user_id": <id>}` - assign a depot_operator/collector/admin as a drop-off verifier.
- `DELETE /admin/depots/{id}/verifiers/{user_id}` - remove a verifier assignment.

## Depot operator endpoints

- `GET /depot/summary` - assigned-depot counts, verified weight/points/payout, and recent verifications.
- `GET /depot/verifications?depot_id=` - verified drop-off history for assigned depots (latest 100).
- `GET /collector/depot-options` and `POST /collector/dropoffs/verify` are shared with the collector workflow; depot operators only see and verify at assigned depots.

## Authority endpoints (read-only)

Every endpoint requires an active `authority` (or `admin`) account.

- `GET /authority/summary` - report, resident, depot, crew and schedule counts, recent open reports, and zone workload.
- `GET /authority/reports?status=` - report list up to 100 records.
- `GET /authority/operations` - schedules and crews, read-only.
- `GET /authority/depots` - depot/material directory, read-only.

Report assignments and schedule writes are logged to `admin_audit_log` in the same DB transaction. For existing installations, apply `database/migrations/20261210_admin_audit_log.sql` before using write actions. The account directory and depot view do not edit records.

## Security notes

Prepared statements, role checks, ownership checks, unsafe-method CSRF checks, and server-side validation are used. Uploads are validated by size/MIME type. The admin portal does not edit depot rates, rewards or points, and does not resolve reports. Authority access is read-only. SMS, voice, push and payments are not integrated; a production SMS gateway can be enabled with `SMS_GATEWAY_URL`/`SMS_API_KEY`, otherwise OTP flows fail closed. Seed civic contacts and sample operational data are not verified production data.
