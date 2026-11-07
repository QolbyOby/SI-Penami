<!DOCTYPE html>
<html lang="id" class="h-full bg-[#fafafa]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in — SI-PENAMI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            letter-spacing: -0.015em;
        }
    </style>
</head>
<body class="h-full flex items-center justify-center p-4 bg-[#fafafa] text-[#171717] antialiased">
    <div class="w-full max-w-[360px] space-y-6">
        <!-- Vercel-style Brand Mark -->
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center">
                <svg class="w-8 h-8 fill-current text-black" viewBox="0 0 1155 1000">
                    <path d="m577.3 0 577.4 1000H0z"/>
                </svg>
            </div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">Sign in to SI-PENAMI</h1>
            <p class="text-xs text-[#888888]">BPS Mitra Performance Evaluation System</p>
        </div>

        <!-- Auth Card -->
        <div class="bg-white rounded-lg p-6 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            @if(session('error'))
            <div class="mb-4 p-2.5 rounded bg-[#f7d4d6]/40 border border-[#ee0000]/20 text-xs text-[#ee0000]">
                {{ session('error') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mb-4 p-2.5 rounded bg-[#f7d4d6]/40 border border-[#ee0000]/20 text-xs text-[#ee0000]">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-medium text-[#4d4d4d] mb-1.5">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', 'admin@bps.go.id') }}" required autofocus
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] text-sm text-[#171717] bg-white placeholder-[#888888] focus:outline-none focus:border-black focus:ring-1 focus:ring-black transition"
                        placeholder="name@bps.go.id">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-medium text-[#4d4d4d]">Password</label>
                    </div>
                    <input type="password" id="password" name="password" value="password" required
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] text-sm text-[#171717] bg-white placeholder-[#888888] focus:outline-none focus:border-black focus:ring-1 focus:ring-black transition"
                        placeholder="••••••••">
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 rounded border-[#ebebeb] text-black focus:ring-black">
                    <label for="remember" class="text-xs text-[#666666] cursor-pointer">Remember me</label>
                </div>

                <button type="submit"
                    class="w-full h-10 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium tracking-tight transition duration-150">
                    Continue
                </button>
            </form>

            <!-- Test Accounts Quick Fill -->
            <div class="mt-6 pt-5 border-t border-[#ebebeb] space-y-2">
                <span class="text-[11px] font-mono uppercase text-[#888888] block text-center">Demo Accounts</span>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" onclick="fillCredential('admin@bps.go.id')"
                        class="p-2 rounded-md border border-[#ebebeb] bg-[#fafafa] hover:bg-[#f5f5f5] text-left transition text-[11px]">
                        <span class="font-medium text-[#171717] block">Admin</span>
                        <span class="text-[#888888] font-mono text-[10px]">admin@bps.go.id</span>
                    </button>
                    <button type="button" onclick="fillCredential('kepala@bps.go.id')"
                        class="p-2 rounded-md border border-[#ebebeb] bg-[#fafafa] hover:bg-[#f5f5f5] text-left transition text-[11px]">
                        <span class="font-medium text-[#171717] block">Kepala BPS</span>
                        <span class="text-[#888888] font-mono text-[10px]">kepala@bps.go.id</span>
                    </button>
                </div>
            </div>
        </div>

        <p class="text-center text-xs text-[#888888] font-mono">
            Badan Pusat Statistik &bull; Metode SAW & ROC
        </p>
    </div>

    <script>
        function fillCredential(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>
