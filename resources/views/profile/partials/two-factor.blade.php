{{-- Two-factor card. Expects $user, $qrCode, $cardClass, $inputClass, $theme. --}}
@php
    $twoFactorErrors = $errors->getBag('twoFactor');
    $recoveryCodes = session('recovery_codes');
    $isActive = $user->two_factor_confirmed_at !== null;
    $buttonClass =
        'inline-flex cursor-pointer items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold transition-all duration-200';
    $plainButton = $buttonClass . ' border border-black/10 bg-black/5 text-smoke hover:bg-black/8 hover:text-ivory';
@endphp

<div class="{{ $cardClass }} space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-ivory">Autentikasi Dua Faktor (2FA)</h2>
            <p class="mt-0.5 text-xs text-smoke">Login butuh password dan kode dari aplikasi authenticator.</p>
        </div>
        <span
            class="rounded-full border px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.2em] {{ $isActive ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700' : 'border-black/10 bg-black/5 text-smoke' }}">
            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
        </span>
    </div>

    @if ($recoveryCodes)
        <div class="space-y-3 rounded-xl border border-gold/30 bg-gold/10 p-4">
            <p class="text-sm font-semibold text-ivory">Simpan kode cadangan ini sekarang</p>
            <p class="text-xs text-smoke">Hanya ditampilkan sekali. Tiap kode bisa dipakai satu kali kalau HP hilang.</p>
            <ul class="grid grid-cols-2 gap-2 font-mono text-sm text-champagne">
                @foreach ($recoveryCodes as $recoveryCode)
                    <li>{{ $recoveryCode }}</li>
                @endforeach
            </ul>
            <button type="button" data-recovery-download="{{ implode("\n", $recoveryCodes) }}"
                data-recovery-account="{{ $user->email }}" class="{{ $plainButton }}">
                <i class="fa-solid fa-download text-xs"></i>
                Download kode
            </button>
        </div>
    @endif

    @if ($isActive)
        <p class="text-xs text-smoke">Sisa kode cadangan: {{ count($user->two_factor_recovery_codes ?? []) }}</p>

        <details @if ($twoFactorErrors->any()) open @endif>
            <summary class="{{ $plainButton }} list-none">Kelola 2FA</summary>

            <form method="POST" action="{{ route('profile.2fa.disable') }}" class="mt-4 space-y-3">
                @csrf
                <label for="two_factor_password" class="block text-xs font-semibold text-smoke">Password</label>
                <input type="password" id="two_factor_password" name="current_password" autocomplete="current-password"
                    required class="{{ $inputClass }} border-black/8">
                @if ($twoFactorErrors->has('current_password'))
                    <p class="text-xs font-medium text-red-700">{{ $twoFactorErrors->first('current_password') }}</p>
                @endif
                <div class="flex flex-wrap gap-3">
                    <button type="submit" formaction="{{ route('profile.2fa.recovery-codes') }}"
                        class="{{ $plainButton }}">
                        Buat kode cadangan baru
                    </button>
                    <button type="submit"
                        class="{{ $buttonClass }} border border-red-500/25 bg-red-500/10 text-red-700 hover:bg-red-500/20">
                        Matikan 2FA
                    </button>
                </div>
            </form>
        </details>
    @elseif ($qrCode)
        <ol class="list-decimal space-y-1 pl-5 text-sm text-smoke">
            <li>Scan QR ini pakai Google Authenticator, Microsoft Authenticator, atau sejenisnya.</li>
            <li>Masukkan kode 6 digit yang muncul.</li>
        </ol>

        <div class="flex flex-wrap items-center gap-5">
            <div class="rounded-xl bg-white p-3">{!! $qrCode !!}</div>
            <div class="min-w-0">
                <p class="text-xs text-smoke">Tidak bisa scan? Masukkan kunci ini:</p>
                <p class="mt-1 break-all font-mono text-sm text-champagne">{{ $user->two_factor_secret }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.2fa.confirm') }}" class="space-y-3">
            @csrf
            <label for="two_factor_code" class="block text-xs font-semibold text-smoke">Kode 6 digit</label>
            <input type="text" id="two_factor_code" name="code" inputmode="numeric" maxlength="7"
                autocomplete="one-time-code" required class="{{ $inputClass }} border-black/8">
            @if ($twoFactorErrors->has('code'))
                <p class="text-xs font-medium text-red-700">{{ $twoFactorErrors->first('code') }}</p>
            @endif
            <button type="submit" class="{{ $buttonClass }} {{ $theme['btn_primary'] }}">Konfirmasi</button>
        </form>

        <form method="POST" action="{{ route('profile.2fa.disable') }}">
            @csrf
            <button type="submit" class="cursor-pointer text-xs text-smoke underline hover:text-ivory">
                Batalkan setup
            </button>
        </form>
    @else
        <details @if ($twoFactorErrors->any()) open @endif>
            <summary class="{{ $buttonClass }} {{ $theme['btn_primary'] }} list-none">
                <i class="fa-solid fa-shield-halved text-xs"></i>
                Aktifkan 2FA
            </summary>

            <form method="POST" action="{{ route('profile.2fa.enable') }}" class="mt-4 space-y-3">
                @csrf
                <label for="two_factor_password" class="block text-xs font-semibold text-smoke">
                    Masukkan password untuk melanjutkan
                </label>
                <input type="password" id="two_factor_password" name="current_password" autocomplete="current-password"
                    required class="{{ $inputClass }} border-black/8">
                @if ($twoFactorErrors->has('current_password'))
                    <p class="text-xs font-medium text-red-700">{{ $twoFactorErrors->first('current_password') }}</p>
                @endif
                <button type="submit" class="{{ $plainButton }}">Lanjutkan</button>
            </form>
        </details>
    @endif
</div>

@if ($recoveryCodes)
    @push('scripts')
        <script>
            // Built in the browser: the server keeps only hashes, so the codes exist on this page only.
            document.querySelector('[data-recovery-download]').addEventListener('click', (event) => {
                const { recoveryDownload, recoveryAccount } = event.currentTarget.dataset;
                const text = [
                    'Kode cadangan 2FA SG Admin',
                    'Akun: ' + recoveryAccount,
                    'Tiap kode hanya bisa dipakai satu kali. Simpan di tempat aman.',
                    '',
                    recoveryDownload,
                ].join('\r\n');
                const url = URL.createObjectURL(new Blob([text], { type: 'text/plain' }));
                const link = document.createElement('a');

                link.href = url;
                link.download = 'kode-cadangan-2fa-sg-admin.txt';
                document.body.appendChild(link);
                link.click();
                link.remove();
                window.setTimeout(() => URL.revokeObjectURL(url), 1000);
            });
        </script>
    @endpush
@endif
