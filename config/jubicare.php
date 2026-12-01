<?php

/*
 * Jubicare business settings. Everything secret or environment-specific comes from .env.
 */
return [
    // "Today" for business rules (attendance, snapshot, activity date) — storage stays UTC.
    'business_timezone' => 'Asia/Kolkata',

    'refresh_cookie' => [
        'name' => 'jubicare_rt',
        'days' => (int) env('REFRESH_TOKEN_TTL_DAYS', 7),
        'path' => '/api/v1/auth',
        // Strict works for web on example.com + API on api.example.com (same site).
        // Use "None" for the Capacitor APK (cross-site); requires HTTPS.
        'same_site' => env('REFRESH_COOKIE_SAMESITE', 'Strict'),
        'secure' => (bool) env('REFRESH_COOKIE_SECURE', true),
        'domain' => env('REFRESH_COOKIE_DOMAIN') ?: null,
    ],

    'login' => [
        'max_attempts' => 5,          // failed attempts per window, per IP + username
        'window_minutes' => 15,
        'lock_after_failures' => 10,  // consecutive failures lock the account
        'lock_minutes' => 15,
    ],

    'captcha' => [
        'ttl_seconds' => 120,
        'length' => 4,
        // Automated tests only: honoured exclusively when APP_ENV=testing.
        'test_answer' => env('CAPTCHA_TEST_ANSWER'),
    ],

    // AES-256-GCM key for patients.national_id_enc, 64 hex chars. NEVER commit a real key.
    'national_id_key' => env('NATIONAL_ID_KEY'),

    // Throwaway test servers only (synthetic demo data, demo password): lets `db:seed` and
    // `jubicare:seed-demo-if-empty` run with APP_ENV=production. Never set where real data lives.
    'allow_demo_seed' => (bool) env('ALLOW_DEMO_SEED', false),

    // Bearer secret for POST /internal/housekeeping (hosts without a cron). Unset = endpoint off.
    'cron_secret' => env('CRON_SECRET'),

    'uploads' => [
        'max_bytes' => 5 * 1024 * 1024,
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        // local = storage/app/private (outside the web root). database = bytes in the stored_files
        // table, for hosts whose disk is wiped on restart (Render free tier).
        'disk' => env('UPLOADS_DISK', 'local'),
        'dir' => 'uploads',
    ],
];
