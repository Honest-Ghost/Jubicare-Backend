<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\Dates;
use App\Support\Mapper;
use Illuminate\Support\Facades\DB;

/** Attendance (CO-07) and health-device reports (CO-10/CO-11): one row per counsellor per day. */
final class FieldOpsService
{
    public function __construct(private readonly Lookups $lk, private readonly PatientService $patients) {}

    public function todayLog(AuthContext $ctx): ?array
    {
        $row = DB::table('attendance_logs')->where('counsellor_id', $ctx->requireStaff()->id)->where('log_date', $ctx->today)->first();

        return $row ? $this->logDto($row) : null;
    }

    /** Saving attendance upserts today's log (editable today); total run computed server-side. */
    public function upsertTodayLog(AuthContext $ctx, array $b): array
    {
        $staff = $ctx->requireStaff();
        $village = $this->patients->villageInScope($ctx, $b['villageId']);

        $id = DB::transaction(function () use ($ctx, $b, $staff, $village) {
            $existing = DB::table('attendance_logs')->where('counsellor_id', $staff->id)->where('log_date', $ctx->today)->lockForUpdate()->first();
            $row = [
                'partner_id' => $ctx->partnerId(), 'counsellor_id' => $staff->id, 'log_date' => $ctx->today,
                'doctor_present' => (int) $b['doctorPresent'], 'pharmacist_present' => (int) $b['pharmacistPresent'],
                'driver_present' => (int) $b['driverPresent'], 'district_id' => $village->district_id, 'village_id' => $village->id,
                'total_collection' => $b['totalCollection'], 'mmu_start_km' => $b['mmuStartKm'], 'mmu_end_km' => $b['mmuEndKm'],
                'total_run_km' => round($b['mmuEndKm'] - $b['mmuStartKm'], 1),
            ];
            if ($existing) {
                DB::table('attendance_logs')->where('id', $existing->id)->update($row);
                $id = (int) $existing->id;
            } else {
                $id = DB::table('attendance_logs')->insertGetId($row + ['created_at' => Dates::nowDb()]);
            }
            UploadService::claim($ctx, $b['photoIds'], 'attendance_id', $id);

            return $id;
        });

        return $this->logDto(DB::table('attendance_logs')->find($id));
    }

    public function latestDeviceReport(AuthContext $ctx): ?array
    {
        $row = DB::table('device_reports')->where('counsellor_id', $ctx->requireStaff()->id)
            ->orderByDesc('report_date')->orderByDesc('id')->first();

        return $row ? $this->deviceDto($row) : null;
    }

    /** One device report per counsellor per day; resubmitting today overwrites it. */
    public function upsertDeviceReport(AuthContext $ctx, array $b): array
    {
        $staff = $ctx->requireStaff();
        $values = [];
        foreach (Options::DEVICE_KEYS as $key => $col) {
            $values[$col] = $b[$key];
        }
        DB::table('device_reports')->upsert(
            [['partner_id' => $ctx->partnerId(), 'counsellor_id' => $staff->id, 'report_date' => $ctx->today, 'created_at' => Dates::nowDb()] + $values],
            ['counsellor_id', 'report_date'],
            array_keys($values),
        );

        return $this->deviceDto(DB::table('device_reports')->where('counsellor_id', $staff->id)->where('report_date', $ctx->today)->first());
    }

    /** Rows of a month + counts per device per status (CO-11). */
    public function monthlyDeviceReport(AuthContext $ctx, string $month): array
    {
        $rows = DB::table('device_reports')->where('counsellor_id', $ctx->requireStaff()->id)
            ->where('report_date', 'like', $month.'-%')->orderBy('report_date')->get();
        $summary = [];
        foreach (Options::DEVICE_KEYS as $key => $col) {
            $summary[$key] = array_fill_keys(Options::DEVICE_STATUSES, 0);
            foreach ($rows as $r) {
                $summary[$key][$r->{$col}]++;
            }
        }

        return ['rows' => $rows->map(fn ($r) => $this->deviceDto($r))->all(), 'summary' => $summary];
    }

    private function logDto(object $r): array
    {
        return [
            'id' => (string) $r->id,
            'logDate' => $r->log_date,
            'doctorPresent' => (bool) $r->doctor_present,
            'pharmacistPresent' => (bool) $r->pharmacist_present,
            'driverPresent' => (bool) $r->driver_present,
            'districtId' => (string) $r->district_id,
            'districtName' => $this->lk->districtName($r->district_id),
            'villageId' => (string) $r->village_id,
            'villageName' => $this->lk->villageName($r->village_id),
            'totalCollection' => (float) $r->total_collection,
            'mmuStartKm' => (float) $r->mmu_start_km,
            'mmuEndKm' => (float) $r->mmu_end_km,
            'totalRunKm' => (float) $r->total_run_km,
            'photos' => UploadService::photosOf('attendance_id', (int) $r->id),
        ];
    }

    private function deviceDto(object $r): array
    {
        $dto = ['id' => (string) $r->id, 'reportDate' => $r->report_date];
        foreach (Options::DEVICE_KEYS as $key => $col) {
            $dto[$key] = $r->{$col};
        }

        return $dto;
    }
}
