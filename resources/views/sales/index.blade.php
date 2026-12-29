@extends('layouts.app')

@section('title', 'Sales')

@section('content')
    <section class="space-y-6">
        <div
            class="relative overflow-hidden rounded-[28px] border border-black/8 bg-[radial-gradient(ellipse_70%_80%_at_0%_0%,rgba(199,161,90,0.15),transparent),linear-gradient(160deg,rgba(21,17,13,0.05)_0%,rgba(21,17,13,0.01)_100%)] px-7 py-6   motion-safe:motion-preset-slide-down-sm lg:px-9 lg:py-8">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">
                        Sales
                        <span
                            class="bg-gradient-to-r from-gold-soft to-champagne bg-clip-text text-transparent">Brosur</span>
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-smoke">
                        Setiap sales punya link brosur sendiri dengan nomor WhatsApp masing-masing.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    @if (!$salesList->isEmpty())
                        <span class="rounded-xl border border-black/8 bg-black/5 px-4 py-2.5 text-sm text-smoke">
                            {{ $activeCount }} sales aktif
                        </span>
                    @endif
                    <a href="{{ route('sales.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian shadow-[0_4px_18px_rgba(199,161,90,0.28)] transition-all duration-200 hover:bg-gold-soft">
                        <i class="fa-solid fa-plus text-xs"></i>
                        Tambah Sales
                    </a>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-black/8 bg-black/3 px-5 py-4">
            <form action="{{ route('sales.index') }}" method="GET"
                class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <input type="text" name="search" id="search" value="{{ request('search') }}"
                    placeholder="Cari nama, slug, atau nomor WhatsApp..."
                    class="w-full flex-1 rounded-xl border border-black/8 bg-onyx px-4 py-2.5 text-sm text-champagne placeholder:text-smoke/50 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 transition-colors">
                <div class="flex gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gold/25 bg-gold/10 px-4 py-2.5 text-sm font-medium text-gold-soft transition-all duration-200 hover:border-gold/40 hover:bg-gold/18">
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        Filter
                    </button>
                    <a href="{{ route('sales.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-black/8 bg-transparent px-4 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/15 hover:text-ivory">
                        <i class="fa-solid fa-xmark text-[10px]"></i>
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-black/8 bg-black/3">
            @if ($salesList->isEmpty())
                <div class="flex flex-col items-center px-6 py-20 text-center">
                    <h3 class="text-xl font-semibold text-ivory">
                        {{ request('search') ? 'Sales tidak ditemukan' : 'Belum ada sales' }}
                    </h3>
                    <p class="mt-2 max-w-sm text-sm leading-6 text-smoke">
                        {{ request('search') ? 'Coba kata kunci lain.' : 'Mulai dengan menambahkan sales pertama.' }}
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr
                                class="border-b border-black/6 bg-noir/50 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-smoke/70">
                                <th class="px-6 py-3.5">Nama</th>
                                <th class="px-4 py-3.5">Slug</th>
                                <th class="px-4 py-3.5">WhatsApp</th>
                                <th class="px-4 py-3.5">Status</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5">
                            @foreach ($salesList as $item)
                                <tr class="align-top transition-colors duration-150 hover:bg-black/3">
                                    <td class="px-6 py-4 font-semibold text-ivory">
                                        {{ $item->name }}
                                    </td>
                                    <td class="px-4 py-4 font-mono text-xs text-gold-soft">
                                        @if (config('brochure.site_url'))
                                            <button type="button"
                                                data-copy-link="{{ rtrim(config('brochure.site_url'), '/') }}/{{ $item->slug }}/"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-black/10 bg-black/5 px-3 py-1.5 text-xs font-medium text-smoke transition-all duration-150 hover:border-black/18 hover:text-ivory">
                                                <i class="fa-solid fa-link text-[10px]"></i>
                                                <span aria-live="polite">Copy Link</span>
                                            </button>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 font-mono text-xs text-champagne/80">
                                        {{ $item->whatsapp_number }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <span
                                            class="inline-flex rounded-lg border px-3 py-1 text-xs font-medium {{ $item->is_active ? 'border-gold/25 bg-gold/10 text-gold-soft' : 'border-black/10 bg-black/5 text-smoke' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-1.5">

                                            <a href="{{ route('sales.edit', $item) }}"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-gold/20 bg-gold/8 px-3 py-1.5 text-xs font-medium text-gold-soft transition-all duration-150 hover:border-gold/35 hover:bg-gold/15">
                                                <i class="fa-solid fa-pen text-[10px]"></i>
                                                Edit
                                            </a>
                                            <form action="{{ route('sales.status', $item) }}" method="POST"
                                                class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active"
                                                    value="{{ $item->is_active ? 0 : 1 }}">
                                                <button type="submit" data-confirm-submit data-confirm-intent="save"
                                                    data-confirm-title="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }} sales ini?"
                                                    data-confirm-message="{{ $item->is_active ? "Brosur /{$item->slug}/ tidak bisa lagi mengambil data {$item->name}." : "Brosur /{$item->slug}/ bisa kembali mengambil data {$item->name}." }}"
                                                    data-confirm-action-label="{{ $item->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-black/10 bg-black/5 px-3 py-1.5 text-xs font-medium text-smoke transition-all duration-150 hover:border-black/18 hover:text-ivory">
                                                    <i class="fa-solid fa-power-off text-[10px]"></i>
                                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            @include('brochure.delete-button', [
                                                'action' => route('sales.destroy', $item),
                                                'title' => 'Hapus sales ini?',
                                                'message' => "Sales {$item->name} dihapus dan link /{$item->slug}/ tidak berlaku lagi. Statistiknya pindah ke Tanpa sales.",
                                            ])
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-black/6 bg-noir/30 px-6 py-4 text-sm">
                    {{ $salesList->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            // Clipboard API hanya ada di HTTPS atau localhost; di HTTP biasa pakai cara lama lewat textarea.
            const copy = async (text) => {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    return true;
                }

                const area = document.createElement('textarea');
                area.value = text;
                area.style.cssText = 'position:fixed;opacity:0';
                document.body.appendChild(area);
                area.select();
                const copied = document.execCommand('copy');
                area.remove();

                return copied;
            };

            document.querySelectorAll('[data-copy-link]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const label = button.querySelector('span');
                    const copied = await copy(button.dataset.copyLink).catch(() => false);

                    label.textContent = copied ? 'Tersalin' : 'Gagal menyalin';
                    setTimeout(() => (label.textContent = 'Copy Link'), 2000);
                });
            });
        })();
    </script>
@endpush
