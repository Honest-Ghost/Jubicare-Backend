<?php

namespace App\Http\Requests;

use App\Services\Options;

/** POST /activities (all fields) and PATCH /activities/:id (partial). */
class ActivityRequest extends ApiRequest
{
    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'type' => [$req, 'in:'.implode(',', array_keys(Options::ACTIVITY_TYPES))],
            'villageId' => [$req, ...Rules::ID],
            'topic' => [$req, 'string', 'max:300', 'not_regex:/^\s*$/'],
            'venue' => ['nullable', 'string', 'max:200'],
            'activityDate' => ['nullable', ...Rules::DATE, 'before_or_equal:today'],
            'totalMale' => [$req, ...Rules::int(0, 100000)],
            'totalFemale' => [$req, ...Rules::int(0, 100000)],
            'photoIds' => [$req, 'array', 'min:1', 'max:3'],
            'photoIds.*' => Rules::ID,
            'status' => [$req, 'in:DRAFT,SUBMITTED'],
        ];
    }
}
