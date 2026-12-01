<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicineRequestRequest;
use App\Http\Requests\StockRequest;
use App\Http\Requests\TransitionRequest;
use App\Services\DispensingService;
use App\Services\MedicineRequestService;
use App\Services\Options;
use App\Support\Listing;
use Illuminate\Http\Request;

/** Contract §6: dispensing, stock and medicine requests. */
class SupplyController extends Controller
{
    public function __construct(private readonly DispensingService $dispensing, private readonly MedicineRequestService $requests) {}

    public function dispensingSummary()
    {
        return $this->ok($this->dispensing->summary($this->ctx()));
    }

    public function dispensing(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, ['status' => ['nullable', 'in:PENDING,DELIVERED']]);

        return Listing::respond($f, $this->dispensing->listQuery($ctx, $f), fn ($rows) => $this->dispensing->rows($rows, $ctx));
    }

    public function deliver(int $caseId)
    {
        return $this->ok($this->dispensing->deliver($this->ctx(), $caseId));
    }

    public function stock(Request $request)
    {
        $f = Listing::params($request);

        return Listing::respond($f, $this->dispensing->stockQuery($this->ctx(), $f), fn ($rows) => $this->dispensing->stockRows($rows));
    }

    public function setStock(StockRequest $request, int $medicineId)
    {
        return $this->ok($this->dispensing->setStock($this->ctx(), $medicineId, (int) $request->validated('quantity')));
    }

    public function requests(Request $request)
    {
        $ctx = $this->ctx();
        $f = Listing::params($request, [
            'status' => ['nullable', 'in:REQUESTED,DISPATCHED,DELIVERED'], 'stateId' => Listing::ID, 'districtId' => Listing::ID,
        ]);
        $csv = $ctx->isAdmin() ? ['medicine-requests', [
            'User Name' => fn ($r) => $r['requestedByName'],
            'Unique Code' => fn ($r) => $r['code'],
            'State' => fn ($r) => $r['stateName'],
            'District' => fn ($r) => $r['districtName'],
            'Date' => fn ($r) => substr((string) $r['requestedAt'], 0, 10),
            'Status' => fn ($r) => Options::MEDICINE_REQUEST_STATUS[$r['status']],
        ]] : null;

        return Listing::respond($f, $this->requests->listQuery($ctx, $f), fn ($rows) => $this->requests->rows($rows), $csv,
            ['counts' => $this->requests->counts($ctx, $f)]);
    }

    public function storeRequest(MedicineRequestRequest $request)
    {
        return $this->ok($this->requests->create($this->ctx(), $request->validated()));
    }

    public function showRequest(int $id)
    {
        return $this->ok($this->requests->detail($this->ctx(), $id));
    }

    public function transition(TransitionRequest $request, int $id)
    {
        return $this->ok($this->requests->transition($this->ctx(), $id, $request->validated('to')));
    }

    public function revert(int $id)
    {
        return $this->ok($this->requests->revert($this->ctx(), $id));
    }
}
