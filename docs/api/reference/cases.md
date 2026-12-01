# API reference: Cases

Parameters, request bodies and sample responses for the cases routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /cases/summary

Case counts (role-aware)

- **Roles:** Counsellor, Doctor

**Response 200** (captured: Case summary (doctor))

```json
{
  "data": {
    "role": "DOCTOR",
    "pending": 51,
    "attended": 121
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /cases/pending-by-district

Pending cases grouped by district

- **Roles:** Doctor

**Response 200** (captured: Pending cases by district)

```json
{
  "data": [
    {
      "districtId": "1",
      "districtName": "Pune Talegaon",
      "count": 51
    }
  ]
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /cases

List cases

- **Roles:** Doctor, Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `status` | query | string | no | one of `PENDING`, `ATTENDED` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `villageId` | query | string | no | pattern `^\d+$` |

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
      "villageName": "villageName",
      "districtName": "districtName",
      "appointmentDate": "2026-12-01",
      "doctorName": "doctorName",
      "caseStatus": "PENDING",
      "deliveryStatus": "NONE",
      "bpLow": 1.5,
      "bpHigh": 1.5,
      "prescriptionCount": 1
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

## GET /cases/{id}

Full case

- **Roles:** Admin, Counsellor, Doctor, Pharmacist

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (captured: Case summary (doctor))

```json
{
  "data": {
    "role": "DOCTOR",
    "pending": 51,
    "attended": 121
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /cases/{id}/submit

Submit a case (doctor, own case)

- **Roles:** Doctor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `vitals` | object | no |  |
| `vitals.bpLow` | integer or null | no | min 30; max 150 |
| `vitals.bpHigh` | integer or null | no | min 60; max 260 |
| `vitals.sugarMgdl` | number or null | no | min 20; max 700 |
| `vitals.temperatureF` | number or null | no | min 90; max 110 |
| `vitals.spo2` | integer or null | no | min 50; max 100 |
| `vitals.pulseBpm` | integer or null | no | min 30; max 220 |
| `vitals.hemoglobin` | number or null | no | min 3; max 20 |
| `diseaseIds` | array of string | yes | min items 1 |
| `prescription` | array of object | yes |  |
| `prescription[].medicineId` | string | yes | pattern `^\d+$` |
| `prescription[].quantity` | integer | yes | min 1; max 999 |
| `doctorRemarks` | string or null | no | max length 2000 |
| `noMedicineConfirmed` | boolean | no |  |

```json
{
  "vitals": {
    "bpLow": 30,
    "bpHigh": 60,
    "sugarMgdl": 1.5,
    "temperatureF": 1.5,
    "spo2": 50,
    "pulseBpm": 30,
    "hemoglobin": 1.5
  },
  "diseaseIds": [
    "1"
  ],
  "prescription": [
    {
      "medicineId": "1",
      "quantity": 1
    }
  ],
  "doctorRemarks": "doctorRemarks",
  "noMedicineConfirmed": true
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "appointmentDate": "2026-12-01",
    "caseStatus": "PENDING",
    "attendedAt": "2026-12-01T09:30:00Z",
    "deliveryStatus": "NONE",
    "deliveredAt": "2026-12-01T09:30:00Z",
    "patient": {
      "id": "1",
      "name": "name",
      "uniqueCode": "uniqueCode",
      "gender": "MALE",
      "ageYears": 1,
      "contactNo": "contactNo",
      "heightCm": 1.5,
      "weightKg": 1.5,
      "bloodGroup": "bloodGroup",
      "pinCode": "pinCode",
      "address": "address",
      "stateName": "stateName",
      "districtName": "districtName",
      "blockName": "blockName",
      "villageName": "villageName"
    },
    "counsellorName": "counsellorName",
    "doctorId": "1",
    "doctorName": "doctorName",
    "pharmacistName": "pharmacistName",
    "vitals": {
      "bpLow": 30,
      "bpHigh": 60,
      "sugarMgdl": 1.5,
      "temperatureF": 1.5,
      "spo2": 50,
      "pulseBpm": 30,
      "hemoglobin": 1.5
    },
    "symptoms": [
      {
        "id": "1",
        "name": "name"
      }
    ],
    "diseases": [
      {
        "id": "1",
        "name": "name"
      }
    ],
    "prescription": [
      {
        "medicineId": "1",
        "medicineName": "medicineName",
        "quantity": 1
      }
    ],
    "doctorRemarks": "doctorRemarks",
    "patientRemarks": "patientRemarks",
    "feeType": "PAID",
    "paidAmount": 1,
    "takingMedication": true,
    "sendPrescription": true
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

