<?php

namespace App\Http\Requests;

class DeviceReportRequest extends ApiRequest
{
    public function rules(): array
    {
        $status = ['required', 'in:WORKING,NOT_WORKING,NA,PURCHASE_REQUESTED'];

        return ['bpMachine' => $status, 'sugarMachine' => $status, 'hemoglobinMachine' => $status, 'weightMachine' => $status];
    }
}
