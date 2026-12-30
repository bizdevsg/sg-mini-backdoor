@extends('layouts.app')

@section('title', 'Statistik Brosur')

@section('content')
    <section class="space-y-6">
        <div
            class="relative overflow-hidden rounded-[28px] border border-black/8 bg-[radial-gradient(ellipse_70%_80%_at_0%_0%,rgba(199,161,90,0.15),transparent),linear-gradient(160deg,rgba(21,17,13,0.05)_0%,rgba(21,17,13,0.01)_100%)] px-7 py-6   motion-safe:motion-preset-slide-down-sm lg:px-9 lg:py-8">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">
                Statistik
                <span class="bg-gradient-to-r from-gold-soft to-champagne bg-clip-text text-transparent">Brosur</span>
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-smoke">
                Angka di halaman ini adalah jumlah event, bukan jumlah orang, karena pengunjung tidak dilacak.
                Tanggal mengikuti waktu WIB.
            </p>
        </div>

        <div class="rounded-2xl border border-black/8 bg-black/3 px-5 py-4">
            <form action="{{ route('brochure-stats.index') }}" method="GET"
                class="grid gap-3 md:grid-cols-[1fr_1fr_2fr_auto] md:items-end">
                <div>
                    <label for="from"
                        class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">Dari</label>
                    <input type="date" id="from" name="from" value="{{ $from }}"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-2.5 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                </div>
                <div>
                    <label for="to"
                        class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">Sampai</label>
                    <input type="date" id="to" name="to" value="{{ $to }}"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-2.5 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                </div>
                <div>
                    <label for="sales"
                        class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">Sales</label>
                    <select id="sales" name="sales"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-2.5 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                        <option value="all" @selected($salesFilter === 'all')>Semua sales</option>
                        <option value="none" @selected($salesFilter === 'none')>Tanpa sales</option>
                        @foreach ($salesOptions as $option)
                            <option value="{{ $option->id }}" @selected($salesFilter === (string) $option->id)>
                                {{ $option->name }} (/{{ $option->slug }}/){{ $option->is_active ? '' : ' - nonaktif' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gold/25 bg-gold/10 px-4 py-2.5 text-sm font-medium text-gold-soft transition-all duration-200 hover:border-gold/40 hover:bg-gold/18">
                    <i class="fa-solid fa-filter text-[10px]"></i>
                    Tampilkan
                </button>
            </form>
            @if ($errors->any())
                <p class="mt-3 text-xs font-medium text-red-700">{{ $errors->first() }}</p>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (\App\Models\BrochureEvent::SUMMARY_EVENTS as $event => $label)
                <div class="rounded-2xl border border-black/8 bg-black/3 p-5">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-smoke/70">{{ $label }}</p>
                    <p class="mt-2 text-3xl font-semibold text-ivory">{{ number_format($totals[$event], 0, ',', '.') }}</p>
                </div>
            @endforeach
        </div>

        @include('brochure-stats.partials.charts')

        <div class="overflow-hidden rounded-2xl border border-black/8 bg-black/3">
            <div class="border-b border-black/6 px-6 py-4">
                <h3 class="text-base font-semibold text-ivory">Ringkasan per Sales</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-black/6 bg-noir/50 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                            <th class="px-6 py-3.5">Sales</th>
                            @foreach (\App\Models\BrochureEvent::SUMMARY_EVENTS as $label)
                                <th class="px-4 py-3.5 text-right">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                        @forelse ($rows as $row)
                            <tr class="transition-colors duration-150 hover:bg-black/3">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-ivory">{{ $row['name'] }}</p>
                                    @if ($row['slug'])
                                        <p class="mt-0.5 font-mono text-[11px] text-smoke/70">/{{ $row['slug'] }}/</p>
                                    @endif
                                </td>
                                @foreach ($row['counts'] as $count)
                                    <td class="px-4 py-4 text-right text-sm text-champagne">
                                        {{ number_format($count, 0, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-smoke">Sales tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('brochure-stats.partials.locations')

    </section>
@endsection
