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

/** Appointments (contract §5, CO-05/CO-06): booking, list, status counts and doctor assignment. */
final class AppointmentService
{
    public function __construct(private readonly Lookups $lk, private readonly PatientService $patients) {}

    /** AppointmentRow DTOs for a batch of appointment rows. */
    public function dtos(Collection $rows, AuthContext $ctx): array
    {
        $patients = DB::table('patients')->whereIn('id', $rows->pluck('patient_id')->all() ?: [0])->get()->keyBy('id');
        $joins = $this->lk->clinical($rows->pluck('id'));

        return $rows->map(function ($a) use ($patients, $joins, $ctx) {
            $p = $patients[$a->patient_id];

            return [
                'id' => (string) $a->id,
                'patientId' => (string) $a->patient_id,
                'patientName' => $p->name,
                'gender' => $p->gender,
                'ageYears' => Mapper::effectiveAge($p, $ctx->today),
                'contactNo' => $p->contact_no,
                'uniqueCode' => $p->unique_code,
                'villageName' => $this->lk->villageName($a->village_id),
                'appointmentDate' => $a->appointment_date,
                'doctorId' => Mapper::idOrNull($a->doctor_id),
                'doctorName' => $this->lk->staffName($a->doctor_id),
                'assignment' => $a->doctor_id === null ? 'NOT_ASSIGNED' : 'ASSIGNED',
                'caseStatus' => $a->case_status,
                'deliveryStatus' => $a->delivery_status,
                'symptoms' => $this->lk->names('symptoms', $joins['symptoms'][$a->id] ?? []),
            ];
        })->all();
    }

    public function listQuery(AuthContext $ctx, array $f): Builder
    {
        $q = Scope::appointments($ctx)->select('a.*')->join('patients as p', 'p.id', '=', 'a.patient_id')
            ->orderByDesc('a.appointment_date')->orderByDesc('a.id');
        if (($f['assignment'] ?? null) === 'ASSIGNED') {
            $q->whereNotNull('a.doctor_id');
        } elseif (($f['assignment'] ?? null) === 'NOT_ASSIGNED') {
            $q->whereNull('a.doctor_id');
        }
        if (! empty($f['villageId'])) {
            $q->where('a.village_id', $f['villageId']);
        }
        if (! empty($f['fromDate'])) {
            $q->where('a.appointment_date', '>=', $f['fromDate']);
        }
        if (! empty($f['toDate'])) {
            $q->where('a.appointment_date', '<=', $f['toDate']);
        }
        if (! empty($f['code'])) {
            $q->where('p.unique_code', strtoupper(trim($f['code'])));
        }
        if (! empty($f['q'])) {
            $like = Listing::like($f['q']);
            $q->where(fn ($w) => $w->where('p.name', 'like', $like)->orWhere('p.contact_no', 'like', $like));
        }

        return $q;
    }

    public function statusSummary(AuthContext $ctx): array
    {
        $row = Scope::appointments($ctx)->selectRaw('COUNT(*) AS total, SUM(a.doctor_id IS NOT NULL) AS assigned')->first();
        $assigned = (int) $row->assigned;

        return ['assigned' => $assigned, 'notAssigned' => (int) $row->total - $assigned];
    }

    /**
     * Booking creates an appointment in the patient's geography. With a doctor it starts ASSIGNED +
     * PENDING; without one it is NOT_ASSIGNED. Delivery starts NONE; paid amount kept only when PAID.
     */
    public function create(AuthContext $ctx, array $b): array
    {
        $counsellor = $ctx->requireStaff();

        $id = DB::transaction(function () use ($ctx, $b, $counsellor) {
            $patient = $this->resolvePatient($ctx, $b['patient']);
            if (! empty($b['doctorId'])) {
                $this->assertAssignableDoctor($ctx, (int) $b['doctorId'], (int) $patient->village_id);
            }
            if (! empty($b['previousPrescriptionId'])) {
                $this->assertOwnAttachment($ctx, $b['previousPrescriptionId'], 'previousPrescriptionId');
            }
            $now = Dates::nowDb();
            $id = DB::table('appointments')->insertGetId([
                'partner_id' => $ctx->partnerId(), 'patient_id' => $patient->id,
                'village_id' => $patient->village_id, 'block_id' => $patient->block_id,
                'district_id' => $patient->district_id, 'state_id' => $patient->state_id,
                'appointment_date' => $b['appointmentDate'], 'counsellor_id' => $counsellor->id,
                'doctor_id' => $b['doctorId'] ?? null,
                'send_prescription' => (int) ($b['sendPrescription'] ?? false),
                'taking_medication' => isset($b['takingMedication']) ? (int) $b['takingMedication'] : null,
                'fee_type' => $b['feeType'],
                'paid_amount' => $b['feeType'] === 'PAID' ? ($b['paidAmount'] ?? null) : null,
                'previous_prescription_id' => $b['previousPrescriptionId'] ?? null,
                'patient_remarks' => isset($b['patientRemarks']) ? trim($b['patientRemarks']) : null,
                'case_status' => 'PENDING', 'delivery_status' => 'NONE',
                'created_at' => $now, 'updated_at' => $now,
            ] + Mapper::vitalsColumns($b['vitals'] ?? null));
            if (! empty($b['pregnancy'])) {
                $this->markPregnant($ctx, $patient, $b['pregnancy']);
            }
            $symptoms = array_values(array_unique(array_map('intval', $b['symptomIds'] ?? [])));
            if ($symptoms) {
                DB::table('appointment_symptoms')->insert(array_map(fn ($s) => ['appointment_id' => $id, 'symptom_id' => $s], $symptoms));
            }

            return $id;
        });
        $row = DB::table('appointments')->where('id', $id)->get();

        return ['appointment' => $this->dtos($row, $ctx)[0], 'patientId' => (string) $row[0]->patient_id];
    }

    public function assign(AuthContext $ctx, int $id, int $doctorId): array
    {
        DB::transaction(function () use ($ctx, $id, $doctorId) {
            $appt = Scope::appointments($ctx)->where('a.id', $id)->lockForUpdate()->first(['a.*'])
                ?? throw ApiException::notFound('Appointment');
            if ($appt->case_status === 'ATTENDED') {
                throw ApiException::invalidState('This case has already been attended and can no longer be reassigned.');
            }
            $this->assertAssignableDoctor($ctx, $doctorId, (int) $appt->village_id);
            if ((int) $appt->doctor_id === $doctorId) {
                throw ApiException::conflict('This doctor is already assigned');
            }
            DB::table('appointments')->where('id', $id)->update(['doctor_id' => $doctorId, 'updated_at' => Dates::nowDb()]);
        });

        return $this->dtos(DB::table('appointments')->where('id', $id)->get(), $ctx)[0];
    }

    /** Existing patient by id, an existing member by unique code, or a new patient. */
    private function resolvePatient(AuthContext $ctx, array $input): object
    {
        if (isset($input['existingPatientId'])) {
            return $this->patients->visible($ctx, (int) $input['existingPatientId']);
        }
        $village = $this->patients->villageInScope($ctx, $input['villageId']);
        $code = ! empty($input['codePart1']) && ! empty($input['codePart2']) && ! empty($input['memberNo'])
            ? PatientService::codeRoot($input['codePart1'], $input['codePart2']).'-'.(int) $input['memberNo']
            : null;
        if ($code) {
            $existing = DB::table('patients')->where('partner_id', $ctx->partnerId())->where('unique_code', $code)->first();
            if ($existing) {
                // Same rule as every other read: a patient outside the caller's scope does not exist for them.
                if (! $ctx->inScope((int) $existing->village_id)) {
                    throw ApiException::notFound('Patient');
                }

                return $existing;
            }
        }
        $familyId = $code
            ? DB::table('families')->where('partner_id', $ctx->partnerId())->where('code_root', preg_replace('/-\d+$/', '', $code))->value('id')
            : null;
        $now = Dates::nowDb();
        $id = DB::table('patients')->insertGetId([
            'partner_id' => $ctx->partnerId(), 'family_id' => $familyId,
            'member_no' => $code ? (int) $input['memberNo'] : null, 'unique_code' => $code,
            'name' => trim($input['name']), 'gender' => $input['gender'],
            'contact_no' => $input['contactNo'] ?? null,
            'registered_by' => $ctx->requireStaff()->id, 'created_at' => $now, 'updated_at' => $now,
        ] + PatientService::advance($input) + PatientService::age($input) + PatientService::geo($village));

        return DB::table('patients')->find($id);
    }

    /**
     * "Is patient pregnant?" (old-app parity): opens or refreshes the maternal-health record that
     * feeds the admin Pregnant Women list (AD-16). Female patients only.
     */
    private function markPregnant(AuthContext $ctx, object $patient, array $pregnancy): void
    {
        if ($patient->gender !== 'FEMALE') {
            throw ApiException::validation('pregnancy', 'Only a female patient can be marked pregnant');
        }
        DB::table('pregnant_records')->upsert(
            [[
                'partner_id' => $ctx->partnerId(), 'patient_id' => $patient->id,
                'trimester' => $pregnancy['trimester'], 'lmp_date' => $pregnancy['lmpDate'] ?? null,
                'is_active' => 1, 'created_at' => Dates::nowDb(),
            ]],
            ['patient_id'],
            ['trimester', 'lmp_date', 'is_active'],
        );
    }

    /** A doctor can be assigned only if ACTIVE and their scope covers the appointment's village. */
    private function assertAssignableDoctor(AuthContext $ctx, int $doctorId, int $villageId): void
    {
        $doctor = DB::table('staff_profiles')->where('id', $doctorId)->where('role', 'DOCTOR')
            ->where('partner_id', $ctx->partnerId())->where('status', 'ACTIVE')->first();
        if (! $doctor) {
            throw ApiException::validation('doctorId', 'Select an active doctor');
        }
        if (! in_array($villageId, ScopeResolver::villageIds($doctor), true)) {
            throw ApiException::validation('doctorId', "This doctor does not cover the patient's village");
        }
    }

    private function assertOwnAttachment(AuthContext $ctx, string $id, string $field): void
    {
        $ok = DB::table('attachments')->where('id', $id)->where('partner_id', $ctx->partnerId())
            ->where('uploaded_by', $ctx->user->id)->exists();
        if (! $ok) {
            throw ApiException::validation($field, 'The file could not be found. Please upload it again.');
        }
    }
}
