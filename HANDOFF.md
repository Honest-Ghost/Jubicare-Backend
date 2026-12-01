# Jubicare Backend — implementation notes (updated 2026-12-01)

Laravel 13 + MySQL API implementing `../Jubicare/docs/api/openapi.yaml` (generated from the contract
source of truth `../Jubicare/src/contracts/*`; human-readable index `../Jubicare/docs/04_API_CONTRACT.md`).
Setup and tests: [README.md](README.md). Production: [DEPLOY_HOSTINGER.md](DEPLOY_HOSTINGER.md).

## Architecture
routes/api.php (role per route) → middleware (auth:sanctum, `role`, request id, security headers)
→ Form Requests (`app/Http/Requests`, strict: unknown fields = 422) → thin controllers
→ services (`app/Services`, all business rules + transactions) → query builder on `database/sql/schema.mysql.sql`.
Shared: `Support/ApiException` + `ErrorRenderer` (contract error envelope), `Support/Listing`
(pagination + CSV), `Support/Csv` (BOM, formula escaping), `Auth/AuthContext` + `Auth/ScopeResolver`
(partner + village scope once per request), `Services/Scope` (scoped base queries), `Services/Lookups`
(per-request name maps), `Support/NationalId` (AES-256-GCM). Packages: laravel/sanctum (15-min bearer
access tokens); dev: phpunit, mockery. Refresh token = own HttpOnly cookie, hashed + rotated.

Database: the migration loads `database/sql/schema.mysql.sql` verbatim +
Sanctum's `personal_access_tokens`. The seeder loads `database/sql/seed.sql`, sets `Demo@1234`
(Argon2id), shifts every date so the seed's day becomes today, and writes placeholder SVGs.
Schema changes after the first release go into new migrations (see `2026_12_02_000001_add_old_app_parity`).

## Status: complete
- All 60 operations routed (57 protected + 3 public), RBAC per route = `route-table.ts`.
- `php artisan migrate --seed` builds and fills the local `jubicare` DB.
- 33 feature tests / 939 assertions (MySQL `jubicare_test`): RBAC sweep, scope 404s, auth, refresh
  rotation + replay, idempotency, CSV, national id, uploads, headers, CORS.
- Live contract check: 106 GET responses across all roles validated against the frontend's Zod
  response schemas (`endpoint-schemas.ts`) — 0 mismatches.
- Demo journeys J1–J4 (the frontend's own Playwright specs) pass in the Angular app against this API.
- `jubicare:create-admin` for the first production admin; daily auth cleanup in `routes/console.php`.

## Security review (2026-12-01) — fixed
1. **Booking by unique code bypassed scope.** `POST /appointments` with a new-patient body whose code
   matched an existing patient returned/used that patient even outside the counsellor's villages
   Now 404, like every other out-of-scope read.
2. **Deactivated staff kept API access** until their access token expired. `AuthContext::load` now
   rejects inactive users, INACTIVE staff and inactive partners (401), and setting a staff member to
   INACTIVE revokes all their tokens.
3. **Username enumeration by timing:** an unknown username skipped the Argon2id verify. Login now
   always verifies (dummy hash for unknown users) before checking account state.
4. **CSV escaping** now also prefixes cells starting with TAB or CR (OWASP list), on top of `= + - @`.

## Residual notes (not changed, by design or needing a decision)
- Captcha failure returns `400 CAPTCHA_INVALID` while bad credentials return `401`, both with the
  same generic message. This matches the contract; the status code still tells a client which
  part failed. Unify only if the contract changes.
- `GET /files/:id` is partner-checked only (per BACKEND_REQUIREMENTS §5): any signed-in role of the
  partner can open any attachment id. Tighten to scope if attachments become sensitive.
- `UploadService::claim` does not check the attachment `kind` (e.g. a SIGNATURE id could be attached
  as an activity photo by its own uploader). Low risk.
- Login looks users up by username across partners (`uq_users_partner_username` is per partner).
  Fine for the single-partner deployment; multi-tenant login would need a partner hint.
- AD-24 shows the full Aadhaar (ASSUMPTIONS A-07 recommends masking to last 4, pending sign-off).
- Seed attachments are SVGs served as `image/svg+xml`; responses carry `CSP: default-src 'none';
  sandbox` and uploads only accept JPEG/PNG/WebP, so user-supplied SVG cannot be stored.
