@extends('layouts.app')

@section('title', 'Edit User')

@section('content')
    <section class="space-y-6">

        {{-- ══════════════════════════════════════════════
             HERO HEADER
        ══════════════════════════════════════════════ --}}
        <div
            class="relative overflow-hidden rounded-[28px] border border-black/8 bg-[radial-gradient(ellipse_70%_80%_at_0%_0%,rgba(199,161,90,0.14),transparent),linear-gradient(160deg,rgba(21,17,13,0.05)_0%,rgba(21,17,13,0.01)_100%)] px-7 py-6   motion-safe:motion-preset-slide-down-sm lg:px-9 lg:py-8">
            <div class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-gold/8 blur-[56px]"></div>
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/35 to-transparent">
            </div>

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-2 motion-safe:motion-preset-slide-right-sm motion-safe:motion-delay-[60ms]">
                    <span
                        class="inline-flex items-center gap-2 rounded-full border border-gold/20 bg-gold/8 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.24em] text-gold-soft/90">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-gold"></span>
                        Update User
                    </span>
                    <h1 class="text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">
                        Edit:
                        <span
                            class="bg-gradient-to-r from-gold-soft to-champagne bg-clip-text text-transparent">{{ $managedUser->name }}</span>
                    </h1>
                    <p class="max-w-xl text-sm leading-6 text-smoke">
                        Perbarui informasi akun, peran (role), atau ganti kata sandi pengguna.
                    </p>
                </div>
                <a href="{{ route('user-management.index') }}"
                    class="inline-flex w-fit items-center gap-1.5 rounded-xl border border-black/10 bg-black/5 px-4 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory motion-safe:motion-preset-slide-left-sm motion-safe:motion-delay-[80ms]">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    Kembali
                </a>
            </div>
        </div>

        <form action="{{ route('user-management.update', $managedUser) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            @include('user-management.partials.form', [
                'confirmTitle' => 'Simpan perubahan user?',
                'confirmMessage' => 'Perubahan data user akan langsung diterapkan setelah disimpan.',
                'confirmActionLabel' => 'Ya, update',
                'managedUser' => $managedUser,
                'submitLabel' => 'Update User',
                'cancelUrl' => route('user-management.index'),
            ])
        </form>

        @if ($managedUser->two_factor_confirmed_at)
            <form action="{{ route('user-management.two-factor.reset', $managedUser) }}" method="POST"
                class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-black/8 bg-black/3 p-6">
                @csrf
                <div>
                    <h3 class="text-base font-semibold text-ivory">Autentikasi Dua Faktor aktif</h3>
                    <p class="mt-0.5 text-xs text-smoke">Reset kalau user kehilangan HP dan kode cadangannya.</p>
                </div>
                <button type="submit" data-confirm-submit data-confirm-title="Reset 2FA user ini?"
                    data-confirm-message="User bisa login hanya dengan password sampai 2FA diaktifkan lagi."
                    data-confirm-action-label="Ya, reset"
                    class="cursor-pointer rounded-xl border border-red-500/25 bg-red-500/10 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-500/20">
                    Reset 2FA
                </button>
            </form>
        @endif
    </section>
@endsection
