<?php

namespace App\Http\Requests;

class ResetPasswordRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['newPassword' => ['required', 'string', 'min:8', 'max:200']];
    }
}
