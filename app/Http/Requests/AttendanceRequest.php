<?php

namespace App\Http\Requests;

/** PUT /attendance/today (CO-07). */
class AttendanceRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'doctorPresent' => ['required', Rules::bool()],
            'pharmacistPresent' => ['required', Rules::bool()],
            'driverPresent' => ['required', Rules::bool()],
            'districtId' => ['required', ...Rules::ID],
            'villageId' => ['required', ...Rules::ID],
            'totalCollection' => ['required', ...Rules::decimal(0, 10000000)],
            'mmuStartKm' => ['required', ...Rules::decimal(0, 9999999)],
            'mmuEndKm' => ['required', ...Rules::decimal(0, 9999999)],
            'photoIds' => ['required', 'array', 'min:1', 'max:3'],
            'photoIds.*' => Rules::ID,
        ];
    }

    protected function extraChecks(): array
    {
        $issues = [];
        if (! $this->input('doctorPresent') && ! $this->input('pharmacistPresent') && ! $this->input('driverPresent')) {
            $issues['doctorPresent'] = 'Mark at least one person present';
        }
        if (is_numeric($this->input('mmuEndKm')) && is_numeric($this->input('mmuStartKm')) && $this->input('mmuEndKm') < $this->input('mmuStartKm')) {
            $issues['mmuEndKm'] = 'Ending km must be greater than or equal to starting km';
        }

        return $issues;
    }
}
