<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\HomeService;
use App\Support\Listing;
use Illuminate\Http\Request;

/** Contract §8–9: admin dashboard and field-role home. */
class DashboardController extends Controller
{
    public const CHART_KEYS = 'gender|age|location|pregnant|pregnant-trimester|pregnant-call-status|disease|doctor|last-7-days';

    public function __construct(private readonly DashboardService $dashboard, private readonly HomeService $home) {}

    public function summary(Request $request)
    {
        return $this->ok($this->dashboard->summary($this->ctx(), $this->query($request)));
    }

    public function chart(Request $request, string $key)
    {
        return $this->ok($this->dashboard->chart($this->ctx(), $key, $this->query($request)));
    }

    public function home()
    {
        return $this->ok($this->home->summary($this->ctx()));
    }

    private function query(Request $request): array
    {
        return $request->validate([
            'stateId' => Listing::ID, 'districtId' => Listing::ID, 'blockId' => Listing::ID,
            'fromDate' => Listing::DATE, 'toDate' => Listing::DATE,
        ]);
    }
}
