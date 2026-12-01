<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyRequest;
use App\Services\Options;
use App\Services\PatientService;
use App\Support\Listing;
use Illuminate\Http\Request;

/** Contract §4: families, patients and the AD-24 report. */
class PatientController extends Controller
{
    public function __construct(private readonly PatientService $patients) {}

    public function storeFamily(FamilyRequest $request)
    {
        return $this->ok($this->patients->registerFamily($this->ctx(), $request->validated()));
    }

    public function families(Request $request)
    {
        $f = Listing::params($request);

        return Listing::respond($f, $this->patients->familyQuery($this->ctx(), $f), fn ($rows) => $this->patients->familyRows($rows));
    }

    public function index(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, self::filters());
        $csv = $ctx->isAdmin() ? ['patients', self::csvColumns()] : null;

        return Listing::respond($f, $this->patients->listQuery($ctx, $f), fn ($rows) => $this->patients->patientRows($rows, $ctx), $csv);
    }

    public function report(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, self::filters());
        $csv = ['patient-report', self::csvColumns() + ['Aadhaar No.' => fn ($r) => $r['nationalId']]];

        return Listing::respond($f, $this->patients->listQuery($ctx, $f), fn ($rows) => $this->patients->reportRows($rows, $ctx), $csv);
    }

    public function lookup(Request $request)
    {
        $f = $request->validate([
            'contact' => ['nullable', 'string', 'max:15'],
            'code' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->ok($this->patients->lookup($this->ctx(), $f));
    }

    public function show(int $id)
    {
        return $this->ok($this->patients->detail($this->ctx(), $id));
    }

    public function history(int $id)
    {
        return $this->ok($this->patients->history($this->ctx(), $id));
    }

    public function opdCard(int $id)
    {
        return $this->ok($this->patients->opdCard($this->ctx(), $id));
    }

    private static function filters(): array
    {
        return [
            'stateId' => Listing::ID, 'districtId' => Listing::ID, 'blockId' => Listing::ID, 'villageId' => Listing::ID,
            'fromDate' => Listing::DATE, 'toDate' => Listing::DATE,
        ];
    }

    /** Headers match the on-screen AD-02 columns. */
    public static function csvColumns(): array
    {
        $list = fn (array $v) => implode('; ', $v);

        return [
            'Patient ID' => fn ($r) => $r['displayId'],
            'Unique Code' => fn ($r) => $r['uniqueCode'],
            'Name' => fn ($r) => $r['name'],
            'Age' => fn ($r) => $r['ageYears'],
            'Sex' => fn ($r) => Options::GENDERS[$r['gender']],
            'Appointment Date' => fn ($r) => $r['latestAppointmentDate'],
            'Address' => fn ($r) => implode(', ', [$r['villageName'], $r['blockName'], $r['districtName'], $r['stateName']]),
            'Symptoms' => fn ($r) => $list($r['symptoms']),
            'Disease' => fn ($r) => $list($r['diseases']),
            'Medicine' => fn ($r) => $list($r['medicines']),
            'Contact No.' => fn ($r) => $r['contactNo'],
            'Added By' => fn ($r) => $r['addedBy'],
        ];
    }
}
