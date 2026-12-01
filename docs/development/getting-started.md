# Developer quick start

Install both repos on Windows with Laragon, run them together, and run the checks.

> [!NOTE]
> **TL;DR:** Backend: `composer install`, `php artisan migrate --seed`, `php artisan serve --host=localhost`. Frontend: `pnpm i`, `pnpm start`. Use `localhost` on both sides, never `127.0.0.1`, because the refresh cookie is `SameSite=Strict` locally. Backend tests run with `vendor/bin/phpunit`.

## Set up

1. **Tools.** Laragon with PHP 8.3+ (extensions `gd`, `openssl`, `pdo_mysql`, `sodium`), MySQL 8, Composer, Node 22+ with `corepack enable` (pnpm 10).
2. **Database.** Create an empty `jubicare` database (utf8mb4) in Laragon. For tests also create `jubicare_test` (PHPUnit) and `jubicare_e2e` (Playwright).
3. **Backend.**
   ```powershell
   cd "D:\AR TechMinds\Jubicare Backend"
   composer install
   copy .env.example .env          # first time only
   php artisan key:generate        # first time only
   php artisan migrate --seed      # schema + synthetic demo data, dates shifted to today
   php artisan serve --host=localhost   # http://localhost:8000
   ```
   In `.env` keep `REFRESH_COOKIE_SECURE=false` and `CORS_ALLOWED_ORIGINS=http://localhost:4200,...` for local http.
4. **Frontend.**
   ```powershell
   cd "D:\AR TechMinds\Jubicare"
   pnpm i
   pnpm start                # http://localhost:4200 → http://localhost:8000/api/v1
   ```
5. **Sign in.** Demo users `admin`, `counsellor1`, `doctor1`, `pharmacist1`, password `Demo@1234`. Re-seed with `php artisan migrate:fresh --seed` (refuses to run unless `APP_ENV` is `local` or `testing`).

## Commands

### Frontend (`Jubicare`)

| Task | Command |
| --- | --- |
| Install | `pnpm i` |
| Run against local API | `pnpm start` |
| Lint | `pnpm lint` |
| Types | `pnpm typecheck` |
| Unit tests (Vitest) | `pnpm test` |
| End-to-end (Playwright) | `pnpm e2e:install` once, then `pnpm e2e` (starts the Laravel API on port 8001 with a fresh `jubicare_e2e` database, needs MySQL running) |
| Production build (APK) | `pnpm build` |
| Test-env build (Vercel) | `pnpm build:staging` |
| Android sync | `pnpm cap:sync` |
| Regenerate OpenAPI from contracts | `pnpm contracts:openapi` |
| Format | `pnpm format` |

### Backend (`Jubicare Backend`)

| Task | Command |
| --- | --- |
| Install | `composer install` |
| Migrate + seed | `php artisan migrate --seed` |
| Serve | `php artisan serve --host=localhost` |
| Tests | `vendor/bin/phpunit` (not `php artisan test`) |
| Routes | `php artisan route:list --path=api` |

## The working loop

```mermaid
flowchart LR
  A[Change the contract<br/>src/contracts] --> B[Regenerate OpenAPI]
  B --> C[Implement in Laravel<br/>route + request + service]
  C --> D[Add feature test]
  D --> E[Use it in Angular<br/>core/api + feature screen]
  E --> F[Run checks in both repos]
  F --> G[Update docs]
```

A change is done when the route has its roles in `routes/api.php`, the body has a strict Form Request, the rule lives in a service (scoped to the caller's villages), there is a feature test, the screen has loading, empty and error states, and the matching page in `docs/` is updated.

## Docs in this repo

- These Markdown pages live in `docs/` and are the same in both repos. Start at `docs/README.md`. Mermaid diagrams and note boxes render on GitHub and in VS Code's Markdown preview.
- The API spec is `docs/api/openapi.yaml`, generated from `src/contracts` with `pnpm contracts:openapi` (frontend repo). `docs/api/endpoints.md` and `docs/api/reference/*.md` are generated from it by `docs/tools/gen_api_docs.py`, and `docs/database/schema.md` from the SQL schema by `docs/tools/gen_schema_docs.py` (Python 3 + PyYAML). The *captured* response samples came from a recorded run; a regeneration without that recording uses schema-built samples instead.
- `docs/graphs/` holds Graphify code maps. Open `graph.html` in a browser.
