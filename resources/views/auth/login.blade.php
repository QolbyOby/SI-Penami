<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk ke SI-PENAMI | BPS</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }</style>
</head>
<body class="h-full flex items-center justify-center p-4 sm:p-6 bg-radial from-slate-800 via-slate-900 to-slate-950 text-slate-100 antialiased">
    <div class="w-full max-w-md">
        <!-- Logo & Brand Header -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-tr from-sky-600 via-sky-500 to-emerald-400 items-center justify-center font-black text-3xl text-white shadow-xl shadow-sky-900/50 mb-4 tracking-wider">
                SP
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">SI-PENAMI</h1>
            <p class="text-sm text-slate-400 mt-1 font-medium">Sistem Penilaian Kinerja Mitra Statistik BPS</p>
            <p class="text-xs text-sky-400/90 font-mono mt-0.5">Metode Simple Additive Weighting (SAW) & ROC</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white/95 backdrop-blur-md rounded-3xl p-6 sm:p-8 shadow-2xl border border-white/20 text-slate-800">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-slate-900">Masuk ke Sistem</h2>
                <p class="text-xs text-slate-500 mt-1">Gunakan akun Anda untuk mengakses dashboard evaluasi.</p>
            </div>

            @if(session('error'))
            <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
                {{ session('error') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', 'admin@bps.go.id') }}" required autofocus
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 bg-white placeholder-slate-400 transition"
                        placeholder="nama@bps.go.id">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Kata Sandi</label>
                    </div>
                    <input type="password" id="password" name="password" value="password" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 bg-white placeholder-slate-400 transition"
                        placeholder="••••••••">
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                        <span class="text-xs text-slate-600 font-medium">Ingat Sesi Saya</span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full mt-2 py-3 px-4 rounded-xl bg-gradient-to-r from-sky-600 to-sky-700 hover:from-sky-700 hover:to-sky-800 text-white font-semibold text-sm shadow-md shadow-sky-600/30 transition duration-150 transform active:scale-[0.99]">
                    Masuk Sekarang
                </button>
            </form>

            <!-- Demo Credentials Helper -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider text-center mb-2.5">Akun Demo Pengujian</p>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" onclick="fillCredential('admin@bps.go.id')"
                        class="p-2.5 rounded-xl border border-sky-100 bg-sky-50/60 hover:bg-sky-100/80 text-left transition group">
                        <div class="font-bold text-sky-900 flex items-center justify-between">
                            <span>Admin SPK</span>
                            <span class="text-[10px] text-sky-600 group-hover:translate-x-0.5 transition">→</span>
                        </div>
                        <div class="text-[11px] text-slate-500 truncate">admin@bps.go.id</div>
                    </button>
                    <button type="button" onclick="fillCredential('kepala@bps.go.id')"
                        class="p-2.5 rounded-xl border border-emerald-100 bg-emerald-50/60 hover:bg-emerald-100/80 text-left transition group">
                        <div class="font-bold text-emerald-900 flex items-center justify-between">
                            <span>Kepala BPS</span>
                            <span class="text-[10px] text-emerald-600 group-hover:translate-x-0.5 transition">→</span>
                        </div>
                        <div class="text-[11px] text-slate-500 truncate">kepala@bps.go.id</div>
                    </button>
                </div>
            </div>
        </div>

        <p class="text-center text-xs text-slate-500 mt-6 font-medium">
            &copy; {{ date('Y') }} Badan Pusat Statistik (BPS) &bull; Proyek Akhir SPK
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
