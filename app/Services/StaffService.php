<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Auth\ScopeResolver;
use App\Support\ApiException;
use App\Support\Dates;
use App\Support\Listing;
use App\Support\Mapper;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Staff CRUD (contract §3): one implementation for doctors, counsellors and pharmacists. */
final class StaffService
{
    /** Body field → staff_profiles column (ids are converted, absent keys untouched). */
    private const COLUMNS = [
        'fullName' => 'full_name', 'contactNo' => 'contact_no', 'registrationNo' => 'registration_no',
        'applicable' => 'applicable', 'stateId' => 'state_id', 'districtId' => 'district_id',
        'blockId' => 'block_id', 'villageId' => 'village_id', 'degree' => 'degree', 'address' => 'address',
        'description' => 'description', 'status' => 'status', 'profileImageId' => 'profile_image_id',
        'signatureImageId' => 'signature_image_id',
    ];

    public function __construct(private readonly Lookups $lk, private readonly AuthService $auth) {}

    public static function roleOf(string $slug): string
    {
        return Options::STAFF_SLUGS[$slug] ?? throw ApiException::notFound('Endpoint');
    }

    /** A staff member of the given role in the caller's partner, or NOT_FOUND. */
    public function find(AuthContext $ctx, string $slug, int $id): object
    {
        return DB::table('staff_profiles')->where('id', $id)->where('role', self::roleOf($slug))
            ->where('partner_id', $ctx->partnerId())->first() ?? throw ApiException::notFound('Staff member');
    }

    public function listQuery(AuthContext $ctx, string $slug, array $f): Builder
    {
        $role = self::roleOf($slug);
        $q = DB::table('staff_profiles as s')->select('s.*')
            ->where('s.partner_id', $ctx->partnerId())->where('s.role', $role)
            ->orderBy('s.full_name')->orderBy('s.id');
        if ($role === 'DOCTOR') {
            // Doctor rows add patientCount = distinct patients with an appointment assigned to them.
            $q->selectSub(fn (Builder $sub) => $sub->from('appointments')->whereColumn('doctor_id', 's.id')
                ->selectRaw('COUNT(DISTINCT patient_id)'), 'patient_count');
        }
        foreach (['stateId' => 's.state_id', 'districtId' => 's.district_id', 'status' => 's.status'] as $key => $col) {
            if (! empty($f[$key])) {
                $q->where($col, $f[$key]);
            }
        }
        if (! empty($f['q'])) {
            $like = Listing::like($f['q']);
            $q->where(fn ($w) => $w->where('s.full_name', 'like', $like)->orWhere('s.contact_no', 'like', $like)->orWhere('s.registration_no', 'like', $like));
        }

        return $q;
    }

    public function rows(Collection $rows): array
    {
        return $rows->map(fn ($s) => $this->row($s))->all();
    }

    public function row(object $s): array
    {
        $row = [
            'id' => (string) $s->id,
            'role' => $s->role,
            'fullName' => $s->full_name,
            'registrationNo' => $s->registration_no,
            'contactNo' => $s->contact_no,
            'address' => $s->address,
            'stateId' => (string) $s->state_id,
            'stateName' => $this->lk->stateName($s->state_id),
            'districtId' => (string) $s->district_id,
            'districtName' => $this->lk->districtName($s->district_id),
            'status' => $s->status,
        ];
        if (property_exists($s, 'patient_count')) {
            $row['patientCount'] = (int) $s->patient_count;
        }

        return $row;
    }

    public function detail(AuthContext $ctx, object $s): array
    {
        $user = DB::table('users')->find($s->user_id);
        $ids = fn (string $table, string $col) => DB::table($table)->where('staff_id', $s->id)->orderBy($col)
            ->pluck($col)->map(fn ($v) => (string) $v)->all();

        return $this->row($s) + [
            'userId' => (string) $s->user_id,
            'username' => $user->username ?? '',
            'partnerName' => $ctx->partner->name,
            'applicable' => $s->applicable,
            'blockId' => Mapper::idOrNull($s->block_id),
            'blockName' => $s->block_id ? $this->lk->blockName($s->block_id) : null,
            'villageId' => Mapper::idOrNull($s->village_id),
            'villageName' => $s->village_id ? $this->lk->villageName($s->village_id) : null,
            'degree' => $s->degree,
            'description' => $s->description,
            'profileImageId' => Mapper::idOrNull($s->profile_image_id),
            'profileImageUrl' => Mapper::fileUrl($s->profile_image_id),
            'signatureImageId' => Mapper::idOrNull($s->signature_image_id),
            'signatureImageUrl' => Mapper::fileUrl($s->signature_image_id),
            'blockAccessIds' => $ids('staff_block_access', 'block_id'),
            'villageAccessIds' => $ids('staff_village_access', 'village_id'),
            'lastSyncedAt' => Dates::iso($user->last_login_at ?? null),
        ];
    }

    /** Creating staff creates the login user (unique username per partner) and profile together. */
    public function create(AuthContext $ctx, string $slug, array $body): array
    {
        $role = self::roleOf($slug);
        $this->assertValid($ctx, $role, $body);
        $passwordHash = AuthService::hashPassword($body['password']);

        $staffId = DB::transaction(function () use ($ctx, $role, $body, $passwordHash) {
            if (DB::table('users')->where('partner_id', $ctx->partnerId())->where('username', $body['username'])->lockForUpdate()->exists()) {
                throw ApiException::conflict('This username is taken', 'username');
            }
            $now = Dates::nowDb();
            $userId = DB::table('users')->insertGetId([
                'partner_id' => $ctx->partnerId(), 'role' => $role, 'username' => $body['username'],
                'password_hash' => $passwordHash, 'is_active' => 1, 'failed_login_count' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $id = DB::table('staff_profiles')->insertGetId([
                'user_id' => $userId, 'partner_id' => $ctx->partnerId(), 'role' => $role,
                'applicable' => 'BOTH', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now,
            ] + $this->columns($body));
            $this->writeAccess($id, $body);

            return $id;
        });

        return $this->detail($ctx, DB::table('staff_profiles')->find($staffId));
    }

    public function update(AuthContext $ctx, string $slug, int $id, array $body): array
    {
        $current = $this->find($ctx, $slug, $id);
        $this->assertValid($ctx, $current->role, $body + [
            'registrationNo' => $current->registration_no,
            'stateId' => (string) $current->state_id,
        ], $id, partial: true);

        DB::transaction(function () use ($id, $body) {
            $cols = $this->columns($body);
            if ($cols !== []) {
                DB::table('staff_profiles')->where('id', $id)->update($cols + ['updated_at' => Dates::nowDb()]);
            }
            $this->writeAccess($id, $body);
        });
        if (($body['status'] ?? null) === 'INACTIVE' && $current->status !== 'INACTIVE') {
            $this->auth->revokeAllFor((int) $current->user_id);
        }

        return $this->detail($ctx, DB::table('staff_profiles')->find($id));
    }

    public function resetPassword(AuthContext $ctx, string $slug, int $id, string $newPassword): void
    {
        $staff = $this->find($ctx, $slug, $id);
        DB::table('users')->where('id', $staff->user_id)->update([
            'password_hash' => AuthService::hashPassword($newPassword),
            'failed_login_count' => 0, 'locked_until' => null, 'updated_at' => Dates::nowDb(),
        ]);
        $this->auth->revokeAllFor((int) $staff->user_id);
    }

    /** Doctors need a registration number; pharmacists need block + village access. */
    private function assertValid(AuthContext $ctx, string $role, array $body, ?int $exceptId = null, bool $partial = false): void
    {
        $issues = [];
        if ($role === 'DOCTOR' && empty($body['registrationNo'])) {
            $issues[] = ['field' => 'registrationNo', 'message' => 'Registration No. is required'];
        }
        foreach (['blockAccessIds' => 'Select at least one block', 'villageAccessIds' => 'Select at least one village'] as $key => $msg) {
            $mustCheck = ! $partial || array_key_exists($key, $body);
            if ($role === 'PHARMACIST' && $mustCheck && empty($body[$key])) {
                $issues[] = ['field' => $key, 'message' => $msg];
            }
        }
        if ($issues) {
            throw new ApiException('VALIDATION_ERROR', 'Some fields are invalid', $issues);
        }
        if (! empty($body['districtId'])) {
            $district = DB::table('districts')->find($body['districtId']) ?? throw ApiException::notFound('District');
            if (! empty($body['stateId']) && (int) $district->state_id !== (int) $body['stateId']) {
                throw ApiException::validation('districtId', 'District does not belong to the state');
            }
        }
        if (! empty($body['registrationNo'])) {
            $clash = DB::table('staff_profiles')->where('partner_id', $ctx->partnerId())
                ->where('registration_no', $body['registrationNo'])
                ->when($exceptId, fn ($q) => $q->where('id', '<>', $exceptId))->exists();
            if ($clash) {
                throw ApiException::conflict('This registration number is already used', 'registrationNo');
            }
        }
        foreach (['profileImageId', 'signatureImageId'] as $key) {
            if (! empty($body[$key]) && ! DB::table('attachments')->where('id', $body[$key])->where('partner_id', $ctx->partnerId())->exists()) {
                throw ApiException::validation($key, 'The image could not be found. Please upload it again.');
            }
        }
    }

    private function columns(array $body): array
    {
        $cols = [];
        foreach (self::COLUMNS as $key => $col) {
            if (array_key_exists($key, $body)) {
                $cols[$col] = is_string($body[$key]) ? trim($body[$key]) : $body[$key];
            }
        }

        return $cols;
    }

    /** Replaces the access lists that are present in the body. */
    private function writeAccess(int $staffId, array $body): void
    {
        foreach (['blockAccessIds' => ['staff_block_access', 'block_id'], 'villageAccessIds' => ['staff_village_access', 'village_id']] as $key => [$table, $col]) {
            if (! array_key_exists($key, $body) || $body[$key] === null) {
                continue;
            }
            DB::table($table)->where('staff_id', $staffId)->delete();
            $rows = array_map(fn ($v) => ['staff_id' => $staffId, $col => (int) $v], array_unique($body[$key]));
            if ($rows) {
                DB::table($table)->insert($rows);
            }
        }
    }

    /** Village ids covered by a staff member (re-exported for insights / doctor checks). */
    public static function villagesOf(object $staff): array
    {
        return ScopeResolver::villageIds($staff);
    }
}
