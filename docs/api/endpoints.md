# API endpoints

Every route under `/api/v1`, generated from the OpenAPI contract. Do not edit by hand: regenerate with `python3 docs/tools/gen_api_docs.py docs/api/openapi.yaml none docs/api` (frontend repo).

> [!NOTE]
> **TL;DR:** 63 operations. **Roles** is the list the server allows (`routes/api.php`); every other role gets `403`. Field roles only ever see records inside their assigned villages. Request and response details for each route are on the group pages below.

## Examples for every route

Each group page shows the parameters, the request body and a sample response.

| Group | Routes |
| --- | --- |
| [Auth](reference/auth.md) | 6 |
| [Master data](reference/master.md) | 5 |
| [Staff](reference/staff.md) | 8 |
| [Patients](reference/patients.md) | 7 |
| [Reports](reference/reports.md) | 1 |
| [Appointments](reference/appointments.md) | 4 |
| [Cases](reference/cases.md) | 5 |
| [Dispensing](reference/dispensing.md) | 3 |
| [Stock](reference/stock.md) | 2 |
| [Medicine requests](reference/medicine-requests.md) | 5 |
| [Field operations](reference/field-ops.md) | 12 |
| [Dashboard](reference/dashboard.md) | 2 |
| [Home summary](reference/home.md) | 1 |
| [Uploads](reference/uploads.md) | 2 |

## Auth

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/auth/captcha` | Public | Get a login captcha challenge |
| `POST` | `/auth/login` | Public | Log in with username, password and captcha |
| `POST` | `/auth/refresh` | Public | Rotate the refresh token (cookie) and get a new access token |
| `POST` | `/auth/logout` | Any role | Revoke the refresh token |
| `GET` | `/auth/me` | Any role | Current user, partner branding, sponsors and scope |
| `POST` | `/auth/terms` | Any role | Record Terms and Conditions acceptance (first sign-in) |

## Master data

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/master/options/{entity}` | Any role | Unpaginated options for dropdowns |
| `GET` | `/master/bundle` | Any role | Offline master-data bundle |
| `GET` | `/master/{entity}` | Admin | List master rows (paginated, csv) (CSV export with `format=csv`) |
| `POST` | `/master/{entity}` | Admin | Create a master row |
| `PATCH` | `/master/{entity}/{id}` | Admin | Update a master row |

## Staff

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/staff/doctors/options` | Admin, Counsellor | Active doctors in scope |
| `GET` | `/staff/{role}` | Admin | List staff of a role (csv) (CSV export with `format=csv`) |
| `POST` | `/staff/{role}` | Admin | Create user + staff profile |
| `GET` | `/staff/{role}/{id}` | Admin | Staff detail |
| `PATCH` | `/staff/{role}/{id}` | Admin | Update staff profile |
| `POST` | `/staff/{role}/{id}/reset-password` | Admin | Reset a staff password |
| `GET` | `/staff/{role}/{id}/summary` | Admin | Staff summary tiles (AD-07/AD-13) |
| `GET` | `/staff/{role}/{id}/patients` | Admin | Patients / pending cases of a staff member |

## Patients

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `POST` | `/families` | Counsellor | Register a family and its head patient |
| `GET` | `/families` | Counsellor | List families in scope |
| `GET` | `/patients/lookup` | Counsellor | Find patients by contact, code or name |
| `GET` | `/patients` | Admin, Counsellor, Doctor, Pharmacist | List patients in scope (csv for admin) (CSV export with `format=csv`) |
| `GET` | `/patients/{id}` | Admin, Counsellor, Doctor, Pharmacist | Patient profile with latest case |
| `GET` | `/patients/{id}/history` | Admin, Doctor | Previous appointments |
| `GET` | `/patients/{id}/opd-card` | Admin | Printable OPD card data |

## Reports

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/reports/patients` | Admin | Patient report incl. national id (csv) (CSV export with `format=csv`) |

## Appointments

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/appointments/status-summary` | Counsellor | Assigned / not assigned counts |
| `POST` | `/appointments` | Counsellor | Book an appointment |
| `GET` | `/appointments` | Counsellor | List appointments in scope |
| `PATCH` | `/appointments/{id}/assign` | Counsellor | Assign a doctor |

## Cases

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/cases/summary` | Counsellor, Doctor | Case counts (role-aware) |
| `GET` | `/cases/pending-by-district` | Doctor | Pending cases grouped by district |
| `GET` | `/cases` | Doctor, Counsellor | List cases |
| `GET` | `/cases/{id}` | Admin, Counsellor, Doctor, Pharmacist | Full case |
| `POST` | `/cases/{id}/submit` | Doctor | Submit a case (doctor, own case) |

## Dispensing

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/dispensing/summary` | Pharmacist, Counsellor | Delivered / pending counts |
| `GET` | `/dispensing` | Pharmacist, Counsellor | List dispensing cases |
| `POST` | `/dispensing/{caseId}/deliver` | Pharmacist | Mark medicines delivered |

## Stock

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/stock` | Pharmacist | Own stock incl. zero rows |
| `PUT` | `/stock/{medicineId}` | Pharmacist | Set stock quantity |

## Medicine requests

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/medicine-requests` | Admin, Pharmacist | List requests with tab counts (CSV export with `format=csv`) |
| `POST` | `/medicine-requests` | Pharmacist | Create a replenishment request |
| `GET` | `/medicine-requests/{id}` | Admin, Pharmacist | Items + history |
| `POST` | `/medicine-requests/{id}/transition` | Admin, Pharmacist | Advance status |
| `POST` | `/medicine-requests/{id}/revert` | Admin | Revert one step |

## Field operations

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/attendance/today` | Counsellor | Today's attendance log or null |
| `PUT` | `/attendance/today` | Counsellor | Create or update today's attendance |
| `GET` | `/checkins` | Counsellor, Doctor, Pharmacist | Own check-in history (meta.checkedInToday) |
| `POST` | `/checkins` | Counsellor, Doctor, Pharmacist | Mark today's check-in with a selfie (+ optional GPS) |
| `GET` | `/activities` | Admin, Counsellor | List activities (CSV export with `format=csv`) |
| `POST` | `/activities` | Counsellor | Create an activity (draft or submitted) |
| `GET` | `/activities/{id}` | Admin, Counsellor | Activity detail (to edit a draft) |
| `PATCH` | `/activities/{id}` | Counsellor | Update own draft activity |
| `GET` | `/device-reports/latest` | Counsellor | Latest device report or null |
| `PUT` | `/device-reports/today` | Counsellor | Create or update today's device report |
| `GET` | `/device-reports/monthly` | Counsellor | Device reports of a month + summary |
| `GET` | `/pregnant-women` | Admin | Pregnant women list (csv) (CSV export with `format=csv`) |

## Dashboard

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/dashboard/summary` | Admin | KPI tiles and today snapshot |
| `GET` | `/dashboard/charts/{key}` | Admin | Chart data by key |

## Home summary

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `GET` | `/home/summary` | Counsellor, Doctor, Pharmacist | Field-role home tiles |

## Uploads

| Method | Path | Roles | What it does |
| --- | --- | --- | --- |
| `POST` | `/uploads` | Any role | Upload an image (multipart) |
| `GET` | `/files/{id}` | Any role | Stream an uploaded file |

## Role matrix

A = Admin, C = Counsellor, D = Doctor, P = Pharmacist. ✓ = allowed. This is the same matrix the `RbacMatrixTest` checks route by route.

| Method | Path | A | C | D | P |
| --- | --- | :-: | :-: | :-: | :-: |
| `GET` | `/auth/captcha` | public | public | public | public |
| `POST` | `/auth/login` | public | public | public | public |
| `POST` | `/auth/refresh` | public | public | public | public |
| `POST` | `/auth/logout` | ✓ | ✓ | ✓ | ✓ |
| `GET` | `/auth/me` | ✓ | ✓ | ✓ | ✓ |
| `POST` | `/auth/terms` | ✓ | ✓ | ✓ | ✓ |
| `GET` | `/master/options/{entity}` | ✓ | ✓ | ✓ | ✓ |
| `GET` | `/master/bundle` | ✓ | ✓ | ✓ | ✓ |
| `GET` | `/master/{entity}` | ✓ |  |  |  |
| `POST` | `/master/{entity}` | ✓ |  |  |  |
| `PATCH` | `/master/{entity}/{id}` | ✓ |  |  |  |
| `GET` | `/staff/doctors/options` | ✓ | ✓ |  |  |
| `GET` | `/staff/{role}` | ✓ |  |  |  |
| `POST` | `/staff/{role}` | ✓ |  |  |  |
| `GET` | `/staff/{role}/{id}` | ✓ |  |  |  |
| `PATCH` | `/staff/{role}/{id}` | ✓ |  |  |  |
| `POST` | `/staff/{role}/{id}/reset-password` | ✓ |  |  |  |
| `GET` | `/staff/{role}/{id}/summary` | ✓ |  |  |  |
| `GET` | `/staff/{role}/{id}/patients` | ✓ |  |  |  |
| `POST` | `/families` |  | ✓ |  |  |
| `GET` | `/families` |  | ✓ |  |  |
| `GET` | `/patients/lookup` |  | ✓ |  |  |
| `GET` | `/patients` | ✓ | ✓ | ✓ | ✓ |
| `GET` | `/patients/{id}` | ✓ | ✓ | ✓ | ✓ |
| `GET` | `/patients/{id}/history` | ✓ |  | ✓ |  |
| `GET` | `/patients/{id}/opd-card` | ✓ |  |  |  |
| `GET` | `/reports/patients` | ✓ |  |  |  |
| `GET` | `/appointments/status-summary` |  | ✓ |  |  |
| `POST` | `/appointments` |  | ✓ |  |  |
| `GET` | `/appointments` |  | ✓ |  |  |
| `PATCH` | `/appointments/{id}/assign` |  | ✓ |  |  |
| `GET` | `/cases/summary` |  | ✓ | ✓ |  |
| `GET` | `/cases/pending-by-district` |  |  | ✓ |  |
| `GET` | `/cases` |  | ✓ | ✓ |  |
| `GET` | `/cases/{id}` | ✓ | ✓ | ✓ | ✓ |
| `POST` | `/cases/{id}/submit` |  |  | ✓ |  |
| `GET` | `/dispensing/summary` |  | ✓ |  | ✓ |
| `GET` | `/dispensing` |  | ✓ |  | ✓ |
| `POST` | `/dispensing/{caseId}/deliver` |  |  |  | ✓ |
| `GET` | `/stock` |  |  |  | ✓ |
| `PUT` | `/stock/{medicineId}` |  |  |  | ✓ |
| `GET` | `/medicine-requests` | ✓ |  |  | ✓ |
| `POST` | `/medicine-requests` |  |  |  | ✓ |
| `GET` | `/medicine-requests/{id}` | ✓ |  |  | ✓ |
| `POST` | `/medicine-requests/{id}/transition` | ✓ |  |  | ✓ |
| `POST` | `/medicine-requests/{id}/revert` | ✓ |  |  |  |
| `GET` | `/attendance/today` |  | ✓ |  |  |
| `PUT` | `/attendance/today` |  | ✓ |  |  |
| `GET` | `/checkins` |  | ✓ | ✓ | ✓ |
| `POST` | `/checkins` |  | ✓ | ✓ | ✓ |
| `GET` | `/activities` | ✓ | ✓ |  |  |
| `POST` | `/activities` |  | ✓ |  |  |
| `GET` | `/activities/{id}` | ✓ | ✓ |  |  |
| `PATCH` | `/activities/{id}` |  | ✓ |  |  |
| `GET` | `/device-reports/latest` |  | ✓ |  |  |
| `PUT` | `/device-reports/today` |  | ✓ |  |  |
| `GET` | `/device-reports/monthly` |  | ✓ |  |  |
| `GET` | `/pregnant-women` | ✓ |  |  |  |
| `GET` | `/dashboard/summary` | ✓ |  |  |  |
| `GET` | `/dashboard/charts/{key}` | ✓ |  |  |  |
| `GET` | `/home/summary` |  | ✓ | ✓ | ✓ |
| `POST` | `/uploads` | ✓ | ✓ | ✓ | ✓ |
| `GET` | `/files/{id}` | ✓ | ✓ | ✓ | ✓ |
