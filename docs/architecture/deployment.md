# Deployment and Android

The free test environment (Vercel + Render + TiDB), how each part is built and configured, and how the Android APK is produced.

> [!NOTE]
> **TL;DR:** The web app is a static Angular build on Vercel; Vercel proxies `/api/*` to the Laravel API, so the browser sees one origin. The API is a Docker image (PHP 8.3 + Apache) on Render's free plan, talking to TiDB Serverless over TLS. The APK is the production Angular build wrapped by Capacitor and calls Render directly. Step-by-step setup is in `DEPLOY_FREE_TEST.md` (backend repo); final hosting will be the client's own domain.

## The test environment

```mermaid
flowchart LR
  Browser([Browser]) --> V["Vercel<br/>static Angular (pnpm build:staging)"]
  V -->|"rewrite /api/* "| R["Render free web service<br/>Docker: PHP 8.3 + Apache<br/>jubicare-api.onrender.com"]
  Phone([Android APK]) -->|"HTTPS direct"| R
  R -->|"TLS :4000"| T[("TiDB Serverless<br/>MySQL-compatible")]
  Cron(["cron-job.org"]) -.->|"POST /internal/housekeeping<br/>GET /up keep-awake"| R
```

| Piece | Config file | How it works |
| --- | --- | --- |
| Web app | `vercel.json` (frontend) | Runs `pnpm install --frozen-lockfile` and `pnpm build:staging`, serves `dist/jubicare-web/browser`. Rewrites `/api/:path*` to Render and everything else to `index.html` (SPA). JS/CSS cached for a year (hashed names), `index.html` never cached. |
| API | `Dockerfile`, `docker/`, `render.yaml` (backend) | Two-stage image: Composer installs production dependencies, then `php:8.3-apache` with GD, `pdo_mysql`, OPcache. Listens on `$PORT`. Health check `GET /up`. Auto-deploys on push. |
| Start-up | `docker/entrypoint.sh` | Fails fast without `APP_KEY`; caches config, routes and events; runs `migrate --force`; seeds demo data only if the database is empty and `SEED_DEMO_IF_EMPTY=true`. |
| Database | Render env vars | TiDB host, port 4000, user and password; `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt` so the TLS certificate is verified. |
| Files | `UPLOADS_DISK=database` | Render's free disk is wiped on restart, so upload bytes go in `stored_files`. Use `local` on a real server. |
| Scheduled jobs | external cron | Daily `POST /internal/housekeeping` with `Bearer CRON_SECRET` (deletes expired tokens and captchas; wrong or missing secret answers 404). Optional `/up` ping every 10 minutes in working hours to avoid cold starts. |
| Secrets | Render dashboard | `APP_KEY`, DB credentials, `NATIONAL_ID_KEY`, `CRON_SECRET`, `CORS_ALLOWED_ORIGINS`. Marked `sync: false` in `render.yaml`, never committed. |

### Why the Vercel proxy

The web app calls `/api/v1` on its own origin. Vercel forwards it to Render. For the browser this is same-origin: no CORS preflight, and the refresh cookie is first-party. The APK cannot use the proxy trick (it runs from `https://localhost`), so for it the API sets `REFRESH_COOKIE_SAMESITE=None` and allows `https://localhost` in CORS. `VerifyCookieOrigin` protects the cookie endpoints against cross-site requests.

### Limits of the free tier

- Render free services sleep after about 15 minutes idle; the first request can take up to a minute.
- Demo data is synthetic and shared by all testers. It is loaded once into an empty database.
- Photos in the database are fine for testing, not for production volumes.

## Frontend build targets

| Command | Environment file | API base URL | Used for |
| --- | --- | --- | --- |
| `pnpm start` | `environment.ts` | `http://localhost:8000/api/v1` | Local development against Laragon |
| `pnpm build:staging` | `environment.staging.ts` | `/api/v1` (Vercel proxy) | Vercel test site |
| `pnpm build` | `environment.prod.ts` | `https://jubicare-api.onrender.com/api/v1` | Android APK (switch to the client's API domain later) |
| `pnpm e2e` | `environment.e2e.ts` | `http://localhost:8001/api/v1` | Playwright (it starts the Laravel API on a seeded `jubicare_e2e` database) |

## Android APK (Capacitor 8)

```mermaid
flowchart LR
  B["pnpm build<br/>environment.prod.ts"] --> D["dist/jubicare-web/browser"]
  D --> S["npx cap sync android<br/>(pnpm cap:sync does both)"]
  S --> G["android/ Gradle project"]
  G --> A["gradlew.bat assembleDebug"]
  A --> APK["android/app/build/outputs/apk/debug/app-debug.apk"]
```

- `capacitor.config.ts`: `appId: org.jubicare.mmu`, `appName: Jubicare`, `webDir: dist/jubicare-web/browser`, mixed content off.
- Requirements: JDK 21 and the Android SDK (platform 36). Capacitor 8 targets SDK 36, minimum SDK 24.
- The app is the same Angular code in an Android WebView served from `https://localhost`. Rebuild the APK whenever the API URL changes.
- Install the debug APK directly on test phones (no Play Store yet).

### Native features

| Need | How | Android permission |
| --- | --- | --- |
| Voice input on remarks | `@capacitor-community/speech-recognition` (Android speech service); Web Speech API in Chrome/Edge | `RECORD_AUDIO` |
| Selfie and photos | `<input type="file" accept="image/*" capture>` in the WebView, compressed on the client before upload | `CAMERA` |
| GPS on check-in | WebView Geolocation API (`core/device/geolocation.ts`) | `ACCESS_COARSE_LOCATION`, `ACCESS_FINE_LOCATION` |
| Bluetooth vitals | `DeviceBridge` abstraction; the native BLE bridge is a later phase, so vitals are typed in | none yet |

If a permission is refused the app keeps working: check-in saves without GPS, the gallery replaces the camera, the mic asks for access.

## Moving to real hosting

When the client provides the domain and server (originally planned: Hostinger Business), follow `DEPLOY_HOSTINGER.md` in the backend repo: `UPLOADS_DISK=local`, the server cron instead of the external one, a fresh `NATIONAL_ID_KEY`, no `ALLOW_DEMO_SEED`, `SameSite=Strict` if web and API share a site, then point `environment.prod.ts` at the new API and rebuild the web app and APK.
