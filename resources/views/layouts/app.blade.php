<!DOCTYPE html>
<html lang="id" class="h-full bg-[#fafafa] dark:bg-[#000000]">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'SI-PENAMI' }} — BPS SPK</title>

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

    <!-- Geist & Geist Mono fonts from Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400;500;600&display=swap"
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

        body {
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 15px;
            letter-spacing: -0.015em;
            color: var(--ink);
            background-color: var(--canvas-soft);
        }

        .font-mono,
        code,
        .font-mono-num {
            font-family: 'Geist Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, monospace;
            letter-spacing: -0.02em;
        }
    </style>
</head>

<body class="min-h-full bg-[#fafafa] dark:bg-[#000000] text-[#171717] dark:text-[#ededed] antialiased">

    <!-- Mobile Top Header Bar (< lg) -->
    <header
        class="lg:hidden sticky top-0 z-40 bg-white dark:bg-[#0a0a0a] border-b border-[#ebebeb] dark:border-[#262626] px-4 h-14 flex items-center justify-between">
        <div class="flex items-center gap-3">
            {{-- <button type="button" id="sidebar-open-btn" class="p-2 rounded-md text-[#4d4d4d] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] transition" aria-label="Open Navigation">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button> --}}
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-[#171717] dark:text-white">
                <svg class="w-4.5 h-4.5 fill-current text-black dark:text-white shrink-0" viewBox="0 0 1155 1000">
                    <path d="m577.3 0 577.4 1000H0z" />
                </svg>
                <span class="text-base font-semibold tracking-tight">SI-PENAMI</span>
            </a>
        </div>

        <div class="flex items-center gap-2">
            <span
                class="text-xs font-mono font-medium text-[#4d4d4d] dark:text-[#a1a1a1] bg-[#f5f5f5] dark:bg-[#141414] px-2.5 py-1 rounded border border-[#ebebeb] dark:border-[#262626]">
                {{ Auth::user()->role }}
            </span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                    class="text-xs text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white p-2"
                    title="Log out">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.75"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                    </svg>
                </button>
            </form>
        </div>
    </header>

    <!-- Mobile Sidebar Drawer Backdrop -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-black/50 backdrop-blur-xs z-40 hidden transition-opacity">
    </div>

    <!-- App Shell Wrapper (Sidebar + Main) -->
    <div class="min-h-screen flex">

        <!-- Sidebar Navigation (Desktop Fixed & Mobile Drawer) -->
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-50 lg:z-30 w-64 bg-white dark:bg-[#0a0a0a] border-r border-[#ebebeb] dark:border-[#262626] flex flex-col justify-between transition-transform duration-200 ease-in-out -translate-x-full lg:translate-x-0 select-none">

            <!-- Sidebar Header & Brand -->
            <div class="shrink-0">
                <div
                    class="h-16 px-5 border-b border-[#ebebeb] dark:border-[#262626] flex items-center justify-between">
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center gap-2.5 text-[#171717] dark:text-white hover:opacity-85 transition">
                        {{-- <svg class="w-5 h-5 fill-current text-black dark:text-white shrink-0" viewBox="0 0 1155 1000">
                            <path d="m577.3 0 577.4 1000H0z" />
                        </svg> --}}
                        <div class="flex flex-col">
                            <span class="text-base font-semibold tracking-tight leading-none">SI-PENAMI</span>
                            {{-- <span class="text-xs font-mono text-[#888888] dark:text-[#707070] leading-tight mt-1">BPS SPK SAW</span> --}}
                        </div>
                    </a>

                    <div class="flex items-center gap-1.5">
                        {{-- <span class="inline-flex items-center gap-1 text-xs font-mono text-[#0070f3] bg-[#d3e5ff]/50 dark:bg-[#0070f3]/20 px-2 py-0.5 rounded border border-[#0070f3]/20 dark:border-[#0070f3]/40">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0070f3]"></span>
                            ROC
                        </span> --}}
                        <!-- Mobile close button -->
                        <button type="button" id="sidebar-close-btn"
                            class="lg:hidden p-1 text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white rounded"
                            aria-label="Close Navigation">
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
                        class="px-2.5 text-xs font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070] mb-2 font-medium">
                        General
                    </div>
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('dashboard') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                        <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                            fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span>Dashboard</span>
                    </a>
                </div>

                @if (Auth::user()->isAdmin())
                    <!-- Group: Management -->
                    <div class="space-y-1">
                        <div
                            class="px-2.5 text-xs font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070] mb-2 font-medium">
                            Management
                        </div>

                        <a href="{{ route('criteria.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('criteria.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                            <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('criteria.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                                fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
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

                        <a href="{{ route('evaluations.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('evaluations.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                            <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('evaluations.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                                fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                            </svg>
                            <span>Penilaian</span>
                        </a>
                    </div>
                @endif

                <!-- Group: Analytics & Outputs -->
                <div class="space-y-1">
                    <div
                        class="px-2.5 text-xs font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070] mb-2 font-medium">
                        Analytics
                    </div>

                    <a href="{{ route('calculations.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('calculations.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                        <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('calculations.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                            fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                        <span>SAW Matrix</span>
                    </a>

                    <a href="{{ route('reports.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition relative {{ request()->routeIs('reports.*') ? 'bg-[#f5f5f5] dark:bg-[#141414] text-[#171717] dark:text-white font-medium before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:bg-[#171717] dark:before:bg-white before:rounded-r' : 'text-[#666666] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414]' }}">
                        <svg class="w-4.5 h-4.5 shrink-0 {{ request()->routeIs('reports.*') ? 'text-[#171717] dark:text-white' : 'text-[#888888] dark:text-[#707070]' }}"
                            fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        <span>Perangkingan Akhir</span>
                    </a>
                </div>
            </div>

            <!-- Sidebar Footer: Theme Switcher, User Card & Logout -->
            <div class="shrink-0 p-3.5 border-t border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a]">

                <!-- Vercel 3-State Theme Switcher (System / Light / Dark) -->
                <div
                    class="mb-2.5 p-0.5 rounded-md bg-[#f5f5f5] dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] flex items-center select-none text-xs">
                    <button type="button" data-theme-btn="system"
                        class="flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition"
                        title="Sync with System Theme">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3" />
                        </svg>
                        <span class="text-xs hidden sm:inline">System</span>
                    </button>
                    <button type="button" data-theme-btn="light"
                        class="flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition"
                        title="Light Theme">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                        <span class="text-xs hidden sm:inline">Light</span>
                    </button>
                    <button type="button" data-theme-btn="dark"
                        class="flex-1 py-1 px-1.5 flex items-center justify-center gap-1.5 rounded text-xs font-medium transition"
                        title="Dark Theme">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                        <span class="text-xs hidden sm:inline">Dark</span>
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
                                class="text-xs font-mono uppercase text-[#888888] dark:text-[#707070] block mt-0.5">{{ Auth::user()->role }}</span>
                        </div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit"
                            class="p-1.5 text-[#888888] dark:text-[#707070] hover:text-[#171717] dark:hover:text-white hover:bg-white dark:hover:bg-[#262626] rounded transition border border-transparent hover:border-[#ebebeb] dark:hover:border-[#333333]"
                            title="Log out">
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
                class="hidden lg:flex sticky top-0 z-20 items-center justify-between h-14 px-8 bg-white/95 dark:bg-[#0a0a0a]/95 backdrop-blur-md border-b border-[#ebebeb] dark:border-[#262626]">
                <div class="flex items-center gap-2.5 text-sm">
                    <span class="text-[#888888] dark:text-[#707070]">SI-PENAMI</span>
                    <span class="text-[#ebebeb] dark:text-[#333333]">/</span>
                    <span class="font-medium text-[#171717] dark:text-[#ededed]">{{ $title ?? 'Workspace' }}</span>
                </div>

                <div class="flex items-center gap-3">
                    <span
                        class="inline-flex items-center gap-1.5 text-xs font-mono text-[#0070f3] bg-[#d3e5ff]/40 dark:bg-[#0070f3]/20 px-2.5 py-1 rounded-full border border-[#0070f3]/20 dark:border-[#0070f3]/40">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0070f3]"></span>
                        ROC + SAW Engine Active
                    </span>
                    <span class="text-xs text-[#888888] dark:text-[#707070] font-mono">BPS SPK</span>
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
                        <span class="font-semibold">Validation error:</span>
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
                        <span class="font-medium text-[#171717] dark:text-[#ededed]">SI-PENAMI</span>
                        <span>— Sistem Informasi Penilaian Kinerja Mitra Statistik</span>
                    </div>
                    <div class="flex items-center gap-4 font-mono text-xs">
                        <span>Badan Pusat Statistik</span>
                        <span>&bull;</span>
                        <span>SAW + ROC</span>
                        <span>&bull;</span>
                        <span>v1.0.0</span>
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
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }

            if (openBtn) openBtn.addEventListener('click', openSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
            if (backdrop) backdrop.addEventListener('click', closeSidebar);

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
        });
    </script>
</body>

</html>
