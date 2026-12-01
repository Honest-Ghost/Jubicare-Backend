# API reference: Field operations

Parameters, request bodies and sample responses for the field operations routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /attendance/today

Today's attendance log or null

- **Roles:** Counsellor

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "logDate": "2026-12-01",
    "doctorPresent": true,
    "pharmacistPresent": true,
    "driverPresent": true,
    "districtId": "1",
    "districtName": "districtName",
    "villageId": "1",
    "villageName": "villageName",
    "totalCollection": 1.5,
    "mmuStartKm": 1.5,
    "mmuEndKm": 1.5,
    "totalRunKm": 1.5,
    "photos": [
      {
        "id": "1",
        "url": "/api/v1/files/1"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## PUT /attendance/today

Create or update today's attendance

- **Roles:** Counsellor

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `doctorPresent` | boolean | yes |  |
| `pharmacistPresent` | boolean | yes |  |
| `driverPresent` | boolean | yes |  |
| `districtId` | string | yes | pattern `^\d+$` |
| `villageId` | string | yes | pattern `^\d+$` |
| `totalCollection` | number | yes | min 0; max 10000000 |
| `mmuStartKm` | number | yes | min 0; max 9999999 |
| `mmuEndKm` | number | yes | min 0; max 9999999 |
| `photoIds` | array of string | yes | min items 1; max items 3 |

```json
{
  "doctorPresent": true,
  "pharmacistPresent": true,
  "driverPresent": true,
  "districtId": "1",
  "villageId": "1",
  "totalCollection": 1.5,
  "mmuStartKm": 1.5,
  "mmuEndKm": 1.5,
  "photoIds": [
    "1"
  ]
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "logDate": "2026-12-01",
    "doctorPresent": true,
    "pharmacistPresent": true,
    "driverPresent": true,
    "districtId": "1",
    "districtName": "districtName",
    "villageId": "1",
    "villageName": "villageName",
    "totalCollection": 1.5,
    "mmuStartKm": 1.5,
    "mmuEndKm": 1.5,
    "totalRunKm": 1.5,
    "photos": [
      {
        "id": "1",
        "url": "/api/v1/files/1"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /checkins

Own check-in history (meta.checkedInToday)

- **Roles:** Counsellor, Doctor, Pharmacist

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
      "date": "2026-12-01",
      "checkedInAt": "2026-12-01T09:30:00Z",
      "photo": {
        "id": "1",
        "url": "/api/v1/files/1"
      },
      "latitude": 1.5,
      "longitude": 1.5
    }
  ],
  "meta": {
    "page": 1,
    "pageSize": 1,
    "total": 1,
    "totalPages": 1,
    "today": "2026-12-01",
    "checkedInToday": true
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /checkins

Mark today's check-in with a selfie (+ optional GPS)

- **Roles:** Counsellor, Doctor, Pharmacist

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `photoId` | string | yes | pattern `^\d+$` |
| `latitude` | number or null | no | min -90; max 90 |
| `longitude` | number or null | no | min -180; max 180 |

```json
{
  "photoId": "1",
  "latitude": 1.5,
  "longitude": 1.5
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "date": "2026-12-01",
    "checkedInAt": "2026-12-01T09:30:00Z",
    "photo": {
      "id": "1",
      "url": "/api/v1/files/1"
    },
    "latitude": 1.5,
    "longitude": 1.5
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /activities

List activities

- **Roles:** Admin, Counsellor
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
| `status` | query | string | no | one of `DRAFT`, `SUBMITTED` |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "id": "1",
      "type": "HEALTH_EDUCATION",
      "topic": "topic",
      "venue": "venue",
      "activityDate": "2026-12-01",
      "villageId": "1",
      "villageName": "villageName",
      "districtName": "districtName",
      "stateName": "stateName",
      "totalMale": 1,
      "totalFemale": 1,
      "status": "DRAFT",
      "createdByName": "createdByName",
      "photos": [
        {
          "id": "1",
          "url": "/api/v1/files/1"
        }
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

## POST /activities

Create an activity (draft or submitted)

- **Roles:** Counsellor

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `type` | string | yes | one of `HEALTH_EDUCATION`, `AWARENESS_SESSION`, `SCREENING_CAMP`, `TRAINING`, `OTHER` |
| `villageId` | string | yes | pattern `^\d+$` |
| `topic` | string | yes | min length 1; max length 300 |
| `venue` | string or null | no | max length 200 |
| `activityDate` | string or null | no | date |
| `totalMale` | integer | yes | min 0; max 100000 |
| `totalFemale` | integer | yes | min 0; max 100000 |
| `photoIds` | array of string | yes | min items 1; max items 3 |
| `status` | string | yes | one of `DRAFT`, `SUBMITTED` |

```json
{
  "type": "HEALTH_EDUCATION",
  "villageId": "1",
  "topic": "topic",
  "venue": "venue",
  "activityDate": "2026-12-01",
  "totalMale": 1,
  "totalFemale": 1,
  "photoIds": [
    "1"
  ],
  "status": "DRAFT"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "type": "HEALTH_EDUCATION",
    "topic": "topic",
    "venue": "venue",
    "activityDate": "2026-12-01",
    "villageId": "1",
    "villageName": "villageName",
    "districtName": "districtName",
    "stateName": "stateName",
    "totalMale": 1,
    "totalFemale": 1,
    "status": "DRAFT",
    "createdByName": "createdByName",
    "photos": [
      {
        "id": "1",
        "url": "/api/v1/files/1"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /activities/{id}

Activity detail (to edit a draft)

- **Roles:** Admin, Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "type": "HEALTH_EDUCATION",
    "topic": "topic",
    "venue": "venue",
    "activityDate": "2026-12-01",
    "villageId": "1",
    "villageName": "villageName",
    "districtName": "districtName",
    "stateName": "stateName",
    "totalMale": 1,
    "totalFemale": 1,
    "status": "DRAFT",
    "createdByName": "createdByName",
    "photos": [
      {
        "id": "1",
        "url": "/api/v1/files/1"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## PATCH /activities/{id}

Update own draft activity

- **Roles:** Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `type` | string | no | one of `HEALTH_EDUCATION`, `AWARENESS_SESSION`, `SCREENING_CAMP`, `TRAINING`, `OTHER` |
| `villageId` | string | no | pattern `^\d+$` |
| `topic` | string | no | min length 1; max length 300 |
| `venue` | string or null | no | max length 200 |
| `activityDate` | string or null | no | date |
| `totalMale` | integer | no | min 0; max 100000 |
| `totalFemale` | integer | no | min 0; max 100000 |
| `photoIds` | array of string | no | min items 1; max items 3 |
| `status` | string | no | one of `DRAFT`, `SUBMITTED` |

```json
{
  "type": "HEALTH_EDUCATION",
  "villageId": "1",
  "topic": "topic",
  "venue": "venue",
  "activityDate": "2026-12-01",
  "totalMale": 1,
  "totalFemale": 1,
  "photoIds": [
    "1"
  ],
  "status": "DRAFT"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "type": "HEALTH_EDUCATION",
    "topic": "topic",
    "venue": "venue",
    "activityDate": "2026-12-01",
    "villageId": "1",
    "villageName": "villageName",
    "districtName": "districtName",
    "stateName": "stateName",
    "totalMale": 1,
    "totalFemale": 1,
    "status": "DRAFT",
    "createdByName": "createdByName",
    "photos": [
      {
        "id": "1",
        "url": "/api/v1/files/1"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /device-reports/latest

Latest device report or null

- **Roles:** Counsellor

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "reportDate": "2026-12-01",
    "bpMachine": "WORKING",
    "sugarMachine": "WORKING",
    "hemoglobinMachine": "WORKING",
    "weightMachine": "WORKING"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## PUT /device-reports/today

Create or update today's device report

- **Roles:** Counsellor

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `bpMachine` | string | yes | one of `WORKING`, `NOT_WORKING`, `NA`, `PURCHASE_REQUESTED` |
| `sugarMachine` | string | yes | one of `WORKING`, `NOT_WORKING`, `NA`, `PURCHASE_REQUESTED` |
| `hemoglobinMachine` | string | yes | one of `WORKING`, `NOT_WORKING`, `NA`, `PURCHASE_REQUESTED` |
| `weightMachine` | string | yes | one of `WORKING`, `NOT_WORKING`, `NA`, `PURCHASE_REQUESTED` |

```json
{
  "bpMachine": "WORKING",
  "sugarMachine": "WORKING",
  "hemoglobinMachine": "WORKING",
  "weightMachine": "WORKING"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "reportDate": "2026-12-01",
    "bpMachine": "WORKING",
    "sugarMachine": "WORKING",
    "hemoglobinMachine": "WORKING",
    "weightMachine": "WORKING"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /device-reports/monthly

Device reports of a month + summary

- **Roles:** Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `month` | query | string | yes | pattern `^\d{4}-(0[1-9]|1[0-2])$` |

**Response 200** (shape from the schema)

```json
{
  "data": {
    "rows": [
      {
        "id": "1",
        "reportDate": "2026-12-01",
        "bpMachine": "WORKING",
        "sugarMachine": "WORKING",
        "hemoglobinMachine": "WORKING",
        "weightMachine": "WORKING"
      }
    ],
    "summary": {
      "bpMachine": {
        "WORKING": 1,
        "NOT_WORKING": 1,
        "NA": 1,
        "PURCHASE_REQUESTED": 1
      },
      "sugarMachine": {
        "WORKING": 1,
        "NOT_WORKING": 1,
        "NA": 1,
        "PURCHASE_REQUESTED": 1
      },
      "hemoglobinMachine": {
        "WORKING": 1,
        "NOT_WORKING": 1,
        "NA": 1,
        "PURCHASE_REQUESTED": 1
      },
      "weightMachine": {
        "WORKING": 1,
        "NOT_WORKING": 1,
        "NA": 1,
        "PURCHASE_REQUESTED": 1
      }
    }
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /pregnant-women

Pregnant women list (csv)

- **Roles:** Admin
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

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "id": "1",
      "patientId": "1",
      "displayId": "1",
      "name": "name",
      "gender": "MALE",
      "appointmentDate": "2026-12-01",
      "address": "address",
      "symptoms": [
        "symptoms"
      ],
      "diseases": [
        "diseases"
      ],
      "medicines": [
        "medicines"
      ],
      "contactNo": "contactNo",
      "addedBy": "addedBy",
      "trimester": "FIRST",
      "callStatus": "NOT_CALLED",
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

