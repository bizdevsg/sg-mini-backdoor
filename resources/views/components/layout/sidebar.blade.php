@php
    $user = auth()->user();
    $theme = $user?->roleTheme() ?? [
        'text' => 'text-gold-soft',
        'text_heading' => 'text-gold-soft/75',
        'bg_glow_1' => 'bg-gold/10',
        'active_sidebar' =>
            'border-gold bg-gradient-to-r from-gold/18 via-gold/8 to-transparent text-gold-soft font-semibold shadow-sm',
        'active_child' => 'border-l-2 border-gold bg-gold/15 text-gold-soft font-semibold',
        'avatar_border' => 'border-gold/25',
        'avatar_bg' => 'bg-gold/12',
        'avatar_text' => 'text-gold-soft',
        'role_label' => 'Superadmin',
        'role_badge_bg' => 'bg-gold/15 text-gold-soft border-gold/30',
    ];
    $isAdminHost = $user?->isAdminHost() ?? false;
    $canManageUserManagement = $user?->can('manage-user-management') ?? false;
    $produkSection = request()->route('section', 'spa');

    $navigationSections = [
        [
            'heading' => 'Dashboard',
            'items' => [
                [
                    'label' => 'Beranda',
                    'icon' => 'fa-solid fa-house',
                    'href' => route('dashboard'),
                    'active' => request()->routeIs('dashboard'),
                ],
            ],
        ],
    ];

    $contentItems = $isAdminHost
        ? [
            [
                'label' => 'Signal',
                'icon' => 'fa-solid fa-image',
                'href' => route('signal-categories.index'),
                'active' => request()->routeIs('signal.*') || request()->routeIs('signal-categories.*'),
            ],
            [
                'label' => 'Berita',
                'icon' => 'fa-solid fa-bullhorn',
                'href' => route('berita-categories.index'),
                'active' => request()->routeIs('berita.*') || request()->routeIs('berita-categories.*'),
            ],
            [
                'label' => 'Ebook',
                'icon' => 'fa-solid fa-book',
                'href' => route('ebook-categories.index'),
                'active' => request()->routeIs('ebook.*') || request()->routeIs('ebook-categories.*'),
            ],
            [
                'label' => 'Jadwal Live',
                'icon' => 'fa-solid fa-video',
                'href' => route('jadwal-live.index'),
                'active' => request()->routeIs('jadwal-live.*'),
            ],
        ]
        : [
            [
                'label' => 'Banner',
                'icon' => 'fa-solid fa-images',
                'open' => request()->routeIs('banner.*') || request()->routeIs('banner-mini-micro.*'),
                'children' => [
                    [
                        'label' => 'Reguler',
                        'icon' => 'fa-solid fa-image',
                        'href' => route('banner.index'),
                        'active' => request()->routeIs('banner.*'),
                    ],
                    [
                        'label' => 'Mini Micro',
                        'icon' => 'fa-solid fa-mobile-screen',
                        'href' => route('banner-mini-micro.index'),
                        'active' => request()->routeIs('banner-mini-micro.*'),
                    ],
                ],
            ],
            [
                'label' => 'Publikasi',
                'icon' => 'fa-solid fa-newspaper',
                'children' => [
                [
                    'label' => 'Pengumuman',
                    'icon' => 'fa-solid fa-bullhorn',
                    'href' => route('pengumuman.index'),
                    'active' => request()->routeIs('pengumuman.*'),
                ],
                [
                    'label' => 'Glosarium',
                    'icon' => 'fa-solid fa-book-open',
                    'href' => route('glosarium.index'),
                    'active' => request()->routeIs('glosarium.*'),
                ],
                [
                    'label' => 'Signal',
                    'icon' => 'fa-solid fa-signal',
                    'href' => route('signal-categories.index'),
                    'active' => request()->routeIs('signal.*') || request()->routeIs('signal-categories.*'),
                ],
                [
                    'label' => 'Berita',
                    'icon' => 'fa-solid fa-newspaper',
                    'href' => route('berita-categories.index'),
                    'active' => request()->routeIs('berita.*') || request()->routeIs('berita-categories.*'),
                ],
                [
                    'label' => 'Ebook',
                    'icon' => 'fa-solid fa-book',
                    'href' => route('ebook-categories.index'),
                    'active' => request()->routeIs('ebook.*') || request()->routeIs('ebook-categories.*'),
                ],
                [
                    'label' => 'Jadwal Live',
                    'icon' => 'fa-solid fa-video',
                    'href' => route('jadwal-live.index'),
                    'active' => request()->routeIs('jadwal-live.*'),
                ],
                ],
            ],
        ];

    if (!$isAdminHost) {
        array_unshift($contentItems, [
            'label' => 'Produk',
            'icon' => 'fa-solid fa-box-archive',
            'open' => request()->routeIs('produk.*'),
            'children' => [
                [
                    'label' => 'Multilateral',
                    'icon' => 'fa-solid fa-globe',
                    'href' => route('produk.index', ['section' => 'jfx']),
                    'active' => request()->routeIs('produk.*') && $produkSection === 'jfx',
                ],
                [
                    'label' => 'Bilateral',
                    'icon' => 'fa-solid fa-handshake',
                    'href' => route('produk.index', ['section' => 'spa']),
                    'active' => request()->routeIs('produk.*') && $produkSection === 'spa',
                ],
                [
                    'label' => 'Akun Prime',
                    'icon' => 'fa-solid fa-crown',
                    'href' => route('produk.index', ['section' => 'prime']),
                    'active' => request()->routeIs('produk.*') && $produkSection === 'prime',
                ],
            ],
        ]);

        $contentItems = [
            ...$contentItems,
            [
                'label' => 'Perusahaan',
                'icon' => 'fa-solid fa-building',
                'children' => [
                [
                    'label' => 'Wakil Pialang Berjangka',
                    'icon' => 'fa-solid fa-user-tie',
                    'href' => route('wakil-pialang-categories.index'),
                    'active' => request()->routeIs('wakil-pialang.*') || request()->routeIs('wakil-pialang-categories.*'),
                ],
                [
                    'label' => 'Penghargaan',
                    'icon' => 'fa-solid fa-award',
                    'href' => route('penghargaan.index'),
                    'active' => request()->routeIs('penghargaan.*'),
                ],
                [
                    'label' => 'Legalitas',
                    'icon' => 'fa-solid fa-building-columns',
                    'href' => route('legalitas.index'),
                    'active' => request()->routeIs('legalitas.*'),
                ],
                [
                    'label' => 'Profil Perusahaan',
                    'icon' => 'fa-solid fa-building',
                    'href' => route('company-profile.show'),
                    'active' => request()->routeIs('company-profile.*'),
                ],
                [
                    'label' => 'Syarat dan Ketentuan',
                    'icon' => 'fa-solid fa-scroll',
                    'href' => route('terms-and-conditions.show'),
                    'active' => request()->routeIs('terms-and-conditions.*'),
                ],
                [
                    'label' => 'Kebijakan Privasi',
                    'icon' => 'fa-solid fa-shield-halved',
                    'href' => route('privacy-policy.show'),
                    'active' => request()->routeIs('privacy-policy.*'),
                ],
                ],
            ],
        ];
    }

    if ($canManageUserManagement) {
        $contentItems[] = [
            'label' => 'Video',
            'icon' => 'fa-solid fa-video',
            'open' => request()->routeIs('tiktok-videos.*', 'client-area-videos.*', 'video-tutorial.*'),
            'children' => [
                [
                    'label' => 'Video',
                    'icon' => 'fa-solid fa-video',
                    'href' => route('tiktok-videos.index'),
                    'active' => request()->routeIs('tiktok-videos.*'),
                ],
                [
                    'label' => 'Video Client Area',
                    'icon' => 'fa-solid fa-mobile-screen',
                    'href' => route('client-area-videos.index'),
                    'active' => request()->routeIs('client-area-videos.*'),
                ],
                [
                    'label' => 'Video Tutorial',
                    'icon' => 'fa-solid fa-graduation-cap',
                    'href' => route('video-tutorial.index'),
                    'active' => request()->routeIs('video-tutorial.*'),
                ],
            ],
        ];
    }

    $navigationSections[] = [
        'heading' => 'Konten',
        'items' => $contentItems,
    ];

    if ($user?->can('manage-brochure') ?? false) {
        $navigationSections[] = [
            'heading' => null,
            'items' => [
                [
                    'label' => 'Brosur Interaktif',
                    'icon' => 'fa-solid fa-rectangle-list',
                    'href' => route('brochure.index'),
                    'active' => request()->routeIs('brochure.*', 'sales.*', 'brochure-stats.*', 'brochure-videos.*', 'brochure-testimonials.*', 'brochure-products.*'),
                ],
            ],
        ];
    }

    if (!$isAdminHost) {
        $navigationSections[] = [
            'heading' => null,
            'items' => [
                [
                    'label' => 'Tools',
                    'icon' => 'fa-solid fa-screwdriver-wrench',
                    'children' => [
                        [
                            'label' => 'QR Generator',
                            'icon' => 'fa-solid fa-qrcode',
                            'href' => route('tools.qr-generator'),
                            'active' => request()->routeIs('tools.qr-generator'),
                        ],
                    ],
                ],
            ],
        ];
    }

    if ($canManageUserManagement) {
        $navigationSections[] = [
            'heading' => 'Sistem',
            'items' => [
                [
                    'label' => 'Pengaturan',
                    'icon' => 'fa-solid fa-gear',
                    'children' => [
                    [
                        'label' => 'System Settings',
                        'icon' => 'fa-solid fa-toggle-on',
                        'href' => route('client-area.show'),
                        'active' => request()->routeIs('client-area.*'),
                    ],
                    [
                        'label' => 'Kode TradingView',
                        'icon' => 'fa-solid fa-chart-line',
                        'href' => route('tradingview.index'),
                        'active' => request()->routeIs('tradingview.*'),
                    ],
                    [
                        'label' => 'Dokumentasi API',
                        'icon' => 'fa-solid fa-book-open-reader',
                        'href' => route('api-documentation.section', ['section' => 'getting-started']),
                        'active' => request()->routeIs('api-documentation.*'),
                    ],
                    ],
                ],
                [
                    'label' => 'Notifikasi Push',
                    'icon' => 'fa-solid fa-bell',
                    'href' => route('push-notifications.create'),
                    'active' => request()->routeIs('push-notifications.create'),
                ],
                [
                    'label' => 'Monitoring Log',
                    'icon' => 'fa-solid fa-chart-line',
                    'open' => request()->routeIs('system-logs.*', 'push-notifications.index', 'blacklist-ip.*'),
                    'children' => [
                        [
                            'label' => 'Login',
                            'icon' => 'fa-solid fa-right-to-bracket',
                            'href' => route('system-logs.show', ['category' => 'login']),
                            'active' => request()->routeIs('system-logs.*') && request()->route('category') === 'login',
                        ],
                        [
                            'label' => 'API',
                            'icon' => 'fa-solid fa-plug',
                            'href' => route('system-logs.show', ['category' => 'api']),
                            'active' => request()->routeIs('system-logs.*') && request()->route('category') === 'api',
                        ],
                        [
                            'label' => 'Data',
                            'icon' => 'fa-solid fa-database',
                            'href' => route('system-logs.show', ['category' => 'data']),
                            'active' => request()->routeIs('system-logs.*') && request()->route('category') === 'data',
                        ],
                        [
                            'label' => 'Error',
                            'icon' => 'fa-solid fa-triangle-exclamation',
                            'href' => route('system-logs.show', ['category' => 'error']),
                            'active' => request()->routeIs('system-logs.*') && request()->route('category') === 'error',
                        ],
                        [
                            'label' => 'Notifikasi Push',
                            'icon' => 'fa-solid fa-bell',
                            'href' => route('push-notifications.index'),
                            'active' => request()->routeIs('push-notifications.index'),
                        ],
                        [
                            'label' => 'Blacklist IP',
                            'icon' => 'fa-solid fa-ban',
                            'href' => route('blacklist-ip.index'),
                            'active' => request()->routeIs('blacklist-ip.*'),
                        ],
                    ],
                ],
                [
                    'label' => 'User Management',
                    'icon' => 'fa-solid fa-users-gear',
                    'href' => route('user-management.index'),
                    'active' => request()->routeIs('user-management.*'),
                ],
            ],
        ];
    }
    foreach ($navigationSections as &$navigationSection) {
        foreach ($navigationSection['items'] as &$navigationItem) {
            if (!empty($navigationItem['children'])) {
                $navigationItem['open'] = ($navigationItem['open'] ?? false)
                    || collect($navigationItem['children'])->contains(fn (array $child): bool => (bool) $child['active']);
            }
        }
        unset($navigationItem);
    }
    unset($navigationSection);
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col overflow-y-hidden border-r border-black/8 bg-noir/95 backdrop-blur-md lg:flex">

    <div>
        {{-- Header Logo Section --}}
        <div class="relative overflow-hidden border-b border-black/6 bg-onyx/50 px-6 py-5">
            <div
                class="pointer-events-none absolute -left-8 -top-8 h-24 w-24 rounded-full {{ $theme['bg_glow_1'] }} blur-xl">
            </div>
            <div class="flex flex-col items-center justify-center gap-2">
                <img src="{{ asset('assets/logo-utama-black.png') }}" alt="Logo SG"
                    class="h-10 w-fit object-contain transition-transform duration-300 hover:scale-105 mx-auto">
            </div>
        </div>
    </div>

    {{-- Navigation Links --}}
    <nav data-accordion class="sg-sidebar-scrollbar space-y-1.5 overflow-y-auto px-3 py-3 h-full">
        @foreach ($navigationSections as $section)
            @if (!empty($section['heading']))
                <div class="flex items-center gap-2.5 pt-3">
                    <span class="text-[10px] font-bold uppercase tracking-[0.24em] {{ $theme['text_heading'] }}">
                        {{ $section['heading'] }}
                    </span>
                    <div class="h-px flex-1 bg-gradient-to-r from-white/10 to-transparent"></div>
                </div>
            @endif

            @foreach ($section['items'] as $item)
                @if (!empty($item['children']))
                    <details data-collapsible data-state="{{ $item['open'] ?? false ? 'open' : 'closed' }}"
                        class="group rounded-xl transition-all duration-300 ease-out"
                        @if ($item['open'] ?? false) open @endif>
                        <summary data-collapsible-trigger
                            class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-ivory transition-colors duration-300 select-none hover:bg-black/5 group-data-[state=open]:bg-black/4 [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center gap-3">
                                <i
                                    class="{{ $item['icon'] }} w-4 text-center {{ $theme['text'] }} transition-transform duration-300 group-data-[state=open]:scale-110"></i>
                                <span class="font-semibold">{{ $item['label'] }}</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-down text-[10px] text-smoke/70 transition-transform duration-300 ease-out group-data-[state=open]:rotate-180"></i>
                        </summary>

                        <div data-collapsible-content
                            class="overflow-hidden transition-[height,opacity] duration-300 ease-out"
                            @if (!($item['open'] ?? false)) style="height: 0; opacity: 0;" @endif>
                            <div class="ml-5 space-y-1 border-l border-black/10 px-3 pb-1 pt-1.5">
                                @foreach ($item['children'] as $child)
                                    <a href="{{ $child['href'] }}"
                                        class="flex translate-y-1 items-center gap-2.5 rounded-lg px-3 py-2 font-medium opacity-80 transition-all duration-300 ease-out group-data-[state=open]:translate-y-0 group-data-[state=open]:opacity-100 {{ $child['active'] ? $theme['active_child'] : 'text-smoke/80 hover:bg-black/5 hover:text-ivory' }}">
                                        <i class="{{ $child['icon'] }} w-3.5 text-center text-[11px]"></i>
                                        {{ $child['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </details>
                @else
                    <a href="{{ $item['href'] }}"
                        class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all duration-200 border-l-2 {{ $item['active'] ? $theme['active_sidebar'] : 'border-transparent text-ivory hover:bg-black/5' }}">
                        <i class="{{ $item['icon'] }} w-4 text-center {{ $theme['text'] }}"></i>
                        <span class="font-semibold">{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        @endforeach
    </nav>

    {{-- Sidebar Footer: User Card --}}
    <div class="p-3 border-t border-black/6">
        <a href="{{ route('profile.edit') }}" title="Profil saya"
            class="flex items-center gap-3 rounded-xl border p-3 transition-colors hover:bg-black/5 {{ request()->routeIs('profile.*') ? 'border-black/18 bg-black/8' : 'border-black/8 bg-black/3' }}">
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border {{ $theme['avatar_border'] }} {{ $theme['avatar_bg'] }} font-bold text-xs {{ $theme['avatar_text'] }}">
                @if ($theme['role_label'] === 'Superadmin')
                    <i class="fa-solid fa-crown"></i>
                @elseif ($theme['role_label'] === 'Admin')
                    <i class="fa-solid fa-shield-halved"></i>
                @else
                    <i class="fa-solid fa-headset"></i>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-1">
                    <p class="truncate text-xs font-semibold text-ivory">{{ $user->name ?? 'Admin User' }}</p>
                </div>
                <p class="truncate text-[10px] text-smoke/70">{{ $user->email ?? 'admin@sg.com' }}</p>
            </div>
            <i class="fa-solid fa-chevron-right text-[10px] text-smoke/50"></i>
        </a>
    </div>

</aside>
