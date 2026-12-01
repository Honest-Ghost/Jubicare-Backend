<?php

namespace App\Http\Requests;

class AssignDoctorRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['doctorId' => ['required', ...Rules::ID]];
    }
}
