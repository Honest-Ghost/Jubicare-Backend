<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Per-request name lookups (the mock's Lookups). Master tables are small, so each map is
 * loaded once per request on first use. Also batches the clinical joins of appointments.
 */
final class Lookups
{
    /** @var array<string, array<int, string>> */
    private array $maps = [];

    public function stateName(int|string|null $id): string
    {
        return $this->name('states', $id);
    }

    public function districtName(int|string|null $id): string
    {
        return $this->name('districts', $id);
    }

    public function blockName(int|string|null $id): string
    {
        return $this->name('blocks', $id);
    }

    public function villageName(int|string|null $id): string
    {
        return $this->name('villages', $id);
    }

    public function diseaseName(int|string $id): string
    {
        return $this->name('diseases', $id);
    }

    public function symptomName(int|string $id): string
    {
        return $this->name('symptoms', $id);
    }

    public function medicineName(int|string $id): string
    {
        return $this->name('medicines', $id);
    }

    public function staffName(int|string|null $id): ?string
    {
        if ($id === null) {
            return null;
        }
        $this->maps['staff'] ??= DB::table('staff_profiles')->pluck('full_name', 'id')->all();

        return $this->maps['staff'][(int) $id] ?? null;
    }

    /** "Village, Block, District, State" */
    public function address(object $row): string
    {
        return implode(', ', array_filter([
            $this->villageName($row->village_id),
            $this->blockName($row->block_id),
            $this->districtName($row->district_id),
            $this->stateName($row->state_id),
        ]));
    }

    /**
     * Symptoms, diseases and prescription lines for many appointments (3 queries).
     *
     * @param  iterable<int>  $appointmentIds
     * @return array{symptoms: array<int, list<int>>, diseases: array<int, list<int>>, prescription: array<int, list<object>>}
     */
    public function clinical(iterable $appointmentIds): array
    {
        $ids = array_values(array_unique(array_map('intval', is_array($appointmentIds) ? $appointmentIds : iterator_to_array($appointmentIds))));
        $out = ['symptoms' => [], 'diseases' => [], 'prescription' => []];
        if ($ids === []) {
            return $out;
        }
        foreach (array_chunk($ids, 1000) as $chunk) {
            foreach (DB::table('appointment_symptoms')->whereIn('appointment_id', $chunk)->orderBy('symptom_id')->get() as $r) {
                $out['symptoms'][$r->appointment_id][] = (int) $r->symptom_id;
            }
            foreach (DB::table('appointment_diseases')->whereIn('appointment_id', $chunk)->orderBy('disease_id')->get() as $r) {
                $out['diseases'][$r->appointment_id][] = (int) $r->disease_id;
            }
            foreach (DB::table('prescription_items')->whereIn('appointment_id', $chunk)->orderBy('id')->get() as $r) {
                $out['prescription'][$r->appointment_id][] = $r;
            }
        }

        return $out;
    }

    /** Names for a list of ids using one of the name maps. */
    public function names(string $table, ?array $ids): array
    {
        return array_map(fn ($id) => $this->name($table, $id), $ids ?? []);
    }

    /** [{id, name}] option list for a list of ids. */
    public function options(string $table, ?array $ids): array
    {
        return array_map(fn ($id) => ['id' => (string) $id, 'name' => $this->name($table, $id)], $ids ?? []);
    }

    /** Prescription lines as [{medicineId, name, quantity}]. */
    public function medicineLines(?array $lines, string $nameKey = 'name'): array
    {
        return array_map(fn ($l) => [
            'medicineId' => (string) $l->medicine_id,
            $nameKey => $this->medicineName($l->medicine_id),
            'quantity' => (int) $l->quantity,
        ], $lines ?? []);
    }

    private function name(string $table, int|string|null $id): string
    {
        if ($id === null) {
            return '';
        }
        $this->maps[$table] ??= DB::table($table)->pluck('name', 'id')->all();

        return $this->maps[$table][(int) $id] ?? '';
    }
}
