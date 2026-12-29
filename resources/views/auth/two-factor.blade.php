@extends('layouts.guest')

@section('title', 'Verifikasi 2FA - SG Admin')

@section('content')
    <div class="mx-auto grid min-h-screen max-w-lg items-center px-6 py-10">
        <section class="w-full">
            <div class="rounded-2xl border border-black/8 bg-noir p-8 shadow-2xl shadow-black/20 sm:p-10">
                <div class="mb-8 text-center">
                    <h2 class="text-3xl font-semibold tracking-[-0.04em] text-ivory">Verifikasi</h2>
                    <p class="mt-2 text-sm text-smoke">
                        Masukkan kode dari aplikasi authenticator kamu.
                    </p>
                </div>

                <form action="{{ route('login.two-factor.store') }}" method="POST" class="space-y-5" data-two-factor-form>
                    @csrf
                    <input type="hidden" name="code" data-code-value>

                    <fieldset data-otp>
                        <legend class="mb-3 block w-full text-center text-sm font-medium text-ivory">Kode 6 digit</legend>
                        <div class="flex justify-center gap-2 sm:gap-3">
                            @for ($i = 0; $i < 6; $i++)
                                <input type="text" inputmode="numeric" maxlength="1" data-otp-box required
                                    aria-label="Digit {{ $i + 1 }}"
                                    @if ($i === 0) autofocus autocomplete="one-time-code" @else autocomplete="off" @endif
                                    class="h-14 w-full min-w-0 max-w-12 rounded-xl border bg-onyx text-center text-2xl font-semibold text-champagne transition-all duration-150 focus:-translate-y-0.5 focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/25 {{ $errors->has('code') ? 'border-red-400/60' : 'border-black/10' }}">
                            @endfor
                        </div>
                    </fieldset>

                    <div data-recovery hidden>
                        <label for="recovery_code" class="mb-2 block text-sm font-medium text-ivory">Kode cadangan</label>
                        <input type="text" id="recovery_code" maxlength="11" autocomplete="off" spellcheck="false"
                            placeholder="xxxxx-xxxxx" disabled data-recovery-input
                            class="w-full rounded-lg border border-black/10 bg-onyx px-4 py-3 text-center font-mono text-lg text-champagne focus:border-gold/30 focus:outline-none focus:ring-2 focus:ring-gold/15">
                    </div>

                    @error('code')
                        <p class="text-center text-sm text-red-700">{{ $message }}</p>
                    @enderror

                    <button type="submit"
                        class="w-full cursor-pointer rounded-lg bg-gold px-4 py-3 text-sm font-semibold text-obsidian shadow-[0_4px_18px_rgba(199,161,90,0.3)] transition-all duration-200 hover:bg-gold-soft hover:text-white">
                        Verifikasi
                    </button>
                </form>

                <p class="mt-5 text-center text-sm">
                    <button type="button" data-recovery-toggle class="cursor-pointer text-smoke underline hover:text-ivory">
                        Pakai kode cadangan
                    </button>
                </p>

                <p class="mt-3 text-center text-sm">
                    <a href="{{ route('login') }}" class="text-smoke hover:text-ivory">Kembali ke login</a>
                </p>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('[data-two-factor-form]');
            const value = form.querySelector('[data-code-value]');
            const otp = form.querySelector('[data-otp]');
            const boxes = [...form.querySelectorAll('[data-otp-box]')];
            const recovery = form.querySelector('[data-recovery]');
            const recoveryInput = form.querySelector('[data-recovery-input]');
            const toggle = document.querySelector('[data-recovery-toggle]');

            // Spread typed, pasted or autofilled digits across the boxes.
            const fill = (start, text) => {
                const digits = text.replace(/\D/g, '').slice(0, boxes.length - start);
                [...digits].forEach((digit, offset) => (boxes[start + offset].value = digit));
                boxes[Math.min(start + digits.length, boxes.length - 1)].focus();
            };

            boxes.forEach((box, index) => {
                box.addEventListener('focus', () => box.select());
                box.addEventListener('input', () => {
                    const text = box.value;
                    box.value = '';
                    fill(index, text);
                });
                box.addEventListener('paste', (event) => {
                    event.preventDefault();
                    fill(index, event.clipboardData.getData('text'));
                });
                box.addEventListener('keydown', (event) => {
                    if (event.key === 'Backspace' && box.value === '' && index > 0) {
                        event.preventDefault();
                        boxes[index - 1].value = '';
                        boxes[index - 1].focus();
                    } else if (event.key === 'ArrowLeft' && index > 0) {
                        event.preventDefault();
                        boxes[index - 1].focus();
                    } else if (event.key === 'ArrowRight' && index < boxes.length - 1) {
                        event.preventDefault();
                        boxes[index + 1].focus();
                    }
                });
            });

            toggle.addEventListener('click', () => {
                const useRecovery = recovery.hidden;

                recovery.hidden = !useRecovery;
                otp.hidden = useRecovery;
                // A disabled fieldset or input is skipped by "required" validation.
                otp.disabled = useRecovery;
                recoveryInput.disabled = !useRecovery;
                recoveryInput.required = useRecovery;
                toggle.textContent = useRecovery ? 'Pakai kode authenticator' : 'Pakai kode cadangan';
                (useRecovery ? recoveryInput : boxes[0]).focus();
            });

            form.addEventListener('submit', () => {
                value.value = otp.hidden ? recoveryInput.value : boxes.map((box) => box.value).join('');
            });
        });
    </script>
@endpush
