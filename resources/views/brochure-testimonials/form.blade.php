@extends('layouts.app')

@section('title', $testimonial ? 'Edit Testimoni' : 'Tambah Testimoni')

@section('content')
    @php($inputClass = 'w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12')
    @php($labelClass = 'mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke')

    <section class="space-y-6">
        <div class="flex items-center justify-between rounded-[28px] border border-black/8 bg-black/3 px-7 py-6">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory">{{ $testimonial ? 'Edit Testimoni' : 'Tambah Testimoni' }}</h1>
            <a href="{{ route('brochure-testimonials.index') }}" class="text-sm font-medium text-smoke hover:text-ivory">Kembali</a>
        </div>

        <form action="{{ $testimonial ? route('brochure-testimonials.update', $testimonial) : route('brochure-testimonials.store') }}"
            method="POST" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-black/8 bg-black/3 p-6">
            @csrf
            @if ($testimonial)
                @method('PUT')
            @endif

            @if ($errors->any())
                <p class="text-sm font-medium text-red-700">{{ $errors->first() }}</p>
            @endif

            <div>
                <label for="photo" class="{{ $labelClass }}">Foto</label>
                @if ($testimonial)
                    <img src="{{ $testimonial->photoUrl() }}" alt="{{ $testimonial->name }}" class="mb-3 h-20 w-20 rounded-full object-cover">
                @endif
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" @required(! $testimonial)
                    class="{{ $inputClass }}">
                <p class="mt-1.5 text-[11px] text-smoke/70">JPG, PNG, atau WebP, maksimal 2 MB.</p>
            </div>

            <div>
                <label for="name" class="{{ $labelClass }}">Nama</label>
                <input type="text" id="name" name="name" maxlength="150" required value="{{ old('name', $testimonial?->name) }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="occupation" class="{{ $labelClass }}">Pekerjaan</label>
                <input type="text" id="occupation" name="occupation" maxlength="150" required value="{{ old('occupation', $testimonial?->occupation) }}" class="{{ $inputClass }}">
            </div>

            <div>
                <label for="testimonial" class="{{ $labelClass }}">Testimoni</label>
                <textarea id="testimonial" name="testimonial" rows="5" maxlength="1000" required class="{{ $inputClass }}">{{ old('testimonial', $testimonial?->testimonial) }}</textarea>
            </div>

            <label class="flex items-center gap-3 text-sm font-semibold text-ivory">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $testimonial?->is_active ?? true))
                    class="h-4 w-4 rounded border-black/20 text-gold">
                Aktif (tampil di brosur)
            </label>

            <button type="submit" class="rounded-xl bg-gold px-6 py-2.5 text-sm font-semibold text-obsidian hover:bg-gold-soft">Simpan</button>
        </form>
    </section>
@endsection
