<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * Every test runs against the migrated + seeded demo data (migrate:fresh --seed once per run,
 * then each test is wrapped in a transaction that is rolled back).
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        // Send cookies on JSON requests too, like the app does (withCredentials on auth calls).
        $this->withCredentials();
    }

    /** Demo accounts from the seed. */
    protected const USERS = [
        'ADMIN' => 'admin', 'COUNSELLOR' => 'counsellor1', 'DOCTOR' => 'doctor1', 'PHARMACIST' => 'pharmacist1',
    ];

    protected function user(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    protected function actAs(string $username): User
    {
        $user = $this->user($username);
        Sanctum::actingAs($user);

        return $user;
    }

    protected function staffId(string $username): int
    {
        return (int) DB::table('staff_profiles')->where('user_id', $this->user($username)->id)->value('id');
    }

    protected function captcha(): string
    {
        return $this->getJson('/api/v1/auth/captcha')->assertOk()->json('data.captchaId');
    }

    protected function login(string $username, string $password = 'Demo@1234', ?string $captchaText = 'TEST', ?string $ip = null): \Illuminate\Testing\TestResponse
    {
        $server = $ip ? ['REMOTE_ADDR' => $ip] : [];

        return $this->withServerVariables($server)->postJson('/api/v1/auth/login', [
            'username' => $username, 'password' => $password, 'captchaId' => $this->captcha(), 'captchaText' => $captchaText,
        ]);
    }
}
