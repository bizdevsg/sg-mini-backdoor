<?php

namespace App\Http\Controllers;

use App\Models\SystemActivityLog;
use App\Support\SystemActivityLogStore;
use App\Support\SystemActivitySubjectCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

class SystemLogController extends Controller
{
    public function show(Request $request, string $category): View
    {
        $allowedCategories = ['login', 'api', 'data', 'error'];
        $withModules = ['api', 'data', 'error'];
        $subjectMeta = [
            'api' => SystemActivitySubjectCatalog::api(),
            'data' => SystemActivitySubjectCatalog::data(),
            'error' => ['api' => 'API', 'admin' => 'Admin Panel'],
        ];

        abort_unless(in_array($category, $allowedCategories, true), 404);

        $activeModule = in_array($category, $withModules, true)
            ? (string) $request->query('module', '')
            : '';

        $logsQuery = SystemActivityLog::query()->where('category', $category);

        if (
            in_array($category, $withModules, true)
            && $activeModule !== ''
            && array_key_exists($activeModule, $subjectMeta[$category])
        ) {
            $logsQuery->where('subject', $activeModule);
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', 'regex:/^([2-5]xx|[1-5]\d{2})$/'],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $activeEvent = (string) ($filters['event'] ?? '');
        $dateFrom = (string) ($filters['date_from'] ?? '');
        $dateTo = (string) ($filters['date_to'] ?? '');
        $activeStatus = in_array($category, $withModules, true)
            ? (string) ($filters['status'] ?? '')
            : '';

        if ($search !== '') {
            $logsQuery->search($search);
        }

        if ($activeEvent !== '') {
            $logsQuery->where('event', $activeEvent);
        }

        if ($activeStatus !== '') {
            $isGroup = str_ends_with($activeStatus, 'xx');
            $base = $isGroup ? ((int) $activeStatus[0]) * 100 : (int) $activeStatus;

            $logsQuery->statusBetween($base, $base + ($isGroup ? 100 : 1));
        }

        // Default tampilan per hari (hari ini). Rentang manual (since/until) menggantikan mode harian.
        $rangeMode = $dateFrom !== '' || $dateTo !== '';
        $day = Carbon::parse($filters['date'] ?? today()->toDateString())->startOfDay();

        if ($day->isFuture()) {
            $day = today();
        }

        // Jendela waktu yang dipakai daftar, ringkasan, dan filter modul/event: satu hari, atau rentang kustom.
        $window = function ($query) use ($rangeMode, $day, $dateFrom, $dateTo) {
            if (! $rangeMode) {
                return $query->from($day->copy()->startOfDay())->to($day->copy()->endOfDay());
            }

            if ($dateFrom !== '') {
                $query->from(Carbon::parse($dateFrom)->startOfMinute());
            }

            if ($dateTo !== '') {
                $to = Carbon::parse($dateTo);

                // Tanpa jam (hanya tanggal) = sampai akhir hari; dengan jam = sampai akhir menit itu.
                $query->to(strlen($dateTo) > 10 ? $to->endOfMinute() : $to->endOfDay());
            }

            return $query;
        };

        $window($logsQuery);

        $facets = $window(SystemActivityLog::query()->where('category', $category))
            ->facets(['event', 'subject', 'user_name', 'ip_address']);

        $histFrom = $rangeMode
            ? ($dateFrom !== '' ? Carbon::parse($dateFrom) : Carbon::parse($dateTo)->subDay())
            : $day->copy()->startOfDay();
        $histTo = $rangeMode
            ? ($dateTo !== '' ? Carbon::parse($dateTo) : now())
            : $day->copy()->endOfDay();

        if ($histTo->lessThanOrEqualTo($histFrom)) {
            $histTo = $histFrom->copy()->addDay();
        }

        $breakdown = $window(SystemActivityLog::query()->where('category', $category))
            ->breakdown(['event', 'ip_address', 'user_name', 'subject']);

        // Semua nilai ditampilkan (daftar bisa di-scroll); dibatasi 500 baris per tab agar halaman tetap ringan.
        $topLimit = 500;
        $top = [
            'event' => $breakdown['event'],
            'ip' => $breakdown['ip_address'],
            'user' => $breakdown['user_name'],
            'module' => $breakdown['subject'],
        ];
        $topTotals = array_map('count', $top);
        $top = array_map(fn (array $rows) => array_slice($rows, 0, $topLimit, true), $top);

        $stats = [
            'total' => array_sum($facets['event']),
            'users' => count($facets['user_name']),
            'ips' => count($facets['ip_address']),
            'errors' => in_array($category, $withModules, true)
                ? $window(SystemActivityLog::query()->where('category', $category))->statusBetween(400, 600)->count()
                : null,
        ];

        $eventOptions = array_keys($facets['event']);

        $logs = $logsQuery->paginate(20)->withQueryString();

        $categoryMeta = [
            'login' => [
                'label' => 'Login',
                'icon' => 'fa-right-to-bracket',
                'description' => 'Aktivitas masuk dan keluar admin panel.',
                'accent' => 'blue',
            ],
            'api' => [
                'label' => 'API',
                'icon' => 'fa-plug',
                'description' => 'Akses semua endpoint /api/v1 dengan pengkategorian per modul API.',
                'accent' => 'gold',
            ],
            'data' => [
                'label' => 'Data',
                'icon' => 'fa-database',
                'description' => 'Aktivitas CRUD dan perubahan data dari semua menu backdoor admin.',
                'accent' => 'emerald',
            ],
            'error' => [
                'label' => 'Error',
                'icon' => 'fa-triangle-exclamation',
                'description' => 'Semua error dan akses ditolak (403, 404, 419, 429, 5xx) dari admin panel dan API.',
                'accent' => 'red',
            ],
        ];

        $counts = [
            'login' => SystemActivityLog::query()->where('category', 'login')->count(),
            'api' => SystemActivityLog::query()->where('category', 'api')->count(),
            'data' => SystemActivityLog::query()->where('category', 'data')->count(),
            'error' => SystemActivityLog::query()->where('category', 'error')->count(),
        ];

        $moduleCounts = in_array($category, $withModules, true) ? $facets['subject'] : [];

        return view('system-logs.show', [
            'activeCategory' => $category,
            'activeModule' => $activeModule,
            'search' => $search,
            'activeStatus' => $activeStatus,
            'statusOptions' => [
                'Kelompok' => ['2xx' => '2xx Sukses', '3xx' => '3xx Redirect', '4xx' => '4xx Error klien', '5xx' => '5xx Error server'],
                'Kode' => ['200' => '200', '201' => '201', '302' => '302', '401' => '401', '403' => '403', '404' => '404', '419' => '419', '422' => '422', '429' => '429', '500' => '500', '503' => '503'],
            ],
            'activeEvent' => $activeEvent,
            'top' => $top,
            'topTotals' => $topTotals,
            'topLimit' => $topLimit,
            'stats' => $stats,
            'histogram' => (clone $logsQuery)->histogram($histFrom, $histTo),
            'histFrom' => $histFrom,
            'histTo' => $histTo,
            'day' => $day->toDateString(),
            'prevDay' => $day->copy()->subDay()->toDateString(),
            'nextDay' => $day->isToday() ? null : $day->copy()->addDay()->toDateString(),
            'isToday' => $day->isToday(),
            'rangeMode' => $rangeMode,
            'dayCounts' => app(SystemActivityLogStore::class)->dayCounts($category),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'eventOptions' => $eventOptions,
            'activeMeta' => $categoryMeta[$category],
            'categoryMeta' => $categoryMeta,
            'counts' => $counts,
            'logs' => $logs,
            'moduleCounts' => $moduleCounts,
            'moduleMeta' => $subjectMeta[$category] ?? [],
        ]);
    }
}
