<?php

namespace App\Http\Requests;

use App\Services\Options;

/**
 * POST /medicine-requests (PH-05 requisition). Each line names a master medicine (medicineId) or,
 * for one that is not in the list, a free-text medicineName — exactly one of the two — plus the
 * dosage form, dosage (mg) and quantity.
 */
class MedicineRequestRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['array'],
            'items.*.medicineId' => ['nullable', ...Rules::ID, 'exists:medicines,id'],
            'items.*.medicineName' => ['nullable', 'string', 'min:2', 'max:100'],
            'items.*.dosageForm' => ['required', 'string', 'in:'.implode(',', array_keys(Options::DOSAGE_FORMS))],
            'items.*.dosageMg' => ['required', ...Rules::decimal(0.01, 100000)],
            'items.*.quantity' => ['required', ...Rules::int(1, 999)],
        ];
    }

    protected function extraChecks(): array
    {
        $errors = [];
        $keys = [];
        foreach ((array) $this->input('items', []) as $i => $item) {
            $id = $item['medicineId'] ?? null;
            $name = trim((string) ($item['medicineName'] ?? ''));
            if (($id === null || $id === '') === ($name === '')) {
                $errors["items.{$i}.medicineId"] = 'Select a medicine or type its name';

                continue;
            }
            $keys[] = ($id !== null && $id !== '' ? "id:{$id}" : 'name:'.mb_strtolower($name))
                .'|'.($item['dosageForm'] ?? '').'|'.(is_numeric($item['dosageMg'] ?? null) ? (float) $item['dosageMg'] : '');
        }
        if (count($keys) !== count(array_unique($keys))) {
            $errors['items'] = 'Each medicine can only be requested once';
        }

        return $errors;
    }
}
