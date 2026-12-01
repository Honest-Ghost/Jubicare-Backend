# API reference: Stock

Parameters, request bodies and sample responses for the stock routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /stock

Own stock incl. zero rows

- **Roles:** Pharmacist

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
      "medicineId": "1",
      "medicineName": "medicineName",
      "quantity": 1,
      "updatedAt": "2026-12-01T09:30:00Z"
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

## PUT /stock/{medicineId}

Set stock quantity

- **Roles:** Pharmacist

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `medicineId` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `quantity` | integer | yes | min 0; max 1000000 |

```json
{
  "quantity": 1
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "medicineId": "1",
    "medicineName": "medicineName",
    "quantity": 1,
    "updatedAt": "2026-12-01T09:30:00Z"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

