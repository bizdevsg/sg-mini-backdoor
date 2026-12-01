@php($video = $video ?? null)
@php($inputClass = 'w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12')
@php($labelClass = 'mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke')

@if ($errors->any())
    <div class="flex items-center gap-3 rounded-xl border border-red-500/30 bg-red-50/40 px-4 py-3 text-sm text-red-800 shadow-lg">
        <i class="fa-solid fa-triangle-exclamation text-red-600"></i>
        <div>
            <p class="font-medium text-red-700">Terdapat kesalahan pengisian:</p>
            <p class="text-xs text-red-800/80">{{ $errors->first() }}</p>
        </div>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div class="rounded-2xl border border-black/8 bg-black/3 p-6 space-y-5">
        <div>
            <label for="key" class="{{ $labelClass }}">ID Video <span class="text-gold-soft">*</span></label>
            @if ($video)
                <p class="rounded-xl border border-black/8 bg-black/5 px-4 py-3 font-mono text-sm text-gold-soft">{{ $video->key }}</p>
                <p class="mt-1.5 text-[11px] text-smoke/70">ID tidak bisa diubah karena dipakai brosur dan statistik.</p>
            @else
                <input id="key" name="key" type="text" maxlength="64" value="{{ old('key') }}" placeholder="Contoh: tutorial-1"
                    class="{{ $inputClass }} font-mono {{ $errors->has('key') ? 'border-red-400/60' : 'border-black/8' }}" required>
                <p class="mt-1.5 text-[11px] text-smoke/70">Huruf kecil, angka, dan strip. Tidak bisa diubah setelah disimpan.</p>
                @error('key')
                    <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            @endif
        </div>

        <div>
            <label for="title" class="{{ $labelClass }}">Judul <span class="text-gold-soft">*</span></label>
            <input id="title" name="title" type="text" maxlength="150" value="{{ old('title', $video?->title) }}"
                class="{{ $inputClass }} {{ $errors->has('title') ? 'border-red-400/60' : 'border-black/8' }}" required>
            @error('title')
                <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="summary" class="{{ $labelClass }}">Deskripsi <span class="text-gold-soft">*</span></label>
            <textarea id="summary" name="summary" rows="4" maxlength="1000"
                class="{{ $inputClass }} {{ $errors->has('summary') ? 'border-red-400/60' : 'border-black/8' }}" required>{{ old('summary', $video?->summary) }}</textarea>
            @error('summary')
                <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="rounded-xl border border-black/6 bg-onyx/60 p-4 space-y-4">
            <p class="text-xs leading-5 text-smoke">
                Isi <strong>salah satu</strong>: upload file atau URL. Video sebaiknya vertikal 9:16.
                @if ($video)
                    Kosongkan keduanya kalau videonya tidak diganti.
                @endif
            </p>

            <div>
                <label for="video_file" class="{{ $labelClass }}">Upload File MP4</label>
                <input id="video_file" name="video_file" type="file" accept="video/mp4,.mp4"
                    data-max-bytes="{{ \App\Models\BrochureVideo::MAX_FILE_KILOBYTES * 1024 }}"
                    class="{{ $inputClass }} border-black/8">
                <p class="mt-1.5 text-[11px] text-smoke/70">Maksimal 50 MB.</p>
                <p id="video-file-warning" class="mt-1.5 hidden text-xs font-medium text-red-700" aria-live="polite"></p>
                @error('video_file')
                    <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="external_url" class="{{ $labelClass }}">atau URL Video</label>
                <input id="external_url" name="external_url" type="url" maxlength="500"
                    value="{{ old('external_url', $video?->external_url) }}" placeholder="https://domain.com/video.mp4"
                    class="{{ $inputClass }} font-mono {{ $errors->has('external_url') ? 'border-red-400/60' : 'border-black/8' }}">
                <p class="mt-1.5 text-[11px] text-smoke/70">Harus https dan mengarah langsung ke file .mp4.</p>
                @error('external_url')
                    <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex items-start gap-3 rounded-xl border border-black/6 bg-onyx/60 p-4">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" name="is_active" type="checkbox" value="1"
                @checked(old('is_active', $video?->is_active ?? true))
                class="mt-0.5 h-4 w-4 cursor-pointer rounded border-black/20 bg-onyx text-gold focus:ring-gold/30">
            <div>
                <label for="is_active" class="cursor-pointer select-none text-sm font-semibold text-ivory">Video aktif</label>
                <p class="mt-1 text-xs leading-5 text-smoke/80">Hanya video aktif yang tampil di brosur.</p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-black/8 bg-black/3 p-5 self-start">
        <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-smoke/70">Pratinjau</p>
        <video id="video-preview" controls playsinline preload="metadata"
            @if ($video) src="{{ $video->previewUrl() }}" @endif
            class="mt-3 aspect-[9/16] w-full rounded-xl bg-black {{ $video ? '' : 'hidden' }}"></video>
        @unless ($video)
            <p id="video-preview-empty" class="mt-3 text-xs leading-5 text-smoke/60">Pilih file untuk melihat pratinjau.</p>
        @endunless
    </div>
</div>

<div class="flex items-center justify-end gap-3 border-t border-black/6 pt-6">
    <a href="{{ route('brochure-videos.index') }}"
        class="inline-flex items-center justify-center rounded-xl border border-black/10 bg-black/5 px-5 py-2.5 text-sm font-medium text-smoke transition hover:bg-black/8 hover:text-ivory">
        Batal
    </a>
    <button type="submit" data-confirm-submit data-confirm-intent="save" data-confirm-title="{{ $confirmTitle }}"
        data-confirm-message="{{ $confirmMessage }}" data-confirm-action-label="{{ $confirmActionLabel }}"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gold px-6 py-2.5 text-sm font-semibold text-obsidian shadow-[0_4px_18px_rgba(199,161,90,0.28)] transition hover:bg-gold-soft">
        <i class="fa-solid fa-check text-xs"></i>
        {{ $submitLabel }}
    </button>
</div>

@push('scripts')
    <script>
        (() => {
            const input = document.getElementById('video_file');
            const preview = document.getElementById('video-preview');
            const warning = document.getElementById('video-file-warning');
            if (!input || !preview || !warning) return;

            let objectUrl = null;
            let sizeNote = '';

            const showWarning = (messages) => {
                const text = messages.filter(Boolean).join(' ');
                warning.textContent = text;
                warning.classList.toggle('hidden', text === '');
            };

            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                showWarning([]);
                if (!file) return;

                sizeNote = file.size > Number(input.dataset.maxBytes) ? 'Ukuran file lebih dari 50 MB dan akan ditolak.' : '';
                showWarning([sizeNote]);

                objectUrl = URL.createObjectURL(file);
                preview.src = objectUrl;
                preview.classList.remove('hidden');
                document.getElementById('video-preview-empty')?.classList.add('hidden');
            });

            // Hanya peringatan: rasio tidak diperiksa di server.
            preview.addEventListener('loadedmetadata', () => {
                if (!objectUrl || !preview.videoHeight) return;
                const offRatio = Math.abs(preview.videoWidth / preview.videoHeight - 9 / 16) > 0.02;
                showWarning([sizeNote, offRatio ? `Ukuran video ${preview.videoWidth}x${preview.videoHeight}, bukan 9:16.` : '']);
            });
        })();
    </script>
@endpush
