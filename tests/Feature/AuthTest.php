<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Contract §1 + BACKEND_REQUIREMENTS §2. */
class AuthTest extends TestCase
{
    private const COOKIE = 'jubicare_rt';

    public function test_login_returns_an_access_token_and_an_httponly_refresh_cookie(): void
    {
        $res = $this->login('admin')->assertOk();

        $this->assertNotEmpty($res->json('data.accessToken'));
        $this->assertSame(900, $res->json('data.expiresIn'));
        $res->assertJsonPath('data.user.role', 'ADMIN');
        $this->assertArrayNotHasKey('refreshToken', $res->json('data'));

        $cookie = $res->getCookie(self::COOKIE, false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('/api/v1/auth', $cookie->getPath());
        $this->assertSame('strict', $cookie->getSameSite());

        $token = $res->json('data.accessToken');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.user.role', 'ADMIN')->assertJsonStructure(['data' => ['partner', 'sponsors', 'scope']]);
    }

    public function test_every_failure_uses_the_same_generic_message(): void
    {
        $messages = [
            $this->login('admin', 'wrong-password')->json('error.message'),
            $this->login('nobody-here')->json('error.message'),
            $this->login('admin', 'Demo@1234', 'NOPE')->json('error.message'),
        ];

        $this->assertSame(array_fill(0, 3, 'Invalid credentials or captcha'), $messages);
    }

    public function test_a_captcha_is_single_use_even_after_a_failed_attempt(): void
    {
        $id = $this->captcha();
        $body = ['username' => 'admin', 'password' => 'wrong', 'captchaId' => $id, 'captchaText' => 'TEST'];
        $this->postJson('/api/v1/auth/login', $body)->assertStatus(401);

        $this->postJson('/api/v1/auth/login', ['password' => 'Demo@1234'] + $body)
            ->assertStatus(400)->assertJsonPath('error.code', 'CAPTCHA_INVALID');
    }

    public function test_sixth_failure_in_the_window_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login('doctor1', 'wrong')->assertStatus(401);
        }
        $this->login('doctor1')->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');

        // The limit is per IP + username: another IP may still sign in.
        $this->login('doctor1', ip: '10.0.0.9')->assertOk();
    }

    public function test_ten_consecutive_failures_lock_the_account(): void
    {
        foreach (range(1, 10) as $i) {
            $this->login('doctor2', 'wrong', ip: "10.1.0.{$i}");
        }
        $this->assertNotNull(DB::table('users')->where('username', 'doctor2')->value('locked_until'));
        $this->login('doctor2', ip: '10.2.0.1')->assertStatus(401);
    }

    public function test_inactive_staff_cannot_sign_in(): void
    {
        $this->login('doctor3')->assertStatus(401); // doctor3 is INACTIVE in the seed
    }

    public function test_refresh_rotates_the_cookie_and_a_replayed_token_ends_every_session(): void
    {
        $first = $this->login('counsellor1')->getCookie(self::COOKIE, false)->getValue();

        $res = $this->withUnencryptedCookie(self::COOKIE, $first)->postJson('/api/v1/auth/refresh')->assertOk();
        $second = $res->getCookie(self::COOKIE, false)->getValue();
        $this->assertNotSame($first, $second);
        $this->assertNotEmpty($res->json('data.accessToken'));

        // Replaying the rotated-out token is treated as theft: 401, cookie cleared, all tokens revoked.
        $replay = $this->withUnencryptedCookie(self::COOKIE, $first)->postJson('/api/v1/auth/refresh')->assertStatus(401);
        $this->assertSame('', $replay->getCookie(self::COOKIE, false)->getValue());
        $this->withUnencryptedCookie(self::COOKIE, $second)->postJson('/api/v1/auth/refresh')->assertStatus(401);
    }

    public function test_refresh_without_a_cookie_is_401(): void
    {
        $this->postJson('/api/v1/auth/refresh')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_logout_revokes_the_refresh_token_and_the_access_token(): void
    {
        $login = $this->login('pharmacist1');
        $token = $login->json('data.accessToken');
        $cookie = $login->getCookie(self::COOKIE, false)->getValue();

        $this->withToken($token)->withUnencryptedCookie(self::COOKIE, $cookie)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->withUnencryptedCookie(self::COOKIE, $cookie)->postJson('/api/v1/auth/refresh')->assertStatus(401);
    }

    public function test_password_reset_revokes_existing_sessions(): void
    {
        $login = $this->login('doctor1');
        $cookie = $login->getCookie(self::COOKIE, false)->getValue();

        $this->actAs('admin');
        $this->postJson('/api/v1/staff/doctors/'.$this->staffId('doctor1').'/reset-password', ['newPassword' => 'N3w@Passw0rd!'])->assertOk();

        $this->withUnencryptedCookie(self::COOKIE, $cookie)->postJson('/api/v1/auth/refresh')->assertStatus(401);
    }

    public function test_login_body_is_strict(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'username' => 'admin', 'password' => 'x', 'captchaId' => 'x', 'captchaText' => 'TEST', 'role' => 'ADMIN',
        ])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }
}
