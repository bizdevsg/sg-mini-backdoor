@extends('layouts.app')

@section('title', $video ? 'Edit Video Client Area' : 'Tambah Video Client Area')

@section('content')
    <section class="space-y-6">
        <div class="rounded-[28px] border border-black/8 bg-black/3 px-7 py-6 lg:px-9 lg:py-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">
                    {{ $video ? 'Edit: ' . $video->title : 'Tambah Video Client Area' }}</h1>
                <a href="{{ route('client-area-videos.index') }}"
                    class="inline-flex w-fit items-center gap-2 rounded-xl border border-black/10 bg-black/5 px-4 py-2.5 text-sm text-smoke hover:text-ivory">
                    <i class="fa-solid fa-arrow-left text-xs"></i> Kembali
                </a>
            </div>
        </div>

        <form action="{{ $video ? route('client-area-videos.update', $video) : route('client-area-videos.store') }}"
            method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @if ($video)
                @method('PUT')
            @endif

            <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
                <div class="space-y-5 rounded-2xl border border-black/8 bg-black/3 p-6">
                    <div>
                        <label for="title" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                            Judul Video <span class="text-gold-soft">*</span>
                        </label>
                        <input id="title" name="title" type="text" maxlength="150" required
                            value="{{ old('title', $video?->title) }}"
                            class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                        @error('title')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="video_url"
                            class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                            Link Video TikTok <span class="text-gold-soft">*</span>
                        </label>
                        <input id="video_url" name="video_url" type="text" maxlength="500" required
                            value="{{ old('video_url', $video?->video_url) }}"
                            placeholder="https://www.tiktok.com/@username/video/7700863615682858247"
                            class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 font-mono text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                        @error('video_url')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="video_file"
                            class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">File Video
                            (Opsional)</label>
                        <input id="video_file" name="video_file" type="file" accept=".mp4,.m4v,.mov,.webm,.mkv"
                            class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne">
                        <p class="mt-2 text-xs text-smoke/70">Format MP4, M4V, MOV, WebM, atau MKV, maksimal 100 MB.</p>
                        @if ($video?->file_path)
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($video->file_path) }}"
                                target="_blank" rel="noreferrer" class="mt-2 inline-block text-xs text-gold">Lihat file
                                video saat ini</a>
                        @endif
                        @error('video_file')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="rounded-2xl border border-black/8 bg-black/3 p-5">
                        <input type="hidden" name="is_active" value="0">
                        <label class="flex cursor-pointer items-center gap-3 text-sm font-semibold text-ivory">
                            <input name="is_active" type="checkbox" value="1"
                                @checked(old('is_active', $video?->is_active ?? false))
                                class="h-4 w-4 rounded border-black/20 bg-onyx text-gold focus:ring-gold/30">
                            Tampilkan video
                        </label>
                    </div>

                    @if ($video)
                        <div class="overflow-hidden rounded-xl border border-black/10 bg-black">
                            <iframe
                                src="{{ \App\Models\ClientAreaTiktokVideo::embedUrl('tiktok', $video->video_id) }}"
                                title="Preview {{ $video->title }}" class="aspect-[9/16] w-full" loading="lazy"
                                allow="encrypted-media; picture-in-picture" allowfullscreen
                                referrerpolicy="strict-origin-when-cross-origin"></iframe>
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-black/6 pt-6">
                <a href="{{ route('client-area-videos.index') }}"
                    class="rounded-xl border border-black/10 bg-black/5 px-5 py-2.5 text-sm font-medium text-smoke hover:text-ivory">Batal</a>
                <button type="submit" data-confirm-submit data-confirm-intent="save"
                    data-confirm-title="{{ $video ? 'Simpan perubahan video ini?' : 'Simpan video baru?' }}"
                    data-confirm-message="Pastikan URL, judul, dan status tampil video sudah benar."
                    data-confirm-action-label="Ya, simpan"
                    class="inline-flex items-center gap-2 rounded-xl bg-gold px-6 py-2.5 text-sm font-semibold text-obsidian transition hover:bg-gold-soft">
                    <i class="fa-solid fa-check text-xs"></i> Simpan Video
                </button>
            </div>
        </form>
    </section>
@endsection
