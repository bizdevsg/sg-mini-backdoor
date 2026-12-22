@php($berita = $berita ?? null)
@php($beritaCategory = $beritaCategory ?? $berita?->category)
@php($currentImageUrl = $berita?->image_url)
@php($authorInitials = ['MRV', 'ASD', 'YDS', 'ARL', 'CP', 'ALG', 'SRH', 'SNM'])
@php($confirmTitle = $confirmTitle ?? 'Simpan data?')
@php($confirmMessage = $confirmMessage ?? 'Pastikan data yang diisi sudah benar sebelum dilanjutkan.')
@php($confirmActionLabel = $confirmActionLabel ?? 'Ya, simpan')

@if ($errors->any())
    <div
        class="flex items-center gap-3 rounded-xl border border-red-500/30 bg-red-50/40 px-4 py-3 text-sm text-red-800 shadow-lg">
        <i class="fa-solid fa-triangle-exclamation text-base text-red-600"></i>
        <div>
            <p class="font-medium text-red-700">Terdapat kesalahan pengisian:</p>
            <p class="text-xs text-red-800/80">{{ $errors->first() }}</p>
        </div>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <div class="rounded-2xl border border-black/8 bg-black/3 p-6 space-y-5">
            <div class="border-b border-black/6 pb-4">
                <h3 class="text-base font-semibold text-ivory">Detail Berita</h3>
                <p class="mt-0.5 text-xs text-smoke">Lengkapi metadata, judul bilingual, dan konten bilingual berita.</p>
            </div>


            <div class="w-full">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">Kategori
                    Berita</span>
                <div
                    class="inline-flex w-full items-center gap-3 rounded-xl border border-gold/25 bg-gold/10 px-2.5 py-2.5 text-sm font-semibold text-gold-soft">
                    <div class="bg-gold/30 p-1 h-7 w-7 text-center rounded-full aspect-square">
                        <i class="fa-solid fa-folder-open text-xs"></i>
                    </div>

                    <span class="capitalize">{{ $beritaCategory?->name ?? '-' }}</span>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="source"
                        class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                        Source <span class="text-gold-soft">*</span>
                    </label>
                    <input type="text" id="source" name="source" value="{{ old('source', $berita?->source) }}"
                        class="w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 {{ $errors->has('source') ? 'border-red-400/60' : 'border-black/8' }}"
                        placeholder="Contoh: Reuters" required>
                    <x-forms.field-error field="source" />
                </div>


                <div>
                    <label for="author"
                        class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                        Author <span class="text-gold-soft">*</span>
                    </label>
                    <select id="author" name="author"
                        class="w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 {{ $errors->has('author') ? 'border-red-400/60' : 'border-black/8' }}"
                        required>
                        <option value="" @selected(old('author', $berita?->author) === '')>Pilih inisial author</option>
                        @foreach ($authorInitials as $authorInitial)
                            <option value="{{ $authorInitial }}" @selected(old('author', $berita?->author) === $authorInitial)>
                                {{ $authorInitial }}
                            </option>
                        @endforeach
                    </select>
                    <x-forms.field-error field="author" />
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="title_en"
                        class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                        Judul EN <span class="text-gold-soft">*</span>
                    </label>
                    <input type="text" id="title_en" name="title_en"
                        value="{{ old('title_en', $berita?->title_en) }}"
                        class="w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 {{ $errors->has('title_en') ? 'border-red-400/60' : 'border-black/8' }}"
                        placeholder="Example: Gold Movement Update Today" required>
                    <x-forms.field-error field="title_en" />
                </div>
                <div>
                    <label for="title_id"
                        class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                        Judul ID <span class="text-gold-soft">*</span>
                    </label>
                    <input type="text" id="title_id" name="title_id"
                        value="{{ old('title_id', $berita?->title_id) }}"
                        class="w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 {{ $errors->has('title_id') ? 'border-red-400/60' : 'border-black/8' }}"
                        placeholder="Contoh: Update Pergerakan Emas Hari Ini" required>
                    <x-forms.field-error field="title_id" />
                </div>
            </div>

            <div>
                <label for="content_en" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                    Konten EN <span class="text-gold-soft">*</span>
                </label>
                <x-forms.tinymce-editor id="content_en" name="content_en" :value="old('content_en', $berita?->content_en)" :height="540"
                    placeholder="Write the English news content..." required
                    helper="Use the editor for the English version of the news content." />
            </div>

            <div>
                <label for="content_id" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                    Konten ID <span class="text-gold-soft">*</span>
                </label>
                <x-forms.tinymce-editor id="content_id" name="content_id" :value="old('content_id', $berita?->content_id)" :height="540"
                    placeholder="Tuliskan materi berita versi Indonesia..." required
                    helper="Gunakan editor untuk menyusun konten berita versi Indonesia." />
            </div>

        </div>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl border border-black/8 bg-black/3 p-5 space-y-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-smoke/70">Gambar Sampul @unless($currentImageUrl)<span class="text-red-400">*</span>@endunless</p>
                <p class="mt-0.5 text-xs text-smoke/80">Lampirkan gambar pendukung berita.</p>
            </div>

            <input type="file" id="image" name="image" @required(! $currentImageUrl)
                accept=".jpg,.jpeg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif"
                class="block w-full rounded-xl border bg-onyx px-3.5 py-2.5 text-xs text-champagne file:mr-3 file:rounded-lg file:border-0 file:bg-black/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-champagne hover:file:bg-gold hover:file:text-obsidian {{ $errors->has('image') ? 'border-red-400/60' : 'border-black/8' }}">
            <x-forms.field-error field="image" />

            @if ($currentImageUrl)
                <div class="flex items-center gap-4 rounded-2xl border border-black/8 bg-white/60 p-4">
                    <a href="{{ $currentImageUrl }}" target="_blank" rel="noreferrer" title="Buka gambar penuh"
                        class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-black/8 bg-black/5">
                        <img src="{{ $currentImageUrl }}" alt="{{ $berita->title_id }}"
                            class="h-full w-full object-contain">
                    </a>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-obsidian">Gambar saat ini</p>
                        <p class="mt-1.5 truncate text-xs text-smoke/80">
                            {{ basename(parse_url($currentImageUrl, PHP_URL_PATH)) }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-smoke/70">Unggah gambar baru untuk menggantinya.</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-black/8 bg-black/3 p-5">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-smoke/70">Breaking News</p>

            <div class="mt-3 flex items-start gap-3 rounded-xl border border-black/6 bg-onyx/60 p-4">
                <input type="hidden" name="is_breaking_news" value="0">
                <input type="checkbox" id="is_breaking_news" name="is_breaking_news" value="1"
                    @checked(old('is_breaking_news', $berita?->isBreakingNewsActive() ?? false) || old('breaking_news_uat'))
                    class="mt-0.5 h-4 w-4 cursor-pointer rounded border-black/20 bg-onyx text-gold focus:ring-gold/30">
                <div>
                    <label for="is_breaking_news" class="cursor-pointer select-none text-sm font-semibold text-ivory">
                        Tandai sebagai Breaking News
                    </label>
                    <p class="mt-1 text-xs leading-5 text-smoke/80">
                        Breaking news aktif selama 1 jam sejak diaktifkan, lalu otomatis hilang. Hanya satu breaking
                        news yang aktif: mengaktifkan yang baru akan menonaktifkan yang lama.
                        Saat breaking news baru diaktifkan, notifikasi push otomatis dikirim ke semua pengguna aplikasi.
                    </p>
                    @if ($berita?->isBreakingNewsActive())
                        <p class="mt-1 text-xs font-medium text-red-700">
                            Aktif sampai {{ $berita->breaking_news_expires_at->format('d M Y H:i') }}.
                        </p>
                    @endif
                </div>
            </div>
            <x-forms.field-error field="is_breaking_news" />
            @can('send-push-notification')
                @if (\App\Support\MiniMicroNotificationClient::targetsUat())
                    <label class="mt-4 flex items-start gap-3 text-sm text-ivory">
                        <input type="checkbox" id="breaking_news_uat" name="breaking_news_uat" value="1"
                            @checked(old('breaking_news_uat')) class="mt-0.5 h-4 w-4 rounded border-black/20 text-gold">
                        <span>Kirim notifikasi breaking news ke UAT
                            <span class="mt-1 block text-xs leading-5 text-smoke/80">Breaking news otomatis ditandai. Saat
                                baru diaktifkan,
                                {{ \App\Support\MiniMicroNotificationClient::isDryRun(true) ? 'dry run UAT tidak mengirim notifikasi ke perangkat' : 'notifikasi sungguhan dikirim ke UAT' }}
                                ({{ \App\Support\MiniMicroNotificationClient::uatBaseUrlHost() }}). Status breaking news
                                tetap berubah di API berita bersama.</span>
                        </span>
                    </label>
                    <x-forms.field-error field="breaking_news_uat" />
                @endif
            @endcan
        </div>

        <div class="rounded-2xl border border-black/8 bg-black/3 p-5">
            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-smoke/70">Notifikasi</p>

            <div class="mt-3 flex items-start gap-3 rounded-xl border border-black/6 bg-onyx/60 p-4">
                <input type="hidden" name="is_notification" value="0">
                <input type="checkbox" id="is_notification" name="is_notification" value="1"
                    @checked(old('is_notification', $berita?->is_notification ?? false))
                    class="mt-0.5 h-4 w-4 cursor-pointer rounded border-black/20 bg-onyx text-gold focus:ring-gold/30">
                <div>
                    <label for="is_notification" class="cursor-pointer select-none text-sm font-semibold text-ivory">
                        Tandai untuk Notifikasi
                    </label>
                    <p class="mt-1 text-xs leading-5 text-smoke/80">
                        Saat berita baru disimpan atau penanda ini baru diaktifkan, notifikasi dikirim otomatis ke semua
                        pengguna aplikasi. Edit berikutnya tidak mengirim ulang.
                        @if (\App\Support\MiniMicroNotificationClient::isDryRun())
                            Mode uji aktif: notifikasi tidak dikirim ke perangkat pengguna.
                        @endif
                    </p>
                </div>
            </div>
            <x-forms.field-error field="is_notification" />
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const uat = document.getElementById('breaking_news_uat');
            const breaking = document.getElementById('is_breaking_news');
            if (!uat || !breaking) return;
            uat.addEventListener('change', () => {
                if (uat.checked) breaking.checked = true;
            });
            breaking.addEventListener('change', () => {
                if (!breaking.checked) uat.checked = false;
            });
        });
    </script>
@endpush

<div
    class="sticky bottom-3 z-30 flex items-center justify-end gap-3 rounded-2xl border border-black/10 bg-white/85 px-5 py-3 shadow-[0_8px_30px_rgba(0,0,0,0.12)] backdrop-blur-md">
    <a href="{{ $cancelUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-xl border border-black/10 bg-black/5 px-5 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory">
        Batal
    </a>
    <button type="submit" data-confirm-submit data-confirm-intent="save" data-confirm-title="{{ $confirmTitle }}"
        data-confirm-message="{{ $confirmMessage }}" data-confirm-action-label="{{ $confirmActionLabel }}"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gold px-6 py-2.5 text-sm font-semibold text-obsidian shadow-[0_4px_18px_rgba(199,161,90,0.28)] transition-all duration-200 hover:bg-gold-soft hover:shadow-[0_6px_24px_rgba(199,161,90,0.4)]">
        <i class="fa-solid fa-check text-xs"></i>
        {{ $submitLabel }}
    </button>
</div>
