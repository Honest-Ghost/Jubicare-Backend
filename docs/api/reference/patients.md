# API reference: Patients

Parameters, request bodies and sample responses for the patients routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## POST /families

Register a family and its head patient

- **Roles:** Counsellor

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `headName` | string | yes | min length 1; max length 200 |
| `gender` | string | yes | one of `MALE`, `FEMALE`, `OTHER` |
| `ageYears` | integer or null | no | min 0; max 120 |
| `ageMonths` | integer or null | no | min 0; max 11 |
| `dob` | string or null | no | date |
| `employment` | string | yes | one of `FARMER`, `AGRI_LABOUR`, `DAILY_WAGE`, `PRIVATE_JOB`, `GOVT_JOB`, `SELF_EMPLOYED`, `HOMEMAKER`, `STUDENT`, `UNEMPLOYED`, `OTHER` |
| `income` | string | yes | one of `BELOW_5K`, `FROM_5K_TO_10K`, `FROM_10K_TO_20K`, `ABOVE_20K` |
| `contactNo` | string | yes | pattern `^[6-9]\d{9}$` |
| `codePart1` | string | yes | pattern `^[A-Za-z0-9]{1,20}$` |
| `codePart2` | string | yes | pattern `^[A-Za-z0-9]{1,20}$` |
| `memberNo` | number | no | one of `1` |
| `totalMembers` | integer | yes | min 1; max 50 |
| `stateId` | string | yes | pattern `^\d+$` |
| `districtId` | string | yes | pattern `^\d+$` |
| `blockId` | string | yes | pattern `^\d+$` |
| `villageId` | string | yes | pattern `^\d+$` |
| `nationalId` | string or null | no | pattern `^\d{12}$` |
| `heightCm` | number or null | no | min 30; max 250 |
| `weightKg` | number or null | no | min 1; max 300 |
| `bloodGroup` | string or null | no | one of `A+`, `A-`, `B+`, `B-`, `AB+`, `AB-`, `O+`, `O-` |
| `category` | string or null | no | one of `GENERAL`, `NA`, `OBC`, `SC`, `ST` |
| `isPwd` | boolean or null | no |  |
| `pinCode` | string or null | no | pattern `^\d{6}$` |
| `address` | string or null | no | max length 500 |

```json
{
  "headName": "headName",
  "gender": "MALE",
  "ageYears": 1,
  "ageMonths": 1,
  "dob": "2026-12-01",
  "employment": "FARMER",
  "income": "BELOW_5K",
  "contactNo": "contactNo",
  "codePart1": "codePart1",
  "codePart2": "codePart2",
  "memberNo": 1,
  "totalMembers": 1,
  "stateId": "1",
  "districtId": "1",
  "blockId": "1",
  "villageId": "1",
  "nationalId": "1",
  "heightCm": 1.5,
  "weightKg": 1.5,
  "bloodGroup": "A+",
  "category": "GENERAL",
  "isPwd": true,
  "pinCode": "pinCode",
  "address": "address"
}
```

**Response 200** (captured: Register a family)

```json
{
  "data": {
    "family": {
      "id": "36",
      "headName": "Ramesh Patil",
      "codeRoot": "PUS-9001",
      "uniqueCode": "PUS-9001-1",
      "contactNo": "9876543210",
      "totalMembers": 4,
      "villageName": "Pusane",
      "blockName": "Talegaon",
      "createdAt": "2026-11-27T11:05:51.451Z"
    },
    "patientId": "1618596"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /families

List families in scope

- **Roles:** Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "id": "1",
      "headName": "headName",
      "codeRoot": "codeRoot",
      "uniqueCode": "uniqueCode",
      "contactNo": "contactNo",
      "totalMembers": 1,
      "villageName": "villageName",
      "blockName": "blockName",
      "createdAt": "2026-12-01T09:30:00Z"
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

## GET /patients/lookup

Find patients by contact, code or name

- **Roles:** Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `contact` | query | string | no | max length 15 |
| `code` | query | string | no | max length 100 |
| `q` | query | string | no | max length 100 |

**Response 200** (captured: Patient lookup by contact)

```json
{
  "data": [
    {
      "id": "1618028",
      "name": "Vinod Naidu",
      "gender": "MALE",
      "ageYears": 52,
      "ageMonths": 10,
      "dob": null,
      "contactNo": "7353886336",
      "uniqueCode": "PUS-0011-1",
      "villageId": "1",
      "villageName": "Pusane",
      "blockId": "1"
    },
    {
      "id": "1618029",
      "name": "Murugan Naidu",
      "gender": "MALE",
      "ageYears": 52,
      "ageMonths": 11,
      "dob": null,
      "contactNo": "7353886336",
      "uniqueCode": "PUS-0011-2",
      "villageId": "1",
      "villageName": "Pusane",
      "blockId": "1"
    }
  ]
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /patients

List patients in scope (csv for admin)

- **Roles:** Admin, Counsellor, Doctor, Pharmacist
- **CSV:** add `format=csv` to download every matching row as a CSV file (UTF-8 with BOM, paging ignored).

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `blockId` | query | string | no | pattern `^\d+$` |
| `villageId` | query | string | no | pattern `^\d+$` |
| `fromDate` | query | string | no | date |
| `toDate` | query | string | no | date |

**Response 200** (captured: Patients (paged))

```json
{
  "data": [
    {
      "id": "1618581",
      "displayId": "1618581 (Medihelp)",
      "uniqueCode": null,
      "name": "Chhaya Deshmukh",
      "ageYears": 56,
      "gender": "FEMALE",
      "contactNo": "6297355820",
      "villageName": "Shivganj",
      "blockName": "Chandrapur",
      "districtName": "Gauwahati(BB)",
      "stateName": "Assam",
      "latestAppointmentDate": "2026-11-27",
      "symptoms": [
        "Cough",
        "Skin Patches"
      ],
      "diseases": [],
      "medicines": [],
      "addedBy": "Nanda Shah",
      "createdAt": "2026-11-21T08:56:00.000Z"
    },
    {
      "id": "1618577",
      "displayId": "1618577 (Medihelp)",
      "uniqueCode": null,
      "name": "Mukesh Shinde",
      "ageYears": 52,
      "gender": "MALE",
      "contactNo": "7432057599",
      "villageName": "Shivganj",
      "blockName": "Chandrapur",
      "districtName": "Gauwahati(BB)",
      "stateName": "Assam",
      "latestAppointmentDate": "2026-11-27",
      "symptoms": [
        "Dizziness"
      ],
      "diseases": [],
      "medicines": [],
      "addedBy": "Nanda Shah",
      "createdAt": "2026-11-25T05:25:00.000Z"
    }
  ],
  "meta": {
    "page": 1,
    "pageSize": 2,
    "total": 595,
    "totalPages": 298
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /patients/{id}

Patient profile with latest case

- **Roles:** Admin, Counsellor, Doctor, Pharmacist

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (captured: Patient lookup by contact)

```json
{
  "data": [
    {
      "id": "1618028",
      "name": "Vinod Naidu",
      "gender": "MALE",
      "ageYears": 52,
      "ageMonths": 10,
      "dob": null,
      "contactNo": "7353886336",
      "uniqueCode": "PUS-0011-1",
      "villageId": "1",
      "villageName": "Pusane",
      "blockId": "1"
    },
    {
      "id": "1618029",
      "name": "Murugan Naidu",
      "gender": "MALE",
      "ageYears": 52,
      "ageMonths": 11,
      "dob": null,
      "contactNo": "7353886336",
      "uniqueCode": "PUS-0011-2",
      "villageId": "1",
      "villageName": "Pusane",
      "blockId": "1"
    }
  ]
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /patients/{id}/history

Previous appointments

- **Roles:** Admin, Doctor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "appointmentId": "1",
      "appointmentDate": "2026-12-01",
      "doctorName": "doctorName",
      "caseStatus": "PENDING",
      "symptoms": [
        "symptoms"
      ],
      "diseases": [
        "diseases"
      ],
      "medicines": [
        {
          "medicineId": "1",
          "name": "name",
          "quantity": 1
        }
      ],
      "doctorRemarks": "doctorRemarks"
    }
  ]
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /patients/{id}/opd-card

Printable OPD card data

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": {
    "patient": {
      "id": "1",
      "displayId": "1",
      "uniqueCode": "uniqueCode",
      "name": "name",
      "gender": "MALE",
      "ageYears": 1,
      "ageMonths": 1,
      "dob": "2026-12-01",
      "contactNo": "contactNo",
      "bloodGroup": "bloodGroup",
      "heightCm": 1.5,
      "weightKg": 1.5,
      "category": "GENERAL",
      "isPwd": true,
      "pinCode": "pinCode",
      "address": "address",
      "villageId": "1",
      "villageName": "villageName",
      "blockId": "1",
      "blockName": "blockName",
      "districtId": "1",
      "districtName": "districtName",
      "stateId": "1",
      "stateName": "stateName",
      "registeredByName": "registeredByName",
      "createdAt": "2026-12-01T09:30:00Z",
      "latestCase": {
        "appointmentId": "1",
        "appointmentDate": "2026-12-01",
        "counsellorName": "counsellorName",
        "doctorName": "doctorName",
        "pharmacistName": "pharmacistName",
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
        "medicines": [
          {
            "medicineId": "1",
            "name": "name",
            "quantity": 1
          }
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
        "caseStatus": "PENDING",
        "deliveryStatus": "NONE",
        "doctorRemarks": "doctorRemarks"
      }
    },
    "doctor": {
      "name": "name",
      "registrationNo": "registrationNo",
      "signatureUrl": "/api/v1/files/1"
    },
    "partner": {
      "name": "name",
      "shortName": "shortName",
      "logoUrl": "/api/v1/files/1",
      "techPartnerName": "techPartnerName"
    }
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

