@php($jadwalLive = $jadwalLive ?? null)
@php($confirmTitle = $confirmTitle ?? 'Simpan data?')
@php($confirmMessage = $confirmMessage ?? 'Pastikan data yang diisi sudah benar sebelum dilanjutkan.')
@php($confirmActionLabel = $confirmActionLabel ?? 'Ya, simpan')
@php($fieldClass = 'w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 transition-colors')

@if ($errors->any())
    <div data-auto-dismiss data-auto-dismiss-delay="8000" role="alert"
        class="overflow-hidden rounded-xl border border-red-500/30 bg-red-50/40 text-sm text-red-800 shadow-lg transition-all duration-300">
        <div class="flex items-center gap-3 px-4 py-3">
            <i class="fa-solid fa-triangle-exclamation text-base text-red-600"></i>
            <div class="flex-1">
                <p class="font-medium text-red-700">Terdapat kesalahan pengisian:</p>
                <p class="text-xs text-red-800/80">{{ $errors->first() }}</p>
            </div>
            <button type="button" data-auto-dismiss-close aria-label="Tutup pesan"
                class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg text-red-700/70 transition hover:bg-red-500/10 hover:text-red-800">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>
        <div class="h-0.5 w-full bg-red-500/10">
            <div data-auto-dismiss-progress class="h-full origin-left bg-red-400/70" style="transform: scaleX(1);">
            </div>
        </div>
    </div>
@endif

<div class="rounded-2xl border border-black/8 bg-black/3 p-6 space-y-5">
    <div class="border-b border-black/6 pb-4">
        <h3 class="text-base font-semibold text-ivory">Detail Jadwal Live</h3>
        <p class="mt-0.5 text-xs text-smoke">Tentukan judul sesi, jam mulai, dan link untuk menonton.</p>
    </div>

    <div>
        <label for="title" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
            Judul Live <span class="text-gold-soft">*</span>
        </label>
        <input type="text" id="title" name="title" value="{{ old('title', $jadwalLive?->title) }}"
            maxlength="150"
            class="{{ $fieldClass }} {{ $errors->has('title') ? 'border-red-400/60' : 'border-black/8' }}"
            placeholder="Contoh: Analisa Pasar Emas Mingguan" required>
        @error('title')
            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-start gap-4">
        <div class="w-full">
            <label for="start_time" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                Jam Mulai <span class="text-gold-soft">*</span>
            </label>
            <input type="time" id="start_time" name="start_time"
                value="{{ old('start_time', filled($jadwalLive?->start_time) ? substr($jadwalLive->start_time, 0, 5) : null) }}"
                class="{{ $fieldClass }} {{ $errors->has('start_time') ? 'border-red-400/60' : 'border-black/8' }}"
                required>
            <p class="mt-2 text-[11px] text-smoke/70">Waktu mengikuti zona Asia/Jakarta (WIB).</p>
            @error('start_time')
                <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="w-full">
            <label for="live_url" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                Link Live <span class="text-gold-soft">*</span>
            </label>
            <input type="url" id="live_url" name="live_url" value="{{ old('live_url', $jadwalLive?->live_url) }}"
                maxlength="500"
                class="{{ $fieldClass }} {{ $errors->has('live_url') ? 'border-red-400/60' : 'border-black/8' }}"
                placeholder="https://www.youtube.com/live/...">
            <p class="mt-2 text-[11px] text-smoke/70">Link YouTube, TikTok, Zoom, atau platform lain.
            </p>
            @error('live_url')
                <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <label for="notify_enabled" class="flex cursor-pointer items-start gap-3">
        <input type="checkbox" id="notify_enabled" name="notify_enabled" value="1" class="mt-0.5 h-4 w-4 accent-gold"
            @checked(old('_token') ? old('notify_enabled') : $jadwalLive?->notify_enabled)>
        <span>
            <span class="block text-sm font-medium text-ivory">Kirim notifikasi otomatis</span>
            <span class="mt-0.5 block text-[11px] text-smoke/70">Broadcast ke semua pengguna 5 menit sebelum jam
                mulai, setiap Senin–Jumat.</span>
        </span>
    </label>
</div>

<div class="flex items-center justify-end gap-3 border-t border-black/6 pt-6">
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
