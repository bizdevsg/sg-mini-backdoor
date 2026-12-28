@extends('layouts.app')

@section('title', 'System Log Monitoring')

@section('content')
    @php
        use App\Support\LogTextHighlighter;
        use Illuminate\Support\Carbon;

        $hasModules = in_array($activeCategory, ['api', 'data', 'error'], true);
        $keep = array_filter([
            'module' => $activeModule,
            'q' => $search,
            'event' => $activeEvent,
            'status' => $activeStatus,
        ]);
        $dayRoute = fn($d) => route('system-logs.show', ['category' => $activeCategory, 'date' => $d] + $keep);
        $windowParams = $rangeMode ? array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo]) : ['date' => $day];
        $hasFilter =
            $search !== '' || $activeEvent !== '' || $activeStatus !== '' || $dateFrom !== '' || $dateTo !== '';

        $inputClass =
            'rounded-md border border-black/12 bg-white px-3 py-1.5 text-[13px] text-ivory placeholder:text-smoke/45 focus:border-sky-500/60 focus:outline-none focus:ring-2 focus:ring-sky-500/15';
        $toolBtn =
            'inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-[13px] font-medium text-ivory transition-colors hover:bg-sky-500/8';
        $chipOff = 'border-black/10 bg-white text-smoke hover:border-sky-500/40 hover:text-sky-700';
        $chipOn = 'border-sky-500/40 bg-sky-500/10 text-sky-700';

        $avatarColors = [
            'bg-sky-500/15 text-sky-700',
            'bg-violet-500/15 text-violet-700',
            'bg-emerald-500/15 text-emerald-700',
            'bg-amber-500/15 text-amber-700',
            'bg-rose-500/15 text-rose-700',
            'bg-teal-500/15 text-teal-700',
        ];
        $methodColors = [
            'GET' => 'border-sky-500/30 bg-sky-500/10 text-sky-700',
            'POST' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700',
            'PUT' => 'border-amber-500/30 bg-amber-500/10 text-amber-700',
            'PATCH' => 'border-amber-500/30 bg-amber-500/10 text-amber-700',
            'DELETE' => 'border-red-500/30 bg-red-500/10 text-red-700',
        ];

        // Histogram.
        $buckets = $histogram['buckets'];
        $bucketCount = max(1, count($buckets));
        $maxTotal = max(1, collect($buckets)->max('total'));
        $maxErrors = max(1, collect($buckets)->max('errors'));
        $spanSeconds = max(1, $histTo->timestamp - $histFrom->timestamp);
        $tickFormat = $spanSeconds <= 2 * 86400 ? 'g:i A' : 'd M';
        $tickStep = max(1, (int) ceil($bucketCount / 24));
        $yTicks = [$maxTotal, (int) round($maxTotal / 2), 0];

        // Panel "Top" (tab) di kolom kanan.
        $topTabs =
            ['event' => 'Event', 'ip' => 'IP', 'user' => 'Pengguna'] + ($hasModules ? ['module' => 'Modul'] : []);

        $shownContextKeys = ['module', 'method', 'path', 'status_code', 'duration_ms'];
        $tiles = [];
    @endphp

    <section class="space-y-3">

        {{-- Breadcrumb + tanggal --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="flex items-center gap-2 text-[15px]">
                <i class="fa-regular fa-file-lines text-sky-600"></i>
                <span class="text-smoke">Logs</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-smoke/40"></i>
                <span class="text-sky-700">{{ $activeMeta['label'] }}</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-smoke/40"></i>
                <span class="font-semibold text-ivory">Explore</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2" id="day-navigator">
                <span class="sr-only">Tanggal</span>
                <a href="{{ $dayRoute($prevDay) }}" title="Hari sebelumnya"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-smoke transition-colors hover:bg-sky-500/10 hover:text-sky-700">
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                </a>

                <form method="GET" action="{{ route('system-logs.show', ['category' => $activeCategory]) }}"
                    class="inline-flex items-center gap-2">
                    @foreach ($keep as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <input type="date" name="date" value="{{ $day }}" max="{{ today()->toDateString() }}"
                        onchange="this.form.submit()" class="{{ $inputClass }} {{ $rangeMode ? 'opacity-50' : '' }}">
                </form>

                @if ($nextDay)
                    <a href="{{ $dayRoute($nextDay) }}" title="Hari berikutnya"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-smoke transition-colors hover:bg-sky-500/10 hover:text-sky-700">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </a>
                @endif

                @unless ($isToday && !$rangeMode)
                    <a href="{{ $dayRoute(today()->toDateString()) }}"
                        class="rounded-md border border-sky-500/30 bg-sky-500/10 px-3 py-1.5 text-[13px] font-medium text-sky-700 transition-colors hover:bg-sky-500/18">Hari
                        ini</a>
                @endunless

                <a href="{{ request()->fullUrl() }}" title="Muat ulang"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-smoke transition-colors hover:bg-sky-500/10 hover:text-sky-700">
                    <i class="fa-solid fa-rotate-right text-xs"></i>
                </a>

                @if ($rangeMode)
                    <span
                        class="rounded-md border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-[11px] font-medium text-amber-700">Rentang
                        kustom aktif</span>
                @endif
            </div>
        </div>

        {{-- Toolbar: view, filter, pencarian --}}
        <form method="GET" action="{{ route('system-logs.show', ['category' => $activeCategory]) }}"
            class="relative flex flex-wrap items-center gap-2 rounded-md border border-black/10 bg-white px-2 py-1.5">
            @if ($activeModule !== '')
                <input type="hidden" name="module" value="{{ $activeModule }}">
            @endif
            @unless ($rangeMode)
                <input type="hidden" name="date" value="{{ $day }}">
            @endunless

            <details class="group relative" data-dropdown>
                <summary class="{{ $toolBtn }} cursor-pointer list-none select-none">
                    <i class="fa-solid fa-bars-staggered text-sky-600"></i> Default View
                    <i class="fa-solid fa-chevron-down text-[9px] text-smoke/50"></i>
                </summary>
                <div
                    class="absolute left-0 top-full z-20 mt-1 w-48 rounded-md border border-black/10 bg-white p-1 shadow-lg">
                    @foreach ($categoryMeta as $key => $meta)
                        <a href="{{ route('system-logs.show', ['category' => $key]) }}"
                            class="flex items-center justify-between gap-2 rounded px-3 py-2 text-[13px] transition-colors hover:bg-sky-500/8 {{ $activeCategory === $key ? 'font-semibold text-sky-700' : 'text-ivory' }}">
                            <span><i
                                    class="fa-solid {{ $meta['icon'] }} mr-2 w-4 text-center text-[11px]"></i>{{ $meta['label'] }}</span>
                            <span class="text-[10px] text-smoke/60">{{ number_format($counts[$key] ?? 0) }}</span>
                        </a>
                    @endforeach
                </div>
            </details>

            <details class="group relative" data-dropdown>
                <summary class="{{ $toolBtn }} cursor-pointer list-none select-none">
                    <i class="fa-solid fa-filter text-sky-600"></i> Filters
                    @if ($activeEvent !== '' || $activeStatus !== '' || $rangeMode)
                        <span
                            class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-sky-600 px-1 text-[10px] text-white">
                            {{ ($activeEvent !== '' ? 1 : 0) + ($activeStatus !== '' ? 1 : 0) + ($rangeMode ? 1 : 0) }}
                        </span>
                    @endif
                </summary>
                <div
                    class="absolute left-0 top-full z-20 mt-1 w-80 space-y-3 rounded-md border border-black/10 bg-white p-4 shadow-lg">
                    <label class="block text-xs font-medium text-smoke">Event
                        <select name="event" class="{{ $inputClass }} mt-1 w-full">
                            <option value="">Semua event</option>
                            @foreach ($eventOptions as $eventOption)
                                <option value="{{ $eventOption }}" @selected($activeEvent === $eventOption)>{{ $eventOption }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    @if ($hasModules)
                        <label class="block text-xs font-medium text-smoke">Status HTTP
                            <select name="status" class="{{ $inputClass }} mt-1 w-full">
                                <option value="">Semua status</option>
                                @foreach ($statusOptions as $group => $options)
                                    <optgroup label="{{ $group }}">
                                        @foreach ($options as $value => $label)
                                            <option value="{{ $value }}" @selected($activeStatus === (string) $value)>
                                                {{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <div class="space-y-2 border-t border-black/8 pt-3">
                        <p class="text-xs font-medium text-smoke">Rentang tanggal / jam kustom</p>
                        <label class="flex items-center justify-between gap-2 text-xs text-smoke">Dari
                            <input type="datetime-local" name="date_from" value="{{ $dateFrom }}"
                                class="{{ $inputClass }}">
                        </label>
                        <label class="flex items-center justify-between gap-2 text-xs text-smoke">Sampai
                            <input type="datetime-local" name="date_to" value="{{ $dateTo }}"
                                class="{{ $inputClass }}">
                        </label>
                    </div>
                    <button type="submit"
                        class="w-full rounded-md bg-sky-600 px-3 py-2 text-[13px] font-semibold text-white transition-colors hover:bg-sky-700">Terapkan</button>
                </div>
            </details>

            <div class="relative min-w-60 flex-1">
                <i
                    class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-smoke/45"></i>
                <input type="text" name="q" value="{{ $search }}" maxlength="100"
                    placeholder="Search your logs"
                    class="w-full rounded-md border border-transparent bg-transparent py-1.5 pl-9 pr-3 text-[13px] text-ivory placeholder:text-smoke/45 focus:border-sky-500/50 focus:outline-none">
            </div>

            @if ($hasFilter)
                <a href="{{ route('system-logs.show', array_filter(['category' => $activeCategory, 'module' => $activeModule, 'date' => $rangeMode ? null : $day])) }}"
                    class="{{ $toolBtn }} text-smoke"><i class="fa-solid fa-xmark text-xs"></i> Reset</a>
            @endif

            @if ($errors->any())
                <p class="w-full px-2 text-xs text-red-600">{{ $errors->first() }}</p>
            @endif
        </form>

        {{-- Chip hari terakhir + modul --}}
        {{-- @if (!empty($dayCounts) || ($hasModules && collect($moduleCounts)->isNotEmpty()))
            <div class="space-y-2">
                @if (!empty($dayCounts))
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-[11px] font-medium text-smoke/60">Hari terakhir</span>
                        @foreach ($dayCounts as $d => $n)
                            <a href="{{ $dayRoute($d) }}"
                                class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-[11px] font-medium transition-colors {{ ! $rangeMode && $day === $d ? $chipOn : $chipOff }}">
                                {{ Carbon::parse($d)->format('d M') }}
                                <span class="text-[10px] opacity-60">{{ number_format($n) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
                @if ($hasModules && collect($moduleCounts)->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-[11px] font-medium text-smoke/60">Modul</span>
                        <a href="{{ route('system-logs.show', ['category' => $activeCategory] + array_diff_key($keep, ['module' => 1]) + $windowParams) }}"
                            class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-medium transition-colors {{ $activeModule === '' ? $chipOn : $chipOff }}">Semua</a>
                        @foreach ($moduleMeta as $module => $label)
                            @php $moduleCount = (int) ($moduleCounts[$module] ?? 0); @endphp
                            @if ($moduleCount > 0)
                                <a href="{{ route('system-logs.show', ['category' => $activeCategory, 'module' => $module] + array_diff_key($keep, ['module' => 1]) + $windowParams) }}"
                                    class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-[11px] font-medium transition-colors {{ $activeModule === $module ? $chipOn : $chipOff }}">
                                    {{ $label }}
                                    <span class="text-[10px] opacity-60">{{ number_format($moduleCount) }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        @endif --}}

        <div class="grid gap-3 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">

            {{-- ============ KOLOM KIRI ============ --}}
            <div class="min-w-0 space-y-3">

                {{-- Histogram --}}
                <div class="rounded-md border border-black/10 bg-white p-4" id="log-histogram">
                    <span class="sr-only">Volume log</span>

                    <div class="flex items-center gap-3">
                        <span class="w-10 shrink-0 text-right font-mono text-[10px] text-smoke/60">errors</span>
                        <div class="flex h-7 flex-1 gap-[3px]">
                            @foreach ($buckets as $bucket)
                                <div class="flex-1 rounded-[1px] {{ $bucket['errors'] > 0 ? 'bg-red-500' : 'bg-black/6' }}"
                                    @if ($bucket['errors'] > 0) style="opacity: {{ round(0.4 + 0.6 * ($bucket['errors'] / $maxErrors), 2) }}" @endif
                                    title="{{ Carbon::createFromTimestamp($bucket['start'])->format('d M H:i') }} &middot; {{ $bucket['errors'] }} error">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4 flex gap-3">
                        <div
                            class="flex h-28 w-10 shrink-0 flex-col justify-between text-right font-mono text-[10px] text-smoke/60">
                            @foreach ($yTicks as $tick)
                                <span
                                    class="leading-none">{{ $tick >= 1000 ? round($tick / 1000, 1) . 'k' : $tick }}</span>
                            @endforeach
                        </div>
                        <div class="relative flex-1">
                            <div class="pointer-events-none absolute inset-0 flex flex-col justify-between">
                                <div class="border-t border-black/8"></div>
                                <div class="border-t border-dashed border-black/8"></div>
                                <div class="border-t border-black/12"></div>
                            </div>
                            <div class="relative flex h-28 items-end gap-[3px]">
                                @foreach ($buckets as $bucket)
                                    <div class="flex h-full flex-1 items-end"
                                        title="{{ Carbon::createFromTimestamp($bucket['start'])->format('d M H:i') }} &middot; {{ $bucket['total'] }} log, {{ $bucket['errors'] }} error">
                                        @if ($bucket['total'] > 0)
                                            <div class="w-full rounded-t-[1px] bg-[#a8d0e8] transition-colors hover:bg-[#6fb1d8]"
                                                style="height: {{ max(2, round(($bucket['total'] / $maxTotal) * 100, 2)) }}%">
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <div class="relative h-14">
                                @foreach ($buckets as $i => $bucket)
                                    @if ($i % $tickStep === 0)
                                        <span
                                            class="absolute top-1.5 whitespace-nowrap font-mono text-[10px] text-smoke/70"
                                            style="left: {{ round((($i + 0.5) / $bucketCount) * 100, 2) }}%; transform: translateX(-100%) rotate(-45deg); transform-origin: top right;">
                                            {{ Carbon::createFromTimestamp($bucket['start'])->format($tickFormat) }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <p class="ml-[3.25rem] flex items-center gap-2 text-[11px] text-smoke/70">
                        <span class="inline-block h-2.5 w-2.5 rounded-[2px] bg-[#a8d0e8]"></span> Logs
                    </p>
                </div>

                {{-- Daftar log --}}
                <div class="overflow-hidden rounded-md border border-black/10 bg-white">
                    <div class="px-4 pb-2 pt-4">
                        <p class="text-[15px] font-semibold text-ivory">Logs</p>
                        <p class="mt-0.5 text-[11px] text-smoke/70">
                            {{ number_format($logs->total()) }} entri &middot;
                            {{ $rangeMode ? 'rentang kustom' : Carbon::parse($day)->translatedFormat('l, d F Y') }}
                            &middot; halaman {{ $logs->currentPage() }}/{{ $logs->lastPage() }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2 border-b border-black/8 px-4 pb-2">
                        <span
                            class="inline-flex items-center gap-1 rounded border border-sky-500/25 bg-sky-500/10 px-2 py-0.5 font-mono text-[11px] text-sky-700">
                            &#64;timestamp <i class="fa-solid fa-arrow-down text-[9px]"></i>
                        </span>
                        <span
                            class="rounded border border-sky-500/25 bg-sky-500/10 px-2 py-0.5 font-mono text-[11px] text-sky-700">_source</span>
                    </div>

                    @if ($logs->isEmpty())
                        <div class="px-6 py-16 text-center">
                            <h3 class="text-lg font-semibold text-ivory">Belum ada log</h3>
                            <p class="mt-2 text-sm text-smoke">
                                {{ $rangeMode ? 'Tidak ada log pada rentang ini.' : 'Tidak ada log pada tanggal ' . $day . '.' }}
                            </p>
                        </div>
                    @else
                        <div class="divide-y divide-black/6">
                            @foreach ($logs as $log)
                                @php
                                    $eventUpper = strtoupper($log->event);
                                    $ctx = $log->context;
                                    $hasContext = !empty($ctx);
                                    $rowId = 'log-ctx-' . $log->id;

                                    $eventClass = match (true) {
                                        str_contains($eventUpper, 'DELETE'),
                                        str_contains($eventUpper, 'REMOVE'),
                                        str_contains($eventUpper, 'FAIL'),
                                        str_contains($eventUpper, 'ERROR'),
                                        str_contains($eventUpper, 'REJECT'),
                                        str_contains($eventUpper, 'LOCKOUT')
                                            => 'border-red-500/40 bg-red-500/10 text-red-700',
                                        str_contains($eventUpper, 'UPDATE'),
                                        str_contains($eventUpper, 'EDIT'),
                                        str_contains($eventUpper, 'PATCH'),
                                        str_contains($eventUpper, 'PUT')
                                            => 'border-amber-500/40 bg-amber-500/10 text-amber-700',
                                        str_contains($eventUpper, 'CREATE'),
                                        str_contains($eventUpper, 'ADD'),
                                        str_contains($eventUpper, 'INSERT')
                                            => 'border-sky-500/40 bg-sky-500/10 text-sky-700',
                                        str_contains($eventUpper, 'LOGIN'),
                                        str_contains($eventUpper, 'AUTH'),
                                        str_contains($eventUpper, 'SUCCESS')
                                            => 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700',
                                        default => 'border-sky-500/30 bg-sky-500/8 text-sky-700',
                                    };

                                    $moduleKey = $hasModules ? (string) ($log->subject ?? ($ctx['module'] ?? '')) : '';
                                    $statusCode =
                                        $hasModules && isset($ctx['status_code']) ? (int) $ctx['status_code'] : null;
                                    $statusClass = match (true) {
                                        $statusCode === null => '',
                                        $statusCode >= 500 => 'border-red-500/40 bg-red-500/10 text-red-700',
                                        $statusCode >= 400 => 'border-amber-500/40 bg-amber-500/10 text-amber-700',
                                        default => 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700',
                                    };
                                    $rowBorder = match (true) {
                                        $statusCode !== null && $statusCode >= 500 => 'border-l-red-500',
                                        $statusCode !== null && $statusCode >= 400 => 'border-l-amber-500',
                                        str_contains($eventUpper, 'DELETE'),
                                        str_contains($eventUpper, 'FAIL'),
                                        str_contains($eventUpper, 'ERROR'),
                                        str_contains($eventUpper, 'REJECT'),
                                        str_contains($eventUpper, 'LOCKOUT')
                                            => 'border-l-red-500',
                                        str_contains($eventUpper, 'UPDATE'),
                                        str_contains($eventUpper, 'EDIT')
                                            => 'border-l-amber-500',
                                        str_contains($eventUpper, 'CREATE'),
                                        str_contains($eventUpper, 'ADD')
                                            => 'border-l-sky-500',
                                        str_contains($eventUpper, 'LOGIN'),
                                        str_contains($eventUpper, 'AUTH'),
                                        str_contains($eventUpper, 'SUCCESS')
                                            => 'border-l-emerald-500',
                                        default => 'border-l-transparent',
                                    };
                                    $tiles[] = [
                                        'class' => match (true) {
                                            $statusCode !== null && $statusCode >= 500 => 'bg-red-500',
                                            $statusCode !== null && $statusCode >= 400 => 'bg-amber-400',
                                            str_contains($eventUpper, 'FAIL'),
                                            str_contains($eventUpper, 'ERROR'),
                                            str_contains($eventUpper, 'LOCKOUT')
                                                => 'bg-red-500',
                                            default => 'bg-emerald-400',
                                        },
                                        'title' => $log->created_at->format('H:i:s') . ' · ' . $log->event,
                                    ];
                                    $method = strtoupper((string) ($ctx['method'] ?? ''));
                                    $personName = (string) ($log->user?->name ?? '');
                                    $keyClass = 'rounded-sm bg-sky-500/10 px-1 font-mono text-sky-700';

                                    $extraFields = collect($ctx)
                                        ->except($shownContextKeys)
                                        ->map(
                                            fn($v) => is_scalar($v) || $v === null
                                                ? (is_bool($v)
                                                    ? ($v
                                                        ? 'true'
                                                        : 'false')
                                                    : (string) $v)
                                                : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                                        )
                                        ->take(8);
                                @endphp

                                <div
                                    class="log-entry-row border-l-4 transition-colors hover:bg-sky-500/4 {{ $rowBorder }}">
                                    <div class="flex gap-3 px-3 py-2.5">
                                        {{-- Kolom kiri: aksi + waktu --}}
                                        <div class="flex w-28 shrink-0 gap-2">
                                            <div
                                                class="flex w-5 shrink-0 flex-col items-center gap-2 pt-0.5 text-smoke/50">
                                                @if ($hasContext)
                                                    <button type="button"
                                                        onclick="toggleLogContext('{{ $rowId }}')"
                                                        title="Lihat context"
                                                        class="transition-colors hover:text-sky-700">
                                                        <i class="fa-solid fa-up-right-and-down-left-from-center text-[11px]"
                                                            id="{{ $rowId }}-arrow"></i>
                                                    </button>
                                                @else
                                                    <i
                                                        class="fa-solid fa-up-right-and-down-left-from-center text-[11px] opacity-30"></i>
                                                @endif
                                                <button type="button" onclick="copyRow(this)" title="Salin baris"
                                                    class="transition-colors hover:text-sky-700">
                                                    <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                                                </button>
                                            </div>
                                            <div class="leading-5">
                                                <p class="font-mono text-[12px] text-ivory">
                                                    {{ $log->created_at->format('g:i:s A') }}</p>
                                                <p class="font-mono text-[11px] text-smoke/60">
                                                    {{ $log->created_at->diffForHumans(['short' => true, 'parts' => 1]) }}
                                                </p>
                                                <p class="font-mono text-[10px] text-smoke/40">
                                                    {{ $log->created_at->format('d M Y') }}</p>
                                            </div>
                                        </div>

                                        {{-- Field key: value mengalir seperti paragraf --}}
                                        <div class="min-w-0 flex-1 break-words font-mono text-[12px] leading-[22px] text-ivory"
                                            data-log-text>
                                            <span class="{{ $keyClass }}">event:</span>
                                            <span
                                                class="mr-3 rounded border px-1 {{ $eventClass }}">{{ $log->event }}</span>

                                            @if ($hasModules && $moduleKey !== '')
                                                <span class="{{ $keyClass }}">module:</span>
                                                <span
                                                    class="mr-3 font-semibold text-violet-700">{{ $moduleMeta[$moduleKey] ?? $moduleKey }}</span>
                                            @endif

                                            <span class="{{ $keyClass }}">user:</span>
                                            @if ($log->user)
                                                <span class="mr-3 font-semibold text-ivory">{{ $personName }}<span
                                                        class="font-normal text-smoke/60">
                                                        &lt;{{ $log->user->email }}&gt;</span></span>
                                            @else
                                                <span class="mr-3 italic text-smoke/60">system</span>
                                            @endif

                                            @if ($log->ip_address)
                                                <span class="{{ $keyClass }}">ip:</span>
                                                <span class="mr-3 text-teal-700">{{ $log->ip_address }}</span>
                                            @endif

                                            @if ($method !== '')
                                                <span class="{{ $keyClass }}">method:</span>
                                                <span
                                                    class="mr-3 rounded border px-1 font-semibold {{ $methodColors[$method] ?? 'border-black/15 bg-black/5 text-smoke' }}">{{ $method }}</span>
                                            @endif

                                            @if (isset($ctx['path']))
                                                <span class="{{ $keyClass }}">path:</span>
                                                <span class="mr-3 text-teal-700">{{ $ctx['path'] }}</span>
                                            @endif

                                            @if ($statusCode !== null)
                                                <span class="{{ $keyClass }}">status:</span>
                                                <span
                                                    class="mr-3 rounded border px-1 font-semibold {{ $statusClass }}">HTTP
                                                    {{ $statusCode }}</span>
                                            @endif

                                            @if (isset($ctx['duration_ms']))
                                                <span class="{{ $keyClass }}">duration:</span>
                                                <span
                                                    class="mr-3 {{ (int) $ctx['duration_ms'] > 500 ? 'font-semibold text-red-700' : 'text-emerald-700' }}">{{ $ctx['duration_ms'] }}ms</span>
                                            @endif

                                            @foreach ($extraFields as $fieldKey => $fieldValue)
                                                <span class="{{ $keyClass }}">{{ $fieldKey }}:</span>
                                                <span class="mr-3">{{ LogTextHighlighter::text($fieldValue) }}</span>
                                            @endforeach

                                            <span class="{{ $keyClass }}">message:</span>
                                            <span>{{ LogTextHighlighter::text($log->description) }}</span>
                                        </div>
                                    </div>

                                    @if ($hasContext)
                                        <div id="{{ $rowId }}"
                                            class="hidden border-t border-black/6 bg-black/3 px-4 py-3 pl-[8.5rem]">
                                            <div class="mb-2 flex items-center justify-between">
                                                <p
                                                    class="text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/60">
                                                    Context &middot; {{ count($ctx) }} key
                                                </p>
                                                <button type="button" onclick="copyJson('json-{{ $log->id }}')"
                                                    id="copy-json-btn-{{ $log->id }}"
                                                    class="text-xs font-medium text-smoke transition-colors hover:text-sky-700">
                                                    <i class="fa-regular fa-copy"></i> Salin
                                                </button>
                                            </div>
                                            <div id="json-{{ $log->id }}"
                                                class="overflow-x-auto rounded border border-black/10 bg-white p-3">
                                                <pre class="whitespace-pre-wrap break-all font-mono text-xs leading-relaxed text-ivory">{{ LogTextHighlighter::json($ctx) }}</pre>
                                            </div>
                                            @if ($log->user_agent)
                                                <p class="mt-2 break-all font-mono text-[11px] text-smoke/60">
                                                    <span class="text-sky-700">user_agent:</span> {{ $log->user_agent }}
                                                </p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @if ($logs->hasPages())
                            <div class="border-t border-black/8 px-4 py-3">{{ $logs->links() }}</div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- ============ KOLOM KANAN ============ --}}
            <div class="min-w-0 space-y-3">

                {{-- Ringkasan (seperti "Hosts Info") --}}
                <div class="rounded-md border border-black/10 bg-white">
                    <div class="flex items-center justify-between px-4 pt-3">
                        <p class="text-[14px] font-semibold text-ivory">Ringkasan</p>
                        <i class="fa-solid fa-ellipsis text-smoke/40"></i>
                    </div>
                    <div
                        class="grid divide-x divide-black/8 px-2 pb-5 pt-4 {{ $stats['errors'] !== null ? 'grid-cols-4' : 'grid-cols-3' }}">
                        <div class="px-3">
                            <p class="text-4xl font-medium tracking-tight text-ivory">{{ number_format($stats['total']) }}
                            </p>
                            <p class="mt-3 text-[13px] font-medium text-ivory">Log</p>
                        </div>
                        <div class="px-3">
                            <p class="text-4xl font-medium tracking-tight text-violet-700">
                                {{ number_format($stats['users']) }}</p>
                            <p class="mt-3 text-[13px] font-medium text-ivory">Pengguna</p>
                        </div>
                        <div class="px-3">
                            <p class="text-4xl font-medium tracking-tight text-teal-700">
                                {{ number_format($stats['ips']) }}</p>
                            <p class="mt-3 text-[13px] font-medium text-ivory">IP unik</p>
                        </div>
                        @if ($stats['errors'] !== null)
                            <div class="px-3">
                                <p
                                    class="text-4xl font-medium tracking-tight {{ $stats['errors'] > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                                    {{ number_format($stats['errors']) }}</p>
                                <p class="mt-3 text-[13px] font-medium text-ivory">Error 4xx/5xx</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Top (seperti "Top Hosts" / "Hosts Overview") --}}
                <div class="rounded-md border border-black/10 bg-white p-4" id="top-panel">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="text-[13px] font-semibold text-ivory">Top</span>
                        <div class="inline-flex overflow-hidden rounded border border-black/10 text-[12px]">
                            @foreach ($topTabs as $tabKey => $tabLabel)
                                <button type="button" data-top-tab="{{ $tabKey }}"
                                    class="top-tab px-2.5 py-1 transition-colors {{ $loop->first ? 'bg-sky-500/15 text-sky-700' : 'text-smoke hover:bg-sky-500/8' }}">{{ $tabLabel }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-smoke">
                        <span class="inline-flex items-center gap-1.5"><span
                                class="inline-block h-2 w-2 rounded-sm bg-emerald-400"></span>Sukses (2xx/3xx, aktivitas
                            normal)</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="inline-block h-2 w-2 rounded-sm bg-amber-400"></span>4xx (ditolak / tidak
                            valid)</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="inline-block h-2 w-2 rounded-sm bg-red-500"></span>Error (5xx / gagal /
                            lockout)</span>
                    </div>

                    @foreach ($topTabs as $tabKey => $tabLabel)
                        @php
                            $rows = $top[$tabKey] ?? [];
                            $rowMax = max(1, (int) (collect($rows)->max('total') ?? 1));
                        @endphp
                        <div data-top-panel="{{ $tabKey }}" class="{{ $loop->first ? '' : 'hidden' }}">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 border-b border-black/8 pb-2 pt-2 text-[11px] text-smoke/70">
                                <span>
                                    {{ $tabLabel }} &middot;
                                    <span
                                        class="font-semibold text-ivory">{{ number_format($topTotals[$tabKey] ?? 0) }}</span>
                                    unik
                                    @if (($topTotals[$tabKey] ?? 0) > $topLimit)
                                        (menampilkan {{ $topLimit }} teratas)
                                    @endif
                                </span>
                                <span class="flex items-center gap-3">
                                    <input type="search" data-top-filter
                                        placeholder="Cari {{ strtolower($tabLabel) }}..."
                                        class="w-40 rounded border border-black/10 bg-white px-2 py-1 text-[11px] text-ivory placeholder:text-smoke/40 focus:border-sky-500/50 focus:outline-none">
                                    <span>Jumlah log <i class="fa-solid fa-arrow-down text-[9px]"></i></span>
                                </span>
                            </div>
                            <div class="max-h-[34rem] overflow-y-auto pr-1" data-top-list>
                                @forelse ($rows as $label => $row)
                                    @php
                                        $rate = $row['total'] > 0 ? round(($row['success'] / $row['total']) * 100) : 0;
                                        $rateClass = match (true) {
                                            $rate >= 95 => 'bg-emerald-500/12 text-emerald-700',
                                            $rate >= 70 => 'bg-amber-500/15 text-amber-700',
                                            default => 'bg-red-500/12 text-red-700',
                                        };
                                    @endphp
                                    <div class="border-b border-black/5 py-2.5" data-top-row
                                        data-label="{{ strtolower($tabKey === 'module' ? $moduleMeta[$label] ?? $label : $label) }}">
                                        <div class="flex items-center gap-3">
                                            <i class="fa-regular fa-rectangle-list text-sky-600"></i>
                                            <span class="min-w-0 flex-1 truncate font-mono text-[13px] text-ivory"
                                                title="{{ $label }}">{{ $tabKey === 'module' ? $moduleMeta[$label] ?? $label : $label }}</span>
                                            <span
                                                class="font-mono text-[12px] text-ivory">{{ number_format($row['total']) }}
                                                log</span>
                                            <span
                                                class="rounded px-1.5 py-0.5 text-[11px] font-semibold {{ $rateClass }}">{{ $rate }}%
                                                sukses</span>
                                        </div>

                                        <div class="mt-2 h-2 w-full rounded-full bg-black/6">
                                            <div class="flex h-2 overflow-hidden rounded-full"
                                                style="width: {{ max(4, round(($row['total'] / $rowMax) * 100)) }}%">
                                                @if ($row['success'] > 0)
                                                    <div class="bg-emerald-400"
                                                        style="width: {{ round(($row['success'] / $row['total']) * 100, 2) }}%">
                                                    </div>
                                                @endif
                                                @if ($row['warning'] > 0)
                                                    <div class="bg-amber-400"
                                                        style="width: {{ round(($row['warning'] / $row['total']) * 100, 2) }}%">
                                                    </div>
                                                @endif
                                                @if ($row['error'] > 0)
                                                    <div class="bg-red-500"
                                                        style="width: {{ round(($row['error'] / $row['total']) * 100, 2) }}%">
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <div
                                            class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-0.5 font-mono text-[11px]">
                                            <span
                                                class="{{ $row['success'] > 0 ? 'font-semibold text-emerald-700' : 'text-smoke/40' }}">Sukses
                                                {{ number_format($row['success']) }}</span>
                                            <span
                                                class="{{ $row['warning'] > 0 ? 'font-semibold text-amber-700' : 'text-smoke/40' }}">4xx
                                                {{ number_format($row['warning']) }}</span>
                                            <span
                                                class="{{ $row['error'] > 0 ? 'font-semibold text-red-700' : 'text-smoke/40' }}">Error
                                                {{ number_format($row['error']) }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <p class="py-6 text-center text-xs text-smoke/60">Belum ada data.</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tile map (seperti "Hosts Tile Map") --}}
                <div class="rounded-md border border-black/10 bg-white p-4">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[13px] font-semibold text-ivory">Tile Map</p>
                        <div class="flex items-center gap-2 text-[11px] text-smoke">
                            OK
                            <span
                                class="h-2 w-28 rounded-full bg-gradient-to-r from-emerald-400 via-amber-300 to-red-500"></span>
                            Error
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 rounded border border-dashed border-black/10 p-3">
                        @forelse ($tiles as $tile)
                            <span class="h-3.5 w-3.5 rounded-[2px] {{ $tile['class'] }}"
                                title="{{ $tile['title'] }}"></span>
                        @empty
                            <span class="text-xs text-smoke/60">Belum ada log.</span>
                        @endforelse
                    </div>
                    <p class="mt-2 text-center text-[12px] text-smoke">{{ count($tiles) }} log di halaman ini</p>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            function toggleLogContext(id) {
                const row = document.getElementById(id);

                if (!row) return;

                row.classList.toggle('hidden');
            }

            function copyJson(containerId) {
                const el = document.getElementById(containerId);
                const btn = document.getElementById('copy-json-btn-' + containerId.replace('json-', ''));

                if (!el) return;

                navigator.clipboard?.writeText(el.querySelector('pre')?.textContent ?? '').then(() => {
                    if (!btn) return;

                    const original = btn.innerHTML;

                    btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';

                    setTimeout(() => {
                        btn.innerHTML = original;
                    }, 2000);
                });
            }

            // Dropdown Default View / Filters: tertutup saat halaman dimuat, menutup saat klik di luar atau Escape,
            // dan hanya satu yang terbuka sekaligus. Jumlah filter aktif tetap terlihat pada badge di tombol.
            const dropdowns = document.querySelectorAll('[data-dropdown]');

            dropdowns.forEach((dropdown) => {
                dropdown.addEventListener('toggle', () => {
                    if (dropdown.open) {
                        dropdowns.forEach((other) => other !== dropdown && other.removeAttribute('open'));
                    }
                });
            });

            document.addEventListener('click', (event) => {
                dropdowns.forEach((dropdown) => {
                    if (dropdown.open && !dropdown.contains(event.target)) {
                        dropdown.removeAttribute('open');
                    }
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    dropdowns.forEach((dropdown) => dropdown.removeAttribute('open'));
                }
            });

            function copyRow(button) {
                const row = button.closest('.log-entry-row');
                const text = row?.querySelector('[data-log-text]')?.innerText.replace(/\s+/g, ' ').trim() ?? '';

                navigator.clipboard?.writeText(text);
            }

            document.querySelectorAll('[data-top-filter]').forEach((input) => {
                input.addEventListener('input', () => {
                    const term = input.value.trim().toLowerCase();

                    input.closest('[data-top-panel]').querySelectorAll('[data-top-row]').forEach((row) => {
                        row.classList.toggle('hidden', term !== '' && !row.dataset.label.includes(
                            term));
                    });
                });
            });

            document.querySelectorAll('[data-top-tab]').forEach((tab) => {
                tab.addEventListener('click', () => {
                    document.querySelectorAll('[data-top-tab]').forEach((other) => {
                        const active = other === tab;

                        other.classList.toggle('bg-sky-500/15', active);
                        other.classList.toggle('text-sky-700', active);
                        other.classList.toggle('text-smoke', !active);
                    });

                    document.querySelectorAll('[data-top-panel]').forEach((panel) => {
                        panel.classList.toggle('hidden', panel.dataset.topPanel !== tab.dataset.topTab);
                    });
                });
            });
        </script>
    @endpush
@endsection
