<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Auth\ScopeResolver;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Staff summaries (AD-07/AD-10/AD-13), their patients and the doctor assignment dropdown. */
final class StaffInsightsService
{
    public function __construct(
        private readonly Lookups $lk,
        private readonly StaffService $staff,
    ) {}

    /** A staff member's appointments — doctor: assigned; counsellor: booked by them; pharmacist: in their villages. */
    private function appointmentsOf(object $s): Builder
    {
        $q = DB::table('appointments')->where('partner_id', $s->partner_id);

        return match ($s->role) {
            'DOCTOR' => $q->where('doctor_id', $s->id),
            'COUNSELLOR' => $q->where('counsellor_id', $s->id),
            default => $q->whereIn('village_id', ScopeResolver::villageIds($s) ?: [0]),
        };
    }

    /** Pending = assigned cases not yet attended (pharmacist: deliveries pending). */
    private function pending(Builder $q, object $s): Builder
    {
        return $s->role === 'PHARMACIST'
            ? $q->where('delivery_status', 'PENDING')
            : $q->whereNotNull('doctor_id')->where('case_status', 'PENDING');
    }

    public function summary(AuthContext $ctx, string $slug, int $id): array
    {
        $s = $this->staff->find($ctx, $slug, $id);
        $profile = $this->staff->detail($ctx, $s);

        return [
            'profile' => $profile,
            'totalAppointments' => $this->appointmentsOf($s)->count(),
            'pendingCases' => $this->pending($this->appointmentsOf($s), $s)->count(),
            'todayCases' => $this->appointmentsOf($s)->where('appointment_date', $ctx->today)->count(),
            'lastSyncedAt' => $profile['lastSyncedAt'],
        ];
    }

    /**
     * Pending view: one row per pending case. Otherwise one row per patient with their latest
     * appointment (counsellor: patients they registered). Newest first.
     */
    public function patients(AuthContext $ctx, string $slug, int $id, array $f): array
    {
        $s = $this->staff->find($ctx, $slug, $id);
        $pending = ($f['pending'] ?? null) === 'true';
        $appts = ($pending ? $this->pending($this->appointmentsOf($s), $s) : $this->appointmentsOf($s))
            ->orderByDesc('appointment_date')->orderByDesc('id')->get();

        if ($pending) {
            $pairs = $appts->map(fn ($a) => [$a->patient_id, $a])->all();
        } else {
            $latest = [];
            foreach ($appts as $a) {
                $latest[$a->patient_id] ??= $a;
            }
            $ids = $s->role === 'COUNSELLOR'
                ? DB::table('patients')->where('registered_by', $s->id)->pluck('id')->all()
                : array_keys($latest);
            $pairs = array_map(fn ($pid) => [$pid, $latest[$pid] ?? null], $ids);
        }

        $patientRows = DB::table('patients')->whereIn('id', array_unique(array_column($pairs, 0)) ?: [0])->get()->keyBy('id');
        $joins = $this->lk->clinical(array_filter(array_map(fn ($p) => $p[1]->id ?? null, $pairs)));
        $rows = [];
        foreach ($pairs as [$pid, $a]) {
            $p = $patientRows[$pid] ?? null;
            if (! $p || ! $this->matches($p, $f)) {
                continue;
            }
            $rows[] = [
                'sortKey' => $a->appointment_date ?? substr($p->created_at, 0, 10),
                'patientId' => (string) $p->id,
                'appointmentId' => $a ? (string) $a->id : null,
                'name' => $p->name,
                'uniqueCode' => $p->unique_code,
                'contactNo' => $p->contact_no,
                'location' => $this->lk->villageName($p->village_id).', '.$this->lk->blockName($p->block_id),
                'stateName' => $this->lk->stateName($p->state_id),
                'districtName' => $this->lk->districtName($p->district_id),
                'registrationDate' => substr($p->created_at, 0, 10),
                'symptoms' => $a ? $this->lk->names('symptoms', $joins['symptoms'][$a->id] ?? []) : [],
                'diseases' => $a ? $this->lk->names('diseases', $joins['diseases'][$a->id] ?? []) : [],
                'bp' => $a && $a->bp_high && $a->bp_low ? "{$a->bp_high}/{$a->bp_low}" : null,
            ];
        }
        usort($rows, fn ($x, $y) => strcmp($y['sortKey'], $x['sortKey']));

        return array_map(function ($r) {
            unset($r['sortKey']);

            return $r;
        }, $rows);
    }

    /** The assignment dropdown lists ACTIVE doctors whose scope overlaps the caller's villages. */
    public function doctorOptions(AuthContext $ctx): array
    {
        $doctors = DB::table('staff_profiles')->where('partner_id', $ctx->partnerId())
            ->where('role', 'DOCTOR')->where('status', 'ACTIVE')->orderBy('full_name')->orderBy('id')->get();

        return $doctors
            ->filter(fn ($d) => $ctx->villageIds === null || array_intersect(ScopeResolver::villageIds($d), $ctx->villageIds) !== [])
            ->map(fn ($d) => ['id' => (string) $d->id, 'name' => $d->full_name, 'registrationNo' => $d->registration_no])
            ->values()->all();
    }

    private function matches(object $p, array $f): bool
    {
        $q = isset($f['q']) ? mb_strtolower(trim($f['q'])) : '';

        return (empty($f['stateId']) || (int) $p->state_id === (int) $f['stateId'])
            && (empty($f['districtId']) || (int) $p->district_id === (int) $f['districtId'])
            && ($q === '' || collect([$p->name, $p->contact_no, $p->unique_code])
                ->contains(fn ($v) => $v !== null && str_contains(mb_strtolower($v), $q)));
    }
}
