# API reference: Master data

Parameters, request bodies and sample responses for the master data routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /master/options/{entity}

Unpaginated options for dropdowns

- **Roles:** Any role

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `entity` | path | string | yes | one of `states`, `districts`, `blocks`, `villages`, `diseases`, `symptoms`, `medicines` |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `blockId` | query | string | no | pattern `^\d+$` |
| `q` | query | string | no | max length 100 |

**Response 200** (captured: Master options (villages in scope))

```json
{
  "data": [
    {
      "id": "4",
      "name": "Ambi"
    },
    {
      "id": "2",
      "name": "Induri"
    }
  ]
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /master/bundle

Offline master-data bundle

- **Roles:** Any role

**Response 200** (shape from the schema)

```json
{
  "data": {
    "generatedAt": "generatedAt",
    "states": [
      {
        "id": "1",
        "name": "name",
        "stateId": "1",
        "stateName": "stateName",
        "districtId": "1",
        "districtName": "districtName",
        "blockId": "1",
        "blockName": "blockName"
      }
    ],
    "districts": [
      {
        "id": "1",
        "name": "name",
        "stateId": "1",
        "stateName": "stateName",
        "districtId": "1",
        "districtName": "districtName",
        "blockId": "1",
        "blockName": "blockName"
      }
    ],
    "blocks": [
      {
        "id": "1",
        "name": "name",
        "stateId": "1",
        "stateName": "stateName",
        "districtId": "1",
        "districtName": "districtName",
        "blockId": "1",
        "blockName": "blockName"
      }
    ],
    "villages": [
      {
        "id": "1",
        "name": "name",
        "stateId": "1",
        "stateName": "stateName",
        "districtId": "1",
        "districtName": "districtName",
        "blockId": "1",
        "blockName": "blockName"
      }
    ],
    "diseases": [
      {
        "id": "1",
        "name": "name"
      }
    ],
    "symptoms": [
      {
        "id": "1",
        "name": "name"
      }
    ],
    "medicines": [
      {
        "id": "1",
        "name": "name"
      }
    ],
    "options": {
      "employment": [
        {
          "value": "value",
          "label": "label"
        }
      ],
      "income": [
        {
          "value": "value",
          "label": "label"
        }
      ],
      "activityTypes": [
        {
          "value": "value",
          "label": "label"
        }
      ],
      "bloodGroups": [
        {
          "value": "value",
          "label": "label"
        }
      ],
      "categories": [
        {
          "value": "value",
          "label": "label"
        }
      ]
    }
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /master/{entity}

List master rows (paginated, csv)

- **Roles:** Admin
- **CSV:** add `format=csv` to download every matching row as a CSV file (UTF-8 with BOM, paging ignored).

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `entity` | path | string | yes | one of `states`, `districts`, `blocks`, `villages`, `diseases`, `symptoms`, `medicines` |
| `page` | query | integer | no | min 1 |
| `pageSize` | query | integer | no | min 1; max 100 |
| `q` | query | string | no | max length 100 |
| `sort` | query | string | no | max length 50 |
| `format` | query | string | no | one of `csv` |
| `stateId` | query | string | no | pattern `^\d+$` |
| `districtId` | query | string | no | pattern `^\d+$` |
| `blockId` | query | string | no | pattern `^\d+$` |

**Response 200** (shape from the schema)

```json
{
  "data": [
    {
      "id": "1",
      "name": "name",
      "stateId": "1",
      "stateName": "stateName",
      "districtId": "1",
      "districtName": "districtName",
      "blockId": "1",
      "blockName": "blockName"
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

## POST /master/{entity}

Create a master row

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `entity` | path | string | yes | one of `states`, `districts`, `blocks`, `villages`, `diseases`, `symptoms`, `medicines` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | yes | min length 1; max length 255 |
| `stateId` | string | no | pattern `^\d+$` |
| `districtId` | string | no | pattern `^\d+$` |
| `blockId` | string | no | pattern `^\d+$` |

```json
{
  "name": "name",
  "stateId": "1",
  "districtId": "1",
  "blockId": "1"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "name": "name",
    "stateId": "1",
    "stateName": "stateName",
    "districtId": "1",
    "districtName": "districtName",
    "blockId": "1",
    "blockName": "blockName"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## PATCH /master/{entity}/{id}

Update a master row

- **Roles:** Admin

**Parameters**

| Name | In | Type | Required | Rules |
| --- | --- | --- | --- | --- |
| `entity` | path | string | yes | one of `states`, `districts`, `blocks`, `villages`, `diseases`, `symptoms`, `medicines` |
| `id` | path | string | yes | pattern `^\d+$` |

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | no | min length 1; max length 255 |
| `stateId` | string | no | pattern `^\d+$` |
| `districtId` | string | no | pattern `^\d+$` |
| `blockId` | string | no | pattern `^\d+$` |

```json
{
  "name": "name",
  "stateId": "1",
  "districtId": "1",
  "blockId": "1"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "id": "1",
    "name": "name",
    "stateId": "1",
    "stateName": "stateName",
    "districtId": "1",
    "districtName": "districtName",
    "blockId": "1",
    "blockName": "blockName"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

