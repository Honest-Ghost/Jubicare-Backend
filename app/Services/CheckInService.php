<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\ApiException;
use App\Support\Dates;
use App\Support\Mapper;
use Illuminate\Database\QueryException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "My Attendance" self check-in for field staff (old-app parity): one check-in per user per
 * business day (Asia/Kolkata), never edited. Separate from the counsellor's camp log (CO-07).
 */
final class CheckInService
{
    public function listQuery(AuthContext $ctx): Builder
    {
        return DB::table('staff_checkins')->where('user_id', $ctx->user->id)
            ->orderByDesc('check_date')->orderByDesc('id');
    }

    public function rows(Collection $rows): array
    {
        return $rows->map(fn ($r) => [
            'id' => (string) $r->id,
            'date' => $r->check_date,
            'checkedInAt' => Dates::iso($r->checked_in_at),
            'photo' => $r->photo_attachment_id !== null ? Mapper::fileRef($r->photo_attachment_id) : null,
            'latitude' => $r->latitude !== null ? (float) $r->latitude : null,
            'longitude' => $r->longitude !== null ? (float) $r->longitude : null,
        ])->all();
    }

    public function checkedInToday(AuthContext $ctx): bool
    {
        return DB::table('staff_checkins')->where('user_id', $ctx->user->id)->where('check_date', $ctx->today)->exists();
    }

    /** A second check-in on the same day is a 409 CONFLICT (the unique key also guards races). */
    public function checkIn(AuthContext $ctx, array $b): array
    {
        $ctx->requireStaff();
        if ($this->checkedInToday($ctx)) {
            throw ApiException::conflict('You have already checked in today.');
        }
        $photoOk = DB::table('attachments')->where('id', (int) $b['photoId'])->where('partner_id', $ctx->partnerId())
            ->where('uploaded_by', $ctx->user->id)->exists();
        if (! $photoOk) {
            throw ApiException::validation('photoId', 'The selfie could not be found. Please retake it.');
        }
        try {
            $id = DB::table('staff_checkins')->insertGetId([
                'partner_id' => $ctx->partnerId(), 'user_id' => $ctx->user->id,
                'check_date' => $ctx->today, 'checked_in_at' => Dates::nowDb(),
                'photo_attachment_id' => (int) $b['photoId'],
                'latitude' => $b['latitude'] ?? null, 'longitude' => $b['longitude'] ?? null,
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw ApiException::conflict('You have already checked in today.');
            }
            throw $e;
        }

        return $this->rows(DB::table('staff_checkins')->where('id', $id)->get())[0];
    }
}
