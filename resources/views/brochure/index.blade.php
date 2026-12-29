@extends('layouts.app')

@section('title', 'Brosur Interaktif')

@section('content')
    @php($menus = [
        ['label' => 'Sales', 'icon' => 'fa-address-card', 'route' => 'sales.index', 'description' => 'Kelola data sales dan nomor WhatsApp untuk link brosur.'],
        ['label' => 'Statistik', 'icon' => 'fa-chart-column', 'route' => 'brochure-stats.index', 'description' => 'Lihat brosur dibuka, selesai dibaca, video diputar, dan klik kontak.'],
        ['label' => 'Video Brosur', 'icon' => 'fa-film', 'route' => 'brochure-videos.index', 'description' => 'Tambah, urutkan, dan aktifkan video yang tampil di brosur.'],
        ['label' => 'Testimoni', 'icon' => 'fa-comment-dots', 'route' => 'brochure-testimonials.index', 'description' => 'Kelola foto, nama, pekerjaan, dan testimoni.'],
        ['label' => 'Specs Produk', 'icon' => 'fa-table-list', 'route' => 'brochure-products.index', 'description' => 'Kelola deposit, contract size, lot, margin, komisi, dan spread.'],
    ])

    <section class="space-y-6">
        <div class="rounded-[28px] border border-black/8 bg-black/3 px-7 py-6">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">Brosur Interaktif</h1>
            <p class="mt-2 max-w-xl text-sm leading-6 text-smoke">Pilih menu yang mau dikelola.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($menus as $menu)
                <a href="{{ route($menu['route']) }}"
                    class="rounded-2xl border border-black/8 bg-black/3 p-6 transition-colors duration-150 hover:border-gold/35 hover:bg-black/5">
                    <i class="fa-solid {{ $menu['icon'] }} text-xl text-gold-soft" aria-hidden="true"></i>
                    <h2 class="mt-4 text-lg font-semibold text-ivory">{{ $menu['label'] }}</h2>
                    <p class="mt-1.5 text-sm leading-6 text-smoke">{{ $menu['description'] }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endsection
