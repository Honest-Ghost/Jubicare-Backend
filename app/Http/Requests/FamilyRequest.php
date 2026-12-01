<?php

namespace App\Http\Requests;

use App\Services\Options;

/** POST /families (CO-03): family + head of household with optional advance details. */
class FamilyRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'headName' => ['required', 'string', 'max:200', 'not_regex:/^\s*$/'],
            'gender' => ['required', 'in:MALE,FEMALE,OTHER'],
            ...Rules::ageOrDob(),
            'employment' => ['required', 'in:'.implode(',', array_keys(Options::EMPLOYMENT))],
            'income' => ['required', 'in:'.implode(',', array_keys(Options::INCOME))],
            'contactNo' => ['required', ...Rules::MOBILE],
            'codePart1' => ['required', ...Rules::CODE_PART],
            'codePart2' => ['required', ...Rules::CODE_PART],
            'memberNo' => ['sometimes', 'integer', 'in:1'],
            'totalMembers' => ['required', ...Rules::int(1, 50)],
            'stateId' => ['required', ...Rules::ID],
            'districtId' => ['required', ...Rules::ID],
            'blockId' => ['required', ...Rules::ID],
            'villageId' => ['required', ...Rules::ID],
            'nationalId' => ['nullable', 'string', 'regex:/^\d{12}$/'],
            'heightCm' => ['nullable', ...Rules::decimal(30, 250)],
            'weightKg' => ['nullable', ...Rules::decimal(1, 300)],
            'bloodGroup' => ['nullable', 'in:'.implode(',', Options::BLOOD_GROUPS)],
            'category' => ['nullable', 'in:'.implode(',', array_keys(Options::CATEGORIES))],
            'isPwd' => ['nullable', Rules::bool()],
            'pinCode' => ['nullable', 'string', 'regex:/^\d{6}$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function extraChecks(): array
    {
        return $this->input('ageYears') === null && $this->input('dob') === null
            ? ['ageYears' => 'Enter the age or the date of birth'] : [];
    }
}
