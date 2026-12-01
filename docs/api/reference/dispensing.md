# API reference: Dispensing

Parameters, request bodies and sample responses for the dispensing routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /dispensing/summary

Delivered / pending counts

- **Roles:** Pharmacist, Counsellor

**Response 200** (captured: Dispensing summary)

```json
{
  "data": {
    "delivered": 18,
    "pending": 129
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /dispensing

List dispensing cases

- **Roles:** Pharmacist, Counsellor

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `status` | query | string | no | one of `PENDING`, `DELIVERED` |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "caseId": "1",
      "patientId": "1",
      "patientName": "patientName",
      "gender": "MALE",
      "ageYears": 1,
      "villageName": "villageName",
      "appointmentDate": "2026-12-01",
      "doctorName": "doctorName",
      "lineCount": 1,
      "diagnosis": "diagnosis",
      "deliveryStatus": "NONE",
      "deliveredAt": "2026-12-01T09:30:00Z"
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

## POST /dispensing/{caseId}/deliver

Mark medicines delivered

- **Roles:** Pharmacist

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `caseId` | path | string | yes | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": {
    "caseId": "1",
    "deliveryStatus": "NONE",
    "deliveredAt": "2026-12-01T09:30:00Z",
    "stockWarnings": [
      {
        "medicineId": "1",
        "medicineName": "medicineName",
        "requested": 1,
        "available": 1
      }
    ]
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

