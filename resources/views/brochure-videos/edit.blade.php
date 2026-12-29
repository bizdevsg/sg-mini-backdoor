@extends('layouts.app')

@section('title', 'Edit Video Brosur')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-[28px] border border-black/8 bg-black/3 px-7 py-6 lg:flex-row lg:items-center lg:justify-between">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">Edit: {{ $video->title }}</h1>
            <a href="{{ route('brochure-videos.index') }}"
                class="inline-flex w-fit items-center gap-1.5 rounded-xl border border-black/10 bg-black/5 px-4 py-2.5 text-sm font-medium text-smoke hover:text-ivory">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                Kembali
            </a>
        </div>

        <form action="{{ route('brochure-videos.update', $video) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')
            @include('brochure-videos.partials.form', [
                'video' => $video,
                'confirmTitle' => 'Simpan perubahan video ini?',
                'confirmMessage' => 'Kalau video diganti, file lama dihapus dan tidak bisa dikembalikan.',
                'confirmActionLabel' => 'Ya, update',
                'submitLabel' => 'Update Video',
            ])
        </form>
    </section>
@endsection
