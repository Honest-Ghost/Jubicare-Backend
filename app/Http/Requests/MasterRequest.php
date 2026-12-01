<?php

namespace App\Http\Requests;

/** POST/PATCH /master/:entity — the direct parent id is required on create only. */
class MasterRequest extends ApiRequest
{
    private const PARENT = ['districts' => 'stateId', 'blocks' => 'districtId', 'villages' => 'blockId'];

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $rules = ['name' => [$creating ? 'required' : 'sometimes', 'string', 'max:255', 'not_regex:/^\s*$/']];
        $parent = self::PARENT[$this->route('entity')] ?? null;
        if ($parent) {
            $rules[$parent] = [$creating ? 'required' : 'sometimes', ...Rules::ID];
        }

        return $rules;
    }
}
