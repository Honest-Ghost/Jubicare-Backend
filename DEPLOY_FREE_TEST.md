# Free test environment: Vercel + Render + TiDB Cloud

A temporary, zero-cost place to try the whole app before buying real hosting
(the real target is still Hostinger, see [DEPLOY_HOSTINGER.md](DEPLOY_HOSTINGER.md)).

| Piece | Where | Free-tier facts (checked 2026-12-01) |
|---|---|---|
| Web app (Angular) | **Vercel** Hobby | Builds from GitHub on every push. `/api/*` is proxied to Render, so the browser sees one site. |
| API (Laravel, Docker) | **Render** free web service | Sleeps after 15 min without traffic; waking takes up to ~1 min. 750 free instance hours per workspace per month. Disk is wiped on every restart, redeploy and sleep. |
| Database | **TiDB Cloud Starter** (MySQL-compatible) | Free per cluster: 5 GiB row storage + 50 M Request Units a month (enough for testing). TLS required. |
| Android | debug APK | Installed directly; calls Render over HTTPS. |

Sources: [Render free tier](https://render.com/docs/free), [TiDB Cloud Starter limits](https://docs.pingcap.com/tidbcloud/serverless-limitations/), [Vercel rewrites](https://vercel.com/docs/routing/rewrites).

What the repo already does for this setup:
- `Dockerfile` + `docker/` (PHP 8.3, Apache, OPcache, GD, TLS to the DB). On start it binds `$PORT`, caches config, runs migrations, and loads the demo seed **only into an empty database**.
- `render.yaml`: the Render Blueprint (Singapore, free plan, health check `/up`, every env var listed).
- Upload bytes are stored in the database (`UPLOADS_DISK=database`, table `stored_files`), so photos survive Render's disk wipes.
- The refresh cookie is `SameSite=None; Secure` (the Android app is cross-site), and **login, refresh and logout refuse any `Origin` that is not in `CORS_ALLOWED_ORIGINS`** (CSRF guard; CORS alone stops reading, not sending).
- `POST /internal/housekeeping` (Bearer `CRON_SECRET`) replaces the server cron that a sleeping free service cannot run.
- Tested: migrations and all 49 feature tests pass on TiDB v8.5 and on MySQL 8.4; the Docker image was smoke-tested against TiDB (seed, login, cookie, refresh, files, CORS, origin check).

**Do not put real patient data here.** The demo accounts all use the published demo password, and the
demo Aadhaar numbers use the public development key.

---

## 0. Push both repos to GitHub (you)

Render and Vercel deploy from GitHub, so the code below must be pushed first. Commit the changes
(prompts at the end), then push both repos (`Jubicare-Backend` and `Jubicare`). Keep them **private**.

## 1. Make the secrets on your PC (2 minutes)

Run these in PowerShell inside `D:\AR TechMinds\Jubicare Backend`. Each prints one value; copy it into
a password manager or a private note, **not** into any file in the repo.

```powershell
C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan key:generate --show
```
→ **APP_KEY** (starts with `base64:`).

```powershell
C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```
→ **CRON_SECRET** (64 characters).

**NATIONAL_ID_KEY**: for this test server with demo data, use the development key from `.env.example`
(the demo Aadhaar numbers are encrypted with it). Use a fresh key only on a server without the demo seed.

## 2. TiDB Cloud: the database

1. Go to <https://tidbcloud.com> → **Sign up** (Google or GitHub is fine).
2. On **Clusters** click **Create Cluster** → choose **Starter** (free).
3. Cloud provider **AWS**, region **Singapore (ap-southeast-1)** (closest to Render's Singapore region).
   Name it `jubicare-test`. Leave the spending limit at **0** so it can never bill you. Click **Create**.
4. When it shows **Available**, open it and click **Connect** (top right).
   - **Connect With**: `General`. Click **Generate Password** and copy it now (shown once) → **DB_PASSWORD**.
   - Copy **HOST** → **DB_HOST** (looks like `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`),
     and **USERNAME** → **DB_USERNAME** (looks like `2abcDEF.root`). Port is `4000`.
5. Left menu → **SQL Editor** → run:
   ```sql
   CREATE DATABASE jubicare;
   ```

## 3. Render: the API

1. Go to <https://render.com> → **Get Started** → sign up **with GitHub**, and allow access to the
   `Jubicare-Backend` repo (only that repo is enough).
2. Dashboard → **New +** → **Blueprint** → pick `Jubicare-Backend` → Render finds `render.yaml`.
3. Give the Blueprint a name (`jubicare-test`). It lists the values it needs. Paste:

   | Key | Value |
   |---|---|
   | `APP_KEY` | from step 1 |
   | `APP_URL` | `https://jubicare-api.onrender.com` (fix it later if Render gives another name) |
   | `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD` | from TiDB, step 2 |
   | `CORS_ALLOWED_ORIGINS` | `https://localhost` for now (the Vercel URL is added in step 5) |
   | `NATIONAL_ID_KEY` | the dev key from `.env.example` |
   | `CRON_SECRET` | from step 1 |

4. Click **Deploy Blueprint**. The first build takes about 5 minutes. In the service's **Logs** you
   should see the migrations, `Seeding database.`, then Apache starting.
5. Note the service URL at the top (e.g. `https://jubicare-api.onrender.com`). Open
   `<that URL>/up` → it should say the application is up.
   **If the URL is not exactly `https://jubicare-api.onrender.com`** (the name was taken), change it in
   two places: `APP_URL` on Render (**Environment** tab), and the `/api/` rewrite in the frontend's
   `vercel.json`, then push the frontend.

## 4. Vercel: the web app

1. Go to <https://vercel.com> → **Sign Up** → **Continue with GitHub** (Hobby plan).
2. **Add New…** → **Project** → import the `Jubicare` repo.
3. Leave the settings as detected: `vercel.json` already sets the install command, the build
   (`pnpm build:staging`), the output folder and the `/api` proxy. Click **Deploy**.
4. Copy the production URL (e.g. `https://jubicare-xyz.vercel.app`, shown on the project page under **Domains**).

## 5. Connect them

1. Render → service → **Environment** → edit `CORS_ALLOWED_ORIGINS` to:
   `https://jubicare-xyz.vercel.app,https://localhost` (your Vercel URL, no trailing slash) → **Save
   Changes** (Render restarts the service with the new value).
2. Open the Vercel URL and sign in with a demo account (`admin`, `counsellor1`, `doctor1`,
   `pharmacist1`; demo password). The first request after the API slept can take up to a minute.
   If it shows a network error, wait a moment and try again.

Only the production Vercel URL is allowed. Vercel preview URLs (one per branch) are refused by the API
on purpose; add one to `CORS_ALLOWED_ORIGINS` if you need it.

## 6. Android APK

The APK calls Render directly (it runs from `https://localhost` inside the phone, so it cannot use the
Vercel proxy). In the frontend set `apiBaseUrl` in `src/environments/environment.prod.ts` to
`https://jubicare-api.onrender.com/api/v1` (your Render URL), then build as in
`docs/MOBILE_BUILD.md` (`pnpm cap:sync`, then `gradlew.bat assembleDebug`) and install the APK.
`https://localhost` must stay in `CORS_ALLOWED_ORIGINS`.

## 7. Scheduled jobs (free, optional but recommended)

A sleeping free service cannot run Laravel's scheduler. Use <https://cron-job.org> (free account):

1. **Housekeeping, daily** (deletes expired tokens and captchas):
   **Create cronjob** → URL `https://jubicare-api.onrender.com/internal/housekeeping`, schedule daily
   at 03:00 (Asia/Kolkata). **Advanced**: Request method `POST`, add header
   `Authorization` = `Bearer <CRON_SECRET>`. Save, then **Test run**: it should return 200.
   (Without the header, or with a wrong secret, the endpoint answers 404.)
2. **Keep awake during working hours** (removes the 1-minute wake-up for testers):
   URL `https://jubicare-api.onrender.com/up`, every 10 minutes, only 08:00 to 20:00 (Asia/Kolkata).
   That uses about 375 of the 750 free hours a month. Pinging 24/7 would use ~744 h, which only fits
   if this is the **only** free service in your Render workspace.

## Limits to tell testers

- First load after ~15 minutes of quiet can take up to a minute (unless the keep-awake job runs).
- Data is shared by everyone using the test site. Demo data was loaded on the first start; it is not
  reloaded on later deploys. To start over: in TiDB's SQL Editor run `DROP DATABASE jubicare; CREATE DATABASE jubicare;`, then on Render **Manual Deploy** → **Restart service**.
- Photos are kept in the database: fine for testing, not for thousands of images (5 GiB free).
- If you change an env var on Render, the service restarts by itself; config is cached at start.

## Moving to real hosting later

Nothing here is needed on Hostinger: there use `UPLOADS_DISK=local`, the cookie setting from DEPLOY_HOSTINGER.md,
no `ALLOW_DEMO_SEED`, a fresh `NATIONAL_ID_KEY`, and the server cron.
Delete the Render service and the TiDB cluster when you are done.
