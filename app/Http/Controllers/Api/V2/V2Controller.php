<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Dasar semua endpoint API v2. Memakai cache JSON yang sama dengan v1, tetapi dengan kontrak seragam:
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
     * @param  array{search: array<int, string>, sortable: array<string, string>, fields: array<int, string>, default_fields: array<int, string>, per_page?: int}  $spec
     * @param  callable(array<string, mixed>): array<string, mixed>  $transform  bentuk satu item (semua field)
     * @param  array<string, mixed>  $meta  meta tambahan
     */
    protected function collection(Request $request, array $items, array $spec, callable $transform, array $meta = []): JsonResponse
    {
        $items = $this->cache->search($items, (string) $request->query('search', ''), $spec['search']);
        $items = $this->sort($request, $items, $spec['sortable']);

        $perPage = (int) $request->query('per_page', $spec['per_page'] ?? 20);
        $total = count($items);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);
        $fields = $this->requestedFields($request, $spec['fields'], $spec['default_fields']);

        $rows = array_map(
            fn (array $item): array => $this->only($transform($item), $fields),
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
     * @param  array<string, mixed>  $row  semua field item
     * @param  array<int, string>  $allFields
     */
    protected function single(Request $request, array $row, array $allFields): JsonResponse
    {
        $fields = $this->requestedFields($request, $allFields, $allFields);

        return response()->json([
            'success' => true,
            'data' => $this->only($row, $fields),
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
     * @param  array<int, string>  $allFields
     * @param  array<int, string>  $defaultFields
     * @return array<int, string>
     */
    private function requestedFields(Request $request, array $allFields, array $defaultFields): array
    {
        $requested = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('fields', '')))));

        if ($requested === []) {
            return $defaultFields;
        }

        $unknown = array_values(array_diff($requested, $allFields));

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'fields' => ['Field tidak dikenal: '.implode(', ', $unknown).'. Pilihan: '.implode(', ', $allFields).'.'],
            ]);
        }

        // id selalu ikut supaya klien bisa mengidentifikasi item.
        return array_values(array_unique(array_merge(['id'], $requested)));
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $fields
     * @return array<string, mixed>
     */
    private function only(array $row, array $fields): array
    {
        return array_intersect_key($row, array_flip($fields));
    }

    protected function plainText(?string $html): string
    {
        $spaced = (string) preg_replace('/<\/(p|div|li|h[1-6]|tr)>|<br\s*\/?>/i', ' ', (string) $html);
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00a0}]+/u', ' ', $text));
    }

    protected function excerpt(string $plainText, int $limit = 200): string
    {
        return Str::limit($plainText, $limit, '…');
    }

    protected function readingTimeMinutes(string $plainText): int
    {
        return max(1, (int) ceil(str_word_count($plainText) / 200));
    }
}
