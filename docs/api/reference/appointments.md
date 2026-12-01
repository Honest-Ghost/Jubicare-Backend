# API reference: Appointments

Parameters, request bodies and sample responses for the appointments routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /appointments/status-summary

Assigned / not assigned counts

- **Roles:** Counsellor

**Response 200** (captured: Appointment status counts)

```json
{
  "data": {
    "assigned": 172,
    "notAssigned": 2
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /appointments

Book an appointment

- **Roles:** Counsellor

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `patient` | one of | yes |  |
| `symptomIds` | array of string | no |  |
| `vitals` | object | no |  |
| `vitals.bpLow` | integer or null | no | min 30; max 150 |
| `vitals.bpHigh` | integer or null | no | min 60; max 260 |
| `vitals.sugarMgdl` | number or null | no | min 20; max 700 |
| `vitals.temperatureF` | number or null | no | min 90; max 110 |
| `vitals.spo2` | integer or null | no | min 50; max 100 |
| `vitals.pulseBpm` | integer or null | no | min 30; max 220 |
| `vitals.hemoglobin` | number or null | no | min 3; max 20 |
| `sendPrescription` | boolean | no |  |
| `appointmentDate` | string | yes | date |
| `takingMedication` | boolean or null | no |  |
| `feeType` | string | yes | one of `PAID`, `FREE` |
| `paidAmount` | integer or null | no | min 0; max 100000 |
| `doctorId` | string or null | no | pattern `^\d+$` |
| `previousPrescriptionId` | string or null | no | pattern `^\d+$` |
| `patientRemarks` | string or null | no | max length 1000 |
| `pregnancy` | object or null | no |  |
| `pregnancy.trimester` | string | yes | one of `FIRST`, `SECOND`, `THIRD` |
| `pregnancy.lmpDate` | string or null | no | date |

```json
{
  "patient": {
    "existingPatientId": "1"
  },
  "symptomIds": [
    "1"
  ],
  "vitals": {
    "bpLow": 30,
    "bpHigh": 60,
    "sugarMgdl": 1.5,
    "temperatureF": 1.5,
    "spo2": 50,
    "pulseBpm": 30,
    "hemoglobin": 1.5
  },
  "sendPrescription": true,
  "appointmentDate": "2026-12-01",
  "takingMedication": true,
  "feeType": "PAID",
  "paidAmount": 1,
  "doctorId": "1",
  "previousPrescriptionId": "1",
  "patientRemarks": "patientRemarks",
  "pregnancy": {
    "trimester": "FIRST",
    "lmpDate": "2026-12-01"
  }
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "appointment": {
      "id": "1",
      "patientId": "1",
      "patientName": "patientName",
      "gender": "MALE",
      "ageYears": 1,
      "contactNo": "contactNo",
      "uniqueCode": "uniqueCode",
      "villageName": "villageName",
      "appointmentDate": "2026-12-01",
      "doctorId": "1",
      "doctorName": "doctorName",
      "assignment": "ASSIGNED",
      "caseStatus": "PENDING",
      "deliveryStatus": "NONE",
      "symptoms": [
        "symptoms"
      ]
    },
    "patientId": "1"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /appointments

List appointments in scope

- **Roles:** Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `assignment` | query | string | no | one of `ASSIGNED`, `NOT_ASSIGNED` |
| `villageId` | query | string | no | pattern `^\d+$` |
| `code` | query | string | no | max length 100 |
| `fromDate` | query | string | no | date |
| `toDate` | query | string | no | date |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "id": "1",
      "patientId": "1",
      "patientName": "patientName",
      "gender": "MALE",
      "ageYears": 1,
      "contactNo": "contactNo",
      "uniqueCode": "uniqueCode",
      "villageName": "villageName",
      "appointmentDate": "2026-12-01",
      "doctorId": "1",
      "doctorName": "doctorName",
      "assignment": "ASSIGNED",
      "caseStatus": "PENDING",
      "deliveryStatus": "NONE",
      "symptoms": [
        "symptoms"
      ]
    }
  ],
  "meta": {
    "page": 1,
    "pageSize": 1,
    "total": 1,
    "totalPages": 1
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## PATCH /appointments/{id}/assign

Assign a doctor

- **Roles:** Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `doctorId` | string | yes | pattern `^\d+$` |

```json
{
  "doctorId": "1"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "patientId": "1",
    "patientName": "patientName",
    "gender": "MALE",
    "ageYears": 1,
    "contactNo": "contactNo",
    "uniqueCode": "uniqueCode",
    "villageName": "villageName",
    "appointmentDate": "2026-12-01",
    "doctorId": "1",
    "doctorName": "doctorName",
    "assignment": "ASSIGNED",
    "caseStatus": "PENDING",
    "deliveryStatus": "NONE",
    "symptoms": [
      "symptoms"
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

