@extends('layouts.app')

@section('title', 'Glosarium')

@section('content')
    <section class="space-y-6">
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-[28px] border border-black/8 bg-black/3 px-7 py-6">
            <div>
                <h1 class="text-2xl font-semibold text-ivory">Glosarium</h1>
                <p class="mt-2 text-sm text-smoke">Kelola istilah dan deskripsi dalam bahasa Indonesia dan Inggris.</p>
            </div>
            <a href="{{ route('glosarium.create') }}"
                class="rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian hover:bg-gold-soft">Tambah
                Glosarium</a>
        </div>

        <form method="GET" action="{{ route('glosarium.index') }}" class="flex gap-3">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari judul atau slug..."
                aria-label="Cari glosarium"
                class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne">
            <button class="rounded-xl border border-black/10 px-5 py-2 text-sm text-ivory">Cari</button>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-black/8 bg-black/3">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b border-black/8 text-xs uppercase text-smoke">
                    <tr>
                        <th class="px-6 py-4">Title</th>
                        <th class="px-6 py-4">Slug</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/8">
                    @forelse ($glossaries as $glossary)
                        <tr>
                            <td class="px-6 py-4 text-ivory">{{ $glossary->title }}</td>
                            <td class="px-6 py-4 font-mono text-smoke">{{ $glossary->slug }}</td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('glosarium.edit', $glossary) }}" class="text-gold-soft">Edit</a>
                                    <span>|</span>
                                    <form method="POST" action="{{ route('glosarium.destroy', $glossary) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" data-confirm-submit data-confirm-intent="delete"
                                            data-confirm-title="Hapus glosarium?"
                                            data-confirm-message="Istilah ini akan dihapus."
                                            data-confirm-action-label="Ya, hapus" class="text-red-700">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-10 text-center text-smoke">Belum ada glosarium.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $glossaries->links() }}
    </section>
@endsection
