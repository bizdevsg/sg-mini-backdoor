<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Penyimpanan System Logs berbasis file harian.
 *
 * Satu baris JSON per aktivitas, satu file per kategori per hari:
 * storage/logs/activity/{category}/YYYY-MM-DD.log
 */
class SystemActivityLogStore
{
    public function basePath(): string
    {
        return rtrim((string) (config('logging.activity_path') ?: storage_path('logs/activity')), '/\\');
    }

    public function categoryPath(string $category): string
    {
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $category)) {
            throw new InvalidArgumentException('Kategori log tidak valid.');
        }

        return $this->basePath().DIRECTORY_SEPARATOR.$category;
    }

    /**
     * @param  array<string, mixed>  $record  harus berisi category dan created_at (ISO 8601)
     */
    public function append(array $record): void
    {
        $this->appendMany([$record]);
    }

    /**
     * Tulis banyak record sekaligus: satu operasi tulis per file harian
     * (jauh lebih cepat daripada satu tulis per baris saat impor data besar).
     *
     * @param  list<array<string, mixed>>  $records  tiap record berisi category dan created_at (ISO 8601)
     */
    public function appendMany(array $records): void
    {
        $buffers = [];

        foreach ($records as $record) {
            $directory = $this->categoryPath((string) $record['category']);
            $path = $directory.DIRECTORY_SEPARATOR.Carbon::parse($record['created_at'])->toDateString().'.log';

            $buffers[$path] = ($buffers[$path] ?? '')
                .json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
        }

        foreach ($buffers as $path => $contents) {
            $directory = dirname($path);

            if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new \RuntimeException("Folder log tidak bisa dibuat: {$directory}");
            }

            if (file_put_contents($path, $contents, FILE_APPEND | LOCK_EX) === false) {
                throw new \RuntimeException('System log gagal ditulis ke file.');
            }
        }
    }

    /**
     * @return list<string>
     */
    public function categories(): array
    {
        $directories = glob($this->basePath().DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [];

        return array_map('basename', $directories);
    }

    /**
     * File log sebuah kategori, terbaru lebih dulu: ['2026-12-09' => '/path/2026-12-09.log'].
     *
     * @return array<string, string>
     */
    public function files(string $category): array
    {
        $files = [];

        foreach (glob($this->categoryPath($category).DIRECTORY_SEPARATOR.'*.log') ?: [] as $path) {
            $date = basename($path, '.log');

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $files[$date] = $path;
            }
        }

        krsort($files);

        return $files;
    }

    /**
     * Jumlah entri per hari (terbaru dulu), dihitung dari jumlah baris file tanpa decode JSON.
     *
     * @return array<string, int>
     */
    public function dayCounts(string $category, int $limit = 14): array
    {
        $counts = [];

        foreach (array_slice($this->files($category), 0, $limit, true) as $date => $path) {
            $counts[$date] = substr_count((string) file_get_contents($path), "\n");
        }

        return $counts;
    }

    /**
     * Hapus file harian yang lebih tua dari N hari.
     *
     * @return int jumlah file yang dihapus
     */
    public function prune(int $days): int
    {
        $cutoff = now()->subDays($days)->toDateString();
        $deleted = 0;

        foreach ($this->categories() as $category) {
            foreach ($this->files($category) as $date => $path) {
                if ($date < $cutoff && @unlink($path)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}
