@extends('layouts.app')

@section('title', 'QR Generator')

@section('content')
    <section class="space-y-6">
        <div class="rounded-[28px] border border-black/8 bg-black/3 px-7 py-6 lg:px-9 lg:py-8">
            <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">QR Generator</h1>
            <p class="mt-2 text-sm text-smoke">Buat QR code dari link atau teks, lalu unduh sebagai PNG atau SVG. QR code
                tidak disimpan di server.</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
            <form action="{{ route('tools.qr-generator') }}" method="GET"
                class="space-y-5 rounded-2xl border border-black/8 bg-black/3 p-6">
                <div>
                    <label for="content" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                        Link atau Teks <span class="text-gold-soft">*</span>
                    </label>
                    <textarea id="content" name="content" rows="5" maxlength="500" required
                        placeholder="https://contoh.com"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne placeholder:text-smoke/40 focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">{{ $content }}</textarea>
                    <p class="mt-2 text-xs text-smoke/70">Maksimal 500 karakter.</p>
                    @error('content')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="size" class="mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke">
                        Ukuran Gambar
                    </label>
                    <select id="size" name="size"
                        class="w-full rounded-xl border border-black/8 bg-onyx px-4 py-3 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12">
                        @foreach ($sizes as $option)
                            <option value="{{ $option }}" @selected($size === $option)>
                                {{ $option }} x {{ $option }} px
                            </option>
                        @endforeach
                    </select>
                    @error('size')
                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-gold px-6 py-2.5 text-sm font-semibold text-obsidian transition hover:bg-gold-soft">
                    <i class="fa-solid fa-qrcode text-xs"></i> Buat QR Code
                </button>
            </form>

            <div class="space-y-4 rounded-2xl border border-black/8 bg-black/3 p-5">
                @if ($qrDataUri)
                    <div class="overflow-hidden rounded-xl border border-black/10 bg-white">
                        <img id="qr-image" src="{{ $qrDataUri }}" alt="QR code" class="aspect-square w-full">
                    </div>
                    <div class="flex justify-center gap-2">
                        <button type="button" data-download-png
                            class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-gold px-5 py-2.5 text-sm font-semibold text-obsidian transition hover:bg-gold-soft">
                            <i class="fa-solid fa-download text-xs"></i> PNG
                        </button>
                        <a href="{{ $qrDataUri }}" download="qr-code.svg"
                            class="inline-flex items-center gap-2 rounded-xl border border-black/10 bg-black/5 px-5 py-2.5 text-sm font-medium text-smoke hover:text-ivory">
                            <i class="fa-solid fa-download text-xs"></i> SVG
                        </a>
                    </div>
                @else
                    <p class="py-10 text-center text-sm text-smoke/70">QR code akan tampil di sini.</p>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // PNG dibuat di browser dari SVG, jadi server tidak perlu ekstensi gambar.
        document.querySelector('[data-download-png]')?.addEventListener('click', () => {
            const image = document.getElementById('qr-image');
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = {{ $size }};
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

            const link = document.createElement('a');
            link.href = canvas.toDataURL('image/png');
            link.download = 'qr-code.png';
            link.click();
        });
    </script>
@endpush
