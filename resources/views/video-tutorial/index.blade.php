@extends('layouts.app')

@section('title', 'Video Tutorial')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-[28px] border border-black/8 bg-black/3 px-7 py-6">
            <div><h1 class="text-2xl font-semibold text-ivory">Video Tutorial</h1><p class="mt-2 text-sm text-smoke">Kelola video tutorial dan keterangan dalam dua bahasa.</p></div>
            <a href="{{ route('video-tutorial.create') }}" class="rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian hover:bg-gold-soft">Tambah Video Tutorial</a>
        </div>
        <form method="GET" action="{{ route('video-tutorial.index') }}" class="flex gap-3">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari judul video..." aria-label="Cari video tutorial" class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne">
            <button class="rounded-xl border border-black/10 px-5 py-2 text-sm text-ivory">Cari</button>
        </form>
        <div class="overflow-x-auto rounded-2xl border border-black/8 bg-black/3">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b border-black/8 text-xs uppercase text-smoke"><tr><th class="px-6 py-4">Title ID</th><th class="px-6 py-4">Title EN</th><th class="px-6 py-4">Video</th><th class="px-6 py-4 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-black/8">
                    @forelse ($videos as $video)
                        <tr><td class="px-6 py-4 text-ivory">{{ $video->title_id }}</td><td class="px-6 py-4 text-smoke">{{ $video->title_en }}</td>
                            <td class="px-6 py-4"><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($video->file_path) }}" target="_blank" rel="noopener noreferrer" class="text-gold-soft">Lihat Video</a></td>
                            <td class="px-6 py-4"><div class="flex justify-end gap-3"><a href="{{ route('video-tutorial.edit', $video) }}" class="text-gold-soft">Edit</a>
                                <form method="POST" action="{{ route('video-tutorial.destroy', $video) }}">@csrf @method('DELETE')
                                    <button type="submit" data-confirm-submit data-confirm-intent="delete" data-confirm-title="Hapus video tutorial?" data-confirm-message="Video tutorial dan filenya akan dihapus." data-confirm-action-label="Ya, hapus" class="text-red-700">Hapus</button>
                                </form></div></td></tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-10 text-center text-smoke">Belum ada video tutorial.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $videos->links() }}
    </section>
@endsection
