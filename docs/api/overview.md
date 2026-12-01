# API overview

The `/api/v1` envelope, authentication, errors, list queries, CSV exports and uploads.

> [!NOTE]
> **TL;DR:** All routes live under `/api/v1` and answer `{ "data": … }` (plus `meta` for lists) or one error envelope. Every route except captcha, login and refresh needs `Authorization: Bearer <accessToken>`. The full list is in [endpoints.md](endpoints.md), generated from `docs/api/openapi.yaml`.

## Base URL

```text
{api origin}/api/v1
```

| Where | Base URL |
| --- | --- |
| Local | `http://localhost:8000/api/v1` |
| Test web app (Vercel) | `/api/v1` on the Vercel site, proxied to Render |
| Test API direct (APK) | `https://jubicare-api.onrender.com/api/v1` |
| Production | not decided yet (client's domain) |

Import `docs/api/openapi.yaml` into Postman or Swagger UI to try the routes.

## The response envelope

Success (single object):

```json
{ "data": { "role": "DOCTOR", "pending": 51, "attended": 121 } }
```

Success (list):

```json
{
  "data": [ { "id": "1618001", "name": "…" } ],
  "meta": { "page": 1, "pageSize": 25, "total": 595, "totalPages": 24 }
}
```

Error:

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Some fields are invalid",
    "details": [{ "field": "headName", "message": "Head of household is required" }],
    "requestId": "53439f7e"
  }
}
```

- Every response carries an `X-Request-Id` header; errors repeat it as `requestId`. Quote it when reporting a problem; the server log has the same id.
- API responses send `Cache-Control: no-store, private` and security headers (`X-Content-Type-Options`, `X-Frame-Options: DENY`, a locked-down CSP, HSTS over HTTPS).
- IDs are strings. Dates are `YYYY-MM-DD`, datetimes ISO-8601 UTC.

## Error codes

| HTTP | Code | Meaning |
| --- | --- | --- |
| 400 | `CAPTCHA_INVALID` | Wrong, used or expired captcha (login only). The message is the same generic text as a wrong password. |
| 401 | `UNAUTHENTICATED` | No token, expired token, or the account was deactivated. The app then tries one refresh. |
| 403 | `FORBIDDEN` | Signed in, but this role may not call the route. |
| 404 | `NOT_FOUND` | No such record, or it is outside your village scope. |
| 409 | `CONFLICT` / `INVALID_STATE` | Duplicate, or the record is not in a state that allows this change (for example submitting an attended case). |
| 422 | `VALIDATION_ERROR` | A field failed validation or an unknown field was sent. `details` names each field. |
| 429 | `RATE_LIMITED` | Too many attempts (login: 5 per 15 minutes per user + IP). |
| 500 | `INTERNAL` | Generic message only. No stack trace is ever returned. |

## Authentication

1. `GET /auth/captcha` → `{ captchaId, image }` (a data-URI image, valid 120 s, single use).
2. `POST /auth/login` with `username`, `password`, `captchaId`, `captchaText` → `{ accessToken, expiresIn, user }` and an HttpOnly `jubicare_rt` cookie (path `/api/v1/auth`).
3. Send `Authorization: Bearer <accessToken>` on every other call.
4. When a call returns `401`, call `POST /auth/refresh` (the browser sends the cookie; use `withCredentials`) to get a new token and a rotated cookie.
5. `POST /auth/logout` revokes the refresh token and the current access token.

Details and the security reasoning are on [Sign-in and permissions](../architecture/auth.md).

## List queries

All list routes share the same query parameters:

| Parameter | Default | Notes |
| --- | --- | --- |
| `page` | `1` | 1-based |
| `pageSize` | `25` | max `100` |
| `q` | none | free-text search (name, code, contact, depending on the list) |
| `sort` | route default | |
| `format` | none | `csv` downloads every matching row (admin exports) |
| filters | none | route-specific, such as `stateId`, `districtId`, `blockId`, `villageId`, `status`, `fromDate`, `toDate` |

Field roles get only rows inside their village scope; the filters narrow further, never wider.

## CSV exports

`?format=csv` on the admin list routes returns `text/csv` with a UTF-8 BOM (opens correctly in Excel), a header row, and formula-injection escaping (cells starting with `=`, `+`, `-`, `@` are prefixed). Paging is ignored. The Aadhaar column only exists in `/reports/patients`.

## Uploads and files

- `POST /uploads` (multipart: `file`, `kind`) accepts JPEG, PNG or WebP up to 5 MB. The server checks the magic bytes, re-encodes the image with GD (which strips metadata) and returns `{ id, url }`.
- Save the returned `id` on the record (for example a patient photo or a check-in selfie).
- `GET /files/{id}` streams the file only to a signed-in user of the same partner. The app loads these with the bearer token (`shared/ui/secure-image.component.ts`), never as a public URL.

## Rate limits

| Scope | Limit |
| --- | --- |
| Captcha | 30 / minute / IP |
| Login | 30 / minute / IP (backstop) and 5 failures / 15 min per username + IP; 10 failures lock the account for 15 minutes |
| Refresh | 60 / minute |
| Signed-in routes | 600 / minute |
| Uploads | 60 / minute |
