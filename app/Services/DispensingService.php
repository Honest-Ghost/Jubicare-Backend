<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\ApiException;
use App\Support\Dates;
use App\Support\Listing;
use App\Support\Mapper;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Dispensing & stock (contract §6, PH-02…PH-04, CO-15). */
final class DispensingService
{
    public function __construct(private readonly Lookups $lk) {}

    /** Medicine to be delivered = cases in scope with delivery PENDING. */
    public function summary(AuthContext $ctx): array
    {
        $row = Scope::appointments($ctx)
            ->selectRaw("SUM(a.delivery_status = 'DELIVERED') AS delivered, SUM(a.delivery_status = 'PENDING') AS pending")->first();

        return ['delivered' => (int) $row->delivered, 'pending' => (int) $row->pending];
    }

    /** Old-app home counters: deliveries in scope today and over the last 7 days (incl. today). */
    public function deliveredCounts(AuthContext $ctx): array
    {
        $todayStart = Dates::businessDayStartDb($ctx->today);
        $weekStart = Dates::businessDayStartDb(Dates::addDays($ctx->today, -6));
        $row = Scope::appointments($ctx)->where('a.delivery_status', 'DELIVERED')->where('a.delivered_at', '>=', $weekStart)
            ->selectRaw('COUNT(*) AS week, SUM(a.delivered_at >= ?) AS today', [$todayStart])->first();

        return ['today' => (int) $row->today, 'past7Days' => (int) $row->week];
    }

    public function listQuery(AuthContext $ctx, array $f): Builder
    {
        $q = Scope::appointments($ctx)->select('a.*')->join('patients as p', 'p.id', '=', 'a.patient_id')
            ->whereIn('a.delivery_status', ! empty($f['status']) ? [$f['status']] : ['PENDING', 'DELIVERED'])
            ->orderByRaw("COALESCE(DATE_FORMAT(a.delivered_at, '%Y-%m-%dT%H:%i:%s'), a.appointment_date) DESC")
            ->orderByDesc('a.id');
        if (! empty($f['q'])) {
            $q->where('p.name', 'like', Listing::like($f['q']));
        }

        return $q;
    }

    public function rows(Collection $rows, AuthContext $ctx): array
    {
        $patients = DB::table('patients')->whereIn('id', $rows->pluck('patient_id')->all() ?: [0])->get()->keyBy('id');
        $joins = $this->lk->clinical($rows->pluck('id'));

        return $rows->map(function ($a) use ($patients, $joins, $ctx) {
            $p = $patients[$a->patient_id];

            return [
                'caseId' => (string) $a->id,
                'patientId' => (string) $p->id,
                'patientName' => $p->name,
                'gender' => $p->gender,
                'ageYears' => Mapper::effectiveAge($p, $ctx->today),
                'villageName' => $this->lk->villageName($a->village_id),
                'appointmentDate' => $a->appointment_date,
                'doctorName' => $this->lk->staffName($a->doctor_id),
                'lineCount' => count($joins['prescription'][$a->id] ?? []),
                'diagnosis' => implode(', ', array_map(fn ($d) => $this->lk->diseaseName($d), $joins['diseases'][$a->id] ?? [])) ?: null,
                'deliveryStatus' => $a->delivery_status,
                'deliveredAt' => Dates::iso($a->delivered_at),
            ];
        })->all();
    }

    /**
     * Delivery (case in village access, delivery PENDING) sets DELIVERED, pharmacist and time, and
     * decrements the pharmacist's own stock per line (floor 0, warn on shortfall) — one transaction.
     * A repeated call returns INVALID_STATE (stock is decremented once).
     */
    public function deliver(AuthContext $ctx, int $caseId): array
    {
        $pharmacist = $ctx->requireStaff();
        $now = Dates::nowDb();

        $warnings = DB::transaction(function () use ($ctx, $caseId, $pharmacist, $now) {
            $a = Scope::appointments($ctx)->where('a.id', $caseId)->lockForUpdate()->first(['a.*'])
                ?? throw ApiException::notFound('Case');
            if ($a->delivery_status !== 'PENDING') {
                throw ApiException::invalidState($a->delivery_status === 'DELIVERED'
                    ? 'These medicines have already been delivered.'
                    : 'This case has no medicines waiting for delivery.');
            }
            $warnings = [];
            foreach (DB::table('prescription_items')->where('appointment_id', $caseId)->orderBy('id')->get() as $line) {
                $stock = DB::table('medicine_stock')->where('pharmacist_id', $pharmacist->id)
                    ->where('medicine_id', $line->medicine_id)->lockForUpdate()->first();
                if (! $stock) {
                    continue;
                }
                if ($line->quantity > $stock->quantity) {
                    $warnings[] = [
                        'medicineId' => (string) $line->medicine_id,
                        'medicineName' => $this->lk->medicineName($line->medicine_id),
                        'requested' => (int) $line->quantity,
                        'available' => (int) $stock->quantity,
                    ];
                }
                DB::table('medicine_stock')->where('id', $stock->id)
                    ->update(['quantity' => max(0, $stock->quantity - $line->quantity), 'updated_at' => $now]);
            }
            DB::table('appointments')->where('id', $caseId)->update([
                'delivery_status' => 'DELIVERED', 'delivered_at' => $now, 'pharmacist_id' => $pharmacist->id, 'updated_at' => $now,
            ]);

            return $warnings;
        });

        return ['caseId' => (string) $caseId, 'deliveryStatus' => 'DELIVERED', 'deliveredAt' => Dates::iso($now), 'stockWarnings' => $warnings];
    }

    /** Own stock incl. medicines with no row yet (quantity 0); rows with stock first, then by name. */
    public function stockQuery(AuthContext $ctx, array $f): Builder
    {
        $staffId = $ctx->requireStaff()->id;
        $q = DB::table('medicines as m')
            ->leftJoin('medicine_stock as s', fn ($j) => $j->on('s.medicine_id', '=', 'm.id')->where('s.pharmacist_id', $staffId))
            ->select(['m.id as medicine_id', 'm.name', 's.id as stock_id', 's.quantity', 's.updated_at'])
            ->orderByRaw('s.id IS NULL')->orderBy('m.name')->orderBy('m.id');
        if (! empty($f['q'])) {
            $q->where('m.name', 'like', Listing::like($f['q']));
        }

        return $q;
    }

    public function stockRows(Collection $rows): array
    {
        return $rows->map(fn ($r) => [
            'medicineId' => (string) $r->medicine_id,
            'medicineName' => $r->name,
            'quantity' => (int) ($r->quantity ?? 0),
            'updatedAt' => Dates::iso($r->updated_at),
        ])->all();
    }

    /** The pharmacist sets an absolute quantity (≥ 0) for one medicine (upsert). */
    public function setStock(AuthContext $ctx, int $medicineId, int $quantity): array
    {
        $staffId = $ctx->requireStaff()->id;
        if (! DB::table('medicines')->where('id', $medicineId)->exists()) {
            throw ApiException::notFound('Medicine');
        }
        DB::table('medicine_stock')->upsert(
            [['pharmacist_id' => $staffId, 'medicine_id' => $medicineId, 'quantity' => $quantity, 'updated_at' => Dates::nowDb()]],
            ['pharmacist_id', 'medicine_id'],
            ['quantity', 'updated_at'],
        );

        return $this->stockRows($this->stockQuery($ctx, [])->where('m.id', $medicineId)->get())[0];
    }
}
