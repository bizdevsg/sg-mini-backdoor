<?php

namespace App\Support;

use App\Models\SystemActivityLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Query ringan di atas file log harian. Selalu mengurutkan terbaru lebih dulu.
 */
class SystemActivityLogQuery
{
    /** @var array<string, mixed> */
    private array $equals = [];

    private ?string $search = null;

    private ?Carbon $from = null;

    private ?Carbon $to = null;

    private ?int $statusMin = null;

    private ?int $statusMax = null;

    public function __construct(private readonly SystemActivityLogStore $store) {}

    public function where(string $field, mixed $value): static
    {
        $this->equals[str_replace('->', '.', $field)] = $value;

        return $this;
    }

    public function search(string $term): static
    {
        $this->search = mb_strtolower($term);

        return $this;
    }

    public function from(Carbon $from): static
    {
        $this->from = $from;

        return $this;
    }

    public function to(Carbon $to): static
    {
        $this->to = $to;

        return $this;
    }

    /** Status HTTP pada context, min termasuk dan max tidak termasuk. */
    public function statusBetween(int $min, int $maxExclusive): static
    {
        $this->statusMin = $min;
        $this->statusMax = $maxExclusive;

        return $this;
    }

    /** Urutan selalu terbaru lebih dulu; method ini ada demi kompatibilitas pemanggilan. */
    public function latest(): static
    {
        return $this;
    }

    /**
     * @return Collection<int, SystemActivityLog>
     */
    public function get(): Collection
    {
        $rows = [];

        foreach ($this->scan() as $row) {
            $rows[] = $row;
        }

        usort($rows, fn (array $a, array $b) => strtotime((string) $b['created_at']) <=> strtotime((string) $a['created_at']));

        return collect($rows)->map(fn (array $row) => SystemActivityLog::fromRow($row));
    }

    public function first(): ?SystemActivityLog
    {
        return $this->get()->first();
    }

    public function sole(): SystemActivityLog
    {
        $logs = $this->get();

        if ($logs->count() !== 1) {
            throw new RuntimeException("Diharapkan tepat 1 log, ditemukan {$logs->count()}.");
        }

        return $logs->first();
    }

    public function exists(): bool
    {
        foreach ($this->scan() as $unused) {
            return true;
        }

        return false;
    }

    public function count(): int
    {
        if ($this->isUnfiltered()) {
            $total = 0;

            foreach ($this->categoriesToScan() as $category) {
                foreach ($this->store->files($category) as $path) {
                    $total += substr_count((string) file_get_contents($path), "\n");
                }
            }

            return $total;
        }

        $total = 0;

        foreach ($this->scan() as $unused) {
            $total++;
        }

        return $total;
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage();
        $offset = ($page - 1) * $perPage;
        $total = 0;
        $items = [];

        foreach ($this->scan() as $row) {
            if ($total >= $offset && count($items) < $perPage) {
                $items[] = SystemActivityLog::fromRow($row);
            }

            $total++;
        }

        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
    }

    /**
     * Hitung nilai unik per field dalam satu kali baca file.
     *
     * @param  list<string>  $fields
     * @return array<string, array<string, int>>
     */
    public function facets(array $fields): array
    {
        $result = array_fill_keys($fields, []);

        foreach ($this->scan() as $row) {
            foreach ($fields as $field) {
                $value = $row[$field] ?? null;

                if ($value !== null && $value !== '') {
                    $result[$field][(string) $value] = ($result[$field][(string) $value] ?? 0) + 1;
                }
            }
        }

        foreach ($result as &$counts) {
            ksort($counts);
        }

        return $result;
    }

    /**
     * Baris log mentah yang cocok, terbaru lebih dulu per kategori.
     *
     * @return \Generator<int, array<string, mixed>>
     */
    private function scan(): \Generator
    {
        $fromDate = $this->from?->toDateString();
        $toDate = $this->to?->toDateString();

        foreach ($this->categoriesToScan() as $category) {
            foreach ($this->store->files($category) as $date => $path) {
                if (($fromDate !== null && $date < $fromDate) || ($toDate !== null && $date > $toDate)) {
                    continue;
                }

                $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

                for ($i = count($lines) - 1; $i >= 0; $i--) {
                    $row = json_decode($lines[$i], true);

                    if (is_array($row) && $this->matches($row)) {
                        yield $row;
                    }
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function categoriesToScan(): array
    {
        if (isset($this->equals['category'])) {
            return [(string) $this->equals['category']];
        }

        return $this->store->categories();
    }

    private function isUnfiltered(): bool
    {
        return array_diff_key($this->equals, ['category' => true]) === []
            && $this->search === null && $this->from === null && $this->to === null
            && $this->statusMin === null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function matches(array $row): bool
    {
        foreach ($this->equals as $field => $expected) {
            $actual = str_starts_with($field, 'context.') ? data_get($row, $field) : ($row[$field] ?? null);

            if ((string) $actual !== (string) $expected) {
                return false;
            }
        }

        if ($this->from !== null || $this->to !== null) {
            $timestamp = strtotime((string) ($row['created_at'] ?? ''));

            if (($this->from !== null && $timestamp < $this->from->timestamp)
                || ($this->to !== null && $timestamp > $this->to->timestamp)) {
                return false;
            }
        }

        if ($this->statusMin !== null) {
            $status = $row['context']['status_code'] ?? null;

            if (! is_numeric($status) || $status < $this->statusMin || $status >= $this->statusMax) {
                return false;
            }
        }

        if ($this->search !== null) {
            $haystack = mb_strtolower(implode("\n", [
                $row['description'] ?? '', $row['event'] ?? '', $row['ip_address'] ?? '',
                $row['user_name'] ?? '', $row['user_email'] ?? '',
            ]));

            if (! str_contains($haystack, $this->search)) {
                return false;
            }
        }

        return true;
    }
}
