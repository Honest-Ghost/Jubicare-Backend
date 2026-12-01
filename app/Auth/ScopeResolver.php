<?php

namespace App\Auth;

use Illuminate\Support\Facades\DB;

/**
 * resolveScope (03 §0): the villages a staff member may see, in order of precedence:
 *   1) explicit village access  2) villages of the blocks in block access
 *   3) their own village        4) villages of their own block   5) villages of their own district.
 */
final class ScopeResolver
{
    /** @return list<int> */
    public static function villageIds(object $staff): array
    {
        $explicit = DB::table('staff_village_access')->where('staff_id', $staff->id)->pluck('village_id');
        if ($explicit->isNotEmpty()) {
            return self::ints($explicit);
        }

        $blocks = DB::table('staff_block_access')->where('staff_id', $staff->id)->pluck('block_id');
        if ($blocks->isNotEmpty()) {
            return self::ints(DB::table('villages')->whereIn('block_id', $blocks)->pluck('id'));
        }
        if ($staff->village_id !== null) {
            return [(int) $staff->village_id];
        }
        if ($staff->block_id !== null) {
            return self::ints(DB::table('villages')->where('block_id', $staff->block_id)->pluck('id'));
        }

        return self::ints(DB::table('villages')->where('district_id', $staff->district_id)->pluck('id'));
    }

    /** @return list<int> */
    private static function ints(iterable $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $out[] = (int) $id;
        }

        return $out;
    }
}
