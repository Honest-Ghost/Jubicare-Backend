<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\Dates;
use App\Support\Mapper;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Admin dashboard (contract §8): KPI tiles, today's snapshot and chart aggregates. */
final class DashboardService
{
    private const AGE_BANDS = [['0-17', 0, 17], ['18-24', 18, 24], ['25-34', 25, 34], ['35-44', 35, 44], ['45-54', 45, 54], ['55-64', 55, 64], ['65+', 65, 200]];

    public function __construct(private readonly Lookups $lk) {}

    /** Appointments of the partner in the filtered geography and date range. */
    private function appointments(AuthContext $ctx, array $q): Builder
    {
        $b = DB::table('appointments as a')->where('a.partner_id', $ctx->partnerId());
        $this->geo($b, $q, 'a');
        if (! empty($q['fromDate'])) {
            $b->where('a.appointment_date', '>=', $q['fromDate']);
        }
        if (! empty($q['toDate'])) {
            $b->where('a.appointment_date', '<=', $q['toDate']);
        }

        return $b;
    }

    /** Pregnant Women = active records registered in the date range, in the filtered geography. */
    private function pregnant(AuthContext $ctx, array $q): Builder
    {
        $b = DB::table('pregnant_records as r')->join('patients as p', 'p.id', '=', 'r.patient_id')
            ->where('r.partner_id', $ctx->partnerId())->where('r.is_active', 1);
        $this->geo($b, $q, 'p');
        if (! empty($q['fromDate'])) {
            $b->whereRaw('DATE(r.created_at) >= ?', [$q['fromDate']]);
        }
        if (! empty($q['toDate'])) {
            $b->whereRaw('DATE(r.created_at) <= ?', [$q['toDate']]);
        }

        return $b;
    }

    private function geo(Builder $b, array $q, string $alias): void
    {
        foreach (['stateId' => 'state_id', 'districtId' => 'district_id', 'blockId' => 'block_id'] as $key => $col) {
            if (! empty($q[$key])) {
                $b->where("{$alias}.{$col}", $q[$key]);
            }
        }
    }

    /** MMU = active counsellors in the filtered geography; dated tiles respect the range. */
    public function summary(AuthContext $ctx, array $q): array
    {
        $staff = DB::table('staff_profiles as s')->where('s.partner_id', $ctx->partnerId())->where('s.status', 'ACTIVE');
        $this->geo($staff, $q, 's');
        $byRole = $staff->selectRaw('s.role, COUNT(*) AS cnt')->groupBy('s.role')->pluck('cnt', 'role');

        $districts = DB::table('districts')
            ->when(! empty($q['stateId']), fn ($b) => $b->where('state_id', $q['stateId']))
            ->when(! empty($q['districtId']), fn ($b) => $b->where('id', $q['districtId']))->count();

        $activities = DB::table('activities as a')->where('a.partner_id', $ctx->partnerId())->where('a.status', 'SUBMITTED')
            ->when(! empty($q['fromDate']), fn ($b) => $b->where('a.activity_date', '>=', $q['fromDate']))
            ->when(! empty($q['toDate']), fn ($b) => $b->where('a.activity_date', '<=', $q['toDate']));
        foreach (['stateId' => 'state_id', 'districtId' => 'district_id'] as $key => $col) {
            if (! empty($q[$key])) {
                $activities->where("a.{$col}", $q[$key]);
            }
        }
        if (! empty($q['blockId'])) {
            $activities->whereIn('a.village_id', DB::table('villages')->where('block_id', $q['blockId'])->select('id'));
        }

        // Today's snapshot: distinct villages, distinct doctors and appointments dated today.
        $today = $this->appointments($ctx, ['fromDate' => $ctx->today, 'toDate' => $ctx->today] + $q)
            ->selectRaw('COUNT(DISTINCT a.village_id) AS locations, COUNT(DISTINCT a.doctor_id) AS doctors, COUNT(*) AS patients')->first();

        return [
            'states' => ! empty($q['stateId']) ? 1 : DB::table('states')->count(),
            'districts' => $districts,
            'mmu' => (int) ($byRole['COUNSELLOR'] ?? 0),
            'doctors' => (int) ($byRole['DOCTOR'] ?? 0),
            'appointments' => $this->appointments($ctx, $q)->count(),
            'campActivities' => $activities->count(),
            'pregnantWomen' => $this->pregnant($ctx, $q)->count(),
            'snapshot' => [
                'locations' => (int) $today->locations,
                'doctors' => (int) $today->doctors,
                'patients' => (int) $today->patients,
                'lastUpdated' => Dates::nowIso(),
            ],
        ];
    }

    public function chart(AuthContext $ctx, string $key, array $q): array
    {
        if ($key === 'last-7-days') {
            return $this->lastSevenDays($ctx, $q);
        }
        if (str_starts_with($key, 'pregnant')) {
            return $this->pregnantChart($ctx, $key, $q);
        }
        $appts = $this->appointments($ctx, $q);

        return match ($key) {
            'gender' => $this->gender($appts),
            'age' => $this->age($appts, $ctx),
            'location' => $this->location($appts),
            'disease' => $this->ranked((clone $appts)->join('appointment_diseases as ad', 'ad.appointment_id', '=', 'a.id')
                ->selectRaw('ad.disease_id AS k, COUNT(*) AS cnt')->groupBy('ad.disease_id')->pluck('cnt', 'k'),
                fn ($id) => $this->lk->diseaseName($id), 'Cases'),
            'doctor' => $this->ranked((clone $appts)->whereNotNull('a.doctor_id')
                ->selectRaw('a.doctor_id AS k, COUNT(*) AS cnt')->groupBy('a.doctor_id')->pluck('cnt', 'k'),
                fn ($id) => $this->lk->staffName($id) ?? '', 'Appointments'),
        };
    }

    /** Distinct patients of the filtered appointments, by gender. */
    private function gender(Builder $appts): array
    {
        $by = DB::table('patients')->whereIn('id', (clone $appts)->select('a.patient_id'))
            ->selectRaw('gender, COUNT(*) AS cnt')->groupBy('gender')->pluck('cnt', 'gender');
        $data = array_map(fn ($g) => (int) ($by[$g] ?? 0), array_keys(Options::GENDERS));

        return ['total' => array_sum($data), 'labels' => array_values(Options::GENDERS), 'series' => [['name' => 'Patients', 'data' => $data]]];
    }

    private function age(Builder $appts, AuthContext $ctx): array
    {
        $labels = array_column(self::AGE_BANDS, 0);
        $counts = [];
        $total = 0;
        DB::table('patients')->whereIn('id', (clone $appts)->select('a.patient_id'))
            ->select(['id', 'gender', 'age_years', 'dob'])->orderBy('id')
            ->chunk(2000, function ($rows) use (&$counts, &$total, $ctx) {
                foreach ($rows as $p) {
                    $age = Mapper::effectiveAge($p, $ctx->today) ?? 0;
                    $band = '65+';
                    foreach (self::AGE_BANDS as [$label, $min, $max]) {
                        if ($age >= $min && $age <= $max) {
                            $band = $label;
                            break;
                        }
                    }
                    $counts[$p->gender][$band] = ($counts[$p->gender][$band] ?? 0) + 1;
                    $total++;
                }
            });
        $series = [];
        foreach (Options::GENDERS as $g => $label) {
            $series[] = ['name' => $label, 'data' => array_map(fn ($b) => $counts[$g][$b] ?? 0, $labels)];
        }

        return ['total' => $total, 'labels' => $labels, 'series' => $series];
    }

    /** Top 15 villages by appointments (table). */
    private function location(Builder $appts): array
    {
        $by = (clone $appts)->selectRaw('a.village_id AS k, COUNT(*) AS cnt')->groupBy('a.village_id')->pluck('cnt', 'k');
        $named = [];
        foreach ($by as $id => $cnt) {
            $name = $this->lk->villageName($id);
            $named[$name] = ($named[$name] ?? 0) + (int) $cnt;
        }

        return [
            'total' => (clone $appts)->count(),
            'rows' => array_map(fn ($n, $c) => ['location' => (string) $n, 'count' => $c], array_keys($t = self::top($named, 15)), $t),
        ];
    }

    /** Top 10 by count, ties by name. */
    private function ranked(iterable $countsById, callable $name, string $series): array
    {
        $named = [];
        foreach ($countsById as $id => $cnt) {
            $n = $name($id);
            $named[$n] = ($named[$n] ?? 0) + (int) $cnt;
        }
        $top = self::top($named, 10);

        return ['total' => array_sum($top), 'labels' => array_map('strval', array_keys($top)), 'series' => [['name' => $series, 'data' => array_values($top)]]];
    }

    /** Last 7 days ends at toDate (or today): Male/Female appointment counts per date. */
    private function lastSevenDays(AuthContext $ctx, array $q): array
    {
        $end = $q['toDate'] ?? $ctx->today;
        $days = array_map(fn ($i) => Dates::addDays($end, $i - 6), range(0, 6));
        $range = ['fromDate' => $days[0], 'toDate' => $end] + $q;
        $rows = $this->appointments($ctx, $range)->join('patients as p', 'p.id', '=', 'a.patient_id')
            ->selectRaw('a.appointment_date AS d, p.gender AS g, COUNT(*) AS cnt')->groupBy('a.appointment_date', 'p.gender')->get();
        $grid = [];
        $total = 0;
        foreach ($rows as $r) {
            $grid[$r->g][$r->d] = (int) $r->cnt;
            $total += (int) $r->cnt;
        }
        $series = array_map(fn ($g) => ['name' => Options::GENDERS[$g], 'data' => array_map(fn ($d) => $grid[$g][$d] ?? 0, $days)], ['MALE', 'FEMALE']);

        return ['total' => $total, 'labels' => $days, 'series' => $series];
    }

    private function pregnantChart(AuthContext $ctx, string $key, array $q): array
    {
        $records = $this->pregnant($ctx, $q);
        if ($key === 'pregnant') {
            $n = $records->count();

            return ['total' => $n, 'labels' => ['Pregnant Women'], 'series' => [['name' => 'Women', 'data' => [$n]]]];
        }
        if ($key === 'pregnant-trimester') {
            $by = $records->selectRaw('r.trimester, COUNT(*) AS cnt')->groupBy('r.trimester')->pluck('cnt', 'trimester');
            $data = array_map(fn ($t) => (int) ($by[$t] ?? 0), array_keys(Options::TRIMESTERS));

            return ['total' => array_sum($data), 'labels' => array_values(Options::TRIMESTERS), 'series' => [['name' => 'Women', 'data' => $data]]];
        }
        $ids = $records->pluck('r.id')->all();
        $latest = PregnantService::latestOutcomes($ids);
        $counts = array_fill_keys(array_keys(Options::CALL_OUTCOMES), 0);
        foreach ($ids as $id) {
            $counts[$latest[$id] ?? 'NOT_CALLED']++;
        }

        return ['total' => array_sum($counts), 'labels' => array_values(Options::CALL_OUTCOMES), 'series' => [['name' => 'Women', 'data' => array_values($counts)]]];
    }

    /** @return array<string, int> */
    private static function top(array $named, int $n): array
    {
        uksort($named, fn ($a, $b) => ($named[$b] <=> $named[$a]) ?: strcmp((string) $a, (string) $b));

        return array_slice($named, 0, $n, true);
    }
}
