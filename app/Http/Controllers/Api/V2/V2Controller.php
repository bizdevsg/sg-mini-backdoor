<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Dasar semua endpoint API v2. Isi tiap item sama persis dengan v1 (cache JSON yang sama); yang berbeda kontraknya:
 *
 *  - sukses : { success: true, data, meta, links }
 *  - gagal  : format ApiErrorRenderer yang sama dengan v1 ({ success: false, error: {...} })
 *  - query  : page, per_page, search, sort (awali "-" untuk menurun), fields (pilih kolom), plus filter per endpoint.
 *    Nilai yang tidak dikenal ditolak dengan 422, bukan diabaikan diam-diam seperti di v1.
 */
abstract class V2Controller extends Controller
{
    public function __construct(
        protected readonly ApiJsonCacheService $cache,
    ) {}

    /**
     * Validasi parameter query umum. Aturan tambahan datang dari endpoint masing-masing.
     *
     * @param  array<string, mixed>  $extraRules
     * @return array<string, mixed>
     */
    protected function validateQuery(Request $request, array $extraRules = []): array
    {
        return $request->validate(array_merge([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort' => ['sometimes', 'nullable', 'string', 'max:50'],
            'fields' => ['sometimes', 'nullable', 'string', 'max:200'],
        ], $extraRules));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items  data mentah dari cache, sudah difilter endpoint
     * @param  array{search: array<int, string>, sortable: array<string, string>, per_page?: int}  $spec
     * @param  array<string, mixed>  $meta  meta tambahan
     */
    protected function collection(Request $request, array $items, array $spec, array $meta = []): JsonResponse
    {
        $items = $this->cache->search($items, (string) $request->query('search', ''), $spec['search']);
        $items = $this->sort($request, $items, $spec['sortable']);

        $perPage = (int) $request->query('per_page', $spec['per_page'] ?? 20);
        $total = count($items);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);
        $rows = array_map(
            fn (array $item): array => $this->selectFields($request, $item),
            array_slice($items, ($page - 1) * $perPage, $perPage)
        );

        return response()->json([
            'success' => true,
            'data' => $rows,
            'meta' => array_merge([
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ], $meta),
            'links' => [
                'self' => $request->fullUrlWithQuery(['page' => $page]),
                'prev' => $page > 1 ? $request->fullUrlWithQuery(['page' => $page - 1]) : null,
                'next' => $page < $lastPage ? $request->fullUrlWithQuery(['page' => $page + 1]) : null,
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function single(Request $request, array $row): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->selectFields($request, $row),
        ]);
    }

    protected function notFound(string $message): ApiException
    {
        return new ApiException(404, 'NOT_FOUND', $message);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, string>  $sortable  nama publik => path field di data
     * @return array<int, array<string, mixed>>
     */
    private function sort(Request $request, array $items, array $sortable): array
    {
        $sort = trim((string) $request->query('sort', ''));

        if ($sort === '' || $sortable === []) {
            return $items;
        }

        $descending = str_starts_with($sort, '-');
        $name = ltrim($sort, '-');

        if (! isset($sortable[$name])) {
            throw ValidationException::withMessages([
                'sort' => ['Nilai sort tidak didukung. Pilihan: '.implode(', ', array_keys($sortable)).' (awali dengan "-" untuk menurun).'],
            ]);
        }

        $path = $sortable[$name];
        $normalize = fn (array $item): mixed => is_string($value = data_get($item, $path)) ? mb_strtolower($value) : $value;

        usort($items, fn (array $a, array $b): int => $descending
            ? $normalize($b) <=> $normalize($a)
            : $normalize($a) <=> $normalize($b));

        return $items;
    }

    /**
     * Tanpa ?fields item dikembalikan utuh.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function selectFields(Request $request, array $row): array
    {
        $requested = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('fields', '')))));

        if ($requested === []) {
            return $row;
        }

        $unknown = array_values(array_diff($requested, array_keys($row)));

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'fields' => ['Field tidak dikenal: '.implode(', ', $unknown).'. Pilihan: '.implode(', ', array_keys($row)).'.'],
            ]);
        }

        // id selalu ikut supaya klien bisa mengidentifikasi item.
        return array_intersect_key($row, array_flip(['id', ...$requested]));
    }
}
