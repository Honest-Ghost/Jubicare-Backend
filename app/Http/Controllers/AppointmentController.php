<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Http\Requests\AssignDoctorRequest;
use App\Http\Requests\CaseSubmitRequest;
use App\Services\AppointmentService;
use App\Services\CaseService;
use App\Support\Listing;
use Illuminate\Http\Request;

/** Contract §5: appointments and cases. */
class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentService $appointments, private readonly CaseService $cases) {}

    public function statusSummary()
    {
        return $this->ok($this->appointments->statusSummary($this->ctx()));
    }

    public function store(AppointmentRequest $request)
    {
        return $this->ok($this->appointments->create($this->ctx(), $request->validated()));
    }

    public function index(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, [
            'assignment' => ['nullable', 'in:ASSIGNED,NOT_ASSIGNED'], 'villageId' => Listing::ID,
            'code' => ['nullable', 'string', 'max:100'], 'fromDate' => Listing::DATE, 'toDate' => Listing::DATE,
        ]);

        return Listing::respond($f, $this->appointments->listQuery($ctx, $f), fn ($rows) => $this->appointments->dtos($rows, $ctx));
    }

    public function assign(AssignDoctorRequest $request, int $id)
    {
        return $this->ok($this->appointments->assign($this->ctx(), $id, (int) $request->validated('doctorId')));
    }

    public function caseSummary()
    {
        return $this->ok($this->cases->summary($this->ctx()));
    }

    public function pendingByDistrict()
    {
        return $this->ok($this->cases->pendingByDistrict($this->ctx()));
    }

    public function cases(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, ['status' => ['nullable', 'in:PENDING,ATTENDED'], 'districtId' => Listing::ID, 'villageId' => Listing::ID]);

        return Listing::respond($f, $this->cases->listQuery($ctx, $f), fn ($rows) => $this->cases->rows($rows, $ctx));
    }

    public function showCase(int $id)
    {
        return $this->ok($this->cases->detail($this->ctx(), $id));
    }

    public function submitCase(CaseSubmitRequest $request, int $id)
    {
        return $this->ok($this->cases->submit($this->ctx(), $id, $request->validated()));
    }
}
