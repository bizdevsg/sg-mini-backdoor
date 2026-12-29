@php
    $countries = $locations->whereNotNull('country_code')
        ->groupBy('country_code')
        ->map(fn ($items) => ['name' => $items->first()->country, 'total' => (int) $items->sum('total')])
        ->sortByDesc('total');
    $countryPeak = max(1, (int) $countries->max('total'));
    $mapData = [
        'countries' => $countries->map(fn (array $country): int => $country['total']),
        'markers' => $locations->whereNotNull('latitude')->whereNotNull('city')->map(fn ($location): array => [
            'name' => $location->city.': '.$location->total.' kali dibuka',
            'coords' => [(float) $location->latitude, (float) $location->longitude],
        ])->values(),
    ];
@endphp

<div class="overflow-hidden rounded-2xl border border-black/8 bg-black/3">
    <div class="border-b border-black/6 px-6 py-4">
        <h3 class="text-base font-semibold text-ivory">Lokasi Pengunjung</h3>
        <p class="mt-1 text-xs text-smoke">Jumlah brosur dibuka per negara dan kota. Lokasi diperkirakan dari IP, jadi tidak selalu tepat.</p>
    </div>

    <div class="grid gap-6 p-6 lg:grid-cols-[2fr_1fr]">
        <div id="visitor-map" class="w-full" style="height: 24rem" role="img" aria-label="Peta dunia sebaran pengunjung brosur"></div>

        <div>
            <div class="flex justify-between text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                <span>Negara</span>
                <span>Dibuka</span>
            </div>
            <ul class="mt-3 space-y-3">
                @forelse ($countries->take(8) as $country)
                    <li>
                        <div class="flex justify-between text-sm text-champagne">
                            <span>{{ $country['name'] }}</span>
                            <span class="font-semibold text-ivory">{{ number_format($country['total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-1 h-1 rounded-full bg-black/8">
                            <div class="h-1 rounded-full" style="background: #2a78d6; width: {{ round($country['total'] / $countryPeak * 100, 1) }}%"></div>
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-smoke">Belum ada data lokasi.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="overflow-x-auto border-t border-black/6">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-black/6 bg-noir/50 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                    <th class="px-6 py-3.5">Kota</th>
                    <th class="px-4 py-3.5">Provinsi</th>
                    <th class="px-4 py-3.5">Negara</th>
                    <th class="px-4 py-3.5 text-right">Dibuka</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/5">
                @forelse ($locations as $location)
                    <tr class="text-sm text-champagne">
                        <td class="px-6 py-4">{{ $location->city ?? 'Tidak diketahui' }}</td>
                        <td class="px-4 py-4">{{ $location->region ?? '-' }}</td>
                        <td class="px-4 py-4">{{ $location->country ?? '-' }}</td>
                        <td class="px-4 py-4 text-right">{{ number_format($location->total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-sm text-smoke">Belum ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jsvectormap@1.6.0/dist/jsvectormap.min.css">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/jsvectormap@1.6.0/dist/jsvectormap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsvectormap@1.6.0/dist/maps/world.js"></script>
    <script>
        (() => {
            if (typeof jsVectorMap === 'undefined') return;

            const data = @json($mapData);
            const options = {
                selector: '#visitor-map',
                map: 'world',
                zoomButtons: true,
                zoomOnScroll: false,
                regionStyle: { initial: { fill: '#dcd8cc' } },
                markers: data.markers,
                markerStyle: { initial: { fill: '#eb6834', stroke: '#ffffff', r: 5 } },
            };

            // Tanpa data negara, pewarnaan dilewati supaya skala warnanya tidak dihitung dari daftar kosong.
            if (Object.keys(data.countries).length > 0) {
                options.visualizeData = { scale: ['#bcd5f2', '#2a78d6'], values: data.countries };
            }

            new jsVectorMap(options);
        })();
    </script>
@endpush
