<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\ApiException;
use App\Support\Listing;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Master data (contract §2): geography + clinical masters. No deletes. */
final class MasterService
{
    public const ENTITIES = ['states', 'districts', 'blocks', 'villages', 'diseases', 'symptoms', 'medicines'];

    private const LOCATIONS = ['states', 'districts', 'blocks', 'villages'];

    /** Direct parent column used for "unique within parent". */
    private const PARENT = ['districts' => 'state_id', 'blocks' => 'district_id', 'villages' => 'block_id'];

    public function __construct(private readonly Lookups $lk) {}

    public function listQuery(string $entity, array $f): Builder
    {
        $q = DB::table($entity)->select('*')->orderBy('id');
        foreach (['stateId' => 'state_id', 'districtId' => 'district_id', 'blockId' => 'block_id'] as $key => $col) {
            if (! empty($f[$key]) && $this->hasColumn($entity, $col)) {
                $q->where($col, $f[$key]);
            }
        }
        if (! empty($f['q'])) {
            $q->where('name', 'like', Listing::like($f['q']));
        }

        return $q;
    }

    /** Row → DTO with parent names (districts → state; blocks → +district; villages → +block). */
    public function dto(object $row): array
    {
        $dto = ['id' => (string) $row->id, 'name' => $row->name];
        if (isset($row->state_id)) {
            $dto += ['stateId' => (string) $row->state_id, 'stateName' => $this->lk->stateName($row->state_id)];
        }
        if (isset($row->district_id)) {
            $dto += ['districtId' => (string) $row->district_id, 'districtName' => $this->lk->districtName($row->district_id)];
        }
        if (isset($row->block_id)) {
            $dto += ['blockId' => (string) $row->block_id, 'blockName' => $this->lk->blockName($row->block_id)];
        }

        return $dto;
    }

    public function dtos(Collection $rows): array
    {
        return $rows->map(fn ($r) => $this->dto($r))->all();
    }

    public function create(string $entity, array $body): array
    {
        $row = $this->withParents($entity, $body);
        $this->assertUniqueName($entity, $row);
        $id = DB::table($entity)->insertGetId($row);

        return $this->dto(DB::table($entity)->find($id));
    }

    public function update(string $entity, int $id, array $body): array
    {
        $current = DB::table($entity)->find($id) ?? throw ApiException::notFound('Record');
        $patch = $this->withParents($entity, $body);
        if ($patch === []) {
            throw ApiException::validation('name', 'Nothing to update');
        }
        $this->assertUniqueName($entity, array_merge((array) $current, $patch), $id);
        DB::table($entity)->where('id', $id)->update($patch);

        return $this->dto(DB::table($entity)->find($id));
    }

    /** Location options for non-admin callers are restricted to their scope. */
    public function options(string $entity, array $f, AuthContext $ctx): array
    {
        $q = $this->listQuery($entity, $f)->reorder()->orderBy('name')->select(['id', 'name']);
        if (in_array($entity, self::LOCATIONS, true) && $ctx->villageIds !== null) {
            $col = ['states' => 'state_id', 'districts' => 'district_id', 'blocks' => 'block_id', 'villages' => 'id'][$entity];
            $q->whereIn('id', DB::table('villages')->whereIn('id', $ctx->villageIds ?: [0])->select($col));
        }
        if (! empty($f['q'])) {
            $q->limit(50);
        }

        return $q->get()->map(fn ($r) => ['id' => (string) $r->id, 'name' => $r->name])->all();
    }

    /** Offline bundle: scoped geography, clinical masters and static option lists. */
    public function bundle(AuthContext $ctx): array
    {
        $scoped = function (string $entity) use ($ctx) {
            $ids = array_column($this->options($entity, [], $ctx), 'id');

            return $this->dtos(DB::table($entity)->whereIn('id', $ids ?: [0])->orderBy('id')->get());
        };
        $named = fn (string $t) => DB::table($t)->orderBy('id')->get(['id', 'name'])
            ->map(fn ($r) => ['id' => (string) $r->id, 'name' => $r->name])->all();

        return [
            'generatedAt' => \App\Support\Dates::nowIso(),
            'states' => $scoped('states'),
            'districts' => $scoped('districts'),
            'blocks' => $scoped('blocks'),
            'villages' => $scoped('villages'),
            'diseases' => $named('diseases'),
            'symptoms' => $named('symptoms'),
            'medicines' => $named('medicines'),
            'options' => Options::bundleLists(),
        ];
    }

    /** Parent ids are derived server-side from the direct parent (village → block → district → state). */
    private function withParents(string $entity, array $body): array
    {
        $row = isset($body['name']) ? ['name' => trim($body['name'])] : [];
        if ($entity === 'districts' && ! empty($body['stateId'])) {
            $row['state_id'] = (DB::table('states')->find($body['stateId']) ?? throw ApiException::notFound('State'))->id;
        }
        if ($entity === 'blocks' && ! empty($body['districtId'])) {
            $d = DB::table('districts')->find($body['districtId']) ?? throw ApiException::notFound('District');
            $row += ['district_id' => $d->id, 'state_id' => $d->state_id];
        }
        if ($entity === 'villages' && ! empty($body['blockId'])) {
            $b = DB::table('blocks')->find($body['blockId']) ?? throw ApiException::notFound('Block');
            $row += ['block_id' => $b->id, 'district_id' => $b->district_id, 'state_id' => $b->state_id];
        }

        return $row;
    }

    /** Names are unique within their parent (state name globally, district per state, …) → 409. */
    private function assertUniqueName(string $entity, array $row, ?int $exceptId = null): void
    {
        $q = DB::table($entity)->where('name', $row['name'] ?? '');
        if (isset(self::PARENT[$entity])) {
            $q->where(self::PARENT[$entity], $row[self::PARENT[$entity]] ?? 0);
        }
        if ($exceptId) {
            $q->where('id', '<>', $exceptId);
        }
        if ($q->exists()) {
            throw ApiException::conflict("\"{$row['name']}\" already exists", 'name');
        }
    }

    private function hasColumn(string $entity, string $col): bool
    {
        return match ($col) {
            'state_id' => in_array($entity, ['districts', 'blocks', 'villages'], true),
            'district_id' => in_array($entity, ['blocks', 'villages'], true),
            'block_id' => $entity === 'villages',
            default => false,
        };
    }
}
