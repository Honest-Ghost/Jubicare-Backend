# Deploying Jubicare on Hostinger Business

Target layout (replace `example.com` with the real domain everywhere):

| What | Where | URL |
|---|---|---|
| Angular web app | `~/domains/example.com/public_html/` | `https://example.com` |
| Laravel code | `~/domains/example.com/jubicare-api/` (**outside** `public_html`) | — |
| API document root | `api.example.com` → `jubicare-api/public` | `https://api.example.com/api/v1` |

Web and API share the registrable domain, so the `SameSite=Strict` refresh cookie works.

---

## 1. hPanel preparation (one time)

1. **PHP version:** *Websites → example.com → Advanced → PHP Configuration* → **PHP 8.3** (or newer).
   Enable the extensions `gd`, `pdo_mysql`, `openssl`, `sodium`, `fileinfo`, `mbstring`.
2. **SSL:** *Security → SSL* → install the free certificate for `example.com` and `api.example.com`,
   and turn on *Force HTTPS*.
3. **Database:** *Databases → MySQL Databases* → create database + user (e.g. `u123_jubicare` /
   `u123_jubicare`) with a long random password. Note the host (usually `localhost`).
4. **Subdomain:** *Domains → Subdomains* → create `api.example.com`. Hostinger creates a folder for it
   (for example `~/domains/example.com/public_html/api` or `~/domains/api.example.com/public_html`;
   note the exact path shown).
5. **SSH:** *Advanced → SSH Access* → enable, add your public key, note the `ssh -p 65002 u123@…` line.

## 2. Upload the API code

From your PC, zip the backend **without** `vendor/`, `.env`, `storage/logs/*`, `node_modules/`,
then upload it with *File Manager* or `scp`, and unpack it to `~/domains/example.com/jubicare-api/`.
(If the repo is on GitHub you can `git clone` it into that folder over SSH instead.)

Then over SSH:

```bash
cd ~/domains/example.com/jubicare-api

# The default `php` on the SSH command line may be an older version — always call 8.3+ explicitly.
PHP=/opt/alt/php83/usr/bin/php      # check: ls /opt/alt/ ; $PHP -v must print 8.3+
$PHP -v

$PHP $(which composer) install --no-dev --optimize-autoloader
cp .env.example .env
$PHP artisan key:generate
chmod -R 775 storage bootstrap/cache
```

## 3. Production `.env`

Edit `~/domains/example.com/jubicare-api/.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com
LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_HOST=localhost
DB_DATABASE=u123_jubicare
DB_USERNAME=u123_jubicare
DB_PASSWORD=<the database password>

CORS_ALLOWED_ORIGINS=https://example.com,https://www.example.com,capacitor://localhost,https://localhost
REFRESH_COOKIE_SAMESITE=Strict
REFRESH_COOKIE_SECURE=true
REFRESH_COOKIE_DOMAIN=

# NEW key for production. The seed's key (6a7562…) is public — never use it with real data.
# Generate:  /opt/alt/php83/usr/bin/php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
NATIONAL_ID_KEY=<64 new hex characters>
```

**Keep a copy of `NATIONAL_ID_KEY` in a password manager.** If it is lost, every stored Aadhaar
number becomes unreadable. Never put `CAPTCHA_TEST_ANSWER` on a server.

## 4. Database and first admin

```bash
$PHP artisan migrate --force                     # schema only — do NOT run --seed in production
$PHP artisan jubicare:create-admin admin --partner="Medihelp Foundation"
$PHP artisan config:cache
$PHP artisan route:cache
```

`jubicare:create-admin` asks for the password (min 12 characters) without echoing it. Then sign in
as that admin and add master data (states, districts, blocks, villages, diseases, symptoms,
medicines) and staff from the admin screens. Partner branding (logo, colours, sponsors) lives in the
`partners` and `sponsors` tables (edit with phpMyAdmin).

> A demo/staging site may use `APP_ENV=local` + `php artisan migrate --seed` for the synthetic demo
> data, on its own database. The seeder refuses to run in `production`.

## 5. Point `api.example.com` at Laravel's `public/`

The subdomain's folder must serve `jubicare-api/public`, while the rest of the code stays private.
Replace the folder Hostinger created in step 1.4 with a symlink (use the path you noted):

```bash
SUB=~/domains/example.com/public_html/api          # ← the subdomain folder from step 1.4
rm -rf "$SUB"
ln -s ~/domains/example.com/jubicare-api/public "$SUB"
```

Check: `https://api.example.com/up` → 200 and `https://api.example.com/api/v1/auth/captcha` → JSON.
`https://api.example.com/.env` and `/composer.json` must be **404**.

If symlinks are not allowed on the plan, set the subdomain's *Custom folder* in hPanel to
`jubicare-api/public` instead (only if hPanel lets you pick a folder outside `public_html`). Never
copy the whole Laravel project into `public_html`.

## 6. Cron job (scheduler)

*Advanced → Cron Jobs → Custom*, every minute (`* * * * *`):

```
/opt/alt/php83/usr/bin/php /home/u123/domains/example.com/jubicare-api/artisan schedule:run >> /dev/null 2>&1
```

It runs the daily cleanup of expired access tokens, refresh tokens and captchas.

## 7. Build and upload the Angular app

On your PC, in `D:\AR TechMinds\Jubicare`:

1. In `src/environments/environment.prod.ts` set
   `apiBaseUrl: 'https://api.example.com/api/v1'` (replace the `YOUR-DOMAIN` placeholder).
2. `pnpm build` → output in `dist/jubicare-web/browser/` (uses `src/environments/environment.prod.ts`).
3. Upload **the contents** of `dist/jubicare-web/browser/` (including the hidden `.htaccess`) into
   `~/domains/example.com/public_html/`. Do not delete the `api` symlink if the subdomain lives there.

`.htaccess` (from `public/.htaccess`) forces HTTPS, serves real files and sends every other path to
`index.html`, so deep links like `/admin/patients/12` work after a refresh.

## 8. Smoke test

- `https://example.com/login` → captcha image appears → sign in as the admin.
- Reload a deep page (e.g. the dashboard): you stay signed in (the refresh cookie works).
- Browser dev tools → Application → Cookies → `api.example.com`: `jubicare_rt` is `HttpOnly`,
  `Secure`, `SameSite=Strict`, path `/api/v1/auth`.
- Response headers on any API call include `Strict-Transport-Security`, `X-Content-Type-Options`,
  `Content-Security-Policy`, `X-Request-Id`.

## Updating later

```bash
cd ~/domains/example.com/jubicare-api
# upload/pull the new code, then:
$PHP $(which composer) install --no-dev --optimize-autoloader
$PHP artisan migrate --force
$PHP artisan config:cache && $PHP artisan route:cache
```

## Backups and logs

- Turn on Hostinger's daily backups; additionally export the database weekly (phpMyAdmin or
  `mysqldump`) and keep a copy off the server.
- Logs: `jubicare-api/storage/logs/laravel-YYYY-MM-DD.log` — one line per request with request id,
  user id, route, status and duration; never bodies, tokens, passwords or national ids.

## Capacitor APK (later)

Android WebView blocks third-party cookies, so the APK cannot rely on the `Strict` cookie. For the
APK: serve it over HTTPS with `REFRESH_COOKIE_SAMESITE=None` (requires `REFRESH_COOKIE_SECURE=true`)
and enable Capacitor's native HTTP/cookie plugins (`CapacitorHttp`, `CapacitorCookies`) so the
refresh cookie is stored natively. Keep the CORS list containing `capacitor://localhost` and
`https://localhost`. Changing SameSite to `None` affects the web app too, so consider a separate API
host or `.env` for the APK when that work starts.
