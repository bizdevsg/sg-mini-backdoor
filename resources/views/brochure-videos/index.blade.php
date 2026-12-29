@extends('layouts.app')

@section('title', 'Video Brosur')

@section('content')
    @php($buttonClass = 'inline-flex items-center gap-1.5 rounded-lg border border-black/10 bg-black/5 px-3 py-1.5 text-xs font-medium text-smoke transition-all duration-150 hover:border-black/18 hover:text-ivory disabled:cursor-not-allowed disabled:opacity-30')

    <section class="space-y-6">
        <div
            class="flex flex-col gap-5 rounded-[28px] border border-black/8 bg-black/3 px-7 py-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">Video Brosur</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-smoke">
                    Urutan di daftar ini sama dengan urutan video di brosur. Hanya video aktif yang tampil.
                </p>
            </div>
            <a href="{{ route('brochure-videos.create') }}"
                class="inline-flex w-fit items-center gap-2 rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian shadow-[0_4px_18px_rgba(199,161,90,0.28)] transition-all duration-200 hover:bg-gold-soft">
                <i class="fa-solid fa-plus text-xs"></i>
                Tambah Video
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-black/8 bg-black/3">
            @if ($videos->isEmpty())
                <div class="px-6 py-20 text-center">
                    <h3 class="text-xl font-semibold text-ivory">Belum ada video brosur</h3>
                    <p class="mt-2 text-sm text-smoke">Mulai dengan menambahkan video pertama.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr
                                class="border-b border-black/6 bg-noir/50 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                                <th class="px-6 py-3.5">Urutan</th>
                                <th class="px-4 py-3.5">Video</th>
                                <th class="px-4 py-3.5">Sumber</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5">
                            @foreach ($videos as $video)
                                <tr class="align-top transition-colors duration-150 hover:bg-black/3">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 text-sm font-semibold text-ivory">{{ $loop->iteration }}</span>
                                            @foreach (['up' => ['fa-arrow-up', 'Naikkan', $loop->first], 'down' => ['fa-arrow-down', 'Turunkan', $loop->last]] as $direction => [$icon, $hint, $disabled])
                                                <form action="{{ route('brochure-videos.move', $video) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="direction" value="{{ $direction }}">
                                                    <button type="submit" class="{{ $buttonClass }}"
                                                        title="{{ $hint }}"
                                                        aria-label="{{ $hint }} {{ $video->title }}"
                                                        @disabled($disabled)>
                                                        <i class="fa-solid {{ $icon }} text-[10px]"></i>
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-ivory">{{ $video->title }}</p>
                                        <p class="mt-0.5 font-mono text-[11px] text-gold-soft">{{ $video->key }}</p>
                                        <p class="mt-1 max-w-md text-xs leading-5 text-smoke">
                                            {{ \Illuminate\Support\Str::limit($video->summary, 120) }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-xs">
                                        <a href="{{ $video->previewUrl() }}" target="_blank" rel="noopener noreferrer"
                                            class="text-gold-soft underline">
                                            {{ $video->file_path ? 'File upload' : 'YouTube' }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span
                                            class="inline-flex rounded-lg border px-3 py-1 text-xs font-medium {{ $video->is_active ? 'border-gold/25 bg-gold/10 text-gold-soft' : 'border-black/10 bg-black/5 text-smoke' }}">
                                            {{ $video->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('brochure-videos.edit', $video) }}"
                                                class="{{ $buttonClass }}">
                                                <i class="fa-solid fa-pen text-[10px]"></i>
                                                Edit
                                            </a>
                                            <form action="{{ route('brochure-videos.status', $video) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active"
                                                    value="{{ $video->is_active ? 0 : 1 }}">
                                                <button type="submit" class="{{ $buttonClass }}" data-confirm-submit
                                                    data-confirm-intent="save"
                                                    data-confirm-title="{{ $video->is_active ? 'Nonaktifkan' : 'Aktifkan' }} video ini?"
                                                    data-confirm-message="{{ $video->is_active ? "Video {$video->key} tidak akan tampil di brosur." : "Video {$video->key} akan tampil di brosur." }}"
                                                    data-confirm-action-label="{{ $video->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}">
                                                    <i class="fa-solid fa-power-off text-[10px]"></i>
                                                    {{ $video->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            @include('brochure.delete-button', [
                                                'action' => route('brochure-videos.destroy', $video),
                                                'title' => 'Hapus video ini?',
                                                'message' => "Video {$video->title} akan dihapus dari brosur.",
                                            ])
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
