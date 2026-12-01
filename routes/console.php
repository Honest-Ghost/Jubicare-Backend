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
 * Housekeeping, run by the server cron: * * * * * php artisan schedule:run
 * Expired/revoked credentials are deleted so the auth tables stay small.
 */

Schedule::command('sanctum:prune-expired --hours=24')->daily();

Schedule::call(function () {
    DB::table('captcha_challenges')->where('expires_at', '<', now()->subDay())->delete();
    DB::table('refresh_tokens')
        ->where(fn ($q) => $q->where('expires_at', '<', now())->orWhere('revoked_at', '<', now()->subDays(30)))
        ->delete();
})->name('auth-cleanup')->daily();
