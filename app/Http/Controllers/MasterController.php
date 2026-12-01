<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Services\MasterService;
use App\Support\Listing;
use Illuminate\Http\Request;

/** Contract §2. */
class MasterController extends Controller
{
    private const CSV = [
        'ID' => 'id', 'Name' => 'name', 'Block Name' => 'blockName', 'District Name' => 'districtName', 'State Name' => 'stateName',
    ];

    public function __construct(private readonly MasterService $master) {}

    public function index(Request $request, string $entity)
    {
        $f = Listing::params($request, ['stateId' => Listing::ID, 'districtId' => Listing::ID, 'blockId' => Listing::ID]);
        $columns = array_map(fn ($key) => fn (array $r) => $r[$key] ?? '', self::CSV);

        return Listing::respond($f, $this->master->listQuery($entity, $f), fn ($rows) => $this->master->dtos($rows), [$entity, $columns]);
    }

    public function store(MasterRequest $request, string $entity)
    {
        return $this->ok($this->master->create($entity, $request->validated()));
    }

    public function update(MasterRequest $request, string $entity, int $id)
    {
        return $this->ok($this->master->update($entity, $id, $request->validated()));
    }

    public function options(Request $request, string $entity)
    {
        $f = Listing::params($request, ['stateId' => Listing::ID, 'districtId' => Listing::ID, 'blockId' => Listing::ID]);

        return $this->ok($this->master->options($entity, $f, $this->ctx()));
    }

    public function bundle()
    {
        return $this->ok($this->master->bundle($this->ctx()));
    }
}
