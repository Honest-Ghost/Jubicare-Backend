# Jubicare API

Laravel 13 + MySQL REST API for the Jubicare Angular app (`../Jubicare`). It implements every
operation of `../Jubicare/docs/handoff/openapi.yaml` (60 operations under `/api/v1`) with the
security rules of `BACKEND_REQUIREMENTS.md`.

- Deploying to Hostinger: see [DEPLOY_HOSTINGER.md](DEPLOY_HOSTINGER.md)
- Free temporary test environment (Vercel + Render + TiDB Cloud): see [DEPLOY_FREE_TEST.md](DEPLOY_FREE_TEST.md)
- Architecture and status notes: see [HANDOFF.md](HANDOFF.md)

## Local setup (Windows + Laragon)

Requirements: Laragon with PHP 8.3+ (extensions `gd`, `openssl`, `pdo_mysql`, `sodium`), MySQL 8 and Composer.

```powershell
cd "D:\AR TechMinds\Jubicare Backend"
composer install
copy .env.example .env          # first time only
php artisan key:generate        # first time only
```

Edit `.env`:

| Key | Local value |
|---|---|
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `jubicare` / `root` / *(empty on Laragon)* |
| `NATIONAL_ID_KEY` | the published dev key `6a75626963617265` × 4 (the seed is encrypted with it) |
| `REFRESH_COOKIE_SECURE` | `false` (local http only, **always `true` on a server**) |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:4200` (+ Capacitor origins) |

Create the empty `jubicare` database in Laragon (HeidiSQL or `mysql -u root -e "CREATE DATABASE jubicare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"`), then:

```powershell
php artisan migrate --seed      # schema + synthetic demo data, dates shifted to today
php artisan serve --host=localhost
```

Every demo account (`admin`, `counsellor1`, `doctor1`, `pharmacist1`, …) uses the password `Demo@1234`.
Re-seed any time with `php artisan migrate:fresh --seed` (refuses to run unless `APP_ENV` is `local` or `testing`).

### Run the Angular app against it

The refresh cookie is `SameSite=Strict`, and `localhost` and `127.0.0.1` are different sites, so use
`localhost` on both sides:

```powershell
cd "D:\AR TechMinds\Jubicare"
pnpm start:local                # environment.local.ts → http://localhost:8000/api/v1, mock off
```

Open http://localhost:4200. The login captcha is a real image in local mode.

## Tests

Feature tests run against a separate MySQL database (create it once):

```powershell
mysql -u root -e "CREATE DATABASE jubicare_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
vendor/bin/phpunit
```

Use `vendor/bin/phpunit`, not `php artisan test` (Collision is not installed). `phpunit.xml` sets
`APP_ENV=testing` and `CAPTCHA_TEST_ANSWER=TEST`; the test captcha answer is only honoured in the
testing environment. The suite migrates and seeds once, then wraps each test in a transaction.

Covered: the full RBAC matrix (every route × role, 401 without a token, no 500s), scope isolation
(404 outside scope), login (generic error, single-use captcha, 429 on the 6th failure, lockout,
inactive staff), refresh rotation and replay detection, logout and password-reset revocation,
idempotent case submit / delivery / medicine-request transitions, CSV (BOM, header, formula escaping)
on every export, national id only in `/reports/patients`, strict bodies, uploads (magic bytes,
partner-checked files), security headers and CORS.

## Layout

```
routes/api.php            every endpoint + its allowed roles (= the RBAC matrix)
app/Http/Middleware       request id + access log, role gate (loads AuthContext), security headers
app/Http/Requests         strict Form Requests (unknown fields → 422)
app/Http/Controllers      thin: validate → service → { data } / { data, meta } / CSV
app/Services              all business rules, scope and transactions
app/Support               error envelope, listing/CSV, dates, AES-256-GCM national id
database/sql              the handoff schema + seed (loaded by the migration and the seeder)
routes/console.php        daily cleanup of expired tokens and captchas (needs the cron)
```

## Notes

- **Capacitor APK (later):** Android WebView blocks third-party cookies, so the APK needs
  `REFRESH_COOKIE_SAMESITE=None` (HTTPS only) plus Capacitor's cookie/HTTP plugin
  (`CapacitorHttp` / `CapacitorCookies`) so the refresh cookie survives. The web app keeps `Strict`.
- **Seed data is synthetic.** Never run the seeder on a server that holds real patients.
