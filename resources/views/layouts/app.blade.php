<!DOCTYPE html>
<html lang="id" class="h-full bg-[#fafafa]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'SI-PENAMI' }} — BPS SPK</title>

    <!-- Geist & Geist Mono fonts from Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">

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
        body {
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            letter-spacing: -0.015em;
            color: #171717;
            background-color: #fafafa;
        }
        .font-mono, code, .font-mono-num {
            font-family: 'Geist Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, monospace;
            letter-spacing: -0.02em;
        }
    </style>
</head>
<body class="min-h-full flex flex-col bg-[#fafafa] text-[#171717] antialiased">

    <!-- Vercel-style Top Navigation Header -->
    <header class="sticky top-0 z-40 bg-white border-b border-[#ebebeb]">
        <!-- Primary Brand / Breadcrumb Row -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <!-- Vercel-style Triangle Mark -->
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-[#171717] hover:opacity-80 transition">
                    <svg class="w-5 h-5 fill-current text-black shrink-0" viewBox="0 0 1155 1000">
                        <path d="m577.3 0 577.4 1000H0z"/>
                    </svg>
                    <span class="text-sm font-semibold tracking-tight">SI-PENAMI</span>
                </a>

                <span class="text-[#ebebeb] font-light">/</span>

                <div class="flex items-center gap-2">
                    <span class="text-xs font-mono font-medium text-[#4d4d4d] bg-[#f5f5f5] px-2 py-0.5 rounded border border-[#ebebeb]">
                        bps-spk-saw
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-mono text-[#0070f3] bg-[#d3e5ff]/50 px-2 py-0.5 rounded-full border border-[#0070f3]/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0070f3]"></span>
                        ROC + SAW
                    </span>
                </div>
            </div>

            <!-- User Menu & Actions -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2 text-xs">
                    <span class="text-[#888888]">Signed in as</span>
                    <span class="font-medium text-[#171717]">{{ Auth::user()->name }}</span>
                    <span class="text-[10px] font-mono uppercase px-1.5 py-0.5 rounded border border-[#ebebeb] bg-[#f5f5f5] text-[#4d4d4d]">
                        {{ Auth::user()->role }}
                    </span>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-[#4d4d4d] hover:text-black px-2.5 py-1 rounded-md border border-[#ebebeb] bg-white hover:bg-[#f5f5f5] transition">
                        Log out
                    </button>
                </form>
            </div>
        </div>

        <!-- Horizontal Tabs Sub-Navigation (Vercel Project Tabs) -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 flex items-center gap-1 overflow-x-auto text-xs font-medium text-[#666666] scrollbar-none">
            <a href="{{ route('dashboard') }}"
                class="py-2.5 px-3 border-b-2 transition whitespace-nowrap {{ request()->routeIs('dashboard') ? 'border-black text-black font-semibold' : 'border-transparent hover:text-black hover:border-[#a1a1a1]' }}">
                Overview
            </a>

            @if(Auth::user()->isAdmin())
            <a href="{{ route('criteria.index') }}"
                class="py-2.5 px-3 border-b-2 transition whitespace-nowrap {{ request()->routeIs('criteria.*') ? 'border-black text-black font-semibold' : 'border-transparent hover:text-black hover:border-[#a1a1a1]' }}">
                Criteria (ROC)
            </a>

            <a href="{{ route('mitras.index') }}"
                class="py-2.5 px-3 border-b-2 transition whitespace-nowrap {{ request()->routeIs('mitras.*') ? 'border-black text-black font-semibold' : 'border-transparent hover:text-black hover:border-[#a1a1a1]' }}">
                Mitras
            </a>

            <a href="{{ route('periods.index') }}"
                class="py-2.5 px-3 border-b-2 transition whitespace-nowrap {{ request()->routeIs('periods.*') && !request()->routeIs('periods.evaluations.*') ? 'border-black text-black font-semibold' : 'border-transparent hover:text-black hover:border-[#a1a1a1]' }}">
                Periods
            </a>

            <a href="{{ route('evaluations.index') }}"
                class="py-2.5 px-3 border-b-2 transition whitespace-nowrap {{ request()->routeIs('evaluations.*') ? 'border-black text-black font-semibold' : 'border-transparent hover:text-black hover:border-[#a1a1a1]' }}">
                Evaluations
            </a>
            @endif

            <a href="{{ route('calculations.index') }}"
                class="py-2.5 px-3 border-b-2 transition whitespace-nowrap {{ request()->routeIs('calculations.*') ? 'border-black text-black font-semibold' : 'border-transparent hover:text-black hover:border-[#a1a1a1]' }}">
                SAW Matrix
            </a>

            <a href="{{ route('reports.index') }}"
                class="py-2.5 px-3 border-b-2 transition whitespace-nowrap {{ request()->routeIs('reports.*') ? 'border-black text-black font-semibold' : 'border-transparent hover:text-black hover:border-[#a1a1a1]' }}">
                Reports & PDF
            </a>
        </div>
    </header>

    <!-- Flash Messages (Clean Vercel Toasts/Banners) -->
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 pt-4">
        @if(session('success'))
        <div class="flex items-center justify-between p-3 rounded-md bg-white border border-[#ebebeb] text-xs shadow-xs text-[#171717]">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#0070f3]"></span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-[#888888] hover:text-black">✕</button>
        </div>
        @endif

        @if(session('error'))
        <div class="flex items-center justify-between p-3 rounded-md bg-[#f7d4d6]/30 border border-[#ee0000]/20 text-xs text-[#ee0000]">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#ee0000]"></span>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-[#ee0000] hover:opacity-80">✕</button>
        </div>
        @endif

        @if($errors->any())
        <div class="p-3 rounded-md bg-[#f7d4d6]/30 border border-[#ee0000]/20 text-xs text-[#ee0000] space-y-1">
            <span class="font-semibold">Validation error:</span>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>

    <!-- Main Workspace Container -->
    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 py-6 flex-1">
        @yield('content')
    </main>

    <!-- Minimalist Footer -->
    <footer class="border-t border-[#ebebeb] bg-white py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#888888]">
            <div class="flex items-center gap-2">
                <span class="font-medium text-[#171717]">SI-PENAMI</span>
                <span>— Badan Pusat Statistik</span>
            </div>
            <div class="flex items-center gap-4 font-mono text-[11px]">
                <span>SAW Algorithm</span>
                <span>&bull;</span>
                <span>Rank Order Centroid (ROC)</span>
                <span>&bull;</span>
                <span>v1.0.0</span>
            </div>
        </div>
    </footer>
</body>
</html>
