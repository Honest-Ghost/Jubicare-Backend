<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\ApiException;
use App\Support\Dates;
use App\Support\Listing;
use App\Support\Mapper;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Cases (contract §5, DR-01…DR-05, CO-14). A case = an appointment with a doctor assigned. */
final class CaseService
{
    public function __construct(private readonly Lookups $lk) {}

    private function cases(AuthContext $ctx): Builder
    {
        return Scope::appointments($ctx)->whereNotNull('a.doctor_id');
    }

    /** Counsellor: assigned in scope split attended/not; doctor: own pending/attended. */
    public function summary(AuthContext $ctx): array
    {
        $row = $this->cases($ctx)->selectRaw("COUNT(*) AS total, SUM(a.case_status = 'ATTENDED') AS attended")->first();
        $total = (int) $row->total;
        $attended = (int) $row->attended;

        return $ctx->role() === 'DOCTOR'
            ? ['role' => 'DOCTOR', 'pending' => $total - $attended, 'attended' => $attended]
            : ['role' => 'COUNSELLOR', 'totalAssigned' => $total, 'attended' => $attended, 'notAttended' => $total - $attended];
    }

    public function pendingByDistrict(AuthContext $ctx): array
    {
        return $this->cases($ctx)->where('a.case_status', 'PENDING')
            ->selectRaw('a.district_id, COUNT(*) AS cnt')->groupBy('a.district_id')
            ->orderByDesc('cnt')->orderBy('a.district_id')->get()
            ->map(fn ($r) => ['districtId' => (string) $r->district_id, 'districtName' => $this->lk->districtName($r->district_id), 'count' => (int) $r->cnt])
            ->all();
    }

    public function listQuery(AuthContext $ctx, array $f): Builder
    {
        $q = $this->cases($ctx)->select('a.*')->join('patients as p', 'p.id', '=', 'a.patient_id')
            ->orderByDesc('a.appointment_date')->orderByDesc('a.id');
        foreach (['status' => 'a.case_status', 'districtId' => 'a.district_id', 'villageId' => 'a.village_id'] as $key => $col) {
            if (! empty($f[$key])) {
                $q->where($col, $f[$key]);
            }
        }
        if (! empty($f['q'])) {
            $q->where('p.name', 'like', Listing::like($f['q']));
        }

        return $q;
    }

    public function rows(Collection $rows, AuthContext $ctx): array
    {
        $patients = DB::table('patients')->whereIn('id', $rows->pluck('patient_id')->all() ?: [0])->get()->keyBy('id');
        $joins = $this->lk->clinical($rows->pluck('id'));

        return $rows->map(function ($a) use ($patients, $joins, $ctx) {
            $p = $patients[$a->patient_id];

            return [
                'id' => (string) $a->id,
                'patientId' => (string) $p->id,
                'patientName' => $p->name,
                'gender' => $p->gender,
                'ageYears' => Mapper::effectiveAge($p, $ctx->today),
                'villageName' => $this->lk->villageName($a->village_id),
                'districtName' => $this->lk->districtName($a->district_id),
                'appointmentDate' => $a->appointment_date,
                'doctorName' => $this->lk->staffName($a->doctor_id),
                'caseStatus' => $a->case_status,
                'deliveryStatus' => $a->delivery_status,
                'bpLow' => Mapper::int($a->bp_low),
                'bpHigh' => Mapper::int($a->bp_high),
                'prescriptionCount' => count($joins['prescription'][$a->id] ?? []),
            ];
        })->all();
    }

    /** Doctor: own cases only; counsellor/pharmacist: village scope; admin: partner. Else NOT_FOUND. */
    public function visible(AuthContext $ctx, int $id, bool $lock = false): object
    {
        $q = Scope::appointments($ctx)->where('a.id', $id);

        return ($lock ? $q->lockForUpdate() : $q)->first(['a.*']) ?? throw ApiException::notFound('Case');
    }

    public function detail(AuthContext $ctx, int $id): array
    {
        $a = $this->visible($ctx, $id);
        $p = DB::table('patients')->find($a->patient_id);
        $j = $this->lk->clinical([$a->id]);

        return [
            'id' => (string) $a->id,
            'appointmentDate' => $a->appointment_date,
            'caseStatus' => $a->case_status,
            'attendedAt' => Dates::iso($a->attended_at),
            'deliveryStatus' => $a->delivery_status,
            'deliveredAt' => Dates::iso($a->delivered_at),
            'patient' => [
                'id' => (string) $p->id,
                'name' => $p->name,
                'uniqueCode' => $p->unique_code,
                'gender' => $p->gender,
                'ageYears' => Mapper::effectiveAge($p, $ctx->today),
                'contactNo' => $p->contact_no,
                'heightCm' => Mapper::num($p->height_cm),
                'weightKg' => Mapper::num($p->weight_kg),
                'bloodGroup' => $p->blood_group,
                'pinCode' => $p->pin_code,
                'address' => $p->address,
                'stateName' => $this->lk->stateName($p->state_id),
                'districtName' => $this->lk->districtName($p->district_id),
                'blockName' => $this->lk->blockName($p->block_id),
                'villageName' => $this->lk->villageName($p->village_id),
            ],
            'counsellorName' => $this->lk->staffName($a->counsellor_id) ?? '',
            'doctorId' => Mapper::idOrNull($a->doctor_id),
            'doctorName' => $this->lk->staffName($a->doctor_id),
            'pharmacistName' => $this->lk->staffName($a->pharmacist_id),
            'vitals' => Mapper::vitals($a),
            'symptoms' => $this->lk->options('symptoms', $j['symptoms'][$a->id] ?? []),
            'diseases' => $this->lk->options('diseases', $j['diseases'][$a->id] ?? []),
            'prescription' => $this->lk->medicineLines($j['prescription'][$a->id] ?? [], 'medicineName'),
            'doctorRemarks' => $a->doctor_remarks,
            'patientRemarks' => $a->patient_remarks,
            'feeType' => $a->fee_type,
            'paidAmount' => Mapper::int($a->paid_amount),
            'takingMedication' => Mapper::bool($a->taking_medication),
            'sendPrescription' => (bool) $a->send_prescription,
        ];
    }

    /**
     * Submit (own, PENDING case only) records vitals, diseases (≥1), prescription and remarks in one
     * transaction; sets ATTENDED + attendedAt and delivery PENDING (≥1 line) or NOT_REQUIRED.
     * A repeated submit returns INVALID_STATE and never double-applies.
     */
    public function submit(AuthContext $ctx, int $id, array $b): array
    {
        $doctor = $ctx->requireStaff();
        DB::transaction(function () use ($ctx, $id, $b, $doctor) {
            $a = $this->visible($ctx, $id, lock: true);
            if ((int) $a->doctor_id !== (int) $doctor->id) {
                throw ApiException::invalidState('This case is not assigned to you.');
            }
            if ($a->case_status === 'ATTENDED') {
                throw ApiException::invalidState('This case has already been submitted.');
            }
            $diseases = array_values(array_unique(array_map('intval', $b['diseaseIds'])));
            DB::table('appointment_diseases')->insert(array_map(fn ($d) => ['appointment_id' => $id, 'disease_id' => $d], $diseases));
            if ($b['prescription']) {
                DB::table('prescription_items')->insert(array_map(fn ($l) => [
                    'appointment_id' => $id, 'medicine_id' => (int) $l['medicineId'], 'quantity' => $l['quantity'],
                ], $b['prescription']));
            }
            $now = Dates::nowDb();
            DB::table('appointments')->where('id', $id)->update([
                'case_status' => 'ATTENDED',
                'attended_at' => $now,
                'doctor_remarks' => isset($b['doctorRemarks']) ? trim($b['doctorRemarks']) : null,
                'delivery_status' => $b['prescription'] ? 'PENDING' : 'NOT_REQUIRED',
                'updated_at' => $now,
            ] + Mapper::vitalsColumns($b['vitals'] ?? null));
        });

        return $this->detail($ctx, $id);
    }
}
