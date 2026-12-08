@extends('layouts.app')

@section('title', 'Blacklist IP')

@section('content')
    <section class="space-y-6">

        <div class="relative overflow-hidden rounded-[28px] border border-black/8 px-7 py-6 lg:px-9 lg:py-8">
            <div class="space-y-3">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-red-500/25 bg-red-500/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.24em] text-red-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                    Keamanan API
                </span>
                <div>
                    <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">Blacklist IP</h1>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-smoke">
                        IP di daftar ini ditolak (403) di semua endpoint API. IP yang berulang kali salah API key
                        masuk otomatis dan bisa dihapus dari sini.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-red-500/20 bg-red-500/5 p-5">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-red-600/80">IP aktif diblokir</p>
                <p class="mt-0.5 text-2xl font-semibold text-ivory">{{ $activeCount }}</p>
            </div>
            <div class="rounded-2xl border border-amber-500/20 bg-amber-500/5 p-5">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-amber-700/80">Diblokir otomatis</p>
                <p class="mt-0.5 text-2xl font-semibold text-ivory">{{ $autoCount }}</p>
            </div>
        </div>

        {{-- Form tambah --}}
        <div class="rounded-2xl border border-black/8 bg-black/3 px-5 py-4">
            <form action="{{ route('blacklist-ip.store') }}" method="POST"
                class="grid gap-3 lg:grid-cols-[1fr_1.5fr_10rem_auto] lg:items-start">
                @csrf
                <div>
                    <input type="text" name="ip_address" value="{{ old('ip_address') }}" placeholder="Alamat IP, mis. 203.0.113.7"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-3.5 py-2.5 text-sm text-champagne placeholder:text-smoke/50 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                    @error('ip_address')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Alasan (opsional)"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-3.5 py-2.5 text-sm text-champagne placeholder:text-smoke/50 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                    @error('reason')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <input type="number" name="expires_in_days" min="1" value="{{ old('expires_in_days') }}"
                        placeholder="Hari (kosong = permanen)"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-3.5 py-2.5 text-sm text-champagne placeholder:text-smoke/50 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                    @error('expires_in_days')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition-all duration-200 hover:bg-red-700">
                    <i class="fa-solid fa-ban text-xs"></i>
                    Blokir IP
                </button>
            </form>
        </div>

        {{-- Cari --}}
        <div class="rounded-2xl border border-black/8 bg-black/3 px-5 py-4">
            <form action="{{ route('blacklist-ip.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari IP atau alasan..."
                    class="w-full flex-1 rounded-xl border border-black/8 bg-onyx px-3.5 py-2.5 text-sm text-champagne placeholder:text-smoke/50 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                <div class="flex gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gold/25 bg-gold/10 px-4 py-2.5 text-sm font-medium text-gold-soft transition-all hover:border-gold/40 hover:bg-gold/18">
                        <i class="fa-solid fa-filter text-[10px]"></i> Cari
                    </button>
                    <a href="{{ route('blacklist-ip.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-black/8 px-4 py-2.5 text-sm font-medium text-smoke transition-all hover:border-black/15 hover:text-ivory">
                        <i class="fa-solid fa-xmark text-[10px]"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Tabel --}}
        <div class="overflow-hidden rounded-2xl border border-black/8 bg-black/3">
            @if ($blockedIps->isEmpty())
                <div class="px-6 py-16 text-center">
                    <h3 class="text-lg font-semibold text-ivory">Blacklist kosong</h3>
                    <p class="mt-2 text-sm text-smoke">
                        {{ request('search') ? 'Tidak ada IP yang cocok dengan pencarian.' : 'Belum ada IP yang diblokir.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr
                                class="border-b border-black/6 bg-noir/50 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                                <th class="px-6 py-3.5">IP</th>
                                <th class="px-4 py-3.5">Alasan</th>
                                <th class="px-4 py-3.5">Sumber</th>
                                <th class="px-4 py-3.5">Berlaku sampai</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5">
                            @foreach ($blockedIps as $blockedIp)
                                <tr class="align-top transition-colors hover:bg-black/3">
                                    <td class="px-6 py-4 font-mono text-sm font-semibold text-ivory">
                                        {{ $blockedIp->ip_address }}</td>
                                    <td class="px-4 py-4 text-xs text-champagne/90">{{ $blockedIp->reason ?? '-' }}</td>
                                    <td class="px-4 py-4 text-xs text-smoke">
                                        {{ $blockedIp->source === 'auto' ? 'Otomatis' : 'Manual' }}
                                        @if ($blockedIp->creator)
                                            <span class="block text-[10px] text-smoke/60">oleh
                                                {{ $blockedIp->creator->name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-xs text-smoke">
                                        {{ $blockedIp->expires_at?->format('d M Y H:i') ?? 'Permanen' }}</td>
                                    <td class="px-4 py-4">
                                        @if ($blockedIp->isActive())
                                            <span
                                                class="inline-flex rounded-md border border-red-500/25 bg-red-500/10 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.1em] text-red-700">Aktif</span>
                                        @else
                                            <span
                                                class="inline-flex rounded-md border border-black/10 bg-black/5 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.1em] text-smoke">Kedaluwarsa</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        <form action="{{ route('blacklist-ip.destroy', $blockedIp) }}" method="POST"
                                            onsubmit="return confirm('Hapus {{ $blockedIp->ip_address }} dari blacklist?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-black/10 px-3 py-1.5 text-xs font-medium text-smoke transition-all hover:border-red-500/30 hover:text-red-700">
                                                <i class="fa-solid fa-trash text-[10px]"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($blockedIps->hasPages())
                    <div class="border-t border-black/6 px-6 py-4">{{ $blockedIps->links() }}</div>
                @endif
            @endif
        </div>
    </section>
@endsection
