# Jubicare platform

A rural health platform for Mobile Medical Unit (MMU) camps: one Angular app for Admin, Counsellor, Doctor and Pharmacist, a Laravel REST API, and an Android APK built from the same web app.

> [!NOTE]
> **TL;DR:** Two repos. `Jubicare` is the Angular 22 app (web + Capacitor Android). `Jubicare Backend` is the Laravel 13 API on MySQL. The app talks to the API only through `/api/v1` with a short-lived bearer token and a rotating HttpOnly refresh cookie. Every permission and data-scope check happens on the server. These docs are the single source of truth for how it is built, and the same `docs/` folder is kept in both repos.

## What the platform does

- **Admin (desktop web):** Dashboard and charts, staff and master data, patient list and profile, OPD card, reports with CSV export, medicine log, pregnant-women list, camp activities.
- **Counsellor (phone/tablet):** Registers families and patients, books appointments and assigns a doctor, logs daily attendance and vehicle km, camp activities, health-device checklist.
- **Doctor (phone/tablet):** Works pending cases: vitals, disease, prescription, remarks, then submits.
- **Pharmacist (phone/tablet):** Delivers prescribed medicines, manages stock, raises medicine requests.
- **Everyone in the field:** Daily selfie check-in with GPS, profile, offline master-data download, voice input for remarks.

## How the pieces fit

```mermaid
flowchart LR
  Admin([Admin]) --> Web
  Field([Counsellor / Doctor / Pharmacist]) --> Web
  Field --> APK
  subgraph FE["Jubicare (Angular 22)"]
    Web["Web app<br/>Vercel"]
    APK["Android APK<br/>Capacitor 8"]
  end
  Web -->|"/api/v1 via Vercel proxy"| API
  APK -->|"/api/v1 direct HTTPS"| API
  subgraph BE["Jubicare Backend (Laravel 13)"]
    API["Routes + role middleware"] --> Services["Services: business rules,<br/>village scope, transactions"]
  end
  Services --> DB[(MySQL 8 / TiDB)]
  Services --> Files[(Private uploads)]
```

## All pages

| Page | What it covers |
| --- | --- |
| [Architecture walkthrough](ARCHITECTURE.md) | The whole system in one page, for presenting to a reviewer |
| [Developer quick start](development/getting-started.md) | Setup on Windows + Laragon, commands, the working loop |
| [System architecture](architecture/system.md) | Stack, layers, folder maps of both repos, rules |
| [Sign-in and permissions](architecture/auth.md) | Tokens, refresh cookie, captcha, roles, village scope |
| [Care workflow](architecture/care-workflow.md) | Family → appointment → case → delivery, state machines, medicine requests |
| [Deployment and Android](architecture/deployment.md) | Vercel + Render (Docker) + TiDB test environment, the Capacitor APK |
| [Frontend architecture](frontend/overview.md) | Route map, shells, core services, design tokens, shared components |
| [Database schema](database/schema.md) | ER diagrams for all 34 tables |
| [API overview](api/overview.md) | Envelope, errors, auth, lists, CSV, uploads |
| [API endpoints](api/endpoints.md) | Every route and the role matrix in one table |
| [API examples](api/endpoints.md#examples-for-every-route) | Parameters, request bodies and sample responses for every route |
| [Environment variables](reference/environment.md) | Settings and defaults (names only) |
| [Code graphs](graphs/README.md) | Graphify maps of both codebases |

## Where the project stands

<details>
<summary>What is built</summary>

All four roles end to end: login with captcha, terms gate, family and patient registration, appointments and doctor assignment, case submission, dispensing and stock, medicine requests, attendance and check-in, activities, device reports, admin dashboard and charts, reports and CSV exports, file uploads, offline master-data cache, voice input. The Laravel API implements all 63 operations of the contract, with feature tests for every route and role.

</details>

<details>
<summary>What is waiting on outside parties</summary>

- **Hosting and domain:** the client will provide them. Until then a free test environment runs on Vercel + Render + TiDB.
- **Bluetooth vitals devices:** the native device protocol is a later phase; vitals are typed in.
- **SMS / WhatsApp:** not built (only a `wa.me` share link).
- **Open product questions:** logged in `docs/ASSUMPTIONS.md` (frontend repo).

</details>

<details>
<summary>Ground rules the code follows</summary>

- Every protected route checks the role on the server, and field staff only reach records in their assigned villages.
- The access token lives in memory only; the refresh token is an HttpOnly cookie and is stored hashed.
- Aadhaar numbers are encrypted (AES-256-GCM) and only shown in the admin patient report.
- Times are stored in UTC and shown in Asia/Kolkata. Dates on screen are `dd-MM-yyyy`.
- Request bodies are strict: unknown fields are rejected with `422`.

</details>

> [!TIP]
> The numbered files in the frontend `docs/` folder (such as `01_PRODUCT_SPEC.md`) are the original product and contract specs. These pages summarise how the finished system works in plain language.
