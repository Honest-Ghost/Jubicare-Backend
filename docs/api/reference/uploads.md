# API reference: Uploads

Parameters, request bodies and sample responses for the uploads routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## POST /uploads

Upload an image (multipart)

- **Roles:** Any role

**Request body:** `multipart/form-data` (fields: `kind`, `file`)

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "url": "/api/v1/files/1"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /files/{id}

Stream an uploaded file

- **Roles:** Any role

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `id` | path | string | yes | pattern `^\d+$` |

**Response 200:** `image/*` file download.

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

