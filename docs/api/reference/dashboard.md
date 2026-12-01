# API reference: Dashboard

Parameters, request bodies and sample responses for the dashboard routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /dashboard/summary

KPI tiles and today snapshot

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `blockId` | query | string | no | pattern `^\d+$` |
| `fromDate` | query | string | no | date |
| `toDate` | query | string | no | date |

**Response 403** (captured: Forbidden (403))

```json
{
  "error": {
    "code": "FORBIDDEN",
    "message": "You do not have access to this resource",
    "requestId": "505e920d"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /dashboard/charts/{key}

Chart data by key

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `key` | path | string | yes | one of `gender`, `age`, `location`, `pregnant`, `pregnant-trimester`, `pregnant-call-status`, `disease`, `doctor`, `last-7-days` |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `blockId` | query | string | no | pattern `^\d+$` |
| `fromDate` | query | string | no | date |
| `toDate` | query | string | no | date |

**Response 200** (captured: Dashboard chart (gender))

```json
{
  "data": {
    "total": 464,
    "labels": [
      "Male",
      "Female"
    ],
    "series": [
      {
        "name": "Patients",
        "data": [
          227,
          229
        ]
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

