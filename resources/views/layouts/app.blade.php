<!DOCTYPE html>
<html lang="id" class="h-full bg-[#fafafa] dark:bg-[#000000]">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'SIPENAMI' }} | SIPENAMI</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.svg') }}?v=2">

    <!-- Anti-FOUC Blocking Theme Resolution Script -->
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'system';
            const isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)')
                .matches);
            if (isDark) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <!-- Geist font from Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&display=swap"
        rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        :root {
            --canvas: #ffffff;
            --canvas-soft: #fafafa;
            --canvas-soft-2: #f5f5f5;
            --hairline: #ebebeb;
            --hairline-strong: #a1a1a1;
            --ink: #171717;
            --body: #4d4d4d;
            --mute: #888888;
        }

        html.dark {
            --canvas: #0a0a0a;
            --canvas-soft: #000000;
            --canvas-soft-2: #141414;
            --hairline: #262626;
            --hairline-strong: #404040;
            --ink: #ededed;
            --body: #a1a1a1;
            --mute: #707070;
        }

        html {
            scroll-padding-top: 4rem;
        }

        body {
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 15px;
            letter-spacing: -0.015em;
            color: var(--ink);
            background-color: var(--canvas-soft);
            overflow-wrap: break-word;
        }

        h1, h2, h3 {
            text-wrap: balance;
        }

        .font-mono,
        code,
        .font-mono-num {
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.015em;
        }

        /* Shared GPU-Composited Slide-over Drawer */
        [data-drawer] {
            visibility: hidden;
            pointer-events: none;
            transition: visibility 0s linear 220ms;
        }
        [data-drawer][data-open="true"] {
            visibility: visible;
            pointer-events: auto;
            transition: visibility 0s linear 0s;
        }
        [data-drawer-backdrop] {
            opacity: 0;
            transition: opacity 220ms cubic-bezier(0.32, 0.72, 0, 1);
        }
        [data-drawer][data-open="true"] [data-drawer-backdrop] {
            opacity: 1;
        }
        [data-drawer-panel] {
            transform: translate3d(100%, 0, 0);
            transition: transform 220ms cubic-bezier(0.32, 0.72, 0, 1);
            will-change: transform;
        }
        [data-drawer][data-open="true"] [data-drawer-panel] {
            transform: translate3d(0, 0, 0);
        }

        /* Shared GPU-Composited Dialog Modal (x-modal) */
        [data-modal] {
            visibility: hidden;
            pointer-events: none;
            transition: visibility 0s linear 160ms;
        }
        [data-modal][data-open="true"] {
            visibility: visible;
            pointer-events: auto;
            transition: visibility 0s linear 0s;
        }
        [data-modal-backdrop] {
            opacity: 0;
            transition: opacity 160ms ease-out;
        }
        [data-modal][data-open="true"] [data-modal-backdrop] {
            opacity: 1;
        }
        [data-modal-panel] {
            opacity: 0;
            transform: translate3d(0, 8px, 0) scale(0.98);
            transition: opacity 160ms cubic-bezier(0.16, 1, 0.3, 1), transform 160ms cubic-bezier(0.16, 1, 0.3, 1);
            will-change: opacity, transform;
        }
        [data-modal][data-open="true"] [data-modal-panel] {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        [data-sticky-header-scroller] {
            scrollbar-width: none;
        }
        [data-sticky-header-scroller]::-webkit-scrollbar {
            display: none;
        }
        table[data-sticky-scroll-header][data-native-sticky="true"] thead th {
            top: 3.5rem !important;
        }
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"] {
            -moz-appearance: textfield;
            appearance: textfield;
        }
        @keyframes btn-spin {
            to { transform: rotate(360deg); }
        }
        .btn-spinner {
            animation: btn-spin 0.7s linear infinite;
        }
    </style>
</head>

<body class="min-h-full bg-[#fafafa] dark:bg-[#000000] text-[#171717] dark:text-[#ededed] antialiased">

    <!-- Mobile Top Header Bar (< lg) -->
    <header
        class="lg:hidden sticky top-0 z-40 bg-white/95 dark:bg-[#0a0a0a]/95 backdrop-blur-md border-b border-[#ebebeb] dark:border-[#262626] px-3 sm:px-4 h-14 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" id="sidebar-open-btn"
                class="w-10 h-10 -ml-1.5 inline-flex items-center justify-center rounded-md text-[#4d4d4d] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] transition shrink-0"
                aria-label="Buka Navigasi" aria-expanded="false" aria-controls="sidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-[#171717] dark:text-white min-w-0">
                <x-logo class="h-5" />
                <span class="text-base font-semibold tracking-tight truncate">SIPENAMI</span>
            </a>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <span
                class="text-[11px] sm:text-xs font-mono font-medium text-[#4d4d4d] dark:text-[#a1a1a1] bg-[#f5f5f5] dark:bg-[#141414] px-2 py-1 rounded border border-[#ebebeb] dark:border-[#262626] max-w-[105px] truncate">
                {{ Auth::user()->roleLabel() }}
            </span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                    class="w-9 h-9 inline-flex items-center justify-center rounded-md text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] transition"
                    title="Keluar" aria-label="Keluar">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.75"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                    </svg>
                </button>
            </form>
        </div>
    </header>

    <!-- Mobile Sidebar Drawer Backdrop -->
    <div id="mobile-sidebar-backdrop" class="lg:hidden fixed inset-0 bg-black/80 z-40 hidden transition-opacity" aria-hidden="true">
    </div>

    <!-- App Shell Wrapper (Sidebar + Main) -->
    <div class="min-h-screen flex">

        <!-- Sidebar Navigation (Desktop Fixed & Mobile Drawer) -->
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-50 lg:z-30 w-[min(17.5rem,84vw)] lg:w-64 h-[100dvh] bg-white dark:bg-[#0a0a0a] border-r border-[#ebebeb] dark:border-[#262626] flex flex-col justify-between transition-transform duration-200 ease-in-out -translate-x-full lg:translate-x-0 select-none">

            <!-- Sidebar Header & Brand -->
            <div class="shrink-0">
                <div
                    class="h-16 px-5 border-b border-[#ebebeb] dark:border-[#262626] flex items-center justify-between">
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center gap-2.5 text-[#171717] dark:text-white hover:opacity-85 transition">
                        <x-logo class="h-5" />
                        <div class="flex flex-col">
                            <span class="text-base font-semibold tracking-tight leading-none">SIPENAMI</span>
                            {{-- <span class="text-xs font-mono text-[#888888] dark:text-[#707070] leading-tight mt-1">BPS SPK SAW</span> --}}
                        </div>
                    </a>

                    <div class="flex items-center gap-1.5">
                        <!-- Mobile close button -->
                        <button type="button" id="sidebar-close-btn"
                            class="lg:hidden w-9 h-9 -mr-1 inline-flex items-center justify-center text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] rounded-md transition"
                            aria-label="Tutup Navigasi">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Scrollable Nav Links -->
            <div class="flex-1 overflow-y-auto px-3.5 py-5 space-y-6">
                <!-- Group: General -->
                <div class="space-y-1">
                    <div
                        class="px-2.5 text-sm font-mono  tracking-wider text-[#888888] dark:text-[#707070] mb-2 font-medium">
                        Utama
                    </div>
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('dashboard') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                        <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                            fill="currentColor" viewBox="0 0 24 24">
                            <path d="M22,5.724V2c0-.552-.447-1-1-1s-1,.448-1,1v2.366L14.797,.855c-1.699-1.146-3.895-1.146-5.594,0L2.203,5.579c-1.379,.931-2.203,2.48-2.203,4.145v9.276c0,2.757,2.243,5,5,5h3c.553,0,1-.448,1-1V15c0-.551,.448-1,1-1h4c.552,0,1,.449,1,1v8c0,.552,.447,1,1,1h3c2.757,0,5-2.243,5-5V9.724c0-1.581-.744-3.058-2-4Zm0,13.276c0,1.654-1.346,3-3,3h-2v-7c0-1.654-1.346-3-3-3h-4c-1.654,0-3,1.346-3,3v7h-2c-1.654,0-3-1.346-3-3V9.724c0-.999,.494-1.929,1.322-2.487L10.322,2.513c1.02-.688,2.336-.688,3.355,0l7,4.724c.828,.558,1.322,1.488,1.322,2.487v9.276Z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </div>

                @php $navUser = Auth::user(); @endphp

                <!-- Group: Management & Evaluation -->
                <div class="space-y-1">
                    <div
                        class="px-2.5 text-sm font-mono  tracking-wider text-[#888888] dark:text-[#707070] mb-2 font-medium">
                        Manajemen &amp; Penilaian
                    </div>

                    @if ($navUser->isAdmin() || $navUser->isViewer())
                        <a href="{{ route('criteria.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('criteria.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                            <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('criteria.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                                fill="currentColor" viewBox="0 0 24 24">
                                <path d="M21,15H10.26c-.8,0-1.55-.31-2.12-.88l-1.42-1.41c-.19-.19-.29-.44-.29-.71s.11-.52,.29-.71l1.42-1.41c.57-.57,1.32-.88,2.12-.88h10.74c1.65,0,3,1.35,3,3s-1.35,3-3,3Zm-12.15-3l.71,.71c.19,.19,.44,.29,.71,.29h10.74c.55,0,1-.45,1-1s-.45-1-1-1H10.26c-.26,0-.52,.11-.71,.29h0l-.71,.71Zm9.15-6h-7.74c-.8,0-1.55-.31-2.12-.88l-1.42-1.41c-.19-.19-.29-.44-.29-.71s.11-.52,.29-.71l1.42-1.41c.57-.57,1.32-.88,2.12-.88h7.74c1.65,0,3,1.35,3,3s-1.35,3-3,3ZM8.85,3l.71,.71c.19,.19,.44,.29,.71,.29h7.74c.55,0,1-.45,1-1s-.45-1-1-1h-7.74c-.26,0-.52,.11-.71,.29h0l-.71,.71Zm7.15,21h-5.74c-.8,0-1.55-.31-2.12-.88l-1.42-1.41c-.19-.19-.29-.44-.29-.71s.11-.52,.29-.71l1.42-1.41c.57-.57,1.32-.88,2.12-.88h5.74c1.65,0,3,1.35,3,3s-1.35,3-3,3Zm-7.15-3l.71,.71c.19,.19,.44,.29,.71,.29h5.74c.55,0,1-.45,1-1s-.45-1-1-1h-5.74c-.26,0-.52,.11-.71,.29h0l-.71,.71Zm-6.85-2c-1.1,0-2,.9-2,2s.9,2,2,2,2-.9,2-2-.9-2-2-2Zm0-9c-1.1,0-2,.9-2,2s.9,2,2,2,2-.9,2-2-.9-2-2-2ZM2,1C.9,1,0,1.9,0,3s.9,2,2,2,2-.9,2-2S3.1,1,2,1Z" />
                            </svg>
                            <span>Kriteria</span>
                        </a>

                        <a href="{{ route('mitras.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('mitras.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                            <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('mitras.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                                fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <span>Mitra</span>
                        </a>

                        <a href="{{ route('periods.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('periods.*') && !request()->routeIs('periods.evaluations.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                            <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('periods.*') && !request()->routeIs('periods.evaluations.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                                fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                            <span>Periode</span>
                        </a>
                    @endif

                    <a href="{{ route('evaluations.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('evaluations.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                        <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('evaluations.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                            fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                        <span>Penilaian</span>
                    </a>

                    @if ($navUser->canManageUsers())
                        <a href="{{ route('users.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('users.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                            <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('users.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                                fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="3.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.5 20a6.5 6.5 0 0 1 13 0" />
                            </svg>
                            <span>Manajemen Akun</span>
                        </a>
                    @endif
                </div>

                <!-- Group: Analytics & Outputs -->
                <div class="space-y-1">
                    <div
                        class="px-2.5 text-sm font-mono  tracking-wider text-[#888888] dark:text-[#707070] mb-2 font-medium">
                        Analisis &amp; Laporan
                    </div>

                    <a href="{{ route('calculations.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('calculations.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                        <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('calculations.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                            fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M5 7V5a2 2 0 0 1 2-2h11.5a2 2 0 0 1 2 2v1a1.75 1.75 0 0 1-1.75 1.75H9.75A1.75 1.75 0 0 1 8 6V5m10 2.75V18a3 3 0 0 1-3 3h-1" />
                            <rect x="3" y="10.5" width="9" height="10.5" rx="2" stroke-linecap="round" stroke-linejoin="round" />
                            <path stroke-linecap="round" d="M5.5 13.5h4" />
                            <circle cx="6" cy="16.25" r="0.85" fill="currentColor" stroke="none" />
                            <circle cx="9" cy="16.25" r="0.85" fill="currentColor" stroke="none" />
                            <circle cx="6" cy="18.6" r="0.85" fill="currentColor" stroke="none" />
                            <circle cx="9" cy="18.6" r="0.85" fill="currentColor" stroke="none" />
                        </svg>
                        <span>Matriks SAW</span>
                    </a>

                    <a href="{{ route('reports.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('reports.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                        <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('reports.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                            fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <circle cx="12" cy="4.25" r="1.4" />
                            <path stroke-linecap="round" d="M9.6 8.85a2.45 2.45 0 0 1 4.8 0" />
                            <circle cx="5.25" cy="7.5" r="1.3" />
                            <path stroke-linecap="round" d="M3.1 11.85a2.2 2.2 0 0 1 4.3 0" />
                            <circle cx="18.75" cy="9" r="1.3" />
                            <path stroke-linecap="round" d="M16.6 13.35a2.2 2.2 0 0 1 4.3 0" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8.5 20.5V13a1.5 1.5 0 0 1 1.5-1.5h4a1.5 1.5 0 0 1 1.5 1.5v7.5M8.5 14.75H4a1.5 1.5 0 0 0-1.5 1.5V19A1.5 1.5 0 0 0 4 20.5h16a1.5 1.5 0 0 0 1.5-1.5v-1.25a1.5 1.5 0 0 0-1.5-1.5h-4.5" />
                        </svg>
                        <span>Perangkingan Akhir</span>
                    </a>

                    @if ($navUser->isAdmin() || $navUser->isViewer() || $navUser->isPegawai())
                        <a href="{{ route('workloads.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('workloads.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                            <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('workloads.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                                fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="17" rx="2" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 2v4M16 2v4M3 10h18M7 14h6M11 17h6" />
                            </svg>
                            <span>Kalender &amp; Beban Kerja</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Sidebar Footer: Theme Switcher, User Card & Logout -->
            <div class="shrink-0 p-3.5 border-t border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a]">

                <!-- Vercel 3-State Theme Switcher (System / Light / Dark) -->
                <div
                    class="mb-2.5 p-0.5 rounded-md bg-[#f5f5f5] dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] flex items-center select-none text-xs">
                    <button type="button" data-theme-btn="system"
                        class="flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition"
                        title="Ikuti Tema Sistem">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3" />
                        </svg>
                        <span class="text-xs hidden sm:inline">Sistem</span>
                    </button>
                    <button type="button" data-theme-btn="light"
                        class="flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition"
                        title="Tema Terang">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                        <span class="text-xs hidden sm:inline">Terang</span>
                    </button>
                    <button type="button" data-theme-btn="dark"
                        class="flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition"
                        title="Tema Gelap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                        <span class="text-xs hidden sm:inline">Gelap</span>
                    </button>
                </div>

                <!-- User Profile Card -->
                <div
                    class="flex items-center justify-between gap-2.5 p-2.5 rounded-md bg-[#fafafa] dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626]">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            class="w-8 h-8 rounded-full bg-[#171717] dark:bg-white text-white dark:text-black flex items-center justify-center font-mono text-sm font-semibold shrink-0">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-[#171717] dark:text-[#ededed] truncate leading-tight">
                                {{ Auth::user()->name }}</p>
                            <span
                                class="text-xs font-mono uppercase text-[#888888] dark:text-[#707070] block mt-0.5">{{ Auth::user()->roleLabel() }}</span>
                        </div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit"
                            class="p-1.5 text-[#888888] dark:text-[#707070] hover:text-[#171717] dark:hover:text-white hover:bg-white dark:hover:bg-[#262626] rounded transition border border-transparent hover:border-[#ebebeb] dark:hover:border-[#333333]"
                            title="Keluar">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.75"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Workspace Area -->
        <div class="flex-1 w-full min-w-0 flex flex-col min-h-screen lg:pl-64 bg-[#fafafa] dark:bg-[#000000]">

            <!-- Desktop Topbar Breadcrumb Header (Sticky Top with Backdrop Blur) -->
            <header
                class="hidden lg:flex sticky top-0 z-40 items-center justify-between h-14 px-8 bg-white/95 dark:bg-[#0a0a0a]/95 backdrop-blur-md border-b border-[#ebebeb] dark:border-[#262626]">
                <div class="flex items-center gap-2.5 text-sm">
                    <span class="text-[#888888] dark:text-[#707070]">SIPENAMI</span>
                    <span class="text-[#ebebeb] dark:text-[#333333]">/</span>
                    <span class="font-medium text-[#171717] dark:text-[#ededed]">{{ $title ?? 'Ruang Kerja' }}</span>
                </div>

                <div class="flex items-center gap-3">
                </div>
            </header>

            <!-- Flash Messages (Clean Vercel Toasts/Banners) -->
            <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                @if (session('success'))
                    <div
                        class="flex items-center justify-between p-3.5 rounded-md bg-white dark:bg-[#0a0a0a] border border-[#ebebeb] dark:border-[#262626] text-sm shadow-xs text-[#171717] dark:text-[#ededed]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-[#0070f3]"></span>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()"
                            class="text-[#888888] hover:text-black dark:hover:text-white">✕</button>
                    </div>
                @endif

                @if (session('error'))
                    <div
                        class="flex items-center justify-between p-3.5 rounded-md bg-[#f7d4d6]/30 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-sm text-[#ee0000]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-[#ee0000]"></span>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()"
                            class="text-[#ee0000] hover:opacity-80">✕</button>
                    </div>
                @endif

                @if ($errors->any())
                    <div
                        class="p-3.5 rounded-md bg-[#f7d4d6]/30 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-sm text-[#ee0000] space-y-1">
                        <span class="font-semibold">Kesalahan validasi:</span>
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Page Content Injection -->
            <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @yield('content')
            </main>

            <!-- Minimalist Footer -->
            <footer class="border-t border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] py-5 mt-auto">
                <div
                    class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-[#888888] dark:text-[#707070]">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-[#171717] dark:text-[#ededed]">SIPENAMI</span>
                        <span>— Sistem Informasi Penilaian Mitra Statistik</span>
                    </div>
                    <div class="flex items-center gap-4 font-mono text-xs">
                        <span>Badan Pusat Statistik</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- Scripts: Mobile Drawer & 3-State Theme Controller -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile Sidebar Drawer
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            const openBtn = document.getElementById('sidebar-open-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');

            function openSidebar() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
                if (closeBtn) closeBtn.focus({ preventScroll: true });
            }

            function closeSidebar(restoreFocus = false) {
                if (!sidebar || !backdrop) return;
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.style.overflow = '';
                if (openBtn) {
                    openBtn.setAttribute('aria-expanded', 'false');
                    if (restoreFocus) openBtn.focus({ preventScroll: true });
                }
            }

            if (openBtn) openBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', () => closeSidebar(true));
            if (backdrop) backdrop.addEventListener('click', () => closeSidebar(true));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && backdrop && !backdrop.classList.contains('hidden')) {
                    closeSidebar(true);
                }
            });
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 1024 && backdrop && !backdrop.classList.contains('hidden')) {
                    closeSidebar(false);
                }
            }, { passive: true });

            // Reactive 3-State Theme Controller (System / Light / Dark)
            const themeButtons = document.querySelectorAll('[data-theme-btn]');
            const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

            function applyTheme(theme) {
                localStorage.setItem('theme', theme);
                const isDark = theme === 'dark' || (theme === 'system' && mediaQuery.matches);
                if (isDark) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
                updateButtonStates(theme);
            }

            function updateButtonStates(currentTheme) {
                themeButtons.forEach(btn => {
                    const val = btn.getAttribute('data-theme-btn');
                    if (val === currentTheme) {
                        btn.className =
                            'flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition bg-white dark:bg-[#262626] text-[#171717] dark:text-white shadow-xs';
                    } else {
                        btn.className =
                            'flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition text-[#888888] dark:text-[#707070] hover:text-[#171717] dark:hover:text-white';
                    }
                });
            }

            const initialTheme = localStorage.getItem('theme') || 'system';
            updateButtonStates(initialTheme);

            themeButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const targetTheme = btn.getAttribute('data-theme-btn');
                    applyTheme(targetTheme);
                });
            });

            mediaQuery.addEventListener('change', () => {
                const currentTheme = localStorage.getItem('theme') || 'system';
                if (currentTheme === 'system') {
                    applyTheme('system');
                }
            });

            // Reusable 3-Dots Row Action Dropdown Controller (clip-proof fixed positioning)
            let activeActionMenu = null;

            function closeActiveActionMenu() {
                if (!activeActionMenu) return;
                const { panel, trigger } = activeActionMenu;
                panel.classList.add('opacity-0', 'scale-95', '-translate-y-1', 'hidden');
                panel.classList.remove('translate-y-1');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.classList.remove('bg-[#f5f5f5]', 'dark:bg-[#1c1c1c]', 'text-[#171717]', 'dark:text-white');
                activeActionMenu = null;
            }

            document.addEventListener('click', (e) => {
                const trigger = e.target.closest('[data-action-menu-trigger]');
                if (trigger) {
                    e.stopPropagation();
                    const container = trigger.closest('[data-action-menu]');
                    const panel = container ? container.querySelector('[data-action-menu-panel]') : null;
                    if (!panel) return;

                    const isSame = activeActionMenu && activeActionMenu.panel === panel;
                    closeActiveActionMenu();
                    if (isSame) return;

                    panel.classList.remove('hidden', 'origin-top-right', 'origin-bottom-right', '-translate-y-1', 'translate-y-1');
                    panel.classList.add('opacity-0', 'scale-95');

                    const rect = trigger.getBoundingClientRect();
                    const alignLeft = trigger.getAttribute('data-action-menu-align') === 'left';
                    const isSelectMenu = container && container.hasAttribute('data-select-menu');
                    if (isSelectMenu) {
                        panel.style.minWidth = Math.max(rect.width, 140) + 'px';
                    } else if (alignLeft) {
                        panel.style.minWidth = Math.max(rect.width, 240) + 'px';
                    }
                    const panelW = panel.offsetWidth;
                    const panelH = panel.offsetHeight;
                    const desiredLeft = alignLeft ? rect.left : rect.right - panelW;
                    const left = Math.max(8, Math.min(desiredLeft, window.innerWidth - panelW - 8));
                    const openDown = (window.innerHeight - rect.bottom) >= panelH + 8;
                    const top = openDown
                        ? rect.bottom + 6
                        : Math.max(8, rect.top - panelH - 6);

                    panel.classList.remove('origin-top-left', 'origin-bottom-left');
                    const hOrigin = alignLeft ? 'left' : 'right';
                    panel.classList.add(openDown ? `origin-top-${hOrigin}` : `origin-bottom-${hOrigin}`);
                    panel.classList.add(openDown ? '-translate-y-1' : 'translate-y-1');
                    panel.style.left = left + 'px';
                    panel.style.top = top + 'px';

                    requestAnimationFrame(() => {
                        panel.classList.remove('opacity-0', 'scale-95', '-translate-y-1', 'translate-y-1');
                    });

                    trigger.setAttribute('aria-expanded', 'true');
                    trigger.classList.add('bg-[#f5f5f5]', 'dark:bg-[#1c1c1c]', 'text-[#171717]', 'dark:text-white');
                    activeActionMenu = { trigger, panel };
                    return;
                }

                const selectOpt = e.target.closest('[data-select-option]');
                if (selectOpt) {
                    const menu = selectOpt.closest('[data-select-menu]');
                    if (menu) {
                        const input = menu.querySelector('[data-select-input]');
                        const labelEl = menu.querySelector('[data-select-label]');
                        const val = selectOpt.getAttribute('data-value') ?? '';
                        const changed = !input || input.value !== val;
                        if (input) input.value = val;
                        if (labelEl) labelEl.textContent = selectOpt.getAttribute('data-label') ?? '';
                        closeActiveActionMenu();
                        if (menu.getAttribute('data-select-submit') === 'true' && changed) {
                            const form = menu.closest('form');
                            if (form) form.submit();
                        }
                        return;
                    }
                }

                if (activeActionMenu) {
                    const clickedItem = e.target.closest('[data-action-menu-panel] a, [data-action-menu-panel] button[type="button"]');
                    if (clickedItem || !activeActionMenu.panel.contains(e.target)) {
                        closeActiveActionMenu();
                    }
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeActiveActionMenu();
                    document.querySelectorAll('[data-drawer][data-open="true"]').forEach((el) => window.closeDrawer(el.id));
                    document.querySelectorAll('[data-modal][data-open="true"]').forEach((el) => window.closeModal(el.id));
                }
            });
            window.addEventListener('scroll', (e) => {
                if (activeActionMenu && e.target !== activeActionMenu.panel && !activeActionMenu.panel.contains(e.target)) {
                    closeActiveActionMenu();
                }
            }, true);
            window.addEventListener('resize', closeActiveActionMenu);

            // Global Overlay Controllers (x-drawer & x-modal)
            let overlayUnlockTimer = null;

            const lockOverlayScroll = () => {
                if (overlayUnlockTimer) {
                    clearTimeout(overlayUnlockTimer);
                    overlayUnlockTimer = null;
                }
                if (document.body.style.overflow !== 'hidden') {
                    const sb = window.innerWidth - document.documentElement.clientWidth;
                    if (sb > 0) document.body.style.paddingRight = sb + 'px';
                    document.body.style.overflow = 'hidden';
                }
            };

            const unlockOverlayScroll = (delay) => {
                if (document.querySelector('[data-drawer][data-open="true"], [data-modal][data-open="true"]')) return;
                if (overlayUnlockTimer) clearTimeout(overlayUnlockTimer);
                overlayUnlockTimer = setTimeout(() => {
                    if (!document.querySelector('[data-drawer][data-open="true"], [data-modal][data-open="true"]')) {
                        document.body.style.overflow = '';
                        document.body.style.paddingRight = '';
                    }
                    overlayUnlockTimer = null;
                }, delay);
            };

            window.openDrawer = function (id) {
                const el = document.getElementById(id);
                if (!el) return;
                lockOverlayScroll();
                el.setAttribute('aria-hidden', 'false');
                el.dataset.open = 'true';
            };

            window.closeDrawer = function (id) {
                const el = document.getElementById(id);
                if (!el || el.dataset.open !== 'true') return;
                el.dataset.open = 'false';
                el.setAttribute('aria-hidden', 'true');
                unlockOverlayScroll(290);
            };

            window.openModal = function (id) {
                const el = document.getElementById(id);
                if (!el) return;
                lockOverlayScroll();
                el.setAttribute('aria-hidden', 'false');
                el.dataset.open = 'true';
            };

            window.closeModal = function (id) {
                const el = document.getElementById(id);
                if (!el || el.dataset.open !== 'true') return;
                el.dataset.open = 'false';
                el.setAttribute('aria-hidden', 'true');
                unlockOverlayScroll(190);
            };

            // Global Floating Hover Popover Controller (x-tooltip & [data-float-tip])
            const tipTriggers = document.querySelectorAll('[data-float-tip]');
            if (tipTriggers.length > 0) {
                const pop = document.createElement('div');
                pop.id = 'global-float-popover';
                pop.setAttribute('role', 'tooltip');
                const popBaseClass = 'fixed z-[60] hidden max-h-[70vh] overflow-y-auto p-3.5 rounded-lg bg-white dark:bg-[#141414] text-[#171717] dark:text-[#ededed] border border-[#ebebeb] dark:border-[#333333] shadow-xl whitespace-normal pointer-events-auto opacity-0 scale-95 transition-[opacity,transform] duration-150 ease-out';
                pop.className = popBaseClass + ' w-72 sm:w-80';
                document.body.appendChild(pop);

                let activeTip = null;
                let tipHideTimer = null;
                let tipRafId = null;
                const GAP = 8;
                const PAD = 12;

                const clearTipHide = () => {
                    if (tipHideTimer) {
                        clearTimeout(tipHideTimer);
                        tipHideTimer = null;
                    }
                };

                const restoreTipVisible = () => {
                    clearTipHide();
                    pop.classList.remove('opacity-0', 'scale-95', 'translate-y-1', '-translate-y-1');
                    pop.classList.add('opacity-100', 'scale-100', 'translate-y-0');
                };

                const setTipHorizontal = (trigger, clientX) => {
                    const popW = pop.offsetWidth || 300;
                    const maxLeft = Math.max(PAD, window.innerWidth - popW - PAD);
                    let desiredLeft;
                    if (trigger.getAttribute('data-float-tip-follow') === 'x' && typeof clientX === 'number') {
                        desiredLeft = clientX - popW / 2;
                    } else {
                        const rect = trigger.getBoundingClientRect();
                        const align = trigger.getAttribute('data-float-tip-align') || 'left';
                        if (align === 'right') {
                            desiredLeft = rect.right - popW;
                        } else if (align === 'center') {
                            desiredLeft = rect.left + rect.width / 2 - popW / 2;
                        } else {
                            desiredLeft = rect.left;
                        }
                    }
                    pop.style.left = `${Math.min(Math.max(desiredLeft, PAD), maxLeft)}px`;
                };

                const showTipFor = (trigger, clientX) => {
                    const content = trigger.querySelector('[data-float-tip-content]');
                    if (!content) return;

                    clearTipHide();
                    const isSame = activeTip === trigger && !pop.classList.contains('hidden');
                    activeTip = trigger;

                    if (!isSame) {
                        const widthCls = trigger.getAttribute('data-float-tip-width') || 'w-72 sm:w-80';
                        pop.className = popBaseClass + ' ' + widthCls;
                        pop.innerHTML = content.innerHTML;
                        pop.classList.remove('hidden');
                    } else {
                        restoreTipVisible();
                    }

                    const rect = trigger.getBoundingClientRect();
                    const popH = pop.offsetHeight;
                    const preferAbove = trigger.getAttribute('data-float-tip-prefer') === 'top';
                    const spaceAbove = rect.top - PAD;
                    const spaceBelow = window.innerHeight - rect.bottom - PAD;

                    const placeAbove = preferAbove
                        ? (spaceAbove >= popH + GAP || (spaceBelow < popH + GAP && spaceAbove >= spaceBelow))
                        : (spaceBelow < popH + GAP && spaceAbove >= spaceBelow);

                    let top = placeAbove ? rect.top - popH - GAP : rect.bottom + GAP;
                    top = Math.min(Math.max(top, PAD), Math.max(PAD, window.innerHeight - popH - PAD));
                    pop.style.top = `${top}px`;
                    setTipHorizontal(trigger, clientX);

                    if (!isSame) {
                        pop.classList.add(placeAbove ? 'origin-bottom' : 'origin-top', placeAbove ? 'translate-y-1' : '-translate-y-1');
                        if (tipRafId) cancelAnimationFrame(tipRafId);
                        tipRafId = requestAnimationFrame(restoreTipVisible);
                    }
                };

                const hideTipNow = () => {
                    clearTipHide();
                    if (tipRafId) cancelAnimationFrame(tipRafId);
                    activeTip = null;
                    pop.classList.remove('opacity-100', 'scale-100', 'translate-y-0');
                    pop.classList.add('opacity-0', 'scale-95', 'hidden');
                };

                const scheduleTipHide = (delay = 150) => {
                    clearTipHide();
                    tipHideTimer = setTimeout(() => {
                        pop.classList.remove('opacity-100', 'scale-100', 'translate-y-0');
                        pop.classList.add('opacity-0', 'scale-95');
                        tipHideTimer = setTimeout(() => {
                            activeTip = null;
                            pop.classList.add('hidden');
                        }, 150);
                    }, delay);
                };

                tipTriggers.forEach((el) => {
                    el.addEventListener('mouseenter', (e) => showTipFor(el, e.clientX));
                    if (el.getAttribute('data-float-tip-follow') === 'x') {
                        el.addEventListener('mousemove', (e) => {
                            if (activeTip === el && !pop.classList.contains('hidden')) {
                                setTipHorizontal(el, e.clientX);
                            }
                        });
                    }
                    el.addEventListener('mouseleave', () => scheduleTipHide(150));
                    el.addEventListener('focusin', () => showTipFor(el));
                    el.addEventListener('focusout', () => scheduleTipHide(150));
                });

                pop.addEventListener('mouseenter', restoreTipVisible);
                pop.addEventListener('mouseleave', () => scheduleTipHide(130));

                window.addEventListener('scroll', (e) => {
                    if (activeTip && e.target !== pop && !pop.contains(e.target)) hideTipNow();
                }, true);
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && activeTip) hideTipNow();
                });
            }

            // Sticky header mulus (compositor-locked) untuk tabel wide tanpa memotong tinggi tabel
            const scrollStickyTables = Array.from(document.querySelectorAll('table[data-sticky-scroll-header]'));
            if (scrollStickyTables.length > 0) {
                const TOP_OFFSET = 56;
                const controllers = [];

                scrollStickyTables.forEach((table) => {
                    const wrapper = table.parentElement;
                    const thead = table.tHead;
                    if (!wrapper || !thead) return;

                    let fixedBar = null;
                    let scroller = null;
                    let cloneTable = null;
                    let cloneHead = null;
                    let needsHScroll = false;
                    let visible = false;
                    let lastTop = null;

                    const ensureClone = () => {
                        if (fixedBar) return;
                        fixedBar = document.createElement('div');
                        fixedBar.className = 'fixed z-30 overflow-hidden bg-[#fafafa] dark:bg-[#141414] border-b border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.03)]';
                        fixedBar.style.display = 'none';
                        fixedBar.style.top = TOP_OFFSET + 'px';

                        scroller = document.createElement('div');
                        scroller.setAttribute('data-sticky-header-scroller', '');
                        scroller.className = 'overflow-x-auto';

                        cloneTable = document.createElement('table');
                        cloneTable.className = 'text-left border-separate border-spacing-0 text-sm';
                        cloneTable.style.tableLayout = 'fixed';

                        cloneHead = thead.cloneNode(true);
                        cloneHead.querySelectorAll('th').forEach((th) => {
                            th.style.top = '0px';
                            if (!th.className.includes('left-0')) {
                                th.style.position = 'static';
                            }
                        });

                        cloneTable.appendChild(cloneHead);
                        scroller.appendChild(cloneTable);
                        fixedBar.appendChild(scroller);
                        document.body.appendChild(fixedBar);

                        wrapper.addEventListener('scroll', () => {
                            if (visible && scroller && scroller.scrollLeft !== wrapper.scrollLeft) {
                                scroller.scrollLeft = wrapper.scrollLeft;
                            }
                        }, { passive: true });
                        scroller.addEventListener('scroll', () => {
                            if (visible && wrapper.scrollLeft !== scroller.scrollLeft) {
                                wrapper.scrollLeft = scroller.scrollLeft;
                            }
                        }, { passive: true });
                    };

                    const hideBar = () => {
                        if (fixedBar && visible) {
                            fixedBar.style.display = 'none';
                            visible = false;
                            lastTop = null;
                        }
                    };

                    const syncVisibility = () => {
                        if (!needsHScroll || !fixedBar) {
                            hideBar();
                            return;
                        }
                        const rect = table.getBoundingClientRect();
                        const headH = thead.offsetHeight;
                        if (rect.top < TOP_OFFSET && rect.bottom > TOP_OFFSET) {
                            const nextTop = rect.bottom < TOP_OFFSET + headH
                                ? Math.round(rect.bottom - headH)
                                : TOP_OFFSET;
                            if (!visible) {
                                const wrapRect = wrapper.getBoundingClientRect();
                                fixedBar.style.left = wrapRect.left + 'px';
                                fixedBar.style.width = wrapRect.width + 'px';
                                fixedBar.style.top = nextTop + 'px';
                                fixedBar.style.display = 'block';
                                scroller.scrollLeft = wrapper.scrollLeft;
                                visible = true;
                                lastTop = nextTop;
                            } else if (lastTop !== nextTop) {
                                fixedBar.style.top = nextTop + 'px';
                                lastTop = nextTop;
                            }
                        } else {
                            hideBar();
                        }
                    };

                    const measure = () => {
                        needsHScroll = table.scrollWidth > wrapper.clientWidth + 1;
                        const nextOverflow = needsHScroll ? 'auto' : 'visible';
                        if (wrapper.style.overflowX !== nextOverflow) {
                            wrapper.style.overflowX = nextOverflow;
                        }
                        table.dataset.nativeSticky = needsHScroll ? 'false' : 'true';
                        if (!needsHScroll) {
                            hideBar();
                            return;
                        }

                        ensureClone();

                        const origThs = thead.querySelectorAll('th');
                        const cloneThs = cloneHead.querySelectorAll('th');
                        const wrapRect = wrapper.getBoundingClientRect();
                        const tableRect = table.getBoundingClientRect();

                        cloneTable.style.width = tableRect.width + 'px';
                        fixedBar.style.left = wrapRect.left + 'px';
                        fixedBar.style.width = wrapRect.width + 'px';

                        origThs.forEach((th, i) => {
                            const cth = cloneThs[i];
                            if (!cth) return;
                            const w = th.getBoundingClientRect().width;
                            cth.style.width = w + 'px';
                            cth.style.minWidth = w + 'px';
                            cth.style.maxWidth = w + 'px';
                            cth.style.boxSizing = 'border-box';
                        });

                        if (visible) {
                            scroller.scrollLeft = wrapper.scrollLeft;
                        }
                        syncVisibility();
                    };

                    if (typeof ResizeObserver !== 'undefined') {
                        const ro = new ResizeObserver(() => measure());
                        ro.observe(wrapper);
                        ro.observe(table);
                    }

                    controllers.push({ measure, syncVisibility });
                    measure();
                });

                let scrollRaf = false;
                const onScroll = () => {
                    if (!scrollRaf) {
                        scrollRaf = true;
                        requestAnimationFrame(() => {
                            scrollRaf = false;
                            controllers.forEach((c) => c.syncVisibility());
                        });
                    }
                };

                window.addEventListener('scroll', onScroll, { passive: true });
                window.addEventListener('resize', () => controllers.forEach((c) => c.measure()), { passive: true });
            }

            // Submit button loading state (supports [data-loading-text] & external [form="..."] buttons)
            const loadingSpinnerSvg = '<svg class="btn-spinner w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>';
            const activeLoadingButtons = [];

            const getFormSubmitButtons = (form) => {
                const inside = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'));
                const external = form.id
                    ? Array.from(document.querySelectorAll(`button[type="submit"][form="${CSS.escape(form.id)}"], input[type="submit"][form="${CSS.escape(form.id)}"]`))
                    : [];
                return Array.from(new Set([...inside, ...external]));
            };

            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!(form instanceof HTMLFormElement)) return;

                const submitter = e.submitter instanceof HTMLElement
                    ? e.submitter
                    : getFormSubmitButtons(form).find((b) => b.hasAttribute('data-loading-text'));

                if (!submitter || !submitter.hasAttribute('data-loading-text')) return;

                if (form.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }
                form.dataset.submitting = '1';

                // Preserve clicked button's name/value (e.g. run_saw=1) before disabling
                if (submitter.getAttribute('name')) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = submitter.getAttribute('name');
                    hidden.value = submitter.getAttribute('value') ?? '';
                    hidden.dataset.submitterMirror = '1';
                    form.appendChild(hidden);
                }

                const buttons = getFormSubmitButtons(form);
                buttons.forEach((btn) => {
                    btn.disabled = true;
                    btn.classList.add('pointer-events-none');
                    if (btn !== submitter) {
                        btn.style.opacity = '0.55';
                    }
                });

                const originalHtml = submitter.innerHTML;
                const width = submitter.getBoundingClientRect().width;
                if (width > 0) submitter.style.minWidth = `${Math.ceil(width)}px`;
                submitter.style.opacity = '0.85';
                submitter.innerHTML = loadingSpinnerSvg;
                const labelSpan = document.createElement('span');
                labelSpan.textContent = submitter.getAttribute('data-loading-text') || 'Memproses...';
                submitter.appendChild(labelSpan);

                activeLoadingButtons.push({ form, submitter, buttons, originalHtml });
            });

            window.addEventListener('pageshow', function () {
                while (activeLoadingButtons.length) {
                    const entry = activeLoadingButtons.pop();
                    entry.form.dataset.submitting = '';
                    entry.form.querySelectorAll('input[data-submitter-mirror="1"]').forEach((el) => el.remove());
                    entry.submitter.innerHTML = entry.originalHtml;
                    entry.submitter.style.minWidth = '';
                    entry.buttons.forEach((btn) => {
                        btn.disabled = false;
                        btn.style.opacity = '';
                        btn.classList.remove('pointer-events-none');
                    });
                }
            });
        });
    </script>
</body>

</html>
