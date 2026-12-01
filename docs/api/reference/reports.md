# API reference: Reports

Parameters, request bodies and sample responses for the reports routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /reports/patients

Patient report incl. national id (csv)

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
| `blockId` | query | string | no | pattern `^\d+$` |
| `fromDate` | query | string | no | date |
| `toDate` | query | string | no | date |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "id": "1",
      "displayId": "1",
      "uniqueCode": "uniqueCode",
      "name": "name",
      "ageYears": 1,
      "gender": "MALE",
      "contactNo": "contactNo",
      "villageName": "villageName",
      "blockName": "blockName",
      "districtName": "districtName",
      "stateName": "stateName",
      "latestAppointmentDate": "2026-12-01",
      "symptoms": [
        "symptoms"
      ],
      "diseases": [
        "diseases"
      ],
      "medicines": [
        "medicines"
      ],
      "addedBy": "addedBy",
      "createdAt": "2026-12-01T09:30:00Z",
      "nationalId": "1"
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

