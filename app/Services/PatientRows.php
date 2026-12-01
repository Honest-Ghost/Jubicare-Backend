<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\Dates;
use App\Support\Mapper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Patient-shaped DTOs shared by every list and detail (one "latest case" join, DRY).
 * The latest case of a patient is the appointment with the greatest (date, id).
 */
final class PatientRows
{
    public function __construct(private readonly Lookups $lk) {}

    /** @return array<int, object> patientId => latest appointment row */
    public function latestAppointments(iterable $patientIds): array
    {
        $ids = array_values(array_unique(array_map('intval', is_array($patientIds) ? $patientIds : iterator_to_array($patientIds))));
        $latest = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $rows = DB::table('appointments')->whereIn('patient_id', $chunk)
                ->orderByDesc('appointment_date')->orderByDesc('id')->get();
            foreach ($rows as $a) {
                $latest[$a->patient_id] ??= $a;
            }
        }

        return $latest;
    }

    /** AD-02 / CO-04 / DR-03 row for a batch of patient rows. */
    public function rows(Collection $patients, AuthContext $ctx): array
    {
        $latest = $this->latestAppointments($patients->pluck('id'));
        $joins = $this->lk->clinical(array_map(fn ($a) => $a->id, $latest));

        return $patients->map(function ($p) use ($latest, $joins, $ctx) {
            $a = $latest[$p->id] ?? null;
            $aid = $a->id ?? 0;

            return [
                'id' => (string) $p->id,
                'displayId' => Mapper::patientDisplayId($p->id, $ctx->partner->short_name),
                'uniqueCode' => $p->unique_code,
                'name' => $p->name,
                'ageYears' => Mapper::effectiveAge($p, $ctx->today),
                'gender' => $p->gender,
                'contactNo' => $p->contact_no,
                'villageName' => $this->lk->villageName($p->village_id),
                'blockName' => $this->lk->blockName($p->block_id),
                'districtName' => $this->lk->districtName($p->district_id),
                'stateName' => $this->lk->stateName($p->state_id),
                'latestAppointmentDate' => $a->appointment_date ?? null,
                'symptoms' => $this->lk->names('symptoms', $joins['symptoms'][$aid] ?? []),
                'diseases' => $this->lk->names('diseases', $joins['diseases'][$aid] ?? []),
                'medicines' => array_column($this->lk->medicineLines($joins['prescription'][$aid] ?? []), 'name'),
                'addedBy' => $this->lk->staffName($p->registered_by) ?? '',
                'createdAt' => Dates::iso($p->created_at),
            ];
        })->all();
    }

    public function latestCase(object $a): array
    {
        $joins = $this->lk->clinical([$a->id]);

        return [
            'appointmentId' => (string) $a->id,
            'appointmentDate' => $a->appointment_date,
            'counsellorName' => $this->lk->staffName($a->counsellor_id) ?? '',
            'doctorName' => $this->lk->staffName($a->doctor_id),
            'pharmacistName' => $this->lk->staffName($a->pharmacist_id),
            'symptoms' => $this->lk->options('symptoms', $joins['symptoms'][$a->id] ?? []),
            'diseases' => $this->lk->options('diseases', $joins['diseases'][$a->id] ?? []),
            'medicines' => $this->lk->medicineLines($joins['prescription'][$a->id] ?? []),
            'vitals' => Mapper::vitals($a),
            'caseStatus' => $a->case_status,
            'deliveryStatus' => $a->delivery_status,
            'doctorRemarks' => $a->doctor_remarks,
        ];
    }

    public function detail(object $p, AuthContext $ctx): array
    {
        $a = $this->latestAppointments([$p->id])[$p->id] ?? null;

        return [
            'id' => (string) $p->id,
            'displayId' => Mapper::patientDisplayId($p->id, $ctx->partner->short_name),
            'uniqueCode' => $p->unique_code,
            'name' => $p->name,
            'gender' => $p->gender,
            'ageYears' => Mapper::effectiveAge($p, $ctx->today),
            'ageMonths' => Mapper::int($p->age_months),
            'dob' => $p->dob,
            'contactNo' => $p->contact_no,
            'bloodGroup' => $p->blood_group,
            'heightCm' => Mapper::num($p->height_cm),
            'weightKg' => Mapper::num($p->weight_kg),
            'category' => $p->category,
            'isPwd' => Mapper::bool($p->is_pwd),
            'pinCode' => $p->pin_code,
            'address' => $p->address,
            'villageId' => (string) $p->village_id,
            'villageName' => $this->lk->villageName($p->village_id),
            'blockId' => (string) $p->block_id,
            'blockName' => $this->lk->blockName($p->block_id),
            'districtId' => (string) $p->district_id,
            'districtName' => $this->lk->districtName($p->district_id),
            'stateId' => (string) $p->state_id,
            'stateName' => $this->lk->stateName($p->state_id),
            'registeredByName' => $this->lk->staffName($p->registered_by) ?? '',
            'createdAt' => Dates::iso($p->created_at),
            'latestCase' => $a ? $this->latestCase($a) : null,
        ];
    }
}
