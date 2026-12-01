<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadRequest;
use App\Services\UploadService;

/** Contract §10: image uploads and partner-checked file streaming. */
class FileController extends Controller
{
    public function __construct(private readonly UploadService $uploads) {}

    public function store(UploadRequest $request)
    {
        return $this->ok($this->uploads->store($this->ctx(), $request->validated('kind'), $request->file('file')));
    }

    public function show(int $id)
    {
        return $this->uploads->download($this->ctx(), $id);
    }
}
