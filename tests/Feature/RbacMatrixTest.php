<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/**
 * Sweeps every /api/v1 route × role (contract §11, src/contracts/route-table.ts):
 * a role outside the route's list gets 403 FORBIDDEN, a listed role never does, nobody gets a 500,
 * and every protected route answers 401 without a token.
 */
class RbacMatrixTest extends TestCase
{
    private const PUBLIC = ['api/v1/auth/captcha', 'api/v1/auth/login', 'api/v1/auth/refresh'];

    private const PARAMS = [
        '{id}' => '1', '{caseId}' => '1', '{medicineId}' => '1', '{entity}' => 'states', '{role}' => 'doctors', '{key}' => 'gender',
    ];

    /** The RBAC matrix from the contract (route-table.ts), method + path => allowed roles. */
    private const MATRIX = [
        'POST auth/logout' => '*', 'GET auth/me' => '*', 'POST auth/terms' => '*',
        'GET master/options/{entity}' => '*', 'GET master/bundle' => '*',
        'GET master/{entity}' => 'A', 'POST master/{entity}' => 'A', 'PATCH master/{entity}/{id}' => 'A',
        'GET staff/doctors/options' => 'AC', 'GET staff/{role}' => 'A', 'POST staff/{role}' => 'A',
        'GET staff/{role}/{id}' => 'A', 'PATCH staff/{role}/{id}' => 'A', 'POST staff/{role}/{id}/reset-password' => 'A',
        'GET staff/{role}/{id}/summary' => 'A', 'GET staff/{role}/{id}/patients' => 'A',
        'POST families' => 'C', 'GET families' => 'C', 'GET patients/lookup' => 'C', 'GET patients' => '*',
        'GET patients/{id}' => '*', 'GET patients/{id}/history' => 'AD', 'GET patients/{id}/opd-card' => 'A',
        'GET reports/patients' => 'A',
        'GET appointments/status-summary' => 'C', 'POST appointments' => 'C', 'GET appointments' => 'C',
        'PATCH appointments/{id}/assign' => 'C', 'GET cases/summary' => 'CD', 'GET cases/pending-by-district' => 'D',
        'GET cases' => 'CD', 'GET cases/{id}' => '*', 'POST cases/{id}/submit' => 'D',
        'GET dispensing/summary' => 'CP', 'GET dispensing' => 'CP', 'POST dispensing/{caseId}/deliver' => 'P',
        'GET stock' => 'P', 'PUT stock/{medicineId}' => 'P', 'GET medicine-requests' => 'AP',
        'POST medicine-requests' => 'P', 'GET medicine-requests/{id}' => 'AP',
        'POST medicine-requests/{id}/transition' => 'AP', 'POST medicine-requests/{id}/revert' => 'A',
        'GET attendance/today' => 'C', 'PUT attendance/today' => 'C', 'GET checkins' => 'CDP', 'POST checkins' => 'CDP', 'GET activities' => 'AC',
        'POST activities' => 'C', 'GET activities/{id}' => 'AC', 'PATCH activities/{id}' => 'C',
        'GET device-reports/latest' => 'C', 'PUT device-reports/today' => 'C', 'GET device-reports/monthly' => 'C',
        'GET pregnant-women' => 'A', 'GET dashboard/summary' => 'A', 'GET dashboard/charts/{key}' => 'A',
        'GET home/summary' => 'CDP', 'POST uploads' => '*', 'GET files/{id}' => '*',
    ];

    private const LETTER = ['ADMIN' => 'A', 'COUNSELLOR' => 'C', 'DOCTOR' => 'D', 'PHARMACIST' => 'P'];

    /** @return list<array{0: string, 1: string}> [method, uri] */
    private function protectedRoutes(): array
    {
        $out = [];
        foreach (Router::getRoutes() as $route) {
            /** @var Route $route */
            if (! str_starts_with($route->uri(), 'api/v1/') || in_array($route->uri(), self::PUBLIC, true)) {
                continue;
            }
            $out[] = [array_values(array_diff($route->methods(), ['HEAD']))[0], $route->uri()];
        }

        return $out;
    }

    public function test_route_table_matches_the_contract(): void
    {
        $actual = array_map(fn ($r) => $r[0].' '.substr($r[1], strlen('api/v1/')), $this->protectedRoutes());
        sort($actual);
        $expected = array_keys(self::MATRIX);
        sort($expected);

        $this->assertSame($expected, $actual);
        $this->assertCount(60, $actual, '60 protected + 3 public = 63 contract operations');
    }

    public function test_every_role_is_allowed_or_forbidden_exactly_as_the_matrix_says(): void
    {
        foreach (self::USERS as $role => $username) {
            $this->actAs($username);
            foreach ($this->protectedRoutes() as [$method, $uri]) {
                $key = $method.' '.substr($uri, strlen('api/v1/'));
                $allowed = self::MATRIX[$key] === '*' || str_contains(self::MATRIX[$key], self::LETTER[$role]);
                $res = $this->json($method, '/'.strtr($uri, self::PARAMS), []);
                $status = $res->getStatusCode();

                $this->assertNotSame(500, $status, "{$role} {$key} → 500: ".$res->getContent());
                if ($allowed) {
                    $this->assertNotSame(403, $status, "{$role} should reach {$key}: ".$res->getContent());
                } else {
                    $this->assertSame(403, $status, "{$role} must be forbidden from {$key}");
                    $this->assertSame('FORBIDDEN', $res->json('error.code'));
                }
            }
        }
    }

    public function test_protected_routes_require_a_token(): void
    {
        foreach ($this->protectedRoutes() as [$method, $uri]) {
            $res = $this->json($method, '/'.strtr($uri, self::PARAMS));
            $res->assertStatus(401);
            $this->assertSame('UNAUTHENTICATED', $res->json('error.code'));
            $this->assertNotEmpty($res->json('error.requestId'));
        }
    }

    public function test_unknown_routes_answer_with_the_404_envelope(): void
    {
        $this->actAs('admin');
        $this->getJson('/api/v1/nope')->assertStatus(404)->assertJsonPath('error.code', 'NOT_FOUND');
        $this->getJson('/api/v1/master/unicorns')->assertStatus(404);
        $this->getJson('/api/v1/staff/drivers')->assertStatus(404);
        $this->getJson('/api/v1/dashboard/charts/../../etc')->assertStatus(404);
    }
}
