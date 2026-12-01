<?php

namespace App\Http\Requests;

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
