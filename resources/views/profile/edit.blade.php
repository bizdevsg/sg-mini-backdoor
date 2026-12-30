@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    @php
        $theme = $user->roleTheme();
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn(string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
        $profileErrors = $errors->getBag('updateProfile');
        $hasPasswordErrors = $errors->hasAny(['current_password', 'password', 'password_confirmation']);
        $inputClass =
            'w-full rounded-xl border bg-onyx px-4 py-3 text-sm text-champagne focus:border-gold/35 focus:outline-none focus:ring-2 focus:ring-gold/12 transition-colors';
        $labelClass = 'mb-2 block text-xs font-semibold uppercase tracking-[0.16em] text-smoke';
        $cardClass = 'rounded-2xl border border-black/8 bg-black/3 p-6';
    @endphp

    <section class="space-y-6">

        {{-- Profile header --}}
        <div
            class="relative overflow-hidden rounded-[28px] border border-black/8 {{ $theme['hero_bg'] }} px-7 py-7 lg:px-9 lg:py-8">
            <div
                class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full {{ $theme['hero_glow'] }} blur-[64px]">
            </div>
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent {{ $theme['hero_shimmer'] }} to-transparent">
            </div>

            <div class="relative flex flex-col items-center gap-5 text-center sm:flex-row sm:text-left">
                <div
                    class="flex h-24 w-24 shrink-0 items-center justify-center rounded-3xl border-2 {{ $theme['avatar_border'] }} {{ $theme['avatar_bg'] }} {{ $theme['avatar_text'] }} text-3xl font-semibold shadow-sm">
                    {{ $initials }}
                </div>
                <div class="min-w-0 space-y-2">
                    <h1 class="break-words text-2xl font-semibold tracking-[-0.04em] text-ivory lg:text-3xl">
                        {{ $user->name }}</h1>
                    <p class="break-all text-sm text-smoke">{{ $user->email }}</p>
                </div>
            </div>
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-3">
            {{-- Forms --}}
            <div class="space-y-6 xl:col-span-2">
                <div class="{{ $cardClass }} space-y-5" data-profile-card>
                    <div class="flex items-start justify-between gap-4 border-b border-black/6 pb-4">
                        <div>
                            <h2 class="text-base font-semibold text-ivory">Informasi Pribadi</h2>
                            <p class="mt-0.5 text-xs text-smoke">Nama tampil di panel admin, email dipakai untuk login.</p>
                        </div>
                        <button type="button" data-profile-edit @if ($profileErrors->any()) hidden @endif
                            class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-xl border border-black/10 bg-black/5 px-4 py-2 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory">
                            <i class="fa-solid fa-pen text-[10px]"></i>
                            Edit
                        </button>
                    </div>

                    <dl class="grid gap-5 md:grid-cols-2" data-profile-view @if ($profileErrors->any()) hidden @endif>
                        <div class="min-w-0">
                            <dt class="{{ $labelClass }}">Nama Lengkap</dt>
                            <dd class="break-words text-sm font-medium text-champagne">{{ $user->name }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="{{ $labelClass }}">Alamat Email</dt>
                            <dd class="break-all text-sm font-medium text-champagne">{{ $user->email }}</dd>
                        </div>
                    </dl>

                    <form action="{{ route('profile.update') }}" method="POST" class="space-y-5" data-profile-form
                        @if (!$profileErrors->any()) hidden @endif>
                        @csrf
                        @method('PUT')

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <label for="name" class="{{ $labelClass }}">Nama Lengkap</label>
                                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                                    maxlength="100" autocomplete="name" required
                                    class="{{ $inputClass }} {{ $profileErrors->has('name') ? 'border-red-400/60' : 'border-black/8' }}">
                                @if ($profileErrors->has('name'))
                                    <p class="mt-1.5 text-xs font-medium text-red-700">{{ $profileErrors->first('name') }}
                                    </p>
                                @endif
                            </div>

                            <div>
                                <label for="email" class="{{ $labelClass }}">Alamat Email</label>
                                <input type="email" id="email" name="email"
                                    value="{{ old('email', $user->email) }}" maxlength="150" autocomplete="email" required
                                    class="{{ $inputClass }} {{ $profileErrors->has('email') ? 'border-red-400/60' : 'border-black/8' }}">
                                @if ($profileErrors->has('email'))
                                    <p class="mt-1.5 text-xs font-medium text-red-700">{{ $profileErrors->first('email') }}
                                    </p>
                                @endif
                            </div>

                            <div class="md:col-span-2">
                                <label for="profile_current_password" class="{{ $labelClass }}">Password</label>
                                <input type="password" id="profile_current_password" name="current_password"
                                    autocomplete="current-password" placeholder="Hanya diisi kalau mengganti email"
                                    class="{{ $inputClass }} {{ $profileErrors->has('current_password') ? 'border-red-400/60' : 'border-black/8' }}">
                                @if ($profileErrors->has('current_password'))
                                    <p class="mt-1.5 text-xs font-medium text-red-700">
                                        {{ $profileErrors->first('current_password') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-black/6 pt-5">
                            <button type="button" data-profile-cancel
                                class="inline-flex cursor-pointer items-center rounded-xl border border-black/10 bg-black/5 px-5 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory">
                                Batal
                            </button>
                            <button type="submit"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-6 py-2.5 text-sm font-semibold transition-all duration-200 {{ $theme['btn_primary'] }}">
                                <i class="fa-solid fa-check text-xs"></i>
                                Simpan Profil
                            </button>
                        </div>
                    </form>
                </div>

                <div class="{{ $cardClass }} flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-ivory">Password</h2>
                        <p class="mt-0.5 text-xs text-smoke">Ganti secara berkala supaya akun tetap aman.</p>
                    </div>
                    <button type="button" data-password-open
                        class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-xl border border-black/10 bg-black/5 px-4 py-2 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory">
                        <i class="fa-solid fa-key text-[10px]"></i>
                        Ganti Password
                    </button>
                </div>

                <dialog data-password-modal @if ($hasPasswordErrors) data-open-on-load @endif
                    aria-labelledby="password-modal-title"
                    class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-black/10 bg-noir p-0 text-champagne shadow-2xl backdrop:bg-black/50 backdrop:backdrop-blur-sm">
                    <form action="{{ route('profile.password') }}" method="POST" class="space-y-5 p-6">
                        @csrf
                        @method('PUT')

                        <div class="border-b border-black/6 pb-4">
                            <h2 id="password-modal-title" class="text-base font-semibold text-ivory">Ganti Password</h2>
                            <p class="mt-0.5 text-xs text-smoke">Minimal 8 karakter. Setelah diganti, sesi di perangkat lain
                                akan keluar.</p>
                        </div>

                        <div class="space-y-5">
                            @foreach ([
            'current_password' => ['Password Lama', 'current-password'],
            'password' => ['Password Baru', 'new-password'],
            'password_confirmation' => ['Konfirmasi Password Baru', 'new-password'],
        ] as $field => [$label, $autocomplete])
                                <div>
                                    <label for="{{ $field }}"
                                        class="{{ $labelClass }}">{{ $label }}</label>
                                    <input type="password" id="{{ $field }}" name="{{ $field }}"
                                        autocomplete="{{ $autocomplete }}"
                                        @if ($field !== 'current_password') minlength="8" @endif required
                                        class="{{ $inputClass }} {{ $errors->has($field) ? 'border-red-400/60' : 'border-black/8' }}">
                                    @error($field)
                                        <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>

                        <div class="flex justify-end gap-3 border-t border-black/6 pt-5">
                            <button type="button" data-password-cancel
                                class="inline-flex cursor-pointer items-center rounded-xl border border-black/10 bg-black/5 px-5 py-2.5 text-sm font-medium text-smoke transition-all duration-200 hover:border-black/18 hover:bg-black/8 hover:text-ivory">
                                Batal
                            </button>
                            <button type="submit"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-6 py-2.5 text-sm font-semibold transition-all duration-200 {{ $theme['btn_primary'] }}">
                                <i class="fa-solid fa-key text-xs"></i>
                                Ganti Password
                            </button>
                        </div>
                    </form>
                </dialog>

                @include('profile.partials.two-factor')
            </div>

            {{-- Account side panel --}}
            <div class="space-y-6">
                <div class="{{ $cardClass }} space-y-4">
                    <h2 class="border-b border-black/6 pb-4 text-base font-semibold text-ivory">Detail Akun</h2>
                    <dl class="space-y-3 text-sm">
                        @foreach ([
            'Role' => $user->role->label(),
            'Terakhir diubah' => $user->updated_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-',
            'Perangkat ini' => $currentDevice,
            'Alamat IP' => $currentIp,
        ] as $label => $value)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-smoke">{{ $label }}</dt>
                                <dd class="break-all text-right font-medium text-champagne">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="{{ $cardClass }} space-y-4">
                    <div class="border-b border-black/6 pb-4">
                        <h2 class="text-base font-semibold text-ivory">Riwayat Login</h2>
                        <p class="mt-0.5 text-xs text-smoke">Lima login terakhir. Ganti password kalau ada yang tidak
                            dikenali.</p>
                    </div>

                    <ul class="space-y-3">
                        @forelse ($logins as $login)
                            <li class="flex items-start gap-3">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border {{ $theme['avatar_border'] }} {{ $theme['avatar_bg'] }} {{ $theme['avatar_text'] }}">
                                    <i class="fa-solid fa-right-to-bracket text-[11px]"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-champagne">{{ $login['device'] }}</p>
                                    <p class="text-xs text-smoke">
                                        {{ $login['at']->locale('id')->translatedFormat('d M Y, H:i') }} ·
                                        {{ $login['ip'] }}
                                    </p>
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-smoke">Belum ada riwayat login.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        @media (prefers-reduced-motion: no-preference) {
            [data-password-modal][open] {
                animation: password-modal-in 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            }

            [data-password-modal][open]::backdrop {
                animation: password-backdrop-in 0.25s ease-out;
            }

            [data-password-modal][data-closing] {
                animation: password-modal-out 0.2s ease-in forwards;
            }

            [data-password-modal][data-closing]::backdrop {
                animation: password-backdrop-out 0.2s ease-in forwards;
            }
        }

        @keyframes password-modal-in {
            from {
                opacity: 0;
                transform: translateY(16px) scale(0.96);
            }
        }

        @keyframes password-backdrop-in {
            from {
                opacity: 0;
            }
        }

        @keyframes password-modal-out {
            to {
                opacity: 0;
                transform: translateY(16px) scale(0.96);
            }
        }

        @keyframes password-backdrop-out {
            to {
                opacity: 0;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const card = document.querySelector('[data-profile-card]');
            const editButton = card.querySelector('[data-profile-edit]');
            const view = card.querySelector('[data-profile-view]');
            const form = card.querySelector('[data-profile-form]');

            const setEditing = (editing) => {
                form.hidden = !editing;
                view.hidden = editing;
                editButton.hidden = editing;
            };

            editButton.addEventListener('click', () => {
                setEditing(true);
                form.querySelector('[name="name"]').focus();
            });

            card.querySelector('[data-profile-cancel]').addEventListener('click', () => {
                form.reset();
                setEditing(false);
            });

            const modal = document.querySelector('[data-password-modal]');

            document.querySelector('[data-password-open]').addEventListener('click', () => modal.showModal());
            const closeModal = () => {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    modal.close();
                    return;
                }

                modal.dataset.closing = 'true';
            };

            modal.addEventListener('animationend', (event) => {
                if (event.animationName === 'password-modal-out') {
                    modal.close();
                }
            });

            modal.querySelector('[data-password-cancel]').addEventListener('click', closeModal);
            // Escape fires "cancel"; intercept it so it animates too.
            modal.addEventListener('cancel', (event) => {
                event.preventDefault();
                closeModal();
            });
            // Clear typed passwords on every close.
            modal.addEventListener('close', () => {
                // A second Escape can skip the animation, so never leave the flag behind.
                delete modal.dataset.closing;
                modal.querySelector('form').reset();
            });

            if (modal.hasAttribute('data-open-on-load')) {
                modal.showModal();
            }
        });
    </script>
@endpush
