@extends('layouts.app')

@section('title', $video ? 'Edit Video Tutorial' : 'Tambah Video Tutorial')

@section('content')
    <section class="space-y-6">
        <div class="rounded-[28px] border border-black/8 bg-black/3 px-7 py-6"><h1 class="text-2xl font-semibold text-ivory">{{ $video ? 'Edit Video Tutorial' : 'Tambah Video Tutorial' }}</h1></div>
        @if ($errors->any())
            <div class="rounded-xl border border-red-500/30 bg-red-50/40 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ $video ? route('video-tutorial.update', $video) : route('video-tutorial.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @if ($video) @method('PUT') @endif
            <div class="space-y-5 rounded-2xl border border-black/8 bg-black/3 p-6">
                <div>
                    <label for="video_file" class="mb-2 block text-sm font-semibold text-ivory">Video Upload</label>
                    <input type="file" id="video_file" name="video_file" accept="video/mp4,.mp4" @required(! $video) class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne">
                    <p class="mt-1 text-xs text-smoke">MP4 maksimal 100 MB. {{ $video ? 'Kosongkan jika tidak mengganti video.' : '' }}</p>
                    <x-forms.field-error field="video_file" />
                    @if ($video)
                        <video controls preload="metadata" class="mt-4 max-h-72 w-full rounded-xl bg-black" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($video->file_path) }}"></video>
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
