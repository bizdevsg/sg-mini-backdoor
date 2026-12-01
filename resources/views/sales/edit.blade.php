@extends('layouts.app')

@section('title', 'Edit Sales')

@section('content')
    <section class="space-y-6">
        <div
            class="relative overflow-hidden rounded-[28px] border border-black/8 bg-[radial-gradient(ellipse_70%_80%_at_0%_0%,rgba(199,161,90,0.14),transparent),linear-gradient(160deg,rgba(21,17,13,0.05)_0%,rgba(21,17,13,0.01)_100%)] px-7 py-6   motion-safe:motion-preset-slide-down-sm lg:px-9 lg:py-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-2">
                    <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">
                        Edit:
                        <span class="bg-gradient-to-r from-gold-soft to-champagne bg-clip-text text-transparent">{{ $sales->name }}</span>
                    </h1>
                    <p class="max-w-xl text-sm leading-6 text-smoke">Perbarui data sales.</p>
                </div>
                <a href="{{ route('sales.index') }}"
                    class="inline-flex w-fit items-center gap-1.5 rounded-xl border border-black/10 bg-black/5 px-4 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    Kembali
                </a>
            </div>
        </div>

        <form action="{{ route('sales.update', $sales) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            @include('sales.partials.form', [
                'sales' => $sales,
                'confirmTitle' => 'Simpan perubahan sales ini?',
                'confirmMessage' => 'Pastikan nama dan nomor WhatsApp sudah benar. Perubahan langsung dipakai brosur.',
                'confirmActionLabel' => 'Ya, update',
                'submitLabel' => 'Update Sales',
            ])
        </form>
    </section>
@endsection
