# API reference: Staff

Parameters, request bodies and sample responses for the staff routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /staff/doctors/options

Active doctors in scope

- **Roles:** Admin, Counsellor

**Response 200** (captured: Doctor options)

```json
{
  "data": [
    {
      "id": "3",
      "name": "Dr. Rohan Joshi",
      "registrationNo": "4545"
    }
  ]
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /staff/{role}

List staff of a role (csv)

- **Roles:** Admin
- **CSV:** add `format=csv` to download every matching row as a CSV file (UTF-8 with BOM, paging ignored).

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `role` | path | string | yes | one of `doctors`, `counsellors`, `pharmacists` |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `status` | query | string | no | one of `ACTIVE`, `INACTIVE` |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "id": "1",
      "role": "COUNSELLOR",
      "fullName": "fullName",
      "registrationNo": "registrationNo",
      "contactNo": "contactNo",
      "address": "address",
      "stateId": "1",
      "stateName": "stateName",
      "districtId": "1",
      "districtName": "districtName",
      "status": "ACTIVE",
      "patientCount": 1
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

## POST /staff/{role}

Create user + staff profile

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `role` | path | string | yes | one of `doctors`, `counsellors`, `pharmacists` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `partnerId` | string | no | pattern `^\d+$` |
| `fullName` | string | yes | min length 1; max length 200 |
| `contactNo` | string | yes | pattern `^[6-9]\d{9}$` |
| `registrationNo` | string or null | no | max length 100 |
| `applicable` | string | no | one of `BOTH`, `WEB`, `MOBILE` |
| `stateId` | string | yes | pattern `^\d+$` |
| `districtId` | string | yes | pattern `^\d+$` |
| `blockId` | string or null | no | pattern `^\d+$` |
| `villageId` | string or null | no | pattern `^\d+$` |
| `degree` | string or null | no | max length 100 |
| `address` | string or null | no | max length 500 |
| `description` | string or null | no | max length 1000 |
| `status` | string | no | one of `ACTIVE`, `INACTIVE` |
| `profileImageId` | string or null | no | pattern `^\d+$` |
| `signatureImageId` | string or null | no | pattern `^\d+$` |
| `blockAccessIds` | array of string | no |  |
| `villageAccessIds` | array of string | no |  |
| `username` | string | yes | pattern `^[A-Za-z0-9._-]{3,100}$` |
| `password` | string | yes | min length 8 |

```json
{
  "partnerId": "1",
  "fullName": "fullName",
  "contactNo": "contactNo",
  "registrationNo": "registrationNo",
  "applicable": "BOTH",
  "stateId": "1",
  "districtId": "1",
  "blockId": "1",
  "villageId": "1",
  "degree": "degree",
  "address": "address",
  "description": "description",
  "status": "ACTIVE",
  "profileImageId": "1",
  "signatureImageId": "1",
  "blockAccessIds": [
    "1"
  ],
  "villageAccessIds": [
    "1"
  ],
  "username": "username",
  "password": "password"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "role": "COUNSELLOR",
    "fullName": "fullName",
    "registrationNo": "registrationNo",
    "contactNo": "contactNo",
    "address": "address",
    "stateId": "1",
    "stateName": "stateName",
    "districtId": "1",
    "districtName": "districtName",
    "status": "ACTIVE",
    "patientCount": 1,
    "userId": "1",
    "username": "username",
    "partnerName": "partnerName",
    "applicable": "BOTH",
    "blockId": "1",
    "blockName": "blockName",
    "villageId": "1",
    "villageName": "villageName",
    "degree": "degree",
    "description": "description",
    "profileImageId": "1",
    "profileImageUrl": "/api/v1/files/1",
    "signatureImageId": "1",
    "signatureImageUrl": "/api/v1/files/1",
    "blockAccessIds": [
      "1"
    ],
    "villageAccessIds": [
      "1"
    ],
    "lastSyncedAt": "2026-12-01T09:30:00Z"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /staff/{role}/{id}

Staff detail

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `role` | path | string | yes | one of `doctors`, `counsellors`, `pharmacists` |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (captured: Doctor options)

```json
{
  "data": [
    {
      "id": "3",
      "name": "Dr. Rohan Joshi",
      "registrationNo": "4545"
    }
  ]
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## PATCH /staff/{role}/{id}

Update staff profile

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `role` | path | string | yes | one of `doctors`, `counsellors`, `pharmacists` |
| `id` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `partnerId` | string | no | pattern `^\d+$` |
| `fullName` | string | no | min length 1; max length 200 |
| `contactNo` | string | no | pattern `^[6-9]\d{9}$` |
| `registrationNo` | string or null | no | max length 100 |
| `applicable` | string | no | one of `BOTH`, `WEB`, `MOBILE` |
| `stateId` | string | no | pattern `^\d+$` |
| `districtId` | string | no | pattern `^\d+$` |
| `blockId` | string or null | no | pattern `^\d+$` |
| `villageId` | string or null | no | pattern `^\d+$` |
| `degree` | string or null | no | max length 100 |
| `address` | string or null | no | max length 500 |
| `description` | string or null | no | max length 1000 |
| `status` | string | no | one of `ACTIVE`, `INACTIVE` |
| `profileImageId` | string or null | no | pattern `^\d+$` |
| `signatureImageId` | string or null | no | pattern `^\d+$` |
| `blockAccessIds` | array of string | no |  |
| `villageAccessIds` | array of string | no |  |

```json
{
  "partnerId": "1",
  "fullName": "fullName",
  "contactNo": "contactNo",
  "registrationNo": "registrationNo",
  "applicable": "BOTH",
  "stateId": "1",
  "districtId": "1",
  "blockId": "1",
  "villageId": "1",
  "degree": "degree",
  "address": "address",
  "description": "description",
  "status": "ACTIVE",
  "profileImageId": "1",
  "signatureImageId": "1",
  "blockAccessIds": [
    "1"
  ],
  "villageAccessIds": [
    "1"
  ]
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "role": "COUNSELLOR",
    "fullName": "fullName",
    "registrationNo": "registrationNo",
    "contactNo": "contactNo",
    "address": "address",
    "stateId": "1",
    "stateName": "stateName",
    "districtId": "1",
    "districtName": "districtName",
    "status": "ACTIVE",
    "patientCount": 1,
    "userId": "1",
    "username": "username",
    "partnerName": "partnerName",
    "applicable": "BOTH",
    "blockId": "1",
    "blockName": "blockName",
    "villageId": "1",
    "villageName": "villageName",
    "degree": "degree",
    "description": "description",
    "profileImageId": "1",
    "profileImageUrl": "/api/v1/files/1",
    "signatureImageId": "1",
    "signatureImageUrl": "/api/v1/files/1",
    "blockAccessIds": [
      "1"
    ],
    "villageAccessIds": [
      "1"
    ],
    "lastSyncedAt": "2026-12-01T09:30:00Z"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /staff/{role}/{id}/reset-password

Reset a staff password

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `role` | path | string | yes | one of `doctors`, `counsellors`, `pharmacists` |
| `id` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `newPassword` | string | yes | min length 8 |

```json
{
  "newPassword": "newPassword"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": null
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /staff/{role}/{id}/summary

Staff summary tiles (AD-07/AD-13)

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `role` | path | string | yes | one of `doctors`, `counsellors`, `pharmacists` |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": {
    "profile": {
      "id": "1",
      "role": "COUNSELLOR",
      "fullName": "fullName",
      "registrationNo": "registrationNo",
      "contactNo": "contactNo",
      "address": "address",
      "stateId": "1",
      "stateName": "stateName",
      "districtId": "1",
      "districtName": "districtName",
      "status": "ACTIVE",
      "patientCount": 1,
      "userId": "1",
      "username": "username",
      "partnerName": "partnerName",
      "applicable": "BOTH",
      "blockId": "1",
      "blockName": "blockName",
      "villageId": "1",
      "villageName": "villageName",
      "degree": "degree",
      "description": "description",
      "profileImageId": "1",
      "profileImageUrl": "/api/v1/files/1",
      "signatureImageId": "1",
      "signatureImageUrl": "/api/v1/files/1",
      "blockAccessIds": [
        "1"
      ],
      "villageAccessIds": [
        "1"
      ],
      "lastSyncedAt": "2026-12-01T09:30:00Z"
    },
    "totalAppointments": 1,
    "pendingCases": 1,
    "todayCases": 1,
    "lastSyncedAt": "2026-12-01T09:30:00Z"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /staff/{role}/{id}/patients

Patients / pending cases of a staff member

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `role` | path | string | yes | one of `doctors`, `counsellors`, `pharmacists` |
| `id` | path | string | yes | pattern `^\d+$` |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `pending` | query | string | no | one of `true`, `false` |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "patientId": "1",
      "appointmentId": "1",
      "name": "name",
      "uniqueCode": "uniqueCode",
      "contactNo": "contactNo",
      "location": "location",
      "stateName": "stateName",
      "districtName": "districtName",
      "registrationDate": "2026-12-01",
      "symptoms": [
        "symptoms"
      ],
      "diseases": [
        "diseases"
      ],
      "bp": "bp"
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

