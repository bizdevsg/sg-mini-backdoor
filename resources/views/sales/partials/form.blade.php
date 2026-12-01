@php($sales = $sales ?? null)

@if ($errors->any())
    <div class="flex items-center gap-3 rounded-xl border border-red-500/30 bg-red-50/40 px-4 py-3 text-sm text-red-800 shadow-lg">
        <i class="fa-solid fa-triangle-exclamation text-base text-red-600"></i>
        <div>
            <p class="font-medium text-red-700">Terdapat kesalahan pengisian:</p>
            <p class="text-xs text-red-800/80">{{ $errors->first() }}</p>
        </div>
    </div>
@endif

<div class="rounded-2xl border border-black/8 bg-black/3 p-6 space-y-5">
    <div class="border-b border-black/6 pb-4">
        <h3 class="text-base font-semibold text-ivory">Detail Sales</h3>
        <p class="mt-0.5 text-xs text-smoke">Setiap sales punya link brosur sendiri, dan nomor WhatsApp mengikuti link tersebut.</p>
    </div>

    <div>
        <label for="name" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
            Nama <span class="text-gold-soft">*</span>
        </label>
        <input type="text" id="name" name="name" maxlength="150" value="{{ old('name', $sales?->name) }}"
            class="w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 transition-colors {{ $errors->has('name') ? 'border-red-400/60' : 'border-black/8' }}"
            placeholder="Contoh: Luna" required>
        @error('name')
            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <p class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">Link Brosur</p>
            <p class="w-full break-all rounded-xl border border-black/8 bg-black/5 px-4 py-3 font-mono text-sm text-gold-soft">
                {{ $sales ? "/{$sales->slug}/" : 'Dibuat otomatis' }}
            </p>
            <p class="mt-1.5 text-[11px] text-smoke/70">
                {{ $sales ? 'Link tetap sama walaupun nama diubah.' : 'Dibuat dari nama ditambah kode unik saat disimpan.' }}
            </p>
        </div>

        <div>
            <label for="whatsapp_number" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                Nomor WhatsApp <span class="text-gold-soft">*</span>
            </label>
            <input type="text" id="whatsapp_number" name="whatsapp_number" inputmode="numeric" maxlength="25"
                value="{{ old('whatsapp_number', $sales?->whatsapp_number) }}"
                class="w-full rounded-xl border bg-onyx px-4 py-3 font-mono text-sm text-gold-soft placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 transition-colors {{ $errors->has('whatsapp_number') ? 'border-red-400/60' : 'border-black/8' }}"
                placeholder="Contoh: 6281234567890" required>
            <p class="mt-1.5 text-[11px] text-smoke/70">Diawali 62, bukan 08. Spasi, strip, dan tanda + dihapus otomatis.</p>
            @error('whatsapp_number')
                <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex items-start gap-3 rounded-xl border border-black/6 bg-onyx/60 p-4">
        <input type="hidden" name="is_active" value="0">
        <input id="is_active" name="is_active" type="checkbox" value="1"
            @checked(old('is_active', $sales?->is_active ?? true))
            class="mt-0.5 h-4 w-4 cursor-pointer rounded border-black/20 bg-onyx text-gold focus:ring-gold/30">
        <div>
            <label for="is_active" class="cursor-pointer select-none text-sm font-semibold text-ivory">Sales aktif</label>
            <p class="mt-1 text-xs leading-5 text-smoke/80">Sales nonaktif tidak bisa diambil lewat API brosur.</p>
        </div>
    </div>
</div>

<div class="flex items-center justify-end gap-3 border-t border-black/6 pt-6">
    <a href="{{ route('sales.index') }}"
        class="inline-flex items-center justify-center gap-2 rounded-xl border border-black/10 bg-black/5 px-5 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory">
        Batal
    </a>
    <button type="submit" data-confirm-submit data-confirm-intent="save"
        data-confirm-title="{{ $confirmTitle }}" data-confirm-message="{{ $confirmMessage }}"
        data-confirm-action-label="{{ $confirmActionLabel }}"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gold px-6 py-2.5 text-sm font-semibold text-obsidian shadow-[0_4px_18px_rgba(199,161,90,0.28)] transition-all duration-200 hover:bg-gold-soft hover:shadow-[0_6px_24px_rgba(199,161,90,0.4)]">
        <i class="fa-solid fa-check text-xs"></i>
        {{ $submitLabel }}
    </button>
</div>
