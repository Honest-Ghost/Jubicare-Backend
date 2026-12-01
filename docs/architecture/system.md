# System architecture

The stack, the layers on each side, the folder maps of both repos and the rules each layer follows.

> [!NOTE]
> **TL;DR:** An Angular 22 single-page app (also packaged as an Android APK) calls a Laravel 13 REST API under `/api/v1`. On the server every request goes route → middleware (auth, role, scope) → Form Request → thin controller → service → MySQL. Business rules live only in services. On the client every call goes component → typed API class → `ApiClient` → interceptors.

## The stack

| Part | Choice |
| --- | --- |
| Web app | Angular 22 (standalone components, signals), Angular Material 22 (M3), Tailwind 4, TypeScript 6 |
| Contracts | Zod 4 schemas + a route table in `src/contracts`, exported as OpenAPI 3.1 |
| Charts, dates, offline | Chart.js via ng2-charts, date-fns (+ `@date-fns/tz`), Dexie (IndexedDB) |
| Android | Capacitor 8, `@capacitor-community/speech-recognition` |
| API | Laravel 13 on PHP 8.3, Laravel Sanctum 4 for access tokens |
| Database | MySQL 8 locally (Laragon), TiDB Serverless (MySQL-compatible) on the test server |
| Tests | Vitest (frontend unit), Playwright (end-to-end), PHPUnit 12 (backend feature tests) |
| Test hosting | Vercel (web), Render free Docker service (API), TiDB Serverless (DB) |

## The layers

### Backend request path

```mermaid
flowchart TD
  Req([HTTPS request /api/v1/...]) --> RID["AssignRequestId<br/>request id + access log"]
  RID --> Auth["auth:sanctum<br/>bearer token → User"]
  Auth --> Role["EnsureRole (role:A,B)<br/>loads AuthContext: partner, staff, village scope"]
  Role --> FR["Form Request<br/>strict validation, unknown fields → 422"]
  FR --> Ctl["Controller (thin)<br/>app/Http/Controllers"]
  Ctl --> Svc["Service<br/>app/Services: rules, scope, transactions"]
  Svc --> DB[(MySQL)]
  Ctl --> Resp["{ data } / { data, meta } / CSV"]
  Resp --> SH["SecurityHeaders"]
  Svc -. any exception .-> ER["ErrorRenderer<br/>one safe error envelope"]
```

1. **Routes** (`routes/api.php`). Every endpoint lists its allowed roles right on the route, so the file *is* the role matrix. Path parameters are constrained by patterns (numeric ids, known entity names).
2. **Middleware.** `AssignRequestId` (first), `auth:sanctum`, `role:...` (`EnsureRole`), `VerifyCookieOrigin` on the cookie endpoints, `SecurityHeaders` (last). Throttles: 600 req/min per user, tighter on auth and uploads.
3. **Form Requests** (`app/Http/Requests`). Extend `ApiRequest`, reject unknown fields, share rules from `Rules.php`.
4. **Controllers.** Only glue: read the `AuthContext`, call one service, wrap the result with `ok()` or `Listing::respond()`.
5. **Services** (`app/Services`). All business rules: scope filters, state changes, idempotency, transactions. They use Laravel's query builder; only `User` is an Eloquent model (Sanctum needs it). The schema came as a fixed SQL file, and explicit queries keep the village-scope filter easy to audit.
6. **Support** (`app/Support`). `ApiException` + `ErrorRenderer` (error envelope), `Listing` (paging, sorting, CSV), `Dates`, `Mapper`, `NationalId` (AES-256-GCM), `CaptchaImage`, `DatabaseFilesystemAdapter`.

### Frontend request path

```mermaid
flowchart LR
  Cmp["Feature component<br/>features/**"] --> Api["Typed API class<br/>core/api/*.api.ts"]
  Api --> Client["ApiClient<br/>base URL + envelope unwrap"]
  Client --> I1["loadingInterceptor"] --> I2["errorInterceptor<br/>→ ApiError"] --> I3["authInterceptor<br/>Bearer + refresh on 401"]
  I3 --> Net([HTTPS /api/v1])
```

## Folder map: frontend (`Jubicare`)

```text
Jubicare/
├── src/
│   ├── main.ts, index.html, styles/        bootstrap, global SCSS, design tokens
│   ├── environments/                       dev, local, staging, prod, e2e
│   ├── contracts/                          Zod schemas, enums, route table (= role matrix)
│   └── app/
│       ├── app.config.ts, app.routes.ts    providers, top-level lazy routes
│       ├── core/                           singletons, no UI
│       │   ├── api/  auth/  http/  config/  device/  offline/  util/
│       ├── layouts/                        admin-shell, field-shell, auth-shell
│       ├── features/                       admin, counsellor, doctor, pharmacist,
│       │                                   auth, profile, attendance, master-sync, errors
│       └── shared/                         ui/, forms/, data/ building blocks
├── android/                                Capacitor Android (Gradle) project
├── e2e/                                    Playwright journeys + support/ (starts the real API)
├── scripts/                                OpenAPI generation and validation, local SPA server
├── public/                                 favicon, partner and sponsor logos
├── docs/                                   these docs + original specs + api/openapi.yaml
├── capacitor.config.ts, vercel.json, angular.json, package.json
```

## Folder map: backend (`Jubicare Backend`)

```text
Jubicare Backend/
├── routes/api.php            every endpoint + allowed roles, prefix /api/v1
├── routes/console.php        daily cleanup of expired tokens and captchas
├── bootstrap/app.php         middleware order, error renderer, /up health check
├── app/
│   ├── Http/Controllers/     Auth, Master, Staff, Patient, Appointment, Supply,
│   │                         FieldOps, Dashboard, File, Housekeeping
│   ├── Http/Requests/        strict Form Requests (ApiRequest base + Rules)
│   ├── Http/Middleware/      AssignRequestId, EnsureRole, VerifyCookieOrigin, SecurityHeaders
│   ├── Auth/                 AuthContext (the caller), ScopeResolver (village scope)
│   ├── Services/             business rules (one service per area)
│   ├── Support/              errors, listing/CSV, dates, encryption, captcha, file storage
│   ├── Models/User.php       Sanctum user
│   └── Providers/
├── config/jubicare.php       cookie, login limits, captcha, uploads, keys (from .env)
├── database/
│   ├── migrations/           loads sql/schema.mysql.sql, then later changes
│   ├── seeders/              synthetic demo data (local/testing or ALLOW_DEMO_SEED only)
│   └── sql/                  schema.mysql.sql, seed.sql
├── tests/Feature/            49 tests: Auth, RbacMatrix, DomainRules, SecurityReview, OldAppParity, HostedTestEnv
├── docker/, Dockerfile       PHP 8.3 + Apache image
├── render.yaml               Render blueprint for the test environment
└── docs/                     these docs
```

## Rules every change must keep

<details>
<summary>Security and privacy</summary>

- Authorise on the server, every time: role on the route, then village scope in the service. A record outside scope answers `404`, not `403`, so its existence is not revealed.
- The partner (tenant) id is never read from the request; it comes from the signed-in user.
- Aadhaar numbers are encrypted at rest and only returned by `/reports/patients` (admin).
- Uploaded files are private, checked by magic bytes, re-encoded, and served only after an auth and partner check.
- Errors never include stack traces or raw SQL; every response carries a request id.

</details>

<details>
<summary>Data rules</summary>

- IDs travel as strings in JSON. Dates are `YYYY-MM-DD`, datetimes ISO-8601 UTC.
- Business "today" (attendance, check-in, activity date) is computed in Asia/Kolkata.
- State changes (case submit, delivery, medicine-request transitions) are idempotent and run in DB transactions.

</details>

<details>
<summary>Frontend rules</summary>

- Only `ApiClient` touches `HttpClient`. Feature code calls the typed API classes in `core/api`.
- Route guards are for user experience only; the server is the authority.
- Every screen has explicit loading, empty and error states (`shared/ui/states.component.ts`).

</details>

## Other building blocks

- **Health check:** `GET /up` (Laravel built-in), used by Render.
- **Housekeeping:** `routes/console.php` schedules daily cleanup; hosts without cron call `POST /internal/housekeeping` with `Bearer CRON_SECRET`.
- **Contract-first:** `src/contracts` → `pnpm contracts:openapi` → `docs/api/openapi.yaml`, which the Laravel routes implement 1:1 (63 operations).
- **Code graphs:** see [Code graphs](../graphs/README.md) for the most connected classes on each side (`AuthContext` is the hub of the backend).
