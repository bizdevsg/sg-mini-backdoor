<?php

namespace App\Http\Controllers;

use App\Models\SystemActivityLog;
use App\Support\SystemActivitySubjectCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

class SystemLogController extends Controller
{
    public function show(Request $request, string $category): View
    {
        $allowedCategories = ['login', 'api', 'data'];
        $subjectMeta = [
            'api' => SystemActivitySubjectCatalog::api(),
            'data' => SystemActivitySubjectCatalog::data(),
        ];

        abort_unless(in_array($category, $allowedCategories, true), 404);

        $activeModule = in_array($category, ['api', 'data'], true)
            ? (string) $request->query('module', '')
            : '';

        $logsQuery = SystemActivityLog::query()
            ->with('user:id,name,email')
            ->where('category', $category)
            ->latest();

        if (
            in_array($category, ['api', 'data'], true)
            && $activeModule !== ''
            && array_key_exists($activeModule, $subjectMeta[$category])
        ) {
            $logsQuery->where('subject', $activeModule);
        }

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $activeEvent = (string) ($filters['event'] ?? '');
        $dateFrom = (string) ($filters['date_from'] ?? '');
        $dateTo = (string) ($filters['date_to'] ?? '');

        if ($search !== '') {
            $like = '%'.addcslashes($search, '\\%_').'%';

            $logsQuery->where(function ($query) use ($like) {
                $query->where('description', 'like', $like)
                    ->orWhere('event', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhereHas('user', function ($userQuery) use ($like) {
                        $userQuery->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    });
            });
        }

        if ($activeEvent !== '') {
            $logsQuery->where('event', $activeEvent);
        }

        if ($dateFrom !== '') {
            $logsQuery->where('created_at', '>=', Carbon::parse($dateFrom)->startOfMinute());
        }

        if ($dateTo !== '') {
            $to = Carbon::parse($dateTo);

            // Tanpa jam (hanya tanggal) = sampai akhir hari; dengan jam = sampai akhir menit itu.
            $logsQuery->where('created_at', '<=', strlen($dateTo) > 10 ? $to->endOfMinute() : $to->endOfDay());
        }

        $eventOptions = SystemActivityLog::query()
            ->where('category', $category)
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->all();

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
        ];

        $counts = [
            'login' => SystemActivityLog::query()->where('category', 'login')->count(),
            'api' => SystemActivityLog::query()->where('category', 'api')->count(),
            'data' => SystemActivityLog::query()->where('category', 'data')->count(),
        ];

        $moduleCounts = in_array($category, ['api', 'data'], true)
            ? SystemActivityLog::query()
                ->where('category', $category)
                ->whereNotNull('subject')
                ->selectRaw('subject, COUNT(*) as aggregate')
                ->groupBy('subject')
                ->pluck('aggregate', 'subject')
                ->all()
            : [];

        return view('system-logs.show', [
            'activeCategory' => $category,
            'activeModule' => $activeModule,
            'search' => $search,
            'activeEvent' => $activeEvent,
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
