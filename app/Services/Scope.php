<?php

namespace App\Services;

use App\Auth\AuthContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Scoped base queries shared by every service, so tenancy and scope are enforced in ONE place:
 *  - ADMIN: whole partner
 *  - DOCTOR: appointments assigned to them (patients: those with such an appointment)
 *  - COUNSELLOR / PHARMACIST: rows in their village scope
 */
final class Scope
{
    public static function appointments(AuthContext $ctx, string $alias = 'a'): Builder
    {
        $q = DB::table("appointments as {$alias}")->where("{$alias}.partner_id", $ctx->partnerId());
        if ($ctx->role() === 'DOCTOR') {
            return $q->where("{$alias}.doctor_id", $ctx->staffId() ?? 0);
        }

        return $ctx->scopeVillages($q, "{$alias}.village_id");
    }

    public static function patients(AuthContext $ctx, string $alias = 'p'): Builder
    {
        $q = DB::table("patients as {$alias}")->where("{$alias}.partner_id", $ctx->partnerId());
        if ($ctx->role() === 'DOCTOR') {
            return $q->whereExists(fn (Builder $sub) => $sub->from('appointments as da')
                ->whereColumn('da.patient_id', "{$alias}.id")->where('da.doctor_id', $ctx->staffId() ?? 0));
        }

        return $ctx->scopeVillages($q, "{$alias}.village_id");
    }
}
