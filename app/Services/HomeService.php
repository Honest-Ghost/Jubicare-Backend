<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\Dates;
use Illuminate\Support\Facades\DB;

/**
 * Field-role home tiles (contract §9); counts reuse the case/dispensing rules so screens agree.
 * The today / past-7-days counters (old-app parity) use the business timezone day boundaries;
 * "past 7 days" includes today.
 */
final class HomeService
{
    public function __construct(private readonly CaseService $cases, private readonly DispensingService $dispensing) {}

    public function summary(AuthContext $ctx): array
    {
        $staff = $ctx->requireStaff();
        $todayStart = Dates::businessDayStartDb($ctx->today);
        $weekStart = Dates::businessDayStartDb(Dates::addDays($ctx->today, -6));

        if ($staff->role === 'DOCTOR') {
            $s = $this->cases->summary($ctx);
            $done = Scope::appointments($ctx)->where('a.case_status', 'ATTENDED')->where('a.attended_at', '>=', $weekStart)
                ->selectRaw('COUNT(*) AS week, SUM(a.attended_at >= ?) AS today', [$todayStart])->first();

            return [
                'role' => 'DOCTOR', 'pendingPatients' => $s['pending'], 'attendedCases' => $s['attended'],
                'completedToday' => (int) $done->today, 'completedPast7Days' => (int) $done->week,
            ];
        }
        $delivery = $this->dispensing->summary($ctx);
        if ($staff->role === 'PHARMACIST') {
            $recent = $this->dispensing->deliveredCounts($ctx);

            return [
                'role' => 'PHARMACIST', 'pendingDelivery' => $delivery['pending'], 'delivered' => $delivery['delivered'],
                'dispensedToday' => $recent['today'], 'dispensedPast7Days' => $recent['past7Days'],
            ];
        }
        $cases = $this->cases->summary($ctx);
        $reg = Scope::appointments($ctx)->where('a.appointment_date', '>=', Dates::addDays($ctx->today, -6))
            ->where('a.appointment_date', '<=', $ctx->today)
            ->selectRaw('COUNT(*) AS week, SUM(a.appointment_date = ?) AS today', [$ctx->today])->first();
        $completedToday = Scope::appointments($ctx)->where('a.case_status', 'ATTENDED')->where('a.attended_at', '>=', $todayStart)->count();

        return [
            'role' => 'COUNSELLOR',
            'appointments' => Scope::appointments($ctx)->count(),
            'doctorToAddress' => $cases['totalAssigned'],
            'medicineToBeDelivered' => $delivery['pending'],
            'attendance' => DB::table('attendance_logs')->where('counsellor_id', $staff->id)->where('log_date', $ctx->today)->exists() ? 'DONE' : 'PENDING',
            'registeredToday' => (int) $reg->today,
            'completedToday' => $completedToday,
            'registeredPast7Days' => (int) $reg->week,
        ];
    }
}
