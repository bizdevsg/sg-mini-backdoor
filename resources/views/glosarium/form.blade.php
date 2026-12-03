@extends('layouts.app')

@section('title', $glossary ? 'Edit Glosarium' : 'Tambah Glosarium')

@section('content')
    <section class="space-y-6">
        <div class="rounded-[28px] border border-black/8 bg-black/3 px-7 py-6">
            <h1 class="text-2xl font-semibold text-ivory">{{ $glossary ? 'Edit Glosarium' : 'Tambah Glosarium' }}</h1>
            <p class="mt-2 text-sm text-smoke">Isi istilah dan deskripsinya dalam kedua bahasa.</p>
        </div>
        <form method="POST" action="{{ $glossary ? route('glosarium.update', $glossary) : route('glosarium.store') }}"
            class="space-y-6">
            @csrf
            @if ($glossary)
                @method('PUT')
            @endif
            <div class="space-y-5 rounded-2xl border border-black/8 bg-black/3 p-6">
                <div>
                    <label for="title" class="mb-2 block text-sm font-semibold text-ivory">Title</label>
                    <input id="title" name="title" value="{{ old('title', $glossary?->title) }}" maxlength="150"
                        required class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne"
                        placeholder="Masukan Title">
                    <x-forms.field-error field="title" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach (['desc_id' => 'Desc ID', 'desc_en' => 'Desc EN'] as $field => $label)
                        <div>
                            <label for="{{ $field }}"
                                class="mb-2 block text-sm font-semibold text-ivory">{{ $label }}</label>
                            <textarea id="{{ $field }}" name="{{ $field }}" rows="6" required
                                class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne"
                                placeholder="Masukan {{ $label }}">{{ old($field, $glossary?->$field) }}</textarea>
                            <x-forms.field-error :field="$field" />
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="flex justify-end gap-3">
                <a href="{{ route('glosarium.index') }}"
                    class="rounded-xl border border-black/10 px-5 py-2.5 text-sm text-smoke">Batal</a>
                <button type="submit"
                    class="rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian">Simpan</button>
            </div>
        </form>
    </section>
@endsection
