<?php

namespace App\Http\Requests;

class StockRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['quantity' => ['required', ...Rules::int(0, 1000000)]];
    }
}
