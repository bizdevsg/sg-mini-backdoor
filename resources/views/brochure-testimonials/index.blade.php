@extends('layouts.app')

@section('title', 'Testimoni Brosur')

@section('content')
    @php($buttonClass = 'inline-flex items-center gap-1.5 rounded-lg border border-black/10 bg-black/5 px-3 py-1.5 text-xs font-medium text-smoke hover:border-black/18 hover:text-ivory')

    <section class="space-y-6">
        <div class="flex flex-col gap-5 rounded-[28px] border border-black/8 bg-black/3 px-7 py-6 lg:flex-row lg:items-center lg:justify-between">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">Testimoni</h1>
            <a href="{{ route('brochure-testimonials.create') }}"
                class="inline-flex w-fit items-center gap-2 rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian hover:bg-gold-soft">
                <i class="fa-solid fa-plus text-xs"></i> Tambah Testimoni
            </a>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-black/8 bg-black/3">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-black/6 bg-noir/50 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                        <th class="px-4 py-3.5">Orang</th>
                        <th class="px-4 py-3.5">Testimoni</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse ($testimonials as $item)
                        <tr class="align-top">
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $item->photoUrl() }}" alt="{{ $item->name }}" class="h-12 w-12 rounded-full object-cover">
                                    <div>
                                        <p class="font-semibold text-ivory">{{ $item->name }}</p>
                                        <p class="text-xs text-smoke">{{ $item->occupation }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs leading-5 text-smoke">{{ \Illuminate\Support\Str::limit($item->testimonial, 140) }}</td>
                            <td class="px-4 py-4 text-xs text-smoke">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('brochure-testimonials.edit', $item) }}" class="{{ $buttonClass }}">Edit</a>
                                    <form action="{{ route('brochure-testimonials.status', $item) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $item->is_active ? 0 : 1 }}">
                                        <button type="submit" class="{{ $buttonClass }}">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    @include('brochure.delete-button', [
                                        'action' => route('brochure-testimonials.destroy', $item),
                                        'title' => 'Hapus testimoni ini?',
                                        'message' => "Testimoni dari {$item->name} akan dihapus.",
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-16 text-center text-sm text-smoke">Belum ada testimoni.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
