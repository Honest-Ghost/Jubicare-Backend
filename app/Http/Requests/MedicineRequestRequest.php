<?php

namespace App\Http\Requests;

/** POST /medicine-requests (PH-05). */
class MedicineRequestRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['array'],
            'items.*.medicineId' => ['required', ...Rules::ID, 'exists:medicines,id'],
            'items.*.quantity' => ['required', ...Rules::int(1, 999)],
        ];
    }

    protected function extraChecks(): array
    {
        $ids = array_column((array) $this->input('items', []), 'medicineId');

        return count($ids) !== count(array_unique($ids)) ? ['items' => 'Each medicine can only be requested once'] : [];
    }
}
