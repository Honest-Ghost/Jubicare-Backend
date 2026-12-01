<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pieces added for the free hosted test environment (Render + TiDB + Vercel): the Origin check on
 * the cookie endpoints (needed once the cookie is SameSite=None), the housekeeping trigger, and the
 * "database" disk that keeps uploads across restarts of an ephemeral container.
 */
class HostedTestEnvTest extends TestCase
{
    private const COOKIE = 'jubicare_rt';

    public function test_refresh_from_a_foreign_origin_is_refused_even_with_a_valid_cookie(): void
    {
        $cookie = $this->login('counsellor1')->getCookie(self::COOKIE, false)->getValue();

        $this->withUnencryptedCookie(self::COOKIE, $cookie)
            ->withHeader('Origin', 'https://evil.example')
            ->postJson('/api/v1/auth/refresh')
            ->assertStatus(403);

        // The token was not consumed: the real app (allowed origin) can still refresh with it.
        $this->withUnencryptedCookie(self::COOKIE, $cookie)
            ->withHeader('Origin', 'http://localhost:4200')
            ->postJson('/api/v1/auth/refresh')
            ->assertOk();
    }

    public function test_login_and_logout_from_a_foreign_origin_are_refused(): void
    {
        $this->withHeader('Origin', 'https://evil.example')->postJson('/api/v1/auth/login', [
            'username' => 'admin', 'password' => 'Demo@1234', 'captchaId' => $this->captcha(), 'captchaText' => 'TEST',
        ])->assertStatus(403);
        $this->flushHeaders();

        $token = $this->login('admin')->json('data.accessToken');
        $this->withToken($token)->withHeader('Origin', 'https://evil.example')
            ->postJson('/api/v1/auth/logout')->assertStatus(403);
    }

    public function test_capacitor_origin_is_allowed(): void
    {
        $cookie = $this->login('doctor1')->getCookie(self::COOKIE, false)->getValue();

        $this->withUnencryptedCookie(self::COOKIE, $cookie)
            ->withHeader('Origin', 'https://localhost')
            ->postJson('/api/v1/auth/refresh')
            ->assertOk();
    }

    public function test_housekeeping_is_hidden_without_a_secret_and_with_a_wrong_one(): void
    {
        config(['jubicare.cron_secret' => null]);
        $this->postJson('/internal/housekeeping')->assertStatus(404);

        config(['jubicare.cron_secret' => str_repeat('a', 40)]);
        $this->withToken(str_repeat('b', 40))->postJson('/internal/housekeeping')->assertStatus(404);
    }

    public function test_housekeeping_deletes_expired_auth_rows(): void
    {
        config(['jubicare.cron_secret' => str_repeat('s', 40)]);
        $this->login('admin'); // creates a live refresh token that must survive
        $live = DB::table('refresh_tokens')->count();
        DB::table('refresh_tokens')->limit(1)->update(['expires_at' => now()->subDay()]);

        $this->withToken(str_repeat('s', 40))->postJson('/internal/housekeeping')->assertOk();

        $this->assertSame($live - 1, DB::table('refresh_tokens')->count());
    }

    public function test_database_disk_round_trips_files_and_serves_uploads(): void
    {
        $disk = Storage::disk('database');
        $disk->put('uploads/2026/12/a_b%.txt', 'hello');
        $this->assertTrue($disk->exists('uploads/2026/12/a_b%.txt'));
        $this->assertSame('hello', $disk->get('uploads/2026/12/a_b%.txt'));
        $this->assertSame(5, $disk->size('uploads/2026/12/a_b%.txt'));
        $this->assertSame(['uploads/2026/12/a_b%.txt'], $disk->allFiles('uploads'));
        $this->assertSame(['uploads/2026'], $disk->directories('uploads'));
        $disk->delete('uploads/2026/12/a_b%.txt');
        $this->assertFalse($disk->exists('uploads/2026/12/a_b%.txt'));

        // A real upload goes through the database disk and streams back byte for byte.
        config(['jubicare.uploads.disk' => 'database']);
        $token = $this->login('counsellor1')->json('data.accessToken');
        $png = UploadedFile::fake()->image('selfie.png', 40, 40);
        $ref = $this->withToken($token)->post('/api/v1/uploads', ['kind' => 'ATTENDANCE_PHOTO', 'file' => $png], ['Accept' => 'application/json'])
            ->assertOk()->json('data');
        $this->assertSame(1, DB::table('stored_files')->count());

        $res = $this->withToken($token)->get('/api/v1/files/'.$ref['id'])->assertOk();
        $this->assertSame('image/png', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith("\x89PNG", $res->getContent());
    }
}
