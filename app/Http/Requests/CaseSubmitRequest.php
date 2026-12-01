<?php

namespace App\Http\Requests;

/** POST /cases/:id/submit (DR-04). */
class CaseSubmitRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            ...Rules::vitals(),
            'diseaseIds' => ['required', 'array', 'min:1'],
            'diseaseIds.*' => [...Rules::ID, 'exists:diseases,id'],
            'prescription' => ['present', 'array'],
            'prescription.*' => ['array'],
            'prescription.*.medicineId' => ['required', ...Rules::ID, 'exists:medicines,id'],
            'prescription.*.quantity' => ['required', ...Rules::int(1, 999)],
            'doctorRemarks' => ['nullable', 'string', 'max:2000'],
            'noMedicineConfirmed' => ['sometimes', Rules::bool()],
        ];
    }

    protected function extraChecks(): array
    {
        $issues = Rules::bpCheck($this->input('vitals'));
        $lines = (array) $this->input('prescription', []);
        $ids = array_column($lines, 'medicineId');
        if (count($ids) !== count(array_unique($ids))) {
            $issues['prescription'] = 'Each medicine can only be prescribed once';
        } elseif ($lines === [] && $this->input('noMedicineConfirmed') !== true) {
            $issues['prescription'] = 'Add at least one medicine or confirm that no medicine is required';
        }

        return $issues;
    }
}
