# Sign-in and permissions

How users sign in, how sessions stay alive, and how the server decides what each role may see.

> [!NOTE]
> **TL;DR:** Login needs username, password and a single-use captcha. The API returns a short-lived Sanctum access token (kept in memory by the app) and sets a 7-day refresh token as an HttpOnly cookie. The refresh token rotates on every use and a replayed one kills all of that user's sessions. Each route lists its roles in `routes/api.php`, and every query is filtered to the caller's villages.

## Two tokens

| | Access token | Refresh token |
| --- | --- | --- |
| What | Laravel Sanctum personal access token | 64-char random string |
| Lifetime | `ACCESS_TOKEN_TTL_MINUTES` (15 on the test server) | `REFRESH_TOKEN_TTL_DAYS` (7) |
| Where on the client | Memory only (`AuthStore` signal). Never in localStorage | HttpOnly cookie `jubicare_rt`, path `/api/v1/auth` |
| Where on the server | `personal_access_tokens` (hashed by Sanctum) | `refresh_tokens.token_hash` (SHA-256) |
| Sent as | `Authorization: Bearer …` | Cookie, only to `/auth/refresh` and `/auth/logout` |

Keeping the access token in memory means a script injected into the page cannot read a long-lived credential from storage, and the HttpOnly cookie is invisible to JavaScript.

## Signing in

```mermaid
sequenceDiagram
  participant App as Angular app
  participant API as Laravel API
  participant DB as MySQL
  App->>API: GET /auth/captcha
  API->>DB: store SHA-256(answer), expires in 120 s
  API-->>App: { captchaId, image }
  App->>API: POST /auth/login { username, password, captchaId, captchaText }
  API->>API: rate limit (user + IP), burn captcha
  API->>DB: find user, Argon2id verify (dummy hash if unknown)
  API->>DB: insert refresh_tokens(hash), Sanctum token
  API-->>App: { accessToken, expiresIn, user } + Set-Cookie jubicare_rt
  App->>API: GET /auth/me (Bearer)
  API-->>App: user, profile, partner branding, sponsors, scope
  Note over App: first sign-in → Terms dialog → POST /auth/terms
```

Hardening built into `AuthService`:

- **One generic message** ("Invalid credentials or captcha") for a wrong user, wrong password, wrong captcha, inactive or locked account.
- **Captcha** is single use: any attempt burns it, right or wrong. Answers are stored hashed.
- **Rate limit:** 5 failures per 15 minutes per username + IP → `429`. **Lockout:** 10 consecutive failures lock the account for 15 minutes.
- **Timing:** a password hash check always runs, even for unknown usernames, so response time does not reveal which usernames exist.
- **Passwords** are hashed with Argon2id and accepted exactly as typed (not trimmed).

## Staying signed in (refresh)

```mermaid
sequenceDiagram
  participant App
  participant API
  App->>API: GET /cases (Bearer expired)
  API-->>App: 401
  App->>API: POST /auth/refresh (cookie)
  alt token valid and not revoked
    API->>API: revoke old, issue new pair
    API-->>App: { accessToken } + new cookie
    App->>API: retry GET /cases
  else revoked token replayed
    API->>API: revoke ALL tokens of this user
    API-->>App: 401 + clear cookie
    App->>App: go to /login?expired=1
  end
```

- The app shares one in-flight refresh between parallel 401s (`AuthStore.refreshAccessToken`).
- On reload, `AuthStore.restore()` calls refresh silently, so users stay signed in without storing a token.
- **Password reset** by an admin and **deactivation** revoke every token at once. `EnsureRole` also re-checks that the user, staff profile and partner are active on every request, so deactivation is immediate, not at token expiry.

## Cookie settings and CSRF

| Setup | `REFRESH_COOKIE_SAMESITE` | Why |
| --- | --- | --- |
| Local (`localhost:4200` → `localhost:8000`) | `Strict` | Same site; use `localhost` on both sides, not `127.0.0.1` |
| Web on Vercel → API via Vercel proxy | works with `Strict` | The browser sees the API as same-origin |
| Android APK (`https://localhost` → Render) | `None` (+ `Secure`) | Cross-site, so the cookie must be allowed cross-site |

With `SameSite=None` the browser would attach the cookie to a forged cross-site POST. `VerifyCookieOrigin` closes that gap: login, refresh and logout reject any `Origin` header that is not in `CORS_ALLOWED_ORIGINS`.

## Roles and permissions

Four roles: `ADMIN`, `COUNSELLOR`, `DOCTOR`, `PHARMACIST`. Each route names its roles:

```php
Route::get('cases', 'cases')->middleware('role:DOCTOR,COUNSELLOR');
Route::post('cases/{id}/submit', 'submitCase')->middleware('role:DOCTOR');
Route::get('patients', 'index')->middleware('role');   // any signed-in role
```

`EnsureRole` (alias `role`) runs after `auth:sanctum`. It loads the caller's `AuthContext` once (user, staff profile, partner, village scope, business "today") and answers `403` if the role is not listed. The full route × role table is in [API endpoints → Role matrix](../api/endpoints.md#role-matrix), and `RbacMatrixTest` checks every cell.

The Angular route guards (`canMatch` / `canActivate` by role) mirror this only for user experience: a doctor never downloads the admin bundle, but the server is what actually refuses.

## Village scope

Admins see the whole partner. Field staff see only their villages, resolved by `ScopeResolver` in this order:

1. Explicit village access (`staff_village_access`)
2. All villages of the blocks in block access (`staff_block_access`)
3. Their own village
4. All villages of their own block
5. All villages of their own district

Services add `village_id IN (scope)` through `AuthContext::scopeVillages()` / `Scope::appointments()`. Asking for a record outside scope returns `404`, so the record's existence is not revealed. Some lists narrow further by ownership: a doctor sees only cases assigned to them, a pharmacist only their own medicine requests and stock.

## Sensitive data

- **Aadhaar:** `patients.national_id_enc` is AES-256-GCM with `NATIONAL_ID_KEY`; only the last 4 digits are stored in clear. The full number is returned only by the admin `/reports/patients` route.
- **Logs:** the access log records request id, method, path, status and timing, not bodies.
