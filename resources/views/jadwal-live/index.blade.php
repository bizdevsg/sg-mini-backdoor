@extends('layouts.app')

@section('title', 'Jadwal Live')

@section('content')
    @php
        $theme = auth()->user()?->roleTheme() ?? [
            'hero_bg' =>
                'bg-[radial-gradient(ellipse_70%_80%_at_0%_0%,rgba(199,161,90,0.15),transparent),linear-gradient(160deg,rgba(21,17,13,0.05)_0%,rgba(21,17,13,0.01)_100%)]',
            'hero_glow' => 'bg-gold/8',
            'hero_shimmer' => 'via-gold/35',
            'badge_border' => 'border-gold/20',
            'badge_bg' => 'bg-gold/8',
            'badge_text' => 'text-gold-soft/90',
            'dot' => 'bg-gold',
            'gradient_text' => 'from-gold-soft to-champagne',
            'btn_primary' => 'bg-gold text-obsidian hover:bg-gold-soft shadow-[0_4px_18px_rgba(199,161,90,0.28)]',
        ];
    @endphp

    <section class="space-y-6">
        <div
            class="relative overflow-hidden rounded-[28px] border border-black/8 {{ $theme['hero_bg'] }} px-7 py-6 motion-safe:motion-preset-slide-down-sm lg:px-9 lg:py-8">
            <div
                class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full {{ $theme['hero_glow'] }} blur-[64px]">
            </div>
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent {{ $theme['hero_shimmer'] }} to-transparent">
            </div>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-3">
                    <span
                        class="inline-flex items-center gap-2 rounded-full border {{ $theme['badge_border'] }} {{ $theme['badge_bg'] }} px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.24em] {{ $theme['badge_text'] }}">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full {{ $theme['dot'] }}"></span>
                        Live Schedule
                    </span>
                    <div>
                        <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">
                            Jadwal
                            <span class="bg-gradient-to-r {{ $theme['gradient_text'] }} bg-clip-text text-transparent">Live</span>
                        </h1>
                        <p class="mt-2 max-w-xl text-sm leading-6 text-smoke">
                            Kelola jadwal sesi live beserta link untuk menontonnya.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @if (!$jadwalLives->isEmpty())
                        <span class="rounded-xl border border-black/8 bg-black/5 px-4 py-2.5 text-sm text-smoke">
                            {{ $jadwalLives->total() }} jadwal
                        </span>
                    @endif
                    <a href="{{ route('jadwal-live.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl {{ $theme['btn_primary'] }} px-5 py-2.5 text-sm font-semibold transition-all duration-200">
                        <i class="fa-solid fa-plus text-xs"></i>
                        Tambah Jadwal
                    </a>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-black/8 bg-black/3 px-5 py-4">
            <form action="{{ route('jadwal-live.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center">
                        <i class="fa-solid fa-magnifying-glass text-xs text-smoke/60"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul live..."
                        class="w-full rounded-xl border border-black/8 bg-onyx py-2.5 pl-9 pr-4 text-sm text-champagne placeholder:text-smoke/50 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 transition-colors">
                </div>
                <div class="flex gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gold/25 bg-gold/10 px-4 py-2.5 text-sm font-medium text-gold-soft transition-all duration-200 hover:border-gold/40 hover:bg-gold/18">
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        Filter
                    </button>
                    <a href="{{ route('jadwal-live.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-black/8 bg-transparent px-4 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/15 hover:text-ivory">
                        <i class="fa-solid fa-xmark text-[10px]"></i>
                        Reset
                    </a>
                </div>
            </form>
        </div>

        @if ($jadwalLives->isEmpty())
            <div class="overflow-hidden rounded-2xl border border-black/8 bg-black/3">
                <div class="flex flex-col items-center px-6 py-20 text-center">
                    <div
                        class="flex h-20 w-20 items-center justify-center rounded-3xl border border-gold/20 bg-gold/10 text-gold-soft">
                        <i class="fa-solid fa-video text-2xl"></i>
                    </div>
                    <h3 class="mt-6 text-xl font-semibold text-ivory">Belum ada jadwal live</h3>
                    <p class="mt-2 max-w-sm text-sm leading-6 text-smoke">
                        @if (request('search'))
                            Tidak ditemukan jadwal untuk pencarian "<span
                                class="text-champagne/80">{{ request('search') }}</span>".
                        @else
                            Mulai dengan menambahkan jadwal live pertama.
                        @endif
                    </p>
                    @if (!request('search'))
                        <a href="{{ route('jadwal-live.create') }}"
                            class="mt-6 inline-flex items-center gap-2 rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian shadow-[0_4px_18px_rgba(199,161,90,0.28)] transition-all duration-200 hover:bg-gold-soft">
                            <i class="fa-solid fa-plus text-xs"></i>
                            Tambah Jadwal
                        </a>
                    @endif
                </div>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-black/8 bg-black/3">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead>
                            <tr class="border-b border-black/8 text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                                <th class="px-5 py-3.5">Judul</th>
                                <th class="px-5 py-3.5">Jam Mulai (WIB)</th>
                                <th class="px-5 py-3.5">Link</th>
                                <th class="px-5 py-3.5">Notifikasi</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/6">
                            @foreach ($jadwalLives as $jadwalLive)
                                <tr class="transition-colors hover:bg-black/3">
                                    <td class="px-5 py-4 font-medium text-ivory">{{ $jadwalLive->title }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-smoke">{{ substr($jadwalLive->start_time, 0, 5) }}</td>
                                    <td class="px-5 py-4">
                                        @if (filled($jadwalLive->live_url))
                                            <a href="{{ $jadwalLive->live_url }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 text-xs font-medium text-gold-soft hover:underline">
                                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                                Buka link
                                            </a>
                                        @else
                                            <span class="text-xs text-smoke/50">Belum ada</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-xs">
                                        <span class="{{ $jadwalLive->notify_enabled ? 'font-medium text-gold-soft' : 'text-smoke/50' }}">
                                            {{ $jadwalLive->notify_enabled ? 'Aktif' : 'Mati' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            @can('send-push-notification')
                                                @php($message = \App\Support\PushNotificationService::jadwalLiveMessage($jadwalLive))
                                                <form action="{{ route('jadwal-live.notify', $jadwalLive) }}" method="POST"
                                                    class="inline">
                                                    @csrf
                                                    <button type="submit" data-confirm-submit
                                                        data-confirm-title="{{ $isDryRun ? 'Jalankan dry run notifikasi?' : 'Kirim ke semua pengguna?' }}"
                                                        data-confirm-message="{{ $message['title'] . "\n" . $message['description'] . "\n\n" . ($isDryRun ? 'Mode uji aktif: notifikasi tidak sampai ke pengguna.' : 'Notifikasi tidak bisa ditarik kembali.') }}"
                                                        data-confirm-action-label="Ya, kirim"
                                                        class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-lg border border-black/10 bg-black/5 px-3.5 py-1.5 text-xs font-medium text-smoke transition-all duration-150 hover:border-gold/35 hover:text-gold-soft">
                                                        <i class="fa-solid fa-paper-plane text-[10px]"></i>
                                                        Kirim Notif
                                                    </button>
                                                </form>
                                            @endcan
                                            <a href="{{ route('jadwal-live.edit', $jadwalLive) }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-gold/20 bg-gold/8 px-3.5 py-1.5 text-xs font-medium text-gold-soft transition-all duration-150 hover:border-gold/35 hover:bg-gold/15">
                                                <i class="fa-solid fa-pen text-[10px]"></i>
                                                Edit
                                            </a>
                                            <form action="{{ route('jadwal-live.destroy', $jadwalLive) }}" method="POST"
                                                class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" data-confirm-submit data-confirm-intent="delete"
                                                    data-confirm-title="Hapus jadwal live ini?"
                                                    data-confirm-message="Jadwal {{ $jadwalLive->title }} akan dihapus permanen. Tindakan ini tidak bisa dibatalkan."
                                                    data-confirm-action-label="Ya, hapus"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-red-400/25 bg-red-500/8 px-3.5 py-1.5 text-xs font-medium text-red-700/80 transition-all duration-150 hover:border-red-400/40 hover:bg-red-500/16 hover:text-red-800">
                                                    <i class="fa-solid fa-trash text-[10px]"></i>
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                class="flex flex-col items-start justify-between gap-3 rounded-2xl border border-black/8 bg-black/3 px-6 py-4 sm:flex-row sm:items-center">
                <p class="text-xs text-smoke">
                    Menampilkan <span
                        class="font-medium text-champagne/80">{{ $jadwalLives->firstItem() }}–{{ $jadwalLives->lastItem() }}</span>
                    dari <span class="font-medium text-champagne/80">{{ $jadwalLives->total() }}</span> jadwal
                </p>
                <div class="text-sm">{{ $jadwalLives->appends(request()->query())->links() }}</div>
            </div>
        @endif
    </section>
@endsection
