@php
    // Warna tetap per metrik (sudah dicek aman untuk buta warna pada latar terang).
    $colors = [
        'brochure_open' => '#2a78d6',
        'brochure_complete' => '#eb6834',
        'video_play' => '#1baf7a',
        'contact_click' => '#4a3aa7',
    ];
    $labels = \App\Models\BrochureEvent::SUMMARY_EVENTS;
    $format = fn(int $value): string => number_format($value, 0, ',', '.');

    // ── Grafik tren ──
    $points = collect($trend['points']);
    $pointCount = $points->count();
    $peak = (int) $points->max(fn(array $point): int => max($point['counts']));

    $rawStep = max(1, $peak) / 5;
    $magnitude = 10 ** floor(log10($rawStep));
    $step = collect([1, 2, 5, 10])
        ->map(fn(int $factor) => $factor * $magnitude)
        ->first(fn($candidate) => $candidate >= $rawStep);
    $step = max(1, (int) ceil($step));
    // Jumlah garis mengikuti puncak data supaya grafik tidak gepeng.
    $tickCount = (int) max(1, ceil($peak / $step));
    $axisMax = $step * $tickCount;

    [$width, $height, $left, $right, $top, $bottom] = [960, 300, 52, 16, 14, 30];
    $plotWidth = $width - $left - $right;
    $plotHeight = $height - $top - $bottom;
    $slot = $plotWidth / max(1, $pointCount);
    $x = fn(int $index): float => round($left + $slot * ($index + 0.5), 2);
    $y = fn(int $value): float => round($top + $plotHeight - ($value / $axisMax) * $plotHeight, 2);
    $labelEvery = (int) max(1, ceil($pointCount / 8));

    // ── Perbandingan per sales: 10 teratas ──
    $ranked = collect($rows)
        ->filter(fn(array $row): bool => array_sum($row['counts']) > 0)
        ->sortByDesc(fn(array $row): int => array_sum($row['counts']))
        ->values();
    $topRows = $ranked->take(10);
    $barMax = max(1, (int) $topRows->max(fn(array $row): int => max($row['counts'])));

    $videoMax = max(1, (int) $videos->max('total'));
@endphp

<div class="rounded-2xl border border-black/8 bg-black/3 p-6" data-chart>
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h3 class="text-base font-semibold text-ivory">Tren per {{ ucfirst($trend['unit']) }}</h3>
            <p class="mt-0.5 text-xs text-smoke">Arahkan kursor ke grafik untuk melihat angkanya.</p>
        </div>
        <ul class="flex flex-wrap gap-x-4 gap-y-1">
            @foreach ($labels as $event => $label)
                <li class="flex items-center gap-1.5 text-xs text-champagne">
                    <span class="h-2.5 w-2.5 rounded-sm" style="background-color: {{ $colors[$event] }}"></span>
                    {{ $label }}
                </li>
            @endforeach
        </ul>
    </div>

    @if ($peak === 0)
        <p class="py-16 text-center text-sm text-smoke">Belum ada data pada filter ini.</p>
    @else
        <div class="mt-4 overflow-x-auto">
            <svg viewBox="0 0 {{ $width }} {{ $height }}" class="w-full min-w-[640px]" role="img"
                aria-label="Grafik tren statistik brosur per {{ $trend['unit'] }}">
                @for ($tick = 0; $tick <= $tickCount; $tick++)
                    <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y($step * $tick) }}"
                        y2="{{ $y($step * $tick) }}" stroke="rgba(0,0,0,0.08)" stroke-width="1" />
                    <text x="{{ $left - 8 }}" y="{{ $y($step * $tick) + 4 }}" text-anchor="end" font-size="11"
                        fill="#4a4030">{{ $format($step * $tick) }}</text>
                @endfor

                @foreach ($points as $index => $point)
                    @if ($index % $labelEvery === 0)
                        <text x="{{ $x($index) }}" y="{{ $height - 8 }}" text-anchor="middle" font-size="11"
                            fill="#4a4030">{{ $point['label'] }}</text>
                    @endif
                @endforeach

                <line data-crosshair x1="0" x2="0" y1="{{ $top }}"
                    y2="{{ $top + $plotHeight }}" stroke="rgba(0,0,0,0.35)" stroke-width="1" visibility="hidden" />

                @foreach ($labels as $event => $label)
                    <polyline fill="none" stroke="{{ $colors[$event] }}" stroke-width="2" stroke-linejoin="round"
                        stroke-linecap="round"
                        points="{{ $points->map(fn(array $point, int $index): string => $x($index) . ',' . $y($point['counts'][$event]))->implode(' ') }}" />
                    @if ($pointCount <= 31)
                        @foreach ($points as $index => $point)
                            <circle cx="{{ $x($index) }}" cy="{{ $y($point['counts'][$event]) }}" r="3"
                                fill="{{ $colors[$event] }}" />
                        @endforeach
                    @endif
                @endforeach

                @foreach ($points as $index => $point)
                    <rect x="{{ round($left + $slot * $index, 2) }}" y="{{ $top }}"
                        width="{{ round($slot, 2) }}" height="{{ $plotHeight }}" fill="transparent" tabindex="0"
                        data-x="{{ $x($index) }}"
                        data-tip="{{ $point['label'] . "\n" . collect($labels)->map(fn(string $label, string $event): string => $label . ': ' . $format($point['counts'][$event]))->implode("\n") }}" />
                @endforeach
            </svg>
        </div>

        <details class="mt-3">
            <summary class="cursor-pointer text-xs font-medium text-gold-soft">Lihat angka per {{ $trend['unit'] }}
            </summary>
            <div class="mt-3 max-h-72 overflow-auto rounded-xl border border-black/8">
                <table class="min-w-full text-xs">
                    <thead>
                        <tr class="border-b border-black/6 bg-noir/50 text-left text-smoke">
                            <th class="px-4 py-2">Periode</th>
                            @foreach ($labels as $label)
                                <th class="px-4 py-2 text-right">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        @foreach ($points as $point)
                            <tr>
                                <td class="px-4 py-2 text-champagne">{{ $point['label'] }}</td>
                                @foreach ($point['counts'] as $count)
                                    <td class="px-4 py-2 text-right tabular-nums text-champagne">{{ $format($count) }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</div>

<div class="grid gap-6 xl:grid-cols-2">
    <div class="rounded-2xl border border-black/8 bg-black/3 p-6" data-chart>
        <h3 class="text-base font-semibold text-ivory">Perbandingan per Sales</h3>
        <p class="mt-0.5 text-xs text-smoke">
            {{ $ranked->count() > 10 ? '10 teratas. Semua sales ada di tabel di bawah.' : 'Warna sama dengan grafik tren.' }}
        </p>

        @if ($topRows->isEmpty())
            <p class="py-16 text-center text-sm text-smoke">Belum ada data pada filter ini.</p>
        @else
            <div class="mt-5 max-h-96 space-y-5 overflow-y-auto">
                @foreach ($topRows as $row)
                    <div class="bg-neutral-100 p-3 rounded-lg">
                        <p class="text-sm font-semibold text-ivory">{{ $row['name'] }}</p>
                        <div class="mt-2 space-y-0.5">
                            @foreach ($labels as $event => $label)
                                <div class="flex items-center gap-2" tabindex="0"
                                    data-tip="{{ $row['name'] . "\n" . $label . ': ' . $format($row['counts'][$event]) }}">
                                    <div class="w-full bg-zinc-500/20 rounded-full overflow-hidden">
                                        <div class="flex-1">
                                            <div class="h-2.5 rounded-r"
                                                style="width: {{ round(($row['counts'][$event] / $barMax) * 100, 2) }}%; background-color: {{ $colors[$event] }}">
                                            </div>
                                        </div>
                                    </div>
                                    <span
                                        class="w-12 text-right text-[11px] tabular-nums text-champagne">{{ $format($row['counts'][$event]) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="flex items-center gap-2 bg-white/50 p-2 rounded-md mt-5">
            @foreach ($labels as $event => $label)
                <div class="w-full text-xs rounded text-white p-1 text-center"
                    style="background-color: {{ $colors[$event] }}">
                    {{ $label }}</div>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border border-black/8 bg-black/3 p-6" data-chart>
        <h3 class="text-base font-semibold text-ivory">Video yang Diputar</h3>
        <p class="mt-0.5 text-xs text-smoke">Maksimal 50 video teratas pada filter ini.</p>

        @if ($videos->isEmpty())
            <p class="py-16 text-center text-sm text-smoke">Belum ada video yang diputar pada filter ini.</p>
        @else
            <ul class="mt-5 space-y-3">
                @foreach ($videos as $video)
                    <li tabindex="0"
                        data-tip="{{ ($video->video ?? '(tanpa id video)') . "\nDiputar: " . $format((int) $video->total) }}">
                        <div class="flex items-center justify-between gap-3">
                            <span
                                class="break-all font-mono text-xs text-champagne">{{ $video->video ?? '(tanpa id video)' }}</span>
                            <span
                                class="text-xs tabular-nums text-champagne">{{ $format((int) $video->total) }}x</span>
                        </div>
                        <div class="mt-1.5">
                            <div class="h-2.5 rounded-r"
                                style="width: {{ round(($video->total / $videoMax) * 100, 2) }}%; background-color: {{ $colors['video_play'] }}">
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

<div id="chart-tooltip" role="tooltip"
    class="pointer-events-none fixed z-50 hidden whitespace-pre-line rounded-lg border border-black/10 bg-ivory px-3 py-2 text-xs leading-5 text-noir shadow-lg">
</div>

@push('scripts')
    <script>
        (() => {
            const tooltip = document.getElementById('chart-tooltip');
            if (!tooltip) return;

            const hide = (chart) => {
                tooltip.classList.add('hidden');
                chart.querySelector('[data-crosshair]')?.setAttribute('visibility', 'hidden');
            };

            const show = (chart, target, left, top) => {
                // textContent: isi tooltip tidak pernah diperlakukan sebagai HTML.
                tooltip.textContent = target.dataset.tip;
                tooltip.classList.remove('hidden');

                const maxLeft = window.innerWidth - tooltip.offsetWidth - 8;
                const maxTop = window.innerHeight - tooltip.offsetHeight - 8;
                tooltip.style.left = `${Math.max(8, Math.min(left + 14, maxLeft))}px`;
                tooltip.style.top = `${Math.max(8, Math.min(top + 14, maxTop))}px`;

                const crosshair = chart.querySelector('[data-crosshair]');
                if (crosshair && target.dataset.x) {
                    crosshair.setAttribute('x1', target.dataset.x);
                    crosshair.setAttribute('x2', target.dataset.x);
                    crosshair.setAttribute('visibility', 'visible');
                }
            };

            document.querySelectorAll('[data-chart]').forEach((chart) => {
                chart.addEventListener('pointermove', (event) => {
                    const target = event.target.closest('[data-tip]');
                    target ? show(chart, target, event.clientX, event.clientY) : hide(chart);
                });
                chart.addEventListener('pointerleave', () => hide(chart));
                chart.addEventListener('focusin', (event) => {
                    const target = event.target.closest('[data-tip]');
                    if (!target) return;
                    const box = target.getBoundingClientRect();
                    show(chart, target, box.left, box.bottom);
                });
                chart.addEventListener('focusout', () => hide(chart));
            });

            window.addEventListener('scroll', () => tooltip.classList.add('hidden'), {
                passive: true
            });
        })();
    </script>
@endpush
