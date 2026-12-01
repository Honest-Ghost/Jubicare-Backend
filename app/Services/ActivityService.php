<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\ApiException;
use App\Support\Dates;
use App\Support\Listing;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Activities (CO-08/CO-09, AD-15): counsellors keep drafts; admins see submitted only. */
final class ActivityService
{
    public function __construct(private readonly Lookups $lk, private readonly PatientService $patients) {}

    /** ADMIN: SUBMITTED in the partner. COUNSELLOR: own, drafts included. */
    private function visible(AuthContext $ctx): Builder
    {
        $q = DB::table('activities')->where('partner_id', $ctx->partnerId());

        return $ctx->isAdmin() ? $q->where('status', 'SUBMITTED') : $q->where('created_by', $ctx->requireStaff()->id);
    }

    public function listQuery(AuthContext $ctx, array $f): Builder
    {
        $q = $this->visible($ctx)->orderByDesc('activity_date')->orderByDesc('id');
        foreach (['stateId' => 'state_id', 'districtId' => 'district_id', 'status' => 'status'] as $key => $col) {
            if (! empty($f[$key])) {
                $q->where($col, $f[$key]);
            }
        }
        if (! empty($f['q'])) {
            $q->where('topic', 'like', Listing::like($f['q']));
        }

        return $q;
    }

    public function rows(Collection $rows): array
    {
        return $rows->map(fn ($a) => [
            'id' => (string) $a->id,
            'type' => $a->type,
            'topic' => $a->topic,
            'venue' => $a->venue,
            'activityDate' => $a->activity_date,
            'villageId' => (string) $a->village_id,
            'villageName' => $this->lk->villageName($a->village_id),
            'districtName' => $this->lk->districtName($a->district_id),
            'stateName' => $this->lk->stateName($a->state_id),
            'totalMale' => (int) $a->total_male,
            'totalFemale' => (int) $a->total_female,
            'status' => $a->status,
            'createdByName' => $this->lk->staffName($a->created_by) ?? '',
            'photos' => UploadService::photosOf('activity_id', (int) $a->id),
        ])->all();
    }

    public function detail(AuthContext $ctx, int $id): array
    {
        return $this->rows($this->visible($ctx)->where('id', $id)->get())[0] ?? throw ApiException::notFound('Activity');
    }

    /** The camp date defaults to today (may be an earlier day); DRAFT stays private, SUBMITTED publishes it to AD-15. */
    public function create(AuthContext $ctx, array $b): array
    {
        $staff = $ctx->requireStaff();
        $village = $this->patients->villageInScope($ctx, $b['villageId']);
        $id = DB::transaction(function () use ($ctx, $b, $staff, $village) {
            $id = DB::table('activities')->insertGetId([
                'partner_id' => $ctx->partnerId(), 'created_by' => $staff->id, 'type' => $b['type'], 'topic' => trim($b['topic']),
                'venue' => isset($b['venue']) ? (trim($b['venue']) ?: null) : null,
                'activity_date' => $b['activityDate'] ?? $ctx->today, 'village_id' => $village->id, 'district_id' => $village->district_id,
                'state_id' => $village->state_id, 'total_male' => $b['totalMale'], 'total_female' => $b['totalFemale'],
                'status' => $b['status'], 'created_at' => Dates::nowDb(),
            ]);
            UploadService::claim($ctx, $b['photoIds'], 'activity_id', $id);

            return $id;
        });

        return $this->detail($ctx, $id);
    }

    /** Only the author can edit, and only while the activity is a DRAFT. */
    public function update(AuthContext $ctx, int $id, array $b): array
    {
        $staff = $ctx->requireStaff();
        DB::transaction(function () use ($ctx, $id, $b, $staff) {
            $row = DB::table('activities')->where('id', $id)->where('created_by', $staff->id)->lockForUpdate()->first()
                ?? throw ApiException::notFound('Activity');
            if ($row->status !== 'DRAFT') {
                throw ApiException::invalidState('A submitted activity can no longer be edited.');
            }
            $cols = [];
            foreach (['type' => 'type', 'topic' => 'topic', 'venue' => 'venue', 'activityDate' => 'activity_date', 'totalMale' => 'total_male', 'totalFemale' => 'total_female', 'status' => 'status'] as $key => $col) {
                if (array_key_exists($key, $b)) {
                    $cols[$col] = is_string($b[$key]) ? trim($b[$key]) : $b[$key];
                }
            }
            if (! empty($b['villageId'])) {
                $v = $this->patients->villageInScope($ctx, $b['villageId']);
                $cols += ['village_id' => $v->id, 'district_id' => $v->district_id, 'state_id' => $v->state_id];
            }
            if ($cols) {
                DB::table('activities')->where('id', $id)->update($cols);
            }
            if (array_key_exists('photoIds', $b)) {
                UploadService::claim($ctx, $b['photoIds'], 'activity_id', $id);
            }
        });

        return $this->detail($ctx, $id);
    }
}
