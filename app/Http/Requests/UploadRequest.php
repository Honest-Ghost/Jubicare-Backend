<?php

namespace App\Http\Requests;

use App\Services\Options;

/** POST /uploads (multipart): `kind` + `file`; deep image checks happen in UploadService. */
class UploadRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'kind' => ['required', 'in:'.implode(',', Options::ATTACHMENT_KINDS)],
            'file' => ['required', 'file', 'max:5120'],
        ];
    }
}
