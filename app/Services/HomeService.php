<?php

namespace App\Services;

use App\Auth\AuthContext;
use Illuminate\Support\Facades\DB;

/** Field-role home tiles (contract §9); counts reuse the case/dispensing rules so screens agree. */
final class HomeService
{
    public function __construct(private readonly CaseService $cases, private readonly DispensingService $dispensing) {}

    public function summary(AuthContext $ctx): array
    {
        $staff = $ctx->requireStaff();
        if ($staff->role === 'DOCTOR') {
            $s = $this->cases->summary($ctx);

            return ['role' => 'DOCTOR', 'pendingPatients' => $s['pending'], 'attendedCases' => $s['attended']];
        }
        $delivery = $this->dispensing->summary($ctx);
        if ($staff->role === 'PHARMACIST') {
            return ['role' => 'PHARMACIST', 'pendingDelivery' => $delivery['pending'], 'delivered' => $delivery['delivered']];
        }
        $cases = $this->cases->summary($ctx);

        return [
            'role' => 'COUNSELLOR',
            'appointments' => Scope::appointments($ctx)->count(),
            'doctorToAddress' => $cases['totalAssigned'],
            'medicineToBeDelivered' => $delivery['pending'],
            'attendance' => DB::table('attendance_logs')->where('counsellor_id', $staff->id)->where('log_date', $ctx->today)->exists() ? 'DONE' : 'PENDING',
        ];
    }
}
