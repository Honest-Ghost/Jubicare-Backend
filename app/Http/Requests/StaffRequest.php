<?php

namespace App\Http\Requests;

/** POST /staff/:role (create: profile + credentials) and PATCH /staff/:role/:id (partial profile). */
class StaffRequest extends ApiRequest
{
    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $req = $creating ? 'required' : 'sometimes';
        $rules = [
            'partnerId' => ['sometimes', 'nullable', ...Rules::ID], // ignored: partner comes from the token
            'fullName' => [$req, 'string', 'max:200', 'not_regex:/^\s*$/'],
            'contactNo' => [$req, ...Rules::MOBILE],
            'registrationNo' => ['sometimes', 'nullable', 'string', 'max:100'],
            'applicable' => ['sometimes', 'in:BOTH,WEB,MOBILE'],
            'stateId' => [$req, ...Rules::ID, 'exists:states,id'],
            'districtId' => [$req, ...Rules::ID, 'exists:districts,id'],
            'blockId' => ['sometimes', 'nullable', ...Rules::ID, 'exists:blocks,id'],
            'villageId' => ['sometimes', 'nullable', ...Rules::ID, 'exists:villages,id'],
            'degree' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'status' => ['sometimes', 'in:ACTIVE,INACTIVE'],
            'profileImageId' => ['sometimes', 'nullable', ...Rules::ID],
            'signatureImageId' => ['sometimes', 'nullable', ...Rules::ID],
            'blockAccessIds' => ['sometimes', 'nullable', 'array'],
            'blockAccessIds.*' => [...Rules::ID, 'exists:blocks,id'],
            'villageAccessIds' => ['sometimes', 'nullable', 'array'],
            'villageAccessIds.*' => [...Rules::ID, 'exists:villages,id'],
        ];
        if ($creating) {
            $rules['username'] = ['required', 'string', 'regex:/^[A-Za-z0-9._-]{3,100}$/'];
            $rules['password'] = ['required', 'string', 'min:8', 'max:200'];
        }

        return $rules;
    }

    /** Drop the ignored partnerId so it can never reach a query. */
    public function payload(): array
    {
        $data = $this->validated();
        unset($data['partnerId']);

        return $data;
    }
}
