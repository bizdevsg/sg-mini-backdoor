@extends('layouts.app')

@section('title', 'Tambah Video Brosur')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-[28px] border border-black/8 bg-black/3 px-7 py-6 lg:flex-row lg:items-center lg:justify-between">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">Tambah Video Brosur</h1>
            <a href="{{ route('brochure-videos.index') }}"
                class="inline-flex w-fit items-center gap-1.5 rounded-xl border border-black/10 bg-black/5 px-4 py-2.5 text-sm font-medium text-smoke hover:text-ivory">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                Kembali
            </a>
        </div>

        <form action="{{ route('brochure-videos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @include('brochure-videos.partials.form', [
                'confirmTitle' => 'Simpan video baru?',
                'confirmMessage' => 'Pastikan ID video benar karena tidak bisa diubah. Upload file besar butuh waktu.',
                'confirmActionLabel' => 'Ya, simpan',
                'submitLabel' => 'Simpan Video',
            ])
        </form>
    </section>
@endsection
