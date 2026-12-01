<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivityRequest;
use App\Http\Requests\AttendanceRequest;
use App\Http\Requests\CheckInRequest;
use App\Http\Requests\DeviceReportRequest;
use App\Services\ActivityService;
use App\Services\CheckInService;
use App\Services\FieldOpsService;
use App\Services\Options;
use App\Services\PregnantService;
use App\Support\Listing;
use Illuminate\Http\Request;

/** Contract §7: attendance, device reports, activities and pregnant women. */
class FieldOpsController extends Controller
{
    public function __construct(
        private readonly FieldOpsService $field,
        private readonly ActivityService $activities,
        private readonly PregnantService $pregnant,
        private readonly CheckInService $checkIns,
    ) {}

    /** Own check-in history; meta.checkedInToday drives the Mark Check-In button. */
    public function checkIns(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request);

        return Listing::respond($f, $this->checkIns->listQuery($ctx), fn ($rows) => $this->checkIns->rows($rows), null,
            ['today' => $ctx->today, 'checkedInToday' => $this->checkIns->checkedInToday($ctx)]);
    }

    public function checkIn(CheckInRequest $request)
    {
        return response()->json(['data' => $this->checkIns->checkIn($this->ctx(), $request->validated())], 201);
    }

    public function attendanceToday()
    {
        return $this->ok($this->field->todayLog($this->ctx()));
    }

    public function upsertAttendance(AttendanceRequest $request)
    {
        return $this->ok($this->field->upsertTodayLog($this->ctx(), $request->validated()));
    }

    public function latestDeviceReport()
    {
        return $this->ok($this->field->latestDeviceReport($this->ctx()));
    }

    public function upsertDeviceReport(DeviceReportRequest $request)
    {
        return $this->ok($this->field->upsertDeviceReport($this->ctx(), $request->validated()));
    }

    public function monthlyDeviceReport(Request $request)
    {
        $f = $request->validate(['month' => ['required', 'date_format:Y-m']]);

        return $this->ok($this->field->monthlyDeviceReport($this->ctx(), $f['month']));
    }

    public function activities(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, ['stateId' => Listing::ID, 'districtId' => Listing::ID, 'status' => ['nullable', 'in:DRAFT,SUBMITTED']]);
        $csv = $ctx->isAdmin() ? ['camp-activities', [
            'Activity Type' => fn ($r) => Options::ACTIVITY_TYPES[$r['type']] ?? $r['type'],
            'Name' => fn ($r) => $r['createdByName'],
            'Activity Date' => fn ($r) => $r['activityDate'],
            'Agenda of training' => fn ($r) => $r['topic'],
            'Location' => fn ($r) => implode(', ', [$r['villageName'], $r['districtName'], $r['stateName']]),
            'Total Male' => fn ($r) => $r['totalMale'],
            'Total Female' => fn ($r) => $r['totalFemale'],
        ]] : null;

        return Listing::respond($f, $this->activities->listQuery($ctx, $f), fn ($rows) => $this->activities->rows($rows), $csv);
    }

    public function storeActivity(ActivityRequest $request)
    {
        return $this->ok($this->activities->create($this->ctx(), $request->validated()));
    }

    public function showActivity(int $id)
    {
        return $this->ok($this->activities->detail($this->ctx(), $id));
    }

    public function updateActivity(ActivityRequest $request, int $id)
    {
        return $this->ok($this->activities->update($this->ctx(), $id, $request->validated()));
    }

    public function pregnant(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, ['stateId' => Listing::ID, 'districtId' => Listing::ID]);
        $list = fn (array $v) => implode('; ', $v);
        $csv = ['pregnant-women', [
            'Patient ID' => fn ($r) => $r['displayId'],
            'Name' => fn ($r) => $r['name'],
            'Appointment Date' => fn ($r) => $r['appointmentDate'],
            'Address' => fn ($r) => $r['address'],
            'Symptoms' => fn ($r) => $list($r['symptoms']),
            'Disease' => fn ($r) => $list($r['diseases']),
            'Medicine' => fn ($r) => $list($r['medicines']),
            'Contact No.' => fn ($r) => $r['contactNo'],
            'Added By' => fn ($r) => $r['addedBy'],
        ]];

        return Listing::respond($f, $this->pregnant->listQuery($ctx, $f), fn ($rows) => $this->pregnant->rows($rows, $ctx), $csv);
    }
}
