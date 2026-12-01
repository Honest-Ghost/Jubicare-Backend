<?php

use App\Services\AuthService;
use App\Support\Dates;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

/*
 * First-time production setup (no demo seed on a server): creates the partner if none exists and
 * one ADMIN account. The password is asked interactively and never echoed or logged.
 *   php artisan jubicare:create-admin admin --partner="Medihelp Foundation"
 */
Artisan::command('jubicare:create-admin {username} {--partner=}', function (string $username) {
    if (DB::table('users')->where('username', $username)->exists()) {
        $this->error("User {$username} already exists.");

        return 1;
    }
    $partnerId = DB::table('partners')->orderBy('id')->value('id');
    if (! $partnerId) {
        $name = $this->option('partner') ?: $this->ask('Partner (organisation) name');
        $partnerId = DB::table('partners')->insertGetId([
            'name' => $name, 'short_name' => mb_substr($name, 0, 50), 'legal_name' => $name,
        ]);
        $this->info("Created partner #{$partnerId} ({$name}). Edit branding columns in the partners table if needed.");
    }
    $password = $this->secret('Password for '.$username.' (min 12 characters)');
    if (mb_strlen((string) $password) < 12 || $password !== $this->secret('Repeat the password')) {
        $this->error('Passwords must match and be at least 12 characters.');

        return 1;
    }
    $now = Dates::nowDb();
    DB::table('users')->insert([
        'partner_id' => $partnerId, 'role' => 'ADMIN', 'username' => $username,
        'password_hash' => AuthService::hashPassword($password), 'is_active' => 1,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $this->info("Admin {$username} created. Sign in at the web app.");

    return 0;
})->purpose('Create the partner (if missing) and an ADMIN account');

/*
 * Test servers (Render deploy): fills an EMPTY database with the synthetic demo seed, then does
 * nothing on later deploys. Needs ALLOW_DEMO_SEED=true outside local/testing.
 */
Artisan::command('jubicare:seed-demo-if-empty', function () {
    if (DB::table('partners')->exists()) {
        $this->info('Database already has data; demo seed skipped.');

        return 0;
    }

    return $this->call('db:seed', ['--force' => true]);
})->purpose('Load the demo seed only when the database is empty');

/*
 * Expired/revoked credentials are deleted so the auth tables stay small. Safe to run any time.
 * Hostinger: server cron `* * * * * php artisan schedule:run`. Render free tier (no cron, and the
 * service sleeps): an external scheduler calls POST /internal/housekeeping daily instead.
 */
Artisan::command('jubicare:housekeeping', function () {
    $this->call('sanctum:prune-expired', ['--hours' => 24]);
    $captchas = DB::table('captcha_challenges')->where('expires_at', '<', now()->subDay())->delete();
    $tokens = DB::table('refresh_tokens')
        ->where(fn ($q) => $q->where('expires_at', '<', now())->orWhere('revoked_at', '<', now()->subDays(30)))
        ->delete();
    $this->info("Deleted {$captchas} old captchas and {$tokens} old refresh tokens.");

    return 0;
})->purpose('Delete expired access tokens, refresh tokens and captchas');

Schedule::command('jubicare:housekeeping')->daily();
