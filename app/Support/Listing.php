<?php

namespace App\Support;

use Generator;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One helper for every list endpoint (contract header):
 *   page (1-based), pageSize (default 25, max 100), q, sort, format=csv + endpoint filters.
 * Paginated JSON { data, meta } or the full filtered list as CSV.
 */
final class Listing
{
    public const ID = ['nullable', 'string', 'regex:/^\d+$/'];

    public const DATE = ['nullable', 'date_format:Y-m-d'];

    /** Validates list query params (+ endpoint filters). Unknown query params are ignored. */
    public static function params(Request $request, array $filters = []): array
    {
        $rules = [
            'page' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', 'max:50'],
            'format' => ['nullable', 'in:csv'],
        ] + $filters;
        $data = Validator::make($request->query(), $rules)->validate();
        $data['page'] = (int) ($data['page'] ?? 1);
        $data['pageSize'] = (int) ($data['pageSize'] ?? 25);
        $data['q'] = isset($data['q']) ? trim($data['q']) : null;

        return $data;
    }

    /** Escapes LIKE wildcards for a "contains" search. */
    public static function like(string $q): string
    {
        return '%'.addcslashes($q, '\\%_').'%';
    }

    /**
     * @param callable(\Illuminate\Support\Collection): array $map maps a batch of DB rows to DTOs
     * @param array{0: string, 1: array<string, callable>}|null $csv [entity, columns]
     */
    public static function respond(array $params, Builder $query, callable $map, ?array $csv = null, array $extraMeta = []): JsonResponse|StreamedResponse
    {
        if (($params['format'] ?? null) === 'csv' && $csv) {
            return Csv::download($csv[0], $csv[1], self::batches($query, $map));
        }
        $total = (clone $query)->reorder()->count();
        $rows = $map((clone $query)->forPage($params['page'], $params['pageSize'])->get());

        return self::json($rows, $params, $total, $extraMeta);
    }

    /** Same as respond() for lists already built in PHP. */
    public static function respondArray(array $params, array $rows, ?array $csv = null, array $extraMeta = []): JsonResponse|StreamedResponse
    {
        if (($params['format'] ?? null) === 'csv' && $csv) {
            return Csv::download($csv[0], $csv[1], $rows);
        }
        $page = array_slice($rows, ($params['page'] - 1) * $params['pageSize'], $params['pageSize']);

        return self::json($page, $params, count($rows), $extraMeta);
    }

    private static function json(array $rows, array $params, int $total, array $extraMeta): JsonResponse
    {
        $meta = [
            'page' => $params['page'],
            'pageSize' => $params['pageSize'],
            'total' => $total,
            'totalPages' => max(1, (int) ceil($total / $params['pageSize'])),
        ] + $extraMeta;

        return response()->json(['data' => array_values($rows), 'meta' => $meta]);
    }

    private static function batches(Builder $query, callable $map): Generator
    {
        for ($page = 1; ; $page++) {
            $batch = (clone $query)->forPage($page, 500)->get();
            if ($batch->isEmpty()) {
                return;
            }
            yield from $map($batch);
        }
    }
}
