# Frontend architecture

Routes, shells, core services, the design system and how a screen talks to the API.

> [!NOTE]
> **TL;DR:** One Angular 22 app with standalone components and signals. Top-level routes split into an admin area (desktop shell) and a field area (mobile shell) for Counsellor, Doctor and Pharmacist; each role's screens are lazy-loaded and only match for that role. All HTTP goes through `ApiClient` and three interceptors. Types come from `src/contracts`, the same contract the Laravel API implements.

## Route map

```mermaid
flowchart TD
  Root["/"] -->|signed in| Home["role home"]
  Root -->|guest| Login["/login (auth-shell)"]
  Login --> Admin["/admin/** (admin-shell)<br/>role ADMIN"]
  Login --> Field["field-shell<br/>COUNSELLOR · DOCTOR · PHARMACIST"]
  Field --> H["/home (component chosen by role)"]
  Field --> Common["/profile · /attendance · /master-sync"]
  Field --> C["/counsellor/**"]
  Field --> D["/doctor/**"]
  Field --> P["/pharmacist/**"]
  Root --> E["/403 · ** (not found)"]
```

#### Admin (`features/admin`)

`dashboard`, `patients`, `patients/:id`, `patients/:id/opd-card`, staff lists and forms for doctors, counsellors and pharmacists (with summary and access lists), master data CRUD (states, districts, blocks, villages, diseases, symptoms, medicines), `camp-activities`, `pregnant-women`, `medicine-log` (medicine requests), `reports`, `reports/patients`, `reports/:slug`. Desktop navigation: Dashboard · People · Programs · Inventory · Reports · Master, plus a command palette.

#### Counsellor (`features/counsellor`)

`families`, `families/new`, `patients`, `appointments/new` (Fill Appointment), `appointments/list`, `appointments` (status), `attendance`, `activities/new`, `activities/:id/edit`, `camps`, `devices`, `devices/monthly`, `smart-clinic`, `checkup`, `case-status/doctor`, `case-status/pharmacist`, `cases`, `nutrition-growth`.

#### Doctor (`features/doctor`)

`pending`, `patients`, `cases/:id` (case details: patient info, history, vitals, disease, prescription, recap after submit).

#### Pharmacist (`features/pharmacist`)

`pending-delivery`, `deliveries`, `dispense/:caseId`, `stock`, `requests`, `delivery-status`.

#### Shared field screens

`/home` (counsellor, doctor or pharmacist home, chosen by `canMatch`), `/profile`, `/attendance` (selfie check-in), `/master-sync` (download master data for offline use).

## Rules for pages and layouts

- **Lazy by role.** `canMatch: [roleMatch('DOCTOR')]` means another role's bundle is never downloaded. `canActivate` guards redirect guests to `/login?returnUrl=…` and wrong roles to `/403`.
- **Guards are UX only.** The server enforces every permission.
- **Three shells** in `layouts/`: `auth-shell` (login frame with sponsor and partner branding), `admin-shell` (top bar + sidebar/drawer, command palette), `field-shell` (app bar, bottom tabs per role, drawer).
- **Inputs from the URL** are bound straight to component inputs (`withComponentInputBinding`).
- **Every screen has loading, empty and error states** (`shared/ui/states.component.ts`, `shared/data/loadable.ts`).

## Folder roles

| Folder | Holds | Rule |
| --- | --- | --- |
| `src/contracts` | Zod schemas, enums, option lists, route table | Shared truth with the API; generates `docs/api/openapi.yaml` |
| `core/api` | `ApiClient` + one class per resource (`care`, `people`, `operations`, `home`, `master-options`) | Only `ApiClient` touches `HttpClient` |
| `core/auth` | `AuthStore` (signals), `AuthApi`, guards, role home routes | Token in memory only |
| `core/http` | Interceptors, global loading service | Order: loading → error → auth |
| `core/config` | `AppConfig` from the environment, path constants, brand assets | Environment read only here |
| `core/device` | `DeviceBridge` (Bluetooth vitals), geolocation, speech input | Same code on web and Android |
| `core/offline` | Dexie DB `jubicare-offline`, sync service | Master bundle + scoped patient/appointment snapshot |
| `core/util` | Dates (dd-MM-yyyy, Asia/Kolkata), downloads, online status, photo compression | Pure helpers |
| `layouts` | Shells and navigation definitions | |
| `features` | Screens per role/area | May import `core` and `shared`, never another feature's internals |
| `shared/ui` | Data table, filter bar, KPI card, page header, status badge, toast, confirm dialog, secure image, lightbox | Presentational |
| `shared/forms` | Validators, searchable select, cascading location select, age-or-DOB, photo capture, voice input, vitals fields, prescription lines, QR scan, server-error mapping | Reusable form controls |

## Design system

- **Angular Material 3** theme generated from primary `#0B4F9E`, tertiary `#3FC1F2`, error `#DC2626` (`styles/_theme-colors.scss`).
- **Tokens** as CSS custom properties in `styles/_tokens.scss`: brand, surface, border, text, status colours, chart colours, radius, elevation, motion, control and bar heights. Text colours meet 4.5:1 contrast. `--brand-600` is overridden at runtime with the partner's `primaryColor` from `/auth/me`, so the app takes the partner's branding.
- **Tailwind 4** for layout utilities; **Inter** variable font; **Lucide** icons.
- Dates show as `dd-MM-yyyy` everywhere (Material date adapter with date-fns, `en-IN` locale).

## How a screen talks to the server

```mermaid
sequenceDiagram
  participant C as Component (signals)
  participant A as care.api.ts
  participant K as ApiClient
  participant I as Interceptors
  C->>A: submitCase(id, form value)
  A->>K: post(apiPath('casesSubmit', {id}), body)
  K->>I: HttpClient POST /api/v1/cases/42/submit
  I->>I: start loading bar, add Bearer token
  I-->>K: 200 { data } or ApiError
  K-->>A: data (envelope unwrapped)
  A-->>C: result → toast + navigate
  Note over C: on 422, server-errors.ts puts each details[].message on its form field
```

- Paths come from the contract route table through `apiPath()`, so a typo in a URL is a compile error.
- `errorInterceptor` turns every failure into an `ApiError` with `code`, `message`, `details`, `requestId`; components never show raw server text.
- On `401` the `authInterceptor` refreshes once and retries; if refresh fails the user lands on `/login?expired=1`.
- Lists use `shared/data/paged-list.ts` and `data-table.component` (server paging, sort, search, CSV download for admins).
- Photos are compressed in the browser (`core/util/photo-compress.ts`), uploaded to `POST /uploads`, and shown with `secure-image.component.ts`, which fetches `/files/{id}` with the bearer token.

## Accessibility and safety

- Keyboard reachable controls, visible focus, labels on every field, contrast-checked tokens.
- No secrets in the bundle: environment files hold only the API base URL and feature switches.
- Production and staging builds talk only to the real API; there is no in-app demo backend.

## Tests

- **Unit (Vitest):** `pnpm test`, for pure logic such as dashboard queries and report tables.
- **End-to-end (Playwright):** `e2e/` covers the four journeys: counsellor (family → appointment), doctor and pharmacist (submit → deliver), admin (dashboard, lists, exports). `e2e/support/start-api.ts` starts the real Laravel API on port 8001 against a freshly seeded `jubicare_e2e` database, so the tests exercise the full stack.
