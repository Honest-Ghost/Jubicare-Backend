<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\ApiException;
use App\Support\Dates;
use App\Support\Listing;
use App\Support\Mapper;
use App\Support\NationalId;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Families & patients (contract §4): registration, scoped lists, lookup, profile, history, OPD card, AD-24. */
final class PatientService
{
    public function __construct(private readonly Lookups $lk, private readonly PatientRows $rows) {}

    // ───────── Families ─────────

    public function familyQuery(AuthContext $ctx, array $f): Builder
    {
        $q = DB::table('families')->where('partner_id', $ctx->partnerId())->orderByDesc('created_at')->orderByDesc('id');
        $ctx->scopeVillages($q, 'village_id');
        if (! empty($f['q'])) {
            $like = Listing::like($f['q']);
            $q->where(fn ($w) => $w->where('head_name', 'like', $like)->orWhere('contact_no', 'like', $like)->orWhere('code_root', 'like', $like));
        }

        return $q;
    }

    public function familyRows(Collection $rows): array
    {
        return $rows->map(fn ($f) => [
            'id' => (string) $f->id,
            'headName' => $f->head_name,
            'codeRoot' => $f->code_root,
            'uniqueCode' => $f->code_root.'-1',
            'contactNo' => $f->contact_no,
            'totalMembers' => (int) $f->total_members,
            'villageName' => $this->lk->villageName($f->village_id),
            'blockName' => $this->lk->blockName($f->block_id),
            'createdAt' => Dates::iso($f->created_at),
        ])->all();
    }

    /**
     * Family registration creates the family and the head of household as patient member #1
     * in one transaction. Code root unique per partner (409). Geography derived from the village.
     */
    public function registerFamily(AuthContext $ctx, array $b): array
    {
        $staff = $ctx->requireStaff();
        $village = $this->villageInScope($ctx, $b['villageId']);
        $codeRoot = self::codeRoot($b['codePart1'], $b['codePart2']);
        $geo = self::geo($village);
        $now = Dates::nowDb();

        [$familyId, $patientId] = DB::transaction(function () use ($ctx, $b, $codeRoot, $geo, $now, $staff) {
            if (DB::table('families')->where('partner_id', $ctx->partnerId())->where('code_root', $codeRoot)->lockForUpdate()->exists()) {
                throw ApiException::conflict('A family with this unique code already exists', 'codePart2');
            }
            $familyId = DB::table('families')->insertGetId([
                'partner_id' => $ctx->partnerId(), 'code_root' => $codeRoot, 'head_name' => trim($b['headName']),
                'total_members' => $b['totalMembers'], 'employment' => $b['employment'], 'income' => $b['income'],
                'contact_no' => $b['contactNo'], 'registered_by' => $staff->id, 'created_at' => $now,
            ] + $geo);
            $patientId = DB::table('patients')->insertGetId([
                'partner_id' => $ctx->partnerId(), 'family_id' => $familyId, 'member_no' => 1,
                'unique_code' => $codeRoot.'-1', 'name' => trim($b['headName']), 'gender' => $b['gender'],
                'contact_no' => $b['contactNo'], 'blood_group' => $b['bloodGroup'] ?? null,
                'height_cm' => $b['heightCm'] ?? null, 'weight_kg' => $b['weightKg'] ?? null,
                'category' => $b['category'] ?? null, 'is_pwd' => isset($b['isPwd']) ? (int) $b['isPwd'] : null,
                'pin_code' => $b['pinCode'] ?? null, 'address' => $b['address'] ?? null,
                'national_id_enc' => ! empty($b['nationalId']) ? NationalId::encrypt($b['nationalId']) : null,
                'national_id_last4' => ! empty($b['nationalId']) ? substr($b['nationalId'], -4) : null,
                'registered_by' => $staff->id, 'created_at' => $now, 'updated_at' => $now,
            ] + self::age($b) + $geo);

            return [$familyId, $patientId];
        });

        return ['family' => $this->familyRows(DB::table('families')->where('id', $familyId)->get())[0], 'patientId' => (string) $patientId];
    }

    // ───────── Patients ─────────

    /**
     * Scoped, filtered patient query sorted by "visit date" (latest appointment, else registration).
     * The date range applies to that visit date.
     */
    public function listQuery(AuthContext $ctx, array $f): Builder
    {
        $latest = DB::table('appointments')->selectRaw('patient_id, MAX(appointment_date) AS last_date')->groupBy('patient_id');
        $q = Scope::patients($ctx)->select('p.*')
            ->leftJoinSub($latest, 'la', 'la.patient_id', '=', 'p.id')
            ->selectRaw('COALESCE(la.last_date, DATE(p.created_at)) AS visit_date');
        foreach (['stateId' => 'p.state_id', 'districtId' => 'p.district_id', 'blockId' => 'p.block_id', 'villageId' => 'p.village_id'] as $key => $col) {
            if (! empty($f[$key])) {
                $q->where($col, $f[$key]);
            }
        }
        if (! empty($f['q'])) {
            $like = Listing::like($f['q']);
            $q->where(fn ($w) => $w->where('p.name', 'like', $like)->orWhere('p.contact_no', 'like', $like)->orWhere('p.unique_code', 'like', $like));
        }
        if (! empty($f['fromDate'])) {
            $q->whereRaw('COALESCE(la.last_date, DATE(p.created_at)) >= ?', [$f['fromDate']]);
        }
        if (! empty($f['toDate'])) {
            $q->whereRaw('COALESCE(la.last_date, DATE(p.created_at)) <= ?', [$f['toDate']]);
        }

        return $q->orderByDesc('visit_date')->orderByDesc('p.id');
    }

    public function patientRows(Collection $patients, AuthContext $ctx): array
    {
        return $this->rows->rows($patients, $ctx);
    }

    /** AD-24 rows: national id decrypted only for rows being returned, for ADMIN, never logged. */
    public function reportRows(Collection $patients, AuthContext $ctx): array
    {
        $byId = $patients->keyBy('id');

        return array_map(fn ($r) => $r + ['nationalId' => NationalId::decrypt($byId[(int) $r['id']]->national_id_enc ?? null)], $this->rows->rows($patients, $ctx));
    }

    /** Online search for CO-05 / CO-06: exact contact, exact unique code, or name contains. */
    public function lookup(AuthContext $ctx, array $f): array
    {
        if (empty($f['contact']) && empty($f['code']) && empty($f['q'])) {
            return [];
        }
        $q = Scope::patients($ctx)->select('p.*')->where(function ($w) use ($f) {
            if (! empty($f['contact'])) {
                $w->orWhere('p.contact_no', trim($f['contact']));
            }
            if (! empty($f['code'])) {
                $w->orWhere('p.unique_code', strtoupper(trim($f['code'])));
            }
            if (! empty($f['q'])) {
                $w->orWhere('p.name', 'like', Listing::like(trim($f['q'])));
            }
        });

        return $q->orderBy('p.id')->limit(20)->get()->map(fn ($p) => [
            'id' => (string) $p->id,
            'name' => $p->name,
            'gender' => $p->gender,
            'ageYears' => Mapper::effectiveAge($p, $ctx->today),
            'ageMonths' => Mapper::int($p->age_months),
            'dob' => $p->dob,
            'contactNo' => $p->contact_no,
            'uniqueCode' => $p->unique_code,
            'villageId' => (string) $p->village_id,
            'villageName' => $this->lk->villageName($p->village_id),
            'blockId' => (string) $p->block_id,
        ])->all();
    }

    /** A patient visible to the caller, or NOT_FOUND (never leak existence across scope). */
    public function visible(AuthContext $ctx, int $id): object
    {
        return Scope::patients($ctx)->select('p.*')->where('p.id', $id)->first() ?? throw ApiException::notFound('Patient');
    }

    public function detail(AuthContext $ctx, int $id): array
    {
        return $this->rows->detail($this->visible($ctx, $id), $ctx);
    }

    public function history(AuthContext $ctx, int $id): array
    {
        $this->visible($ctx, $id);
        $appts = DB::table('appointments')->where('patient_id', $id)->orderByDesc('appointment_date')->orderByDesc('id')->get();
        $joins = $this->lk->clinical($appts->pluck('id'));

        return $appts->map(fn ($a) => [
            'appointmentId' => (string) $a->id,
            'appointmentDate' => $a->appointment_date,
            'doctorName' => $this->lk->staffName($a->doctor_id),
            'caseStatus' => $a->case_status,
            'symptoms' => $this->lk->names('symptoms', $joins['symptoms'][$a->id] ?? []),
            'diseases' => $this->lk->names('diseases', $joins['diseases'][$a->id] ?? []),
            'medicines' => $this->lk->medicineLines($joins['prescription'][$a->id] ?? []),
            'doctorRemarks' => $a->doctor_remarks,
        ])->all();
    }

    public function opdCard(AuthContext $ctx, int $id): array
    {
        $patient = $this->detail($ctx, $id);
        $doctorId = $patient['latestCase']
            ? DB::table('appointments')->where('id', $patient['latestCase']['appointmentId'])->value('doctor_id')
            : null;
        $doctor = $doctorId ? DB::table('staff_profiles')->find($doctorId) : null;
        $p = $ctx->partner;

        return [
            'patient' => $patient,
            'doctor' => $doctor ? [
                'name' => $doctor->full_name,
                'registrationNo' => $doctor->registration_no,
                'signatureUrl' => Mapper::fileUrl($doctor->signature_image_id),
            ] : null,
            'partner' => ['name' => $p->name, 'shortName' => $p->short_name, 'logoUrl' => $p->logo_url, 'techPartnerName' => $p->tech_partner_name],
        ];
    }

    // ───────── Shared helpers ─────────

    public function villageInScope(AuthContext $ctx, string|int $villageId): object
    {
        $village = DB::table('villages')->find($villageId) ?? throw ApiException::notFound('Village');
        if (! $ctx->inScope((int) $village->id)) {
            throw ApiException::forbidden('This village is outside your area.');
        }

        return $village;
    }

    /** `{part1}-{part2}` upper-cased; members are `{codeRoot}-{memberNo}`. */
    /** Optional "Advance details" columns (CO-03 family head, CO-05 new patient). */
    public static function advance(array $b): array
    {
        return [
            'blood_group' => $b['bloodGroup'] ?? null,
            'height_cm' => $b['heightCm'] ?? null, 'weight_kg' => $b['weightKg'] ?? null,
            'category' => $b['category'] ?? null, 'is_pwd' => isset($b['isPwd']) ? (int) $b['isPwd'] : null,
            'pin_code' => $b['pinCode'] ?? null, 'address' => isset($b['address']) ? trim($b['address']) : null,
            'national_id_enc' => ! empty($b['nationalId']) ? NationalId::encrypt($b['nationalId']) : null,
            'national_id_last4' => ! empty($b['nationalId']) ? substr($b['nationalId'], -4) : null,
        ];
    }

    public static function codeRoot(string $part1, string $part2): string
    {
        return strtoupper(trim($part1).'-'.trim($part2));
    }

    /** Denormalised geography, always derived from the village row. */
    public static function geo(object $village): array
    {
        return ['village_id' => $village->id, 'block_id' => $village->block_id, 'district_id' => $village->district_id, 'state_id' => $village->state_id];
    }

    /** Age is stored either as years(+months) or as a date of birth. */
    public static function age(array $b): array
    {
        $dob = $b['dob'] ?? null;

        return [
            'age_years' => $dob ? null : ($b['ageYears'] ?? null),
            'age_months' => $dob ? null : ($b['ageMonths'] ?? null),
            'dob' => $dob,
        ];
    }
}
