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

/**
 * Medicine requests (contract §6, AD-17, PH-05): REQUESTED → DISPATCHED → DELIVERED.
 * ADMIN dispatches and may revert one step; the requesting PHARMACIST confirms receipt.
 * Every change writes medicine_request_history.
 */
final class MedicineRequestService
{
    private const FLOW = ['REQUESTED', 'DISPATCHED', 'DELIVERED'];

    public function __construct(private readonly Lookups $lk) {}

    private function visible(AuthContext $ctx): Builder
    {
        $q = DB::table('medicine_requests as r')->where('r.partner_id', $ctx->partnerId());

        return $ctx->role() === 'PHARMACIST' ? $q->where('r.requested_by', $ctx->user->id) : $q;
    }

    /** Filtered query (everything except status) — shared by the list and the tab counts. */
    private function filtered(AuthContext $ctx, array $f): Builder
    {
        $q = $this->visible($ctx)->leftJoin('staff_profiles as sp', 'sp.user_id', '=', 'r.requested_by');
        if (! empty($f['stateId'])) {
            $q->where('r.state_id', $f['stateId']);
        }
        if (! empty($f['districtId'])) {
            $q->where('r.district_id', $f['districtId']);
        }
        if (! empty($f['q'])) {
            $like = Listing::like($f['q']);
            $q->where(fn ($w) => $w->where('r.code', 'like', $like)->orWhere('sp.full_name', 'like', $like));
        }

        return $q;
    }

    public function listQuery(AuthContext $ctx, array $f): Builder
    {
        $q = $this->filtered($ctx, $f)->select(['r.*', 'sp.full_name as requester_name'])
            ->orderByDesc('r.requested_at')->orderByDesc('r.id');

        return empty($f['status']) ? $q : $q->where('r.status', $f['status']);
    }

    /** @return array{requested: int, dispatched: int, delivered: int} */
    public function counts(AuthContext $ctx, array $f): array
    {
        $by = $this->filtered($ctx, $f)->selectRaw('r.status, COUNT(*) AS cnt')->groupBy('r.status')->pluck('cnt', 'status');

        return ['requested' => (int) ($by['REQUESTED'] ?? 0), 'dispatched' => (int) ($by['DISPATCHED'] ?? 0), 'delivered' => (int) ($by['DELIVERED'] ?? 0)];
    }

    public function rows(Collection $rows): array
    {
        $items = DB::table('medicine_request_items')->whereIn('request_id', $rows->pluck('id')->all() ?: [0])
            ->selectRaw('request_id, COUNT(*) AS cnt')->groupBy('request_id')->pluck('cnt', 'request_id');

        return $rows->map(fn ($r) => [
            'id' => (string) $r->id,
            'code' => $r->code,
            'requestedByName' => $r->requester_name ?? 'Admin',
            'stateName' => $this->lk->stateName($r->state_id),
            'districtName' => $this->lk->districtName($r->district_id),
            'requestedAt' => Dates::iso($r->requested_at),
            'status' => $r->status,
            'itemCount' => (int) ($items[$r->id] ?? 0),
        ])->all();
    }

    public function detail(AuthContext $ctx, int $id): array
    {
        $row = $this->listQuery($ctx, [])->where('r.id', $id)->first() ?? throw ApiException::notFound('Request');
        $names = DB::table('staff_profiles')->pluck('full_name', 'user_id');

        return $this->rows(collect([$row]))[0] + [
            'dispatchedAt' => Dates::iso($row->dispatched_at),
            'deliveredAt' => Dates::iso($row->delivered_at),
            'items' => DB::table('medicine_request_items')->where('request_id', $id)->orderBy('id')->get()->map(fn ($i) => [
                'medicineId' => Mapper::idOrNull($i->medicine_id),
                'medicineName' => $i->medicine_id !== null ? $this->lk->medicineName($i->medicine_id) : (string) $i->custom_medicine_name,
                'quantity' => (int) $i->quantity,
                'dosageForm' => $i->dosage_form,
                'dosageMg' => Mapper::num($i->dosage_mg),
            ])->all(),
            'history' => DB::table('medicine_request_history')->where('request_id', $id)->orderBy('id')->get()->map(fn ($h) => [
                'fromStatus' => $h->from_status,
                'toStatus' => $h->to_status,
                'changedByName' => $names[$h->changed_by] ?? 'Admin',
                'changedAt' => Dates::iso($h->changed_at),
            ])->all(),
        ];
    }

    /** A new request starts REQUESTED with code {DIST3}{1000+id} and one history row. */
    public function create(AuthContext $ctx, array $b): array
    {
        $staff = $ctx->requireStaff();
        $district = DB::table('districts')->find($staff->district_id) ?? throw ApiException::notFound('District');

        $id = DB::transaction(function () use ($ctx, $b, $staff, $district) {
            $now = Dates::nowDb();
            $id = DB::table('medicine_requests')->insertGetId([
                'partner_id' => $ctx->partnerId(), 'code' => 'TMP-'.bin2hex(random_bytes(6)),
                'requested_by' => $ctx->user->id, 'state_id' => $staff->state_id, 'district_id' => $staff->district_id,
                'status' => 'REQUESTED', 'requested_at' => $now,
            ]);
            $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $district->name), 0, 3));
            DB::table('medicine_requests')->where('id', $id)->update(['code' => $prefix.(1000 + $id)]);
            DB::table('medicine_request_items')->insert(array_map(fn ($i) => [
                'request_id' => $id,
                'medicine_id' => ! empty($i['medicineId']) ? (int) $i['medicineId'] : null,
                'custom_medicine_name' => empty($i['medicineId']) ? trim((string) $i['medicineName']) : null,
                'quantity' => $i['quantity'],
                'dosage_form' => $i['dosageForm'],
                'dosage_mg' => $i['dosageMg'],
            ], $b['items']));
            DB::table('medicine_request_history')->insert([
                'request_id' => $id, 'from_status' => null, 'to_status' => 'REQUESTED', 'changed_by' => $ctx->user->id, 'changed_at' => $now,
            ]);

            return $id;
        });

        return $this->detail($ctx, $id);
    }

    /** One step forward only. ADMIN: → DISPATCHED. PHARMACIST: own request → DELIVERED. */
    public function transition(AuthContext $ctx, int $id, string $to): array
    {
        return $this->move($ctx, $id, function (object $cur) use ($ctx, $to) {
            $next = self::FLOW[array_search($cur->status, self::FLOW, true) + 1] ?? null;
            if ($next !== $to) {
                throw ApiException::invalidState('A '.strtolower($cur->status).' request cannot move to '.strtolower($to).'.');
            }
            if ($ctx->role() === 'ADMIN' && $to !== 'DISPATCHED') {
                throw ApiException::forbidden('Only the pharmacist can confirm delivery.');
            }
            if ($ctx->role() === 'PHARMACIST' && ($to !== 'DELIVERED' || (int) $cur->requested_by !== (int) $ctx->user->id)) {
                throw ApiException::forbidden('You can only confirm receipt of your own dispatched requests.');
            }

            return $to;
        });
    }

    /** ADMIN may revert one step back (not below REQUESTED). */
    public function revert(AuthContext $ctx, int $id): array
    {
        return $this->move($ctx, $id, function (object $cur) {
            $index = array_search($cur->status, self::FLOW, true);
            if ($index === 0) {
                throw ApiException::invalidState('A requested item cannot be reverted further.');
            }

            return self::FLOW[$index - 1];
        });
    }

    /** @param callable(object): string $target returns the new status after checking the rules */
    private function move(AuthContext $ctx, int $id, callable $target): array
    {
        DB::transaction(function () use ($ctx, $id, $target) {
            $cur = $this->visible($ctx)->where('r.id', $id)->lockForUpdate()->first(['r.*']) ?? throw ApiException::notFound('Request');
            $to = $target($cur);
            $now = Dates::nowDb();
            DB::table('medicine_requests')->where('id', $id)->update([
                'status' => $to,
                'dispatched_at' => match ($to) {
                    'REQUESTED' => null,
                    'DISPATCHED' => $cur->status === 'DELIVERED' ? $cur->dispatched_at : $now,
                    default => $cur->dispatched_at,
                },
                'delivered_at' => $to === 'DELIVERED' ? $now : null,
            ]);
            DB::table('medicine_request_history')->insert([
                'request_id' => $id, 'from_status' => $cur->status, 'to_status' => $to, 'changed_by' => $ctx->user->id, 'changed_at' => $now,
            ]);
        });

        return $this->detail($ctx, $id);
    }
}
