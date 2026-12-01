# API reference: Medicine requests

Parameters, request bodies and sample responses for the medicine requests routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /medicine-requests

List requests with tab counts

- **Roles:** Admin, Pharmacist
- **CSV:** add `format=csv` to download every matching row as a CSV file (UTF-8 with BOM, paging ignored).

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `status` | query | string | no | one of `REQUESTED`, `DISPATCHED`, `DELIVERED` |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |

**Response 200** (captured: Medicine requests with tab counts)

```json
{
  "data": [
    {
      "id": "11",
      "code": "PUN1011",
      "requestedByName": "Pooja Shinde",
      "stateName": "Maharashtra",
      "districtName": "Pune Talegaon",
      "requestedAt": "2026-11-17T05:15:00.000Z",
      "status": "DELIVERED",
      "itemCount": 3
    },
    {
      "id": "10",
      "code": "PUN1010",
      "requestedByName": "Pooja Shinde",
      "stateName": "Maharashtra",
      "districtName": "Pune Talegaon",
      "requestedAt": "2026-11-15T05:21:00.000Z",
      "status": "DELIVERED",
      "itemCount": 2
    }
  ],
  "meta": {
    "page": 1,
    "pageSize": 2,
    "total": 11,
    "totalPages": 6,
    "counts": {
      "requested": 6,
      "dispatched": 3,
      "delivered": 2
    }
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /medicine-requests

Create a replenishment request

- **Roles:** Pharmacist

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `items` | array of object | yes | min items 1; max items 50 |
| `items[].medicineId` | string or null | no | pattern `^\d+$` |
| `items[].medicineName` | string or null | no | min length 2; max length 100 |
| `items[].dosageForm` | string | yes | one of `TAB`, `CAP`, `SYRUP`, `SUSPENSION`, `INJECTION`, `DROPS`, `OINTMENT`, `CREAM`, `GEL`, `SACHET`, `INHALER`, `OTHER` |
| `items[].dosageMg` | number | yes | min 0.01; max 100000 |
| `items[].quantity` | integer | yes | min 1; max 999 |

```json
{
  "items": [
    {
      "medicineId": "1",
      "medicineName": "medicineName",
      "dosageForm": "TAB",
      "dosageMg": 1.5,
      "quantity": 1
    }
  ]
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "code": "code",
    "requestedByName": "requestedByName",
    "stateName": "stateName",
    "districtName": "districtName",
    "requestedAt": "2026-12-01T09:30:00Z",
    "status": "REQUESTED",
    "itemCount": 1,
    "dispatchedAt": "2026-12-01T09:30:00Z",
    "deliveredAt": "2026-12-01T09:30:00Z",
    "items": [
      {
        "medicineId": "1",
        "medicineName": "medicineName",
        "quantity": 1,
        "dosageForm": "TAB",
        "dosageMg": 1.5
      }
    ],
    "history": [
      {
        "fromStatus": "REQUESTED",
        "toStatus": "REQUESTED",
        "changedByName": "changedByName",
        "changedAt": "2026-12-01T09:30:00Z"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /medicine-requests/{id}

Items + history

- **Roles:** Admin, Pharmacist

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "code": "code",
    "requestedByName": "requestedByName",
    "stateName": "stateName",
    "districtName": "districtName",
    "requestedAt": "2026-12-01T09:30:00Z",
    "status": "REQUESTED",
    "itemCount": 1,
    "dispatchedAt": "2026-12-01T09:30:00Z",
    "deliveredAt": "2026-12-01T09:30:00Z",
    "items": [
      {
        "medicineId": "1",
        "medicineName": "medicineName",
        "quantity": 1,
        "dosageForm": "TAB",
        "dosageMg": 1.5
      }
    ],
    "history": [
      {
        "fromStatus": "REQUESTED",
        "toStatus": "REQUESTED",
        "changedByName": "changedByName",
        "changedAt": "2026-12-01T09:30:00Z"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /medicine-requests/{id}/transition

Advance status

- **Roles:** Admin, Pharmacist

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `to` | string | yes | one of `REQUESTED`, `DISPATCHED`, `DELIVERED` |

```json
{
  "to": "REQUESTED"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "code": "code",
    "requestedByName": "requestedByName",
    "stateName": "stateName",
    "districtName": "districtName",
    "requestedAt": "2026-12-01T09:30:00Z",
    "status": "REQUESTED",
    "itemCount": 1,
    "dispatchedAt": "2026-12-01T09:30:00Z",
    "deliveredAt": "2026-12-01T09:30:00Z",
    "items": [
      {
        "medicineId": "1",
        "medicineName": "medicineName",
        "quantity": 1,
        "dosageForm": "TAB",
        "dosageMg": 1.5
      }
    ],
    "history": [
      {
        "fromStatus": "REQUESTED",
        "toStatus": "REQUESTED",
        "changedByName": "changedByName",
        "changedAt": "2026-12-01T09:30:00Z"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /medicine-requests/{id}/revert

Revert one step

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "code": "code",
    "requestedByName": "requestedByName",
    "stateName": "stateName",
    "districtName": "districtName",
    "requestedAt": "2026-12-01T09:30:00Z",
    "status": "REQUESTED",
    "itemCount": 1,
    "dispatchedAt": "2026-12-01T09:30:00Z",
    "deliveredAt": "2026-12-01T09:30:00Z",
    "items": [
      {
        "medicineId": "1",
        "medicineName": "medicineName",
        "quantity": 1,
        "dosageForm": "TAB",
        "dosageMg": 1.5
      }
    ],
    "history": [
      {
        "fromStatus": "REQUESTED",
        "toStatus": "REQUESTED",
        "changedByName": "changedByName",
        "changedAt": "2026-12-01T09:30:00Z"
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

