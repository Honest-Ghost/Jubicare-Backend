<?php

namespace App\Http\Requests;

class TransitionRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['to' => ['required', 'in:REQUESTED,DISPATCHED,DELIVERED']];
    }
}
