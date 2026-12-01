# API reference: Home summary

Parameters, request bodies and sample responses for the home summary routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /home/summary

Field-role home tiles

- **Roles:** Counsellor, Doctor, Pharmacist

**Response 200** (captured: Home summary (counsellor))

```json
{
  "data": {
    "role": "COUNSELLOR",
    "appointments": 174,
    "doctorToAddress": 172,
    "medicineToBeDelivered": 103,
    "attendance": "PENDING"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

