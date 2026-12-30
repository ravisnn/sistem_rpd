<div class="flex h-full min-h-0 flex-col">
    {{-- Brand + collapse control --}}
    <div class="sidebar-brand relative flex items-center gap-3 border-b border-sidebar-border px-5 py-5">
        <img src="{{ asset('images/Logo_PPATK_(2014).png') }}" alt="Logo PPATK" width="36" height="36"
            class="h-9 w-9 shrink-0 object-contain">
        <div class="sidebar-brand-text min-w-0 leading-tight">
            <p class="truncate text-sm font-semibold text-white">Sistem RPD</p>
            <p class="truncate text-xs text-slate-400">Pusdiklat APU-PPT PPATK</p>
        </div>
        <button type="button" id="sidebarClose" aria-label="Tutup menu"
            class="ml-auto hidden h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-sidebar-hover hover:text-white max-md:flex max-md:h-11 max-md:w-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-400">
            <x-icon name="x-mark" :size="18" aria-hidden="true" />
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="sidebar-nav flex-1 overflow-y-auto overflow-x-hidden px-3 py-4" aria-label="Menu utama">
        <p class="sidebar-section-title px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Menu
            Utama</p>

        @php
            $isAdmin = auth()->check() && auth()->user()->role !== 'user';

            $menuItems = [
                [
                    'url' => $isAdmin ? url('/dashboard') : url('/dashboard-user'),
                    'label' => 'Dashboard',
                    'check' => $isAdmin ? 'dashboard' : 'dashboard-user',
                    'icon' => 'dashboard',
                ],
                [
                    'url' => url('/rencana-kegiatan'),
                    'label' => 'Rencana Kegiatan',
                    'check' => 'rencana-kegiatan',
                    'icon' => 'document',
                ],
                [
                    'url' => url('/realisasi'),
                    'label' => 'Realisasi',
                    'check' => 'realisasi',
                    'icon' => 'check-circle',
                ],
                [
                    'url' => route('kertas-kerja.index'),
                    'label' => 'Monitoring RPD',
                    'check' => 'kertas-kerja',
                    'icon' => 'clipboard',
                ],
                [
                    'url' => route('monitoring.rpd'),
                    'label' => 'Monitoring per Bagian Substansi',
                    'check' => 'monitoring-rpd',
                    'icon' => 'chart-pie',
                ],
                [
                    'url' => route('laporan.index'),
                    'label' => 'Laporan',
                    'check' => 'laporan',
                    'icon' => 'paper',
                ],
            ];
        @endphp

        <ul class="space-y-1">
            @foreach ($menuItems as $item)
                @php
                    $active = request()->is($item['check']);
                @endphp
                <li>
                    <a href="{{ $item['url'] }}" data-tooltip="{{ $item['label'] }}" @class([
                        'sidebar-item group flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-400',
                        'bg-primary-600 text-white shadow-sm active:bg-primary-700' => $active,
                        'text-slate-300 hover:bg-sidebar-hover hover:text-white active:bg-sidebar-hover active:text-white' => !$active,
                    ])>
                        <x-icon :name="$item['icon']" :size="18" aria-hidden="true" @class([
                            'shrink-0',
                            'text-white' => $active,
                            'text-slate-400 group-hover:text-white group-active:text-white' => !$active,
                        ]) />
                        {{-- No `truncate`: "Monitoring per Kelompok Bagian" is wider than the
                             label column, and an ellipsis hides it permanently on touch
                             devices (no hover to reveal it). Long labels wrap instead. --}}
                        <span class="sidebar-label leading-snug">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Profile + logout --}}
    <div class="sidebar-foot border-t border-sidebar-border px-3 py-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
        @auth
            <div class="sidebar-profile mb-3 flex items-center gap-3 px-2">
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-500/20 text-primary-300 ring-1 ring-primary-400/30">
                    <x-icon name="user" :size="17" aria-hidden="true" />
                </div>
                <div class="sidebar-profile-text min-w-0 leading-tight">
                    <p class="truncate font-medium text-white" style="font-size: 13px;">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs uppercase tracking-wide text-slate-400">{{ auth()->user()->role }}</p>
                </div>
            </div>
        @endauth

        <form method="GET" action="{{ route('logout.get') }}" class="js-logout-form">
            <button type="submit" data-tooltip="Logout"
                class="sidebar-item flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-slate-300 transition-colors hover:bg-error-600/15 hover:text-error-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-error-600"
                aria-label="Logout">
                <x-icon name="logout" :size="18" aria-hidden="true" class="shrink-0" />
                <span class="sidebar-label">Logout</span>
            </button>
        </form>
    </div>
</div>
