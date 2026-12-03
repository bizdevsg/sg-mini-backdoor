@extends('layouts.app')

@section('title', $video ? 'Edit Video Tutorial' : 'Tambah Video Tutorial')

@section('content')
    <section class="space-y-6">
        <div class="rounded-[28px] border border-black/8 bg-black/3 px-7 py-6"><h1 class="text-2xl font-semibold text-ivory">{{ $video ? 'Edit Video Tutorial' : 'Tambah Video Tutorial' }}</h1></div>
        @if ($errors->any())
            <div class="rounded-xl border border-red-500/30 bg-red-50/40 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ $video ? route('video-tutorial.update', $video) : route('video-tutorial.store') }}" class="space-y-6">
            @csrf
            @if ($video) @method('PUT') @endif
            <div class="space-y-5 rounded-2xl border border-black/8 bg-black/3 p-6">
                <div>
                    <label for="video_url" class="mb-2 block text-sm font-semibold text-ivory">Link YouTube</label>
                    <input type="text" id="video_url" name="video_url" value="{{ old('video_url', $video?->video_url) }}" maxlength="500" @required(! $video || ! $video->file_path) placeholder="https://www.youtube.com/watch?v=... atau kode embed" class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 font-mono text-sm text-champagne">
                    <p class="mt-1 text-xs text-smoke">Tempel link YouTube atau kode embed (iframe). {{ $video ? 'Kosongkan jika tidak mengganti video.' : '' }}</p>
                    <x-forms.field-error field="video_url" />
                    @if ($video)
                        @if ($video->isEmbed())
                            <iframe src="{{ $video->video_url }}" title="Pratinjau video" loading="lazy" allowfullscreen class="mt-4 aspect-video w-full max-w-xl rounded-xl bg-black"></iframe>
                        @else
                            <video controls preload="metadata" class="mt-4 max-h-72 w-full rounded-xl bg-black" src="{{ $video->sourceUrl() }}"></video>
                        @endif
                    @endif
                </div>
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach (['title_id' => 'Title ID', 'title_en' => 'Title EN'] as $field => $label)
                        <div><label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-ivory">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $video?->$field) }}" maxlength="150" required class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne">
                            <x-forms.field-error :field="$field" />
                        </div>
                    @endforeach
                </div>
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach (['desc_id' => 'Desc ID', 'desc_en' => 'Desc EN'] as $field => $label)
                        <div><label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-ivory">{{ $label }}</label>
                            <textarea id="{{ $field }}" name="{{ $field }}" rows="6" required class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne">{{ old($field, $video?->$field) }}</textarea>
                            <x-forms.field-error :field="$field" />
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="flex justify-end gap-3"><a href="{{ route('video-tutorial.index') }}" class="rounded-xl border border-black/10 px-5 py-2.5 text-sm text-smoke">Batal</a><button type="submit" class="rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian">Simpan</button></div>
        </form>
    </section>
@endsection
