# Jubicare — Architecture Walkthrough

_A guide for presenting the Jubicare frontend and backend: what the app does, how it is built, and how a request flows through it. The detailed pages are listed in [docs/README.md](README.md)._

---

## 1. What Jubicare is

Jubicare is a rural community‑health platform for **Mobile Medical Unit (MMU) camps**. An NGO ("partner") runs camps in villages, co‑branded with a corporate sponsor. The care pathway is:

```
Counsellor  ──▶  Doctor  ──▶  Pharmacist
 registers        treats        delivers
 & books          the case      medicines
          (Admin oversees everything)
```

### Roles

| Role | Where they work | Main job |
|---|---|---|
| **Admin** | Desktop web | Staff and master data, dashboard, reports, approve medicine requests |
| **Counsellor** | Phone / tablet in villages | Register families, book appointments, assign a doctor, attendance, activities, device checklist |
| **Doctor** | Phone / tablet | Work assigned cases: vitals, diagnosis, prescription, remarks |
| **Pharmacist** | Phone / tablet | Deliver prescribed medicines, manage stock, request replenishment |

"Field staff" in conversation means the three field roles (Counsellor, Doctor, Pharmacist). They share one mobile‑style shell; the Admin has a desktop‑style shell. A driver is not a login, only a checkbox on the attendance form.

### End‑to‑end workflow

1. Counsellor registers a **family** and its members (patients).
2. Counsellor books an **appointment** and assigns a doctor → it becomes a **pending case**.
3. Doctor opens the case, records vitals, disease and prescription → case becomes **Attended**.
4. If there is at least one prescription line, it appears in the pharmacist's **Pending Delivery** → pharmacist marks it **Delivered** (stock is deducted).
5. Pharmacist raises **medicine requests** when stock is low; Admin approves/moves them through their statuses.
6. Admin sees everything in the dashboard, lists and CSV reports.

---

## 2. System architecture

```
                         ┌──────────────────────────────────────┐
  Browser (web)  ───────▶│  Angular 22 SPA (Vercel)             │
                         │  same build wrapped by Capacitor ──▶ Android APK
                         └───────────────┬──────────────────────┘
                                         │ HTTPS  JSON  /api/v1/*
                                         │ Authorization: Bearer <access token>
                                         │ Cookie: jubicare_rt (refresh, auth paths only)
                         ┌───────────────▼──────────────────────┐
                         │  Laravel 13 REST API (PHP 8.3)        │
                         │  Docker on Render                     │
                         │  Sanctum tokens · RBAC · scope        │
                         └───────────────┬──────────────────────┘
                                         │ PDO MySQL over TLS
                         ┌───────────────▼──────────────────────┐
                         │  MySQL 8 (local: Laragon)             │
                         │  TiDB Serverless (test env)           │
                         └──────────────────────────────────────┘
```

| Layer | Technology | Why |
|---|---|---|
| Frontend | Angular 22 (standalone components, signals), Angular Material, Tailwind 4, Zod, Chart.js, Dexie | One responsive app for all roles; typed contracts; offline cache |
| Mobile | Capacitor 8 (Android) | Ship the same web build as an APK, add native plugins (speech, camera, location) |
| Backend | Laravel 13, Sanctum 4, PHP 8.3 | Mature, simple to host (shared hosting or Docker), strong validation and auth |
| Database | MySQL 8 / TiDB (MySQL‑compatible) | Relational data with strict FK relationships; client's planned host supports MySQL |

**Key design rule:** the frontend never decides security. Route guards in Angular are for UX only; **every permission and data‑scope check happens on the server**.

---

## 3. Request flow

### 3.1 A normal API call

```mermaid
sequenceDiagram
    participant UI as Angular component
    participant API as Feature API class (care.api.ts…)
    participant C as ApiClient
    participant I as Interceptors
    participant L as Laravel
    participant M as Middleware
    participant Ctl as Controller
    participant S as Service
    participant DB as MySQL

    UI->>API: listCases(filters)
    API->>C: getPage('/cases', query)
    C->>I: HttpClient GET /api/v1/cases
    I->>I: loading → error mapping → add Bearer token
    I->>L: HTTPS request
    L->>M: AssignRequestId → auth:sanctum → role:DOCTOR,COUNSELLOR
    M->>M: EnsureRole loads AuthContext (user, partner, village scope)
    M->>Ctl: AppointmentController@cases
    Ctl->>S: CaseService.listQuery(ctx, filters)
    S->>DB: SELECT … WHERE village_id IN (scope)
    DB-->>S: rows
    S-->>Ctl: mapped rows
    Ctl-->>I: { data: [...], meta: {page,total} } + SecurityHeaders
    I-->>C: unwrap envelope
    C-->>UI: Page<CaseRow>
```

Plain‑text version:

```
Component → *.api.ts → ApiClient → [loading → error → auth] interceptors
   → HTTPS /api/v1/... → AssignRequestId → auth:sanctum → role:<ROLES> (EnsureRole + AuthContext)
   → FormRequest validation → Controller (thin) → Service (rules, scope, transaction) → MySQL
   ← { data } / { data, meta } / CSV  ← SecurityHeaders ← ErrorRenderer (on any exception)
```

### 3.2 Login and token refresh

```
1. GET  /auth/captcha              → { captchaId, image }           (single-use, 120 s)
2. POST /auth/login                → { accessToken, user }  + Set-Cookie: jubicare_rt (HttpOnly)
3. GET  /auth/me                   → user, profile, partner branding, sponsors, scope
   … access token kept in memory only (never localStorage) …
4. Any call returns 401            → authInterceptor calls POST /auth/refresh once
                                     (cookie sent automatically) → new access token + new cookie
                                     → original request retried
5. Refresh fails                   → session cleared, user sent to /login?expired=1
6. App reload                      → AuthStore.restore() calls /auth/refresh silently
```

Security details worth mentioning:

- **Access token**: Sanctum personal access token, short‑lived (15 min on the test server), in memory only.
- **Refresh token**: random, stored **hashed** (SHA‑256) in `refresh_tokens`, sent only as an **HttpOnly, Secure** cookie scoped to `/api/v1/auth`, valid 7 days.
- **Rotation + replay detection**: every refresh revokes the old token and issues a new one. If a revoked token is presented again, the server assumes theft and revokes **all** sessions of that user.
- **Login hardening**: single‑use hashed captcha, one generic error message, rate limit per IP+username (5 per 15 min), account lock after 10 failures, constant‑time password check (Argon2id) even for unknown usernames.
- **CSRF guard** (`VerifyCookieOrigin`): login/refresh/logout reject any `Origin` not on the CORS allow‑list. Needed because the APK uses `SameSite=None`.
- **Password reset / deactivation** revokes every token immediately.

---

## 4. Frontend (Angular) — `D:\AR TechMinds\Jubicare`

### 4.1 Folder structure

```
Jubicare/
├── src/
│   ├── main.ts                    bootstrap
│   ├── index.html
│   ├── environments/              local / staging / prod / e2e config
│   ├── contracts/                 THE API CONTRACT (shared types)
│   │   ├── schemas/               Zod schemas per domain (auth, patients, appointments, supply…)
│   │   ├── route-table*.ts        every endpoint: method, path, allowed roles (= RBAC matrix)
│   │   ├── enums.ts, constants.ts, options.ts
│   │   └── index.ts               imported everywhere as '@contracts'
│   └── app/
│       ├── app.config.ts          providers: router, HttpClient + interceptors, date adapter
│       ├── app.routes.ts          top-level routes, lazy-loaded per role
│       ├── core/                  singletons, no UI
│       │   ├── api/               ApiClient + one typed client per resource
│       │   ├── auth/              AuthStore (signals), AuthApi, guards, role home routes
│       │   ├── http/              interceptors, global loading service
│       │   ├── config/            AppConfig (from environment), paths, brand assets
│       │   ├── device/            Bluetooth device bridge, geolocation, speech input
│       │   ├── offline/           Dexie (IndexedDB) cache + sync service
│       │   └── util/              dates, downloads, online status, photo compression
│       ├── layouts/               app shells
│       │   ├── admin-shell        desktop sidebar + command palette
│       │   ├── field-shell        mobile shell for Counsellor/Doctor/Pharmacist
│       │   └── auth-shell         login page frame
│       ├── features/              one folder per role/area (lazy-loaded)
│       │   ├── auth/              login, terms dialog
│       │   ├── admin/             dashboard, staff, master data, patients, reports, medicine log…
│       │   ├── counsellor/        families, appointments, attendance, activities, devices…
│       │   ├── doctor/            pending cases, case details, patients
│       │   ├── pharmacist/        dispense, deliveries, stock, medicine requests
│       │   ├── profile/, attendance/, master-sync/, errors/
│       └── shared/                reusable building blocks
│           ├── ui/                data-table, filter-bar, kpi-card, page-header, states, toast…
│           ├── forms/             validators, searchable-select, photo-capture, voice-input, vitals…
│           └── data/              loadable, paged-list helpers
├── android/                       Capacitor Android project (Gradle)
├── e2e/                           Playwright journeys (counsellor, doctor/pharmacist, admin)
├── scripts/                       OpenAPI generation and validation
├── docs/                          these docs, original specs, api/openapi.yaml
├── public/                        favicon, brand logos
├── capacitor.config.ts            appId org.jubicare.mmu, webDir dist/jubicare-web/browser
├── vercel.json                    static hosting + /api proxy to Render
└── angular.json, package.json, tsconfig*.json, eslint.config.mjs
```

### 4.2 Patterns to explain

| Pattern | Where | What it means |
|---|---|---|
| **Standalone components + lazy routes** | `app.routes.ts`, `features/*/*.routes.ts` | No NgModules. Each role's code is a separate bundle loaded only after login. |
| **`canMatch` by role** | `core/auth/guards.ts` | A doctor's browser never even downloads the admin bundle. `/home` resolves to a different component per role. |
| **Signals for state** | `AuthStore`, components | `signal`/`computed` instead of NgRx; simple and enough for this app. |
| **Single HTTP gateway** | `core/api/api-client.ts` | Only `ApiClient` touches `HttpClient`. It prefixes the base URL and unwraps the `{ data, meta }` envelope. |
| **One API class per resource** | `core/api/*.api.ts` | `care.api.ts`, `people.api.ts`, `operations.api.ts`… shared by all roles so no endpoint is wrapped twice. |
| **Contract‑first** | `src/contracts/` | Zod schemas + route table are the source of truth. `scripts/generate-openapi.ts` produces `docs/api/openapi.yaml` that the Laravel API implements. |
| **Functional interceptors** | `core/http/interceptors.ts` | Order: loading → error mapping (`ApiError`, never raw server text) → auth/refresh. |
| **Shells per audience** | `layouts/` | Admin = desktop sidebar; field roles = mobile bottom navigation. Same app, different chrome. |
| **Offline cache** | `core/offline/` | Dexie (IndexedDB) stores the master‑data bundle and a scoped patient/appointment snapshot for poor connectivity. |
| **Device abstraction** | `core/device/` | `DeviceBridge` abstract class for Bluetooth vitals devices; speech input and geolocation wrapped as services so web and Capacitor share code. |

### 4.3 Environments

| File | Used by | API base URL |
|---|---|---|
| `environment.ts` | `pnpm start` | `http://localhost:8000/api/v1` (Laravel on Laragon) |
| `environment.staging.ts` | `pnpm build:staging` → Vercel | `/api/v1` (proxied by Vercel to Render → same‑origin, no CORS) |
| `environment.prod.ts` | `pnpm build` → Android APK | `https://jubicare-api.onrender.com/api/v1` (direct) |
| `environment.e2e.ts` | Playwright | `http://localhost:8001/api/v1` (API started on a seeded `jubicare_e2e` DB) |

### 4.4 Frontend quality gates

```bash
pnpm lint && pnpm typecheck && pnpm test && pnpm build
pnpm e2e        # Playwright journeys
```

Unit tests use Vitest; end‑to‑end uses Playwright.

---

## 5. Backend (Laravel API) — `D:\AR TechMinds\Jubicare Backend`

### 5.1 Folder structure

```
Jubicare Backend/
├── routes/
│   ├── api.php                    every endpoint + its allowed roles (= RBAC matrix), prefix /api/v1
│   └── console.php                daily cleanup of expired tokens/captchas
├── bootstrap/app.php              middleware order, /api/v1 prefix, global error renderer, /up health
├── app/
│   ├── Http/
│   │   ├── Controllers/           thin: validate → service → { data } / CSV
│   │   │   Auth, Master, Staff, Patient, Appointment, Supply, FieldOps, Dashboard, File, Housekeeping
│   │   ├── Requests/              strict Form Requests (unknown fields → 422)
│   │   └── Middleware/
│   │       ├── AssignRequestId    request id + access log on every response
│   │       ├── EnsureRole         RBAC gate, loads AuthContext once per request
│   │       ├── VerifyCookieOrigin CSRF guard for cookie endpoints
│   │       └── SecurityHeaders    CSP, HSTS, nosniff, etc.
│   ├── Auth/
│   │   ├── AuthContext.php        the caller: user, staff profile, partner, village scope
│   │   └── ScopeResolver.php      which villages a staff member may see
│   ├── Services/                  ALL business rules, scope and transactions
│   │   Auth, Patient, Appointment, Case, Dispensing, MedicineRequest, Staff, Master,
│   │   Dashboard, Home, FieldOps, Activity, CheckIn, Pregnant, Upload, Scope, Lookups…
│   ├── Models/User.php            Sanctum tokenable user (other tables use the query builder)
│   ├── Support/                   ApiException, ErrorRenderer, Listing (paging/CSV), Dates,
│   │                              NationalId (AES-256-GCM), CaptchaImage, DB file storage adapter
│   └── Providers/
├── config/
│   ├── jubicare.php               business settings: cookie, login limits, captcha, uploads
│   ├── cors.php, sanctum.php, database.php, …
├── database/
│   ├── migrations/                schema (loads sql/schema.mysql.sql) + tokens + stored_files
│   ├── seeders/DatabaseSeeder.php synthetic demo data (refuses to run on production)
│   └── sql/                       schema.mysql.sql, seed.sql
├── tests/Feature/                 Auth, RBAC matrix, domain rules, security, parity, hosted env
├── docker/                        apache.conf, php.ini, entrypoint.sh, mpm.conf
├── Dockerfile                     PHP 8.3 + Apache image for Render
├── render.yaml                    Render blueprint (free test env)
└── composer.json, phpunit.xml, .env.example
```

### 5.2 Layers and responsibilities

```
routes/api.php     →  which URL, which controller method, which roles
Middleware         →  who is calling (Sanctum), is that role allowed, load AuthContext
Form Request       →  is the body valid and strict
Controller         →  glue only: call service, wrap in { data }
Service            →  business rules, village scope, DB transactions, idempotency
Support            →  shared helpers (errors, paging, CSV, dates, encryption)
MySQL              →  source of truth
```

**Why services use the query builder rather than one Eloquent model per table:** the schema came from a fixed SQL handoff (`database/sql/schema.mysql.sql`) with many reporting joins. Query‑builder services keep SQL explicit and make scope filters (`village_id IN (...)`) easy to audit. Only `User` is an Eloquent model, because Sanctum needs it.

### 5.3 RBAC and data scope

Each route declares its roles directly:

```php
Route::get('cases', 'cases')->middleware('role:DOCTOR,COUNSELLOR');
Route::post('cases/{id}/submit', 'submitCase')->middleware('role:DOCTOR');
```

Two levels of protection:

1. **Role check** (`EnsureRole`): wrong role → `403`.
2. **Scope check** (`AuthContext::scopeVillages`): field staff only see records in their assigned villages/blocks. Asking for a record outside scope returns `404` (does not reveal that it exists). Admin sees the whole partner.

The partner id is never taken from the client; it comes from the logged‑in user.

### 5.4 API conventions

| Item | Convention |
|---|---|
| Base path | `/api/v1` |
| Success | `{ "data": … }` or `{ "data": [...], "meta": { page, pageSize, total } }` |
| Error | One envelope from `ErrorRenderer`: code + safe message + request id, no stack traces |
| Lists | `?page=&pageSize=&q=&...filters`, same endpoint returns CSV with `?format=csv` for admin exports |
| CSV | UTF‑8 BOM, formula‑injection escaping |
| Uploads | `POST /uploads` (JPEG/PNG/WebP, 5 MB, magic‑byte check, re‑encoded), served by `GET /files/{id}` after an auth + partner check |
| Sensitive data | Aadhaar (national id) encrypted with AES‑256‑GCM, only returned by the admin patient report |

Endpoint groups (about 60 operations): Auth · Master data · Staff · Families & patients · Appointments & cases · Dispensing, stock & medicine requests · Field operations (attendance, check‑ins, activities, device reports, pregnant women) · Dashboard & home · Uploads.

### 5.5 Database (main tables)

| Area | Tables |
|---|---|
| Tenant & identity | `partners`, `sponsors`, `users`, `staff_profiles`, `staff_block_access`, `staff_village_access`, `refresh_tokens`, `personal_access_tokens`, `captcha_challenges` |
| Geography | `states`, `districts`, `blocks`, `villages` |
| Master data | `diseases`, `symptoms`, `medicines` |
| Clinical | `families`, `patients`, `appointments`, `appointment_symptoms`, `appointment_diseases`, `prescription_items`, `pregnant_records`, `pregnant_calls` |
| Supply | `medicine_stock`, `medicine_requests`, `medicine_request_items`, `medicine_request_history` |
| Field ops | `attendance_logs`, `staff_checkins`, `activities`, `device_reports` |
| Files | `attachments`, `stored_files` |

### 5.6 Tests

```powershell
vendor/bin/phpunit          # not `php artisan test`
```

Feature tests run against a separate `jubicare_test` MySQL database (migrated and seeded once, each test in a transaction):

| Test file | Covers |
|---|---|
| `AuthTest` | captcha single‑use, generic error, rate limit (429), lockout, refresh rotation + replay, logout |
| `RbacMatrixTest` | every route × every role, 401 without token, never a 500 |
| `DomainRulesTest` | idempotent case submit, delivery, medicine‑request transitions, scope isolation |
| `SecurityReviewTest` | strict bodies, uploads, headers, CORS, national‑id exposure |
| `OldAppParityTest` | behaviour matches the original Jubicare app |
| `HostedTestEnvTest` | settings for the Render/TiDB test deployment |

---

## 6. Android APK (Capacitor)

```
Angular build (pnpm build, prod env)
        │  dist/jubicare-web/browser
        ▼
npx cap sync android     ← copies web files + plugins into android/
        ▼
android/  (Gradle project)  → gradlew.bat assembleDebug → app-debug.apk
```

- `capacitor.config.ts`: `appId: org.jubicare.mmu`, `appName: Jubicare`, `webDir: dist/jubicare-web/browser`.
- The APK is the **same Angular app** running in an Android WebView from `https://localhost`.
- It calls the Render API **directly** (cross‑site), so the server sets the refresh cookie as `SameSite=None; Secure` and `https://localhost` must be in `CORS_ALLOWED_ORIGINS`.
- Native features: speech recognition (`@capacitor-community/speech-recognition`) for voice input; camera and location through the device services. Bluetooth vitals devices are abstracted behind `DeviceBridge` (native protocol is a later phase; vitals are typed in until then).
- Shortcut: `pnpm cap:sync` = build + sync.

---

## 7. Test deployment (free tier)

```
                 ┌──────────────────────────────┐
  Web users ───▶ │ Vercel  (static Angular)     │
                 │  /api/*  ──rewrite──┐        │
                 └─────────────────────┼────────┘
                                       ▼
  APK users ───────────────▶ ┌──────────────────────────────┐
                             │ Render (Docker, free)        │
                             │ jubicare-api.onrender.com    │
                             └───────────────┬──────────────┘
                                             ▼ TLS, port 4000
                             ┌──────────────────────────────┐
                             │ TiDB Serverless (MySQL-compat)│
                             └──────────────────────────────┘
```

| Piece | How it is deployed |
|---|---|
| **Frontend** | Vercel runs `pnpm build:staging`, serves `dist/jubicare-web/browser`. `vercel.json` rewrites `/api/*` to Render, so the browser sees the API as same‑origin (no CORS, first‑party cookie). SPA fallback to `index.html`. |
| **API** | `render.yaml` blueprint builds the `Dockerfile` (PHP 8.3 + Apache + OPcache + GD). `docker/entrypoint.sh` caches config/routes, runs migrations, seeds demo data only if the DB is empty. Health check `GET /up`. |
| **Database** | TiDB Serverless over TLS (`MYSQL_ATTR_SSL_CA`). |
| **Uploads** | Render's free disk is wiped on restart, so `UPLOADS_DISK=database` stores file bytes in `stored_files`. On real hosting use `local`. |
| **Cron** | No cron on Render free: an external scheduler calls `POST /internal/housekeeping` with `Bearer CRON_SECRET` daily. |
| **Secrets** | Set in the Render dashboard (`APP_KEY`, DB credentials, `NATIONAL_ID_KEY`, `CRON_SECRET`), never committed. |

Known limits of the free tier: Render free services sleep when idle (first request is slow), and the seed is synthetic demo data only. Production hosting (client's domain, originally planned as Hostinger Business) is a later step; see `DEPLOY_HOSTINGER.md` in the backend repo.

---

## 8. Local development

```powershell
# Backend (Laragon: PHP 8.3, MySQL 8)
cd "D:\AR TechMinds\Jubicare Backend"
composer install
copy .env.example .env ; php artisan key:generate
php artisan migrate --seed
php artisan serve --host=localhost          # http://localhost:8000

# Frontend
cd "D:\AR TechMinds\Jubicare"
pnpm i
pnpm start                            # http://localhost:4200 → local API
```

Use `localhost` on both sides (not `127.0.0.1`): the refresh cookie is `SameSite=Strict` locally. Demo accounts: `admin`, `counsellor1`, `doctor1`, `pharmacist1`, password `Demo@1234`.

---

## 9. Talking points for the senior

1. **One codebase, three targets**: web admin, web field app and Android APK are the same Angular build.
2. **Contract‑first**: Zod schemas and the route table in `src/contracts` generate the OpenAPI spec the Laravel API implements; the RBAC matrix is the same in both.
3. **Security on the server**: Sanctum short‑lived tokens in memory, rotating HttpOnly refresh cookie with replay detection, role middleware on every route, village‑level data scope, encrypted Aadhaar, strict request validation.
4. **Thin controllers, fat services**: business rules live in `app/Services`, so they are testable and reused.
5. **Tested**: every route × role is covered by the RBAC matrix test; domain rules (idempotent submit/deliver) and security headers have their own tests; Playwright covers the main user journeys.
6. **Cheap test hosting**: Vercel + Render (Docker) + TiDB, all free tier, with a clear path to the client's own hosting.
