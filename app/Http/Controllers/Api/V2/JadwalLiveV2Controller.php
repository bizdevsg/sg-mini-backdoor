<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class JadwalLiveV2Controller extends V2Controller
{
    /** Jadwal live adalah jadwal harian (jam saja), jadi "sekarang" selalu dihitung dalam waktu Jakarta. */
    private const TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request): JsonResponse
    {
        $this->validateQuery($request);
        $this->cache->ensureJadwalLiveCache();

        $items = $this->cache->jadwalLiveItems();
        $now = Carbon::now(self::TIMEZONE)->startOfMinute();
        $next = $this->nextLive($items, $now);

        return $this->collection($request, $items, [
            'search' => ['title'],
            'sortable' => ['start_time' => 'start_time', 'title' => 'title', 'created_at' => 'created_at'],
        ], [
            'server_time' => $now->toIso8601String(),
            'next_live' => $next,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $this->validateQuery($request);
        $this->cache->ensureJadwalLiveCache();

        $items = $this->cache->jadwalLiveItems();
        $jadwal = $this->cache->findById($items, $id);

        if ($jadwal === null) {
            throw $this->notFound('Jadwal live tidak ditemukan.');
        }

        return $this->single($request, $jadwal);
    }

    /**
     * Sesi berikutnya: jam mulai terdekat yang belum lewat hari ini; bila semua sudah lewat, sesi paling pagi besok.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{id: int, title: string, start_time: string, starts_today: bool}|null
     */
    private function nextLive(array $items, Carbon $now): ?array
    {
        if ($items === []) {
            return null;
        }

        usort($items, fn (array $a, array $b): int => strcmp((string) $a['start_time'], (string) $b['start_time']));

        $current = $now->format('H:i');
        $upcoming = collect($items)->first(fn (array $item): bool => (string) $item['start_time'] >= $current);
        $pick = $upcoming ?? $items[0];

        return [
            'id' => $pick['id'],
            'title' => $pick['title'],
            'start_time' => $pick['start_time'],
            'starts_today' => $upcoming !== null,
        ];
    }
}
