@if ($securityAlert && $securityAlert['total_ips'] > 0)
    <div class="overflow-hidden rounded-2xl border border-red-500/25 bg-red-500/5">
        <div class="flex flex-col gap-3 border-b border-red-500/15 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-red-500/25 bg-red-500/12 text-red-600">
                    <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                </div>
                <div>
                    <p class="text-sm font-semibold text-ivory">
                        {{ $securityAlert['total_ips'] }} IP kena blokir sementara dalam 24 jam terakhir
                    </p>
                    <p class="mt-0.5 text-xs leading-5 text-smoke">
                        {{ $securityAlert['total_lockouts'] }} kali lockout karena API key salah berulang. Blokir
                        permanen IP yang mencurigakan dari daftar di bawah.
                    </p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('system-logs.show', ['category' => 'api', 'event' => 'ip_lockout']) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-black/10 bg-black/4 px-3 py-1.5 text-xs font-medium text-champagne transition-colors hover:border-black/18 hover:bg-black/7">
                    <i class="fa-solid fa-list text-[10px]"></i> Lihat log
                </a>
                <a href="{{ route('blacklist-ip.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-black/10 bg-black/4 px-3 py-1.5 text-xs font-medium text-champagne transition-colors hover:border-black/18 hover:bg-black/7">
                    <i class="fa-solid fa-ban text-[10px]"></i> Blacklist IP
                </a>
            </div>
        </div>

        <ul class="divide-y divide-red-500/10">
            @foreach ($securityAlert['recent'] as $item)
                <li class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-mono text-sm font-semibold text-ivory">{{ $item['ip'] }}</p>
                        <p class="text-[11px] text-smoke">
                            {{ $item['count'] }}x lockout, terakhir {{ $item['last_at']->diffForHumans() }}
                        </p>
                    </div>

                    @if ($item['blocked'])
                        <span
                            class="inline-flex w-fit rounded-md border border-red-500/25 bg-red-500/10 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.1em] text-red-700">
                            Sudah di blacklist
                        </span>
                    @else
                        <form action="{{ route('blacklist-ip.store') }}" method="POST"
                            onsubmit="return confirm('Blokir permanen {{ $item['ip'] }} di semua endpoint API?')">
                            @csrf
                            <input type="hidden" name="ip_address" value="{{ $item['ip'] }}">
                            <input type="hidden" name="reason"
                                value="Dari dashboard: {{ $item['count'] }}x lockout API key salah">
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-red-700">
                                <i class="fa-solid fa-ban text-[10px]"></i> Blokir permanen
                            </button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
