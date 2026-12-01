# API reference: Auth

Parameters, request bodies and sample responses for the auth routes.

> [!NOTE]
> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.

[Back to all endpoints](../endpoints.md)

## GET /auth/captcha

Get a login captcha challenge

- **Roles:** Public

**Response 200** (shape from the schema)

```json
{
  "data": {
    "captchaId": "1",
    "image": "image"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /auth/login

Log in with username, password and captcha

- **Roles:** Public

**Request body** (JSON; unknown fields are rejected with `422`)

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `username` | string | yes | min length 1; max length 100 |
| `password` | string | yes | min length 1; max length 200 |
| `captchaId` | string | yes | min length 1; max length 64 |
| `captchaText` | string | yes | min length 4; max length 4 |

```json
{
  "username": "username",
  "password": "password",
  "captchaId": "1",
  "captchaText": "captchaText"
}
```

**Response 200** (shape from the schema)

```json
{
  "data": {
    "accessToken": "accessToken",
    "expiresIn": 1,
    "user": {
      "id": "1",
      "role": "ADMIN",
      "name": "name",
      "staffId": "1",
      "termsAcceptedAt": "2026-12-01T09:30:00Z"
    }
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /auth/refresh

Rotate the refresh token (cookie) and get a new access token

- **Roles:** Public

**Response 200** (shape from the schema)

```json
{
  "data": {
    "accessToken": "accessToken",
    "expiresIn": 1
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /auth/logout

Revoke the refresh token

- **Roles:** Any role

**Response 200** (shape from the schema)

```json
{
  "data": null
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## GET /auth/me

Current user, partner branding, sponsors and scope

- **Roles:** Any role

**Response 200** (captured: Current user)

```json
{
  "data": {
    "user": {
      "id": "2",
      "role": "COUNSELLOR",
      "name": "Meera Patil",
      "staffId": "1"
    },
    "profile": {
      "fullName": "Meera Patil",
      "contactNo": "6201290182",
      "address": "Pune Talegaon MMU base",
      "degree": null,
      "registrationNo": null,
      "profileImageUrl": null
    },
    "partner": {
      "name": "Medihelp Foundation",
      "shortName": "Medihelp",
      "legalName": "Jubilant Bhartia Foundation",
      "logoUrl": "/brand/medihelp.png",
      "techPartnerName": "Technology Partner",
      "primaryColor": "#0B4F9E"
    },
    "sponsors": [
      {
        "name": "New Holland Agriculture",
        "logoUrl": "/brand/new-holland.png",
        "tagline": "जान भी, शान भी!"
      }
    ],
    "scope": {
      "districtIds": [
        "1"
      ],
      "blockIds": [
        "1"
      ],
      "villageIds": [
        "1",
        "2"
      ]
    }
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

## POST /auth/terms

Record Terms and Conditions acceptance (first sign-in)

- **Roles:** Any role

**Response 200** (shape from the schema)

```json
{
  "data": {
    "termsAcceptedAt": "2026-12-01T09:30:00Z"
  }
}
```

Errors use the standard envelope; see [error codes](../overview.md#error-codes).

