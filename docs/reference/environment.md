# Environment variables

Every setting the API and the web app read, with defaults. Names and purposes only, never values.

> [!NOTE]
> **TL;DR:** The API reads `.env` (local, git-ignored) or the Render dashboard (test server). Jubicare-specific settings are grouped in `config/jubicare.php`, `config/cors.php` and `config/sanctum.php`. On the server, config is cached at start-up, so restart after changing a value. The Angular app has no secrets: its settings are compiled in from `src/environments/*.ts`.

> [!WARNING]
> Never commit real values. Never paste them into chat, tickets or these docs. `.env.example` lists the names with safe local defaults. The `NATIONAL_ID_KEY` in `.env.example` is a public development key that the demo seed is encrypted with; generate a new one before any real data.

## Core (Laravel)

| Name | Default | Purpose |
| --- | --- | --- |
| `APP_NAME` | `Jubicare` | App name in logs |
| `APP_ENV` | `production` | `local`, `testing` or `production`. The demo seeder refuses to run in `production` unless `ALLOW_DEMO_SEED=true` |
| `APP_KEY` | none (required) | Laravel encryption key. Generate with `php artisan key:generate --show`. The container will not start without it |
| `APP_DEBUG` | `false` | Must be `false` on any server |
| `APP_URL` | `http://localhost` | Public URL of the API |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `debug` | `stderr` + `info` on Render |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `file`, `array`, `sync` | No Redis or queues needed |
| `TRUSTED_PROXIES` | unset | `*` behind Render / the Vercel proxy, so client IP (rate limits) and HTTPS come from `X-Forwarded-*`. Leave unset on a plain server |

## Database

| Name | Default | Purpose |
| --- | --- | --- |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | TiDB uses port `4000` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `jubicare` / `root` / empty (Laragon) | |
| `MYSQL_ATTR_SSL_CA` | unset | CA bundle path for TLS to a hosted MySQL/TiDB (`/etc/ssl/certs/ca-certificates.crt` in the Docker image) |

## Auth and security

| Name | Default | Purpose |
| --- | --- | --- |
| `ACCESS_TOKEN_TTL_MINUTES` | `15` | Sanctum access-token lifetime |
| `REFRESH_TOKEN_TTL_DAYS` | `7` | Refresh-token and cookie lifetime |
| `REFRESH_COOKIE_SAMESITE` | `Strict` | `Strict` when web and API share a site; `None` for the Android APK (cross-site, HTTPS only) |
| `REFRESH_COOKIE_SECURE` | `true` | `false` only for local `http://` |
| `REFRESH_COOKIE_DOMAIN` | unset | Cookie domain if web and API are on sibling subdomains |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:4200` | Comma-separated, no trailing slash. Also the allow-list for the Origin check on login, refresh and logout. Add `https://localhost` (and `capacitor://localhost`) for the APK |
| `NATIONAL_ID_KEY` | none | 64 hex characters, AES-256-GCM key for Aadhaar numbers |
| `CAPTCHA_TEST_ANSWER` | unset | Fixed captcha answer, honoured only when `APP_ENV=testing` (set in `phpunit.xml`) |

## Files

| Name | Default | Purpose |
| --- | --- | --- |
| `UPLOADS_DISK` | `local` | `local` = `storage/app/private` (outside the web root). `database` = bytes in `stored_files`, for hosts whose disk is wiped on restart (Render free) |
| `FILESYSTEM_DISK` | `local` | Laravel default disk |

## Hosting and start-up

| Name | Default | Purpose |
| --- | --- | --- |
| `PORT` | `8080` | Port Apache listens on in the container (Render sets it) |
| `RUN_MIGRATIONS` | `true` | Run `php artisan migrate --force` on container start |
| `SEED_DEMO_IF_EMPTY` | `false` | Load the synthetic demo seed into an empty database on start |
| `ALLOW_DEMO_SEED` | `false` | Allow the demo seed with `APP_ENV=production`. Throwaway test servers only |
| `CRON_SECRET` | unset | Bearer secret for `POST /internal/housekeeping`. Unset = endpoint off (404) |

## Fixed business settings (`config/jubicare.php`, not env)

| Setting | Value |
| --- | --- |
| Business time zone | `Asia/Kolkata` (storage stays UTC) |
| Refresh cookie | name `jubicare_rt`, path `/api/v1/auth`, HttpOnly |
| Login limits | 5 failures / 15 min per user + IP; lock after 10 failures for 15 min |
| Captcha | 4 characters, valid 120 s |
| Uploads | JPEG, PNG, WebP; max 5 MB |

## Web app settings (`src/environments`)

| File | `apiBaseUrl` | Used by |
| --- | --- | --- |
| `environment.ts` | `http://localhost:8000/api/v1` | `pnpm start` (local Laravel) |
| `environment.staging.ts` | `/api/v1` (Vercel proxy) | `pnpm build:staging` |
| `environment.prod.ts` | full API URL | `pnpm build` and the Android APK |
| `environment.e2e.ts` | `http://localhost:8001/api/v1` | Playwright (API started by `e2e/support/start-api.ts`) |

Each file has only two keys: `production` and `apiBaseUrl`, read through `AppConfig`. The Vercel project needs no environment variables: the API target is the rewrite in `vercel.json`.
