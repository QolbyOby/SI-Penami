<!DOCTYPE html>
<html lang="id" class="h-full bg-[#fafafa] dark:bg-[#000000]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SI-PENAMI</title>

    <!-- Anti-FOUC Blocking Theme Resolution Script -->
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'system';
            const isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (isDark) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 15px;
            letter-spacing: -0.015em;
        }
    </style>
</head>
<body class="relative min-h-full flex items-center justify-center p-4 bg-[#fafafa] dark:bg-[#000000] text-[#171717] dark:text-[#ededed] antialiased">
    <!-- Full-Bleed Blurred Background Image -->
    <div class="fixed inset-0 z-0 overflow-hidden pointer-events-none select-none" aria-hidden="true">
        <img src="{{ asset('img/bg-login.webp') }}" alt=""
            class="w-full h-full object-cover object-center scale-105">
        <div class="absolute inset-0 bg-white/25 dark:bg-black/60"></div>
    </div>

    <div class="relative z-10 w-full max-w-[400px]">
        <!-- Auth Card -->
        <div class="bg-white/92 dark:bg-[#0a0a0a]/90 backdrop-blur-md rounded-xl p-7 border border-[#ebebeb]/90 dark:border-[#262626] shadow-[0_12px_40px_rgba(0,0,0,0.12)] dark:shadow-[0_12px_40px_rgba(0,0,0,0.6)] space-y-6">
            <div class="text-center space-y-1.5">
                <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-white">Masuk ke SI-PENAMI</h1>
                <p class="text-sm text-[#666666] dark:text-[#888888]">Sistem Informasi Penilaian Kinerja Mitra Statistik</p>
            </div>

            @if(session('error'))
            <div class="p-3 rounded bg-[#f7d4d6]/40 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-sm text-[#ee0000]">
                {{ session('error') }}
            </div>
            @endif

            @if($errors->any())
            <div class="p-3 rounded bg-[#f7d4d6]/40 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-sm text-[#ee0000]">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Email</label>
                    <input type="email" id="email" name="email"  required autofocus
                        class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                        placeholder="nama@bps.go.id">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1]">Kata Sandi</label>
                    </div>
                    <input type="password" id="password" name="password"  required
                        class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                        placeholder="••••••••">
                </div>

                <button type="submit"
                    class="w-full h-10 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium tracking-tight transition duration-150">
                    Masuk
                </button>
            </form>

            <p class="text-center text-xs text-[#888888] dark:text-[#707070] font-mono pt-1">
                Badan Pusat Statistik
            </p>
        </div>
    </div>

</body>
</html>
