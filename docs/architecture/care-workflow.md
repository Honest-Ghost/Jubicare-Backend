# Care workflow

How a patient moves from registration to medicine delivery, the state machines behind it, and the daily field operations around it.

> [!NOTE]
> **TL;DR:** Counsellor registers a family and books an appointment with a doctor. That appointment *is* the case (`appointments` table). The doctor submits it once (Attended); if it has prescription lines it waits for the pharmacist, who delivers it and stock goes down. Every transition is checked in a service, runs in one DB transaction and is safe to repeat.

## The pathway

```mermaid
flowchart LR
  F["Counsellor<br/>registers family + members<br/>POST /families"] --> A["Counsellor<br/>books appointment<br/>POST /appointments"]
  A -->|"doctor assigned"| P["Doctor: Pending case"]
  A -->|"no doctor yet"| N["Not assigned"] -->|"PATCH /appointments/{id}/assign"| P
  P -->|"POST /cases/{id}/submit"| AT["Attended"]
  AT -->|"≥ 1 prescription line"| PD["Pharmacist: Pending delivery"]
  AT -->|"no lines"| NR["Delivery not required"]
  PD -->|"POST /dispensing/{caseId}/deliver"| DL["Delivered<br/>stock decremented"]
```

## State machines

### Appointment / case

| Field | Values | Set by |
| --- | --- | --- |
| `assignment` | `NOT_ASSIGNED` → `ASSIGNED` | Counsellor, on create or with `PATCH …/assign` |
| `case_status` | `PENDING` → `ATTENDED` | Doctor, `POST /cases/{id}/submit` |
| `delivery_status` | `NOT_REQUIRED` or `PENDING` → `DELIVERED` | Set on submit; pharmacist delivers |

Rules enforced in `CaseService::submit` and `DispensingService::deliver`:

- Only the **assigned doctor** can submit, only while the case is `PENDING`. Submit records vitals, at least one disease, prescription lines and remarks in one transaction. A second submit returns `409 INVALID_STATE` and changes nothing. The case is read-only afterwards.
- Delivery needs the case in the pharmacist's villages and `delivery_status = PENDING`. It sets `DELIVERED`, the pharmacist and the time, and decrements **that pharmacist's own stock** per line (never below 0; a shortfall comes back as a warning). A repeated delivery returns `INVALID_STATE`, so stock is never decremented twice. Rows are locked (`SELECT … FOR UPDATE`) during the change.

### Medicine request (replenishment)

```mermaid
stateDiagram-v2
  [*] --> REQUESTED: Pharmacist creates
  REQUESTED --> DISPATCHED: Admin dispatches
  DISPATCHED --> DELIVERED: Requesting pharmacist confirms receipt
  DISPATCHED --> REQUESTED: Admin reverts one step
  DELIVERED --> DISPATCHED: Admin reverts one step
```

- One step forward at a time. Admin may only move to `DISPATCHED`; only the pharmacist who raised the request may move it to `DELIVERED`.
- Every change writes a row to `medicine_request_history` (from, to, who, when).
- Request codes are `{first 3 letters of district}{1000 + id}`. Lines carry a medicine (or a custom name), quantity, dosage form and dosage in mg.

## Daily field operations

| Feature | Who | Route | Rule |
| --- | --- | --- | --- |
| Attendance + vehicle log | Counsellor | `GET/PUT /attendance/today` | One log per counsellor per business day (Asia/Kolkata); driver is a checkbox, not a login |
| Self check-in ("My Attendance") | Counsellor, Doctor, Pharmacist | `GET/POST /checkins` | One per user per day, selfie photo + optional GPS |
| Camp activities | Counsellor (admin views) | `/activities` | Draft or submitted; venue and camp date |
| Health devices checklist | Counsellor | `/device-reports/today`, `/latest`, `/monthly` | One report per day, monthly view |
| Pregnant women | Admin | `GET /pregnant-women` | Recorded from appointments; CSV export |

## Home screens and counters

Each field role's home (`GET /home/summary`) shows counters defined once on the server:

- **Counsellor:** appointments in scope, assigned cases ("doctor to address"), medicine to be delivered, today's attendance pending or done.
- **Doctor:** pending and attended cases (`GET /cases/summary`), pending cases by district.
- **Pharmacist:** pending and delivered (`GET /dispensing/summary`), stock and requests.

The admin dashboard (`GET /dashboard/summary`, `GET /dashboard/charts/{key}`) aggregates the same data across the partner with state, district, block and date filters.
