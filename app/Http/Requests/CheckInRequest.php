<?php

namespace App\Http\Requests;

/** POST /checkins ("My Attendance"): selfie required, GPS tag optional (permission may be denied). */
class CheckInRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'photoId' => ['required', ...Rules::ID],
            'latitude' => ['nullable', ...Rules::decimal(-90, 90)],
            'longitude' => ['nullable', ...Rules::decimal(-180, 180)],
        ];
    }

    protected function extraChecks(): array
    {
        return ($this->input('latitude') === null) !== ($this->input('longitude') === null)
            ? ['latitude' => 'Latitude and longitude go together'] : [];
    }
}
