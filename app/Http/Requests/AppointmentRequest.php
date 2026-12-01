<?php

namespace App\Http\Requests;

use App\Services\Options;

/** POST /appointments (CO-05/CO-06): existing patient id OR a new patient. */
class AppointmentRequest extends ApiRequest
{
    public function rules(): array
    {
        $existing = $this->has('patient.existingPatientId');
        $patient = $existing
            ? ['patient.existingPatientId' => ['required', ...Rules::ID]]
            : [
                'patient.name' => ['required', 'string', 'max:200', 'not_regex:/^\s*$/'],
                'patient.gender' => ['required', 'in:MALE,FEMALE,OTHER'],
                ...Rules::ageOrDob('patient.'),
                'patient.contactNo' => ['nullable', ...Rules::MOBILE],
                'patient.codePart1' => ['nullable', ...Rules::CODE_PART],
                'patient.codePart2' => ['nullable', ...Rules::CODE_PART],
                'patient.memberNo' => ['nullable', ...Rules::int(1, 50)],
                'patient.blockId' => ['required', ...Rules::ID],
                'patient.villageId' => ['required', ...Rules::ID],
                // Optional "Advance details" (old-app parity, same rules as the family head).
                'patient.nationalId' => ['nullable', 'string', 'regex:/^\d{12}$/'],
                'patient.heightCm' => ['nullable', ...Rules::decimal(30, 250)],
                'patient.weightKg' => ['nullable', ...Rules::decimal(1, 300)],
                'patient.bloodGroup' => ['nullable', 'in:'.implode(',', Options::BLOOD_GROUPS)],
                'patient.category' => ['nullable', 'in:'.implode(',', array_keys(Options::CATEGORIES))],
                'patient.isPwd' => ['nullable', Rules::bool()],
                'patient.pinCode' => ['nullable', 'string', 'regex:/^\d{6}$/'],
                'patient.address' => ['nullable', 'string', 'max:500'],
            ];

        return [
            'patient' => ['required', 'array'],
            ...$patient,
            'symptomIds' => ['sometimes', 'array'],
            'symptomIds.*' => [...Rules::ID, 'exists:symptoms,id'],
            ...Rules::vitals(),
            'sendPrescription' => ['sometimes', Rules::bool()],
            'appointmentDate' => ['required', ...Rules::DATE],
            'takingMedication' => ['nullable', Rules::bool()],
            'feeType' => ['required', 'in:PAID,FREE'],
            'paidAmount' => ['nullable', ...Rules::int(0, 100000)],
            'doctorId' => ['nullable', ...Rules::ID],
            'previousPrescriptionId' => ['nullable', ...Rules::ID],
            'patientRemarks' => ['nullable', 'string', 'max:1000'],
            'pregnancy' => ['nullable', 'array'],
            'pregnancy.trimester' => ['required_with:pregnancy', 'in:'.implode(',', array_keys(Options::TRIMESTERS))],
            'pregnancy.lmpDate' => ['nullable', ...Rules::DATE, 'before_or_equal:today'],
        ];
    }

    protected function extraChecks(): array
    {
        $issues = Rules::bpCheck($this->input('vitals'));
        if ($this->input('feeType') === 'PAID' && $this->input('paidAmount') === null) {
            $issues['paidAmount'] = 'Paid amount is required when fees are paid';
        }
        $p = (array) $this->input('patient', []);
        if (! isset($p['existingPatientId'])) {
            if (($p['ageYears'] ?? null) === null && ($p['dob'] ?? null) === null) {
                $issues['patient.ageYears'] = 'Enter the age or the date of birth';
            }
            if (empty($p['contactNo']) && ! (! empty($p['codePart1']) && ! empty($p['codePart2']) && ! empty($p['memberNo']))) {
                $issues['patient.contactNo'] = 'Please fill either contact number or unique code';
            }
        }

        return $issues;
    }
}
