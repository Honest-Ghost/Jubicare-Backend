<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\Dates;
use App\Support\Listing;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Pregnant women list (AD-16), read-only, built on the shared patient row mapper. */
final class PregnantService
{
    public function __construct(private readonly PatientRows $patients) {}

    public function listQuery(AuthContext $ctx, array $f): Builder
    {
        $latest = DB::table('appointments')->selectRaw('patient_id, MAX(appointment_date) AS last_date')->groupBy('patient_id');
        $q = DB::table('pregnant_records as r')->join('patients as p', 'p.id', '=', 'r.patient_id')
            ->leftJoinSub($latest, 'la', 'la.patient_id', '=', 'p.id')
            ->where('r.partner_id', $ctx->partnerId())->where('r.is_active', 1)
            ->select(['r.id as record_id', 'r.trimester', 'r.created_at as record_created_at', 'p.*'])
            ->orderByRaw('la.last_date IS NULL')->orderByDesc('la.last_date')->orderByDesc('r.id');
        foreach (['stateId' => 'p.state_id', 'districtId' => 'p.district_id'] as $key => $col) {
            if (! empty($f[$key])) {
                $q->where($col, $f[$key]);
            }
        }
        if (! empty($f['q'])) {
            $like = Listing::like($f['q']);
            $q->where(fn ($w) => $w->where('p.name', 'like', $like)->orWhere('p.contact_no', 'like', $like));
        }

        return $q;
    }

    public function rows(Collection $rows, AuthContext $ctx): array
    {
        $patientRows = $this->patients->rows($rows, $ctx);
        $outcomes = self::latestOutcomes($rows->pluck('record_id')->all());

        return $rows->values()->map(function ($r, $i) use ($patientRows, $outcomes) {
            $p = $patientRows[$i];

            return [
                'id' => (string) $r->record_id,
                'patientId' => $p['id'],
                'displayId' => $p['displayId'],
                'name' => $p['name'],
                'gender' => $p['gender'],
                'appointmentDate' => $p['latestAppointmentDate'],
                'address' => implode(', ', [$p['villageName'], $p['blockName'], $p['districtName'], $p['stateName']]),
                'symptoms' => $p['symptoms'],
                'diseases' => $p['diseases'],
                'medicines' => $p['medicines'],
                'contactNo' => $p['contactNo'],
                'addedBy' => $p['addedBy'],
                'trimester' => $r->trimester,
                'callStatus' => $outcomes[$r->record_id] ?? 'NOT_CALLED',
                'createdAt' => Dates::iso($r->record_created_at),
            ];
        })->all();
    }

    /** Call status = outcome of the latest call for the record (NOT_CALLED when none). */
    public static function latestOutcomes(array $recordIds): array
    {
        $out = [];
        $calls = DB::table('pregnant_calls')->whereIn('record_id', $recordIds ?: [0])->orderBy('called_at')->orderBy('id')->get();
        foreach ($calls as $c) {
            $out[$c->record_id] = $c->outcome;
        }

        return $out;
    }
}
