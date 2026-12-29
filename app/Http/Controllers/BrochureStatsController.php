<?php

namespace App\Http\Controllers;

use App\Http\Requests\Brochure\BrochureStatsRequest;
use App\Models\BrochureEvent;
use App\Models\Sales;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BrochureStatsController extends Controller
{
    private const MAX_DAILY_POINTS = 92;

    public function index(BrochureStatsRequest $request): View
    {
        // Default 30 hari terakhir. Zona waktu mengikuti aplikasi (Asia/Jakarta).
        $to = $request->validated('to') ?? now()->toDateString();
        $from = $request->validated('from') ?? Carbon::parse($to)->subDays(29)->toDateString();
        $salesFilter = $request->validated('sales') ?? 'all';

        $events = fn (): Builder => BrochureEvent::query()
            ->whereBetween('created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->when($salesFilter === 'none', fn (Builder $query) => $query->whereNull('sales_id'))
            ->when(ctype_digit($salesFilter), fn (Builder $query) => $query->where('sales_id', (int) $salesFilter));

        $salesOptions = Sales::query()->orderBy('name')->get(['id', 'name', 'slug', 'is_active']);

        $rows = $this->rows($events(), $salesOptions, $salesFilter);

        $totals = collect(BrochureEvent::SUMMARY_EVENTS)
            ->map(fn (string $label, string $event): int => (int) $rows->sum("counts.{$event}"));

        $videos = $events()
            ->where('event', 'video_play')
            ->select('data->video as video')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('data->video')
            ->orderByDesc('total')
            ->limit(50)
            ->toBase()
            ->get();

        $locations = $events()
            ->where('event', 'brochure_open')
            ->select('city', 'region', 'country', 'country_code')
            ->selectRaw('COUNT(*) as total, MAX(latitude) as latitude, MAX(longitude) as longitude')
            ->groupBy('city', 'region', 'country', 'country_code')
            ->orderByDesc('total')
            ->limit(50)
            ->toBase()
            ->get();

        return view('brochure-stats.index', [
            'from' => $from,
            'to' => $to,
            'salesFilter' => $salesFilter,
            'salesOptions' => $salesOptions,
            'rows' => $rows,
            'totals' => $totals,
            'videos' => $videos,
            'locations' => $locations,
            'trend' => $this->trend($events(), Carbon::parse($from), Carbon::parse($to)),
        ]);
    }

    /**
     * Deret waktu untuk grafik. Per hari, atau per bulan bila rentangnya panjang.
     * Periode tanpa event tetap muncul dengan nilai nol.
     *
     * @return array{unit: string, points: list<array{label: string, counts: array<string, int>}>}
     */
    private function trend(Builder $query, Carbon $from, Carbon $to): array
    {
        $summaryEvents = array_keys(BrochureEvent::SUMMARY_EVENTS);
        $monthly = $from->diffInDays($to) >= self::MAX_DAILY_POINTS;
        $keyFormat = $monthly ? 'Y-m' : 'Y-m-d';

        $emptyCounts = array_fill_keys($summaryEvents, 0);
        $buckets = [];

        for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
            $buckets[$date->format($keyFormat)] ??= [
                'label' => $date->translatedFormat($monthly ? 'M Y' : 'd M'),
                'counts' => $emptyCounts,
            ];
        }

        $query
            ->whereIn('event', $summaryEvents)
            ->selectRaw('DATE(created_at) as day, event, COUNT(*) as total')
            ->groupByRaw('DATE(created_at), event')
            ->toBase()
            ->get()
            ->each(function (object $row) use (&$buckets, $keyFormat): void {
                $key = Carbon::parse($row->day)->format($keyFormat);

                if (isset($buckets[$key])) {
                    $buckets[$key]['counts'][$row->event] += (int) $row->total;
                }
            });

        return [
            'unit' => $monthly ? 'bulan' : 'hari',
            'points' => array_values($buckets),
        ];
    }

    /**
     * Satu baris per sales (termasuk yang angkanya nol) plus baris "Tanpa sales".
     *
     * @param  Collection<int, Sales>  $salesOptions
     * @return Collection<int, array{name: string, slug: ?string, counts: array<string, int>}>
     */
    private function rows(Builder $query, Collection $salesOptions, string $salesFilter): Collection
    {
        $summaryEvents = array_keys(BrochureEvent::SUMMARY_EVENTS);

        $counts = $query
            ->whereIn('event', $summaryEvents)
            ->select(['sales_id', 'event'])
            ->selectRaw('COUNT(*) as total')
            ->groupBy('sales_id', 'event')
            ->toBase()
            ->get()
            ->groupBy(fn (object $row): int => (int) $row->sales_id);

        $row = function (int $salesId, string $name, ?string $slug) use ($counts, $summaryEvents): array {
            $totals = $counts->get($salesId, collect())->pluck('total', 'event');

            return [
                'name' => $name,
                'slug' => $slug,
                'counts' => collect($summaryEvents)
                    ->mapWithKeys(fn (string $event): array => [$event => (int) $totals->get($event, 0)])
                    ->all(),
            ];
        };

        $visibleSales = match (true) {
            $salesFilter === 'none' => collect(),
            ctype_digit($salesFilter) => $salesOptions->where('id', (int) $salesFilter),
            default => $salesOptions,
        };

        $rows = collect($visibleSales->all())
            ->map(fn (Sales $sales): array => $row($sales->id, $sales->name, $sales->slug))
            ->sortByDesc('counts.brochure_open')
            ->values();

        if (in_array($salesFilter, ['all', 'none'], true)) {
            // Kunci 0 mewakili sales_id NULL.
            $rows->push($row(0, 'Tanpa sales', null));
        }

        return $rows;
    }
}
