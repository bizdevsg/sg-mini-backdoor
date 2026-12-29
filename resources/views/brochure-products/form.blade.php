@extends('layouts.app')

@section('title', $product ? 'Edit Specs Produk' : 'Tambah Specs Produk')

@section('content')
    @php($inputClass = 'w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12')
    @php($labelClass = 'mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke')

    <section class="space-y-6">
        <div class="flex items-center justify-between rounded-[28px] border border-black/8 bg-black/3 px-7 py-6">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory">{{ $product ? 'Edit Specs Produk' : 'Tambah Specs Produk' }}</h1>
            <a href="{{ route('brochure-products.index') }}" class="text-sm font-medium text-smoke hover:text-ivory">Kembali</a>
        </div>

        <form action="{{ $product ? route('brochure-products.update', $product) : route('brochure-products.store') }}"
            method="POST" class="space-y-5 rounded-2xl border border-black/8 bg-black/3 p-6">
            @csrf
            @if ($product)
                @method('PUT')
            @endif

            @if ($errors->any())
                <p class="text-sm font-medium text-red-700">{{ $errors->first() }}</p>
            @endif

            <div class="grid gap-5 md:grid-cols-2">
                @foreach (['long_name' => 'Long Name', 'short_name' => 'Short Name', ...\App\Models\BrochureProduct::SPECS] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="{{ $labelClass }}">{{ $label }}</label>
                        <input type="text" id="{{ $field }}" name="{{ $field }}" maxlength="{{ ['long_name' => 150, 'short_name' => 50][$field] ?? 100 }}" @required($field !== 'max_lot')
                            value="{{ old($field, $product?->{$field}) }}"
                            placeholder="{{ $field === 'max_lot' ? 'Kosongkan kalau tidak ada batas' : '' }}" class="{{ $inputClass }}">
                    </div>
                @endforeach
            </div>

            <label class="flex items-center gap-3 text-sm font-semibold text-ivory">
                <input type="checkbox" name="coming_soon" value="1" @checked(old('coming_soon', $product?->coming_soon ?? false))
                    class="h-4 w-4 rounded border-black/20 text-gold">
                Coming Soon
            </label>

            <button type="submit" class="rounded-xl bg-gold px-6 py-2.5 text-sm font-semibold text-obsidian hover:bg-gold-soft">Simpan</button>
        </form>
    </section>
@endsection
