<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'Sistem RPD')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Logo_PPATK_(2014).png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    {{-- Apply saved sidebar state before first paint so the rail does not flash. --}}
    <script>
        try {
            if (localStorage.getItem('rpd-sidebar') === 'collapsed' && window.innerWidth >= 768) {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {
            /* storage blocked: default expanded */
        }
    </script>
    @stack('head')
</head>

<body class="min-h-screen bg-canvas">

    <div id="sidebarOverlay" class="fixed inset-0 z-90 hidden bg-slate-900/50">
    </div>

    <div class="flex min-h-screen">
        <aside id="appSidebar"
            class="fixed inset-y-0 left-0 z-100 flex w-64 max-md:-translate-x-full max-md:[body.sidebar-open_&]:translate-x-0 max-md:transition-transform max-md:duration-300 bg-sidebar text-slate-300 flex-col border-r border-sidebar-border">
            @include('layouts.sidebar')
        </aside>

        <div class="app-content flex min-w-0 flex-1 flex-col print:pl-0 md:pl-64">
            <header
                class="sticky top-0 z-30 flex h-16 max-md:h-14 items-center gap-3 border-b border-line bg-white px-4 sm:px-6">
                <button type="button" id="sidebarCollapse" aria-expanded="true" aria-controls="appSidebar"
                    aria-label="Ciutkan menu"
                    class="sidebar-collapse-btn hidden h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg text-muted transition-colors hover:bg-line-soft hover:text-ink md:inline-flex focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                    <x-icon name="chevron-double-left" :size="18" aria-hidden="true" />
                </button>

                <button id="sidebarToggle" aria-label="Buka menu" aria-controls="appSidebar" aria-expanded="false"
                    class="hidden h-11 w-11 cursor-pointer items-center justify-center rounded-lg text-muted hover:bg-line-soft hover:text-ink transition-colors max-md:inline-flex focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                    <x-icon name="menu" :size="20" aria-hidden="true" />
                </button>

                <div class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('images/Logo_PPATK_(2014).png') }}" alt="Logo PPATK" width="32"
                        height="32" class="h-8 w-8 shrink-0 object-contain">
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-semibold text-ink">Sistem RPD</p>
                        <p class="hidden truncate text-xs text-muted sm:block">Pusdiklat APU-PPT PPATK</p>
                    </div>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    @auth
                        <div class="hidden items-center gap-2.5 sm:flex">
                            <div
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-100 text-primary-700">
                                <x-icon name="user" :size="16" aria-hidden="true" />
                            </div>
                            <div class="leading-tight text-right">
                                <p class="text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                                <p class="text-xs uppercase tracking-wide text-muted">{{ auth()->user()->role }}</p>
                            </div>
                        </div>
                        <form method="GET" action="{{ route('logout.get') }}" class="js-logout-form">
                            <button type="submit" aria-label="Logout"
                                class="flex h-10 w-10 max-md:h-11 max-md:w-11 cursor-pointer items-center justify-center rounded-lg text-muted transition-colors hover:bg-error-50 hover:text-error-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-error-600">
                                <x-icon name="logout" :size="18" aria-hidden="true" />
                            </button>
                        </form>
                    @endauth
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('js/session-monitor.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const body = document.body;
            const html = document.documentElement;
            const toggle = document.getElementById('sidebarToggle');
            const overlay = document.getElementById('sidebarOverlay');
            const closeBtn = document.getElementById('sidebarClose');
            const collapseBtn = document.getElementById('sidebarCollapse');

            const open = () => {
                body.classList.add('sidebar-open');
                overlay.classList.remove('hidden');
                body.style.overflow = 'hidden';
                toggle?.setAttribute('aria-expanded', 'true');
            };
            const close = () => {
                body.classList.remove('sidebar-open');
                overlay.classList.add('hidden');
                body.style.overflow = '';
                toggle?.setAttribute('aria-expanded', 'false');
            };

            toggle?.addEventListener('click', open);
            overlay.addEventListener('click', close);
            closeBtn?.addEventListener('click', close);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && body.classList.contains('sidebar-open')) close();
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 768 && body.classList.contains('sidebar-open')) {
                    close();
                }
            });

            // Desktop rail collapse: 250px <-> 76px, remembered across pages.
            const syncCollapse = () => {
                const collapsed = html.classList.contains('sidebar-collapsed');
                collapseBtn?.setAttribute('aria-expanded', String(collapsed));
                collapseBtn?.setAttribute('aria-label', collapsed ? 'Perluas menu' : 'Ciutkan menu');
            };
            collapseBtn?.addEventListener('click', () => {
                const collapsed = html.classList.toggle('sidebar-collapsed');
                try {
                    localStorage.setItem('rpd-sidebar', collapsed ? 'collapsed' : 'expanded');
                } catch (e) {
                    /* storage blocked: state lives for this page only */
                }
                syncCollapse();
            });
            syncCollapse();
        });
    </script>
    @stack('scripts')
</body>

</html>
