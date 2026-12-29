@extends('layouts.app')

@section('title', 'Specs Produk')

@section('content')
    @php($buttonClass = 'inline-flex items-center gap-1.5 rounded-lg border border-black/10 bg-black/5 px-3 py-1.5 text-xs font-medium text-smoke hover:border-black/18 hover:text-ivory')

    <section class="space-y-6">
        <div class="flex flex-col gap-5 rounded-[28px] border border-black/8 bg-black/3 px-7 py-6 lg:flex-row lg:items-center lg:justify-between">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">Specs Produk</h1>
            <a href="{{ route('brochure-products.create') }}"
                class="inline-flex w-fit items-center gap-2 rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian hover:bg-gold-soft">
                <i class="fa-solid fa-plus text-xs"></i> Tambah Produk
            </a>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-black/8 bg-black/3">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-black/6 bg-noir/50 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                        <th class="px-4 py-3.5 whitespace-nowrap">Long Name</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Short Name</th>
                        @foreach (\App\Models\BrochureProduct::SPECS as $label)
                            <th class="px-4 py-3.5 whitespace-nowrap">{{ $label }}</th>
                        @endforeach
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse ($products as $product)
                        <tr class="text-sm text-smoke">
                            <td class="px-4 py-4 font-semibold text-ivory">{{ $product->long_name }}</td>
                            <td class="px-4 py-4">{{ $product->short_name }}</td>
                            @foreach (array_keys(\App\Models\BrochureProduct::SPECS) as $field)
                                <td class="px-4 py-4">{{ $product->{$field} ?? '-' }}</td>
                            @endforeach
                            <td class="px-4 py-4 text-xs">{{ $product->coming_soon ? 'Coming Soon' : 'Tersedia' }}</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('brochure-products.edit', $product) }}" class="{{ $buttonClass }}">Edit</a>
                                    <form action="{{ route('brochure-products.status', $product) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="coming_soon" value="{{ $product->coming_soon ? 0 : 1 }}">
                                        <button type="submit" class="{{ $buttonClass }}">{{ $product->coming_soon ? 'Tandai Tersedia' : 'Tandai Coming Soon' }}</button>
                                    </form>
                                    @include('brochure.delete-button', [
                                        'action' => route('brochure-products.destroy', $product),
                                        'title' => 'Hapus produk ini?',
                                        'message' => "Specs {$product->long_name} akan dihapus.",
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-16 text-center text-sm text-smoke">Belum ada produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
