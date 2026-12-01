<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\StaffRequest;
use App\Services\Options;
use App\Services\StaffInsightsService;
use App\Services\StaffService;
use App\Support\Listing;
use Illuminate\Http\Request;

/** Contract §3 (doctors, counsellors, pharmacists). */
class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staff, private readonly StaffInsightsService $insights) {}

    public function index(Request $request, string $role)
    {
        $f = Listing::params($request, ['stateId' => Listing::ID, 'districtId' => Listing::ID, 'status' => ['nullable', 'in:ACTIVE,INACTIVE']]);
        $csv = [
            'Registration No.' => fn ($r) => $r['registrationNo'],
            'Name' => fn ($r) => $r['fullName'],
            'Contact No.' => fn ($r) => $r['contactNo'],
            'Address' => fn ($r) => $r['address'],
            'State' => fn ($r) => $r['stateName'],
            'District' => fn ($r) => $r['districtName'],
            'Status' => fn ($r) => Options::STAFF_STATUS[$r['status']],
            'No. of Patient' => fn ($r) => $r['patientCount'] ?? null,
        ];

        return Listing::respond($f, $this->staff->listQuery($this->ctx(), $role, $f), fn ($rows) => $this->staff->rows($rows), [$role, $csv]);
    }

    public function store(StaffRequest $request, string $role)
    {
        return $this->ok($this->staff->create($this->ctx(), $role, $request->payload()));
    }

    public function show(string $role, int $id)
    {
        return $this->ok($this->staff->detail($this->ctx(), $this->staff->find($this->ctx(), $role, $id)));
    }

    public function update(StaffRequest $request, string $role, int $id)
    {
        return $this->ok($this->staff->update($this->ctx(), $role, $id, $request->payload()));
    }

    public function resetPassword(ResetPasswordRequest $request, string $role, int $id)
    {
        $this->staff->resetPassword($this->ctx(), $role, $id, $request->validated('newPassword'));

        return $this->ok(null);
    }

    public function summary(string $role, int $id)
    {
        return $this->ok($this->insights->summary($this->ctx(), $role, $id));
    }

    public function patients(Request $request, string $role, int $id)
    {
        $f = Listing::params($request, ['stateId' => Listing::ID, 'districtId' => Listing::ID, 'pending' => ['nullable', 'in:true,false']]);

        return Listing::respondArray($f, $this->insights->patients($this->ctx(), $role, $id, $f));
    }

    public function doctorOptions()
    {
        return $this->ok($this->insights->doctorOptions($this->ctx()));
    }
}
