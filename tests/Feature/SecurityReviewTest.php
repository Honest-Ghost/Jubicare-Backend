<?php

namespace Tests\Feature;

use App\Support\Csv;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Regression tests for the gaps fixed in the security review. */
class SecurityReviewTest extends TestCase
{
    public function test_booking_by_unique_code_cannot_reach_a_patient_outside_scope(): void
    {
        // A coded patient in counsellor1's area (district 1); counsellor2 works in district 2.
        $patient = DB::table('patients')->whereNotNull('unique_code')->where('district_id', 1)->first();
        [$part1, $part2, $member] = array_pad(explode('-', $patient->unique_code), 3, null);
        $village = DB::table('villages')->where('district_id', 2)->first();

        $this->actAs('counsellor2');
        $this->postJson('/api/v1/appointments', [
            'patient' => [
                'name' => 'Someone', 'gender' => 'MALE', 'ageYears' => 30,
                'codePart1' => $part1, 'codePart2' => $part2, 'memberNo' => (int) $member,
                'blockId' => (string) $village->block_id, 'villageId' => (string) $village->id,
            ],
            'appointmentDate' => now()->toDateString(), 'feeType' => 'FREE',
        ])->assertStatus(404);

        $this->assertSame(0, DB::table('appointments')->where('patient_id', $patient->id)->where('counsellor_id', $this->staffId('counsellor2'))->count());
    }

    public function test_deactivated_staff_lose_access_immediately(): void
    {
        $token = $this->login('doctor1')->assertOk()->json('data.accessToken');
        $this->withToken($token)->getJson('/api/v1/cases/summary')->assertOk();

        $this->actAs('admin');
        $this->patchJson('/api/v1/staff/doctors/'.$this->staffId('doctor1'), ['status' => 'INACTIVE'])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/cases/summary')->assertStatus(401);
    }

    public function test_inactive_user_with_a_live_token_is_rejected(): void
    {
        $token = $this->login('pharmacist1')->json('data.accessToken');
        DB::table('users')->where('username', 'pharmacist1')->update(['is_active' => 0]);

        $this->withToken($token)->getJson('/api/v1/stock')->assertStatus(401);
    }

    public function test_csv_escapes_tab_and_carriage_return_prefixes(): void
    {
        $this->assertSame("'\tcmd", Csv::cell("\tcmd"));
        $this->assertSame("'-1+1", Csv::cell('-1+1'));
        $this->assertSame('plain', Csv::cell('plain'));
    }

    public function test_security_headers_are_set_on_api_responses(): void
    {
        $res = $this->getJson('/api/v1/auth/captcha');
        $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $res->headers->get('X-Frame-Options'));
        $this->assertSame('same-origin', $res->headers->get('Referrer-Policy'));
        $this->assertStringContainsString("default-src 'none'", $res->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertNotEmpty($res->headers->get('X-Request-Id'));
    }

    public function test_cors_allows_credentials_only_for_listed_origins(): void
    {
        $ok = $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:4200', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
        $this->assertSame('http://localhost:4200', $ok->headers->get('Access-Control-Allow-Origin'));
        $this->assertSame('true', $ok->headers->get('Access-Control-Allow-Credentials'));

        $evil = $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
        $this->assertNull($evil->headers->get('Access-Control-Allow-Origin'));
    }
}
