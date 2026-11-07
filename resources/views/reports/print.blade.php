<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Resmi Penilaian Kinerja Mitra BPS - {{ $period->name }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #1e293b; }
        .font-mono-num { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .print-page { box-shadow: none !important; border: none !important; max-width: 100% !important; margin: 0 !important; padding: 1.5cm !important; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 antialiased">

    <!-- Floating Action Toolbar (Hidden in Print) -->
    <div class="no-print max-w-4xl mx-auto mb-6 flex items-center justify-between bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                ← Kembali
            </a>
            <span class="text-xs text-slate-500">Pratinjau Dokumen Cetak / PDF Resmi Kepala BPS</span>
        </div>
        <button type="button" onclick="window.print()" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-sm transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>

    <!-- Official Paper Document Container -->
    <div class="print-page max-w-4xl mx-auto bg-white p-8 sm:p-12 rounded-3xl shadow-lg border border-slate-200">
        <!-- BPS Official Letterhead (Kop Surat Resmi) -->
        <div class="text-center pb-4 border-b-4 border-double border-slate-800">
            <div class="flex items-center justify-center gap-4 mb-2">
                <div class="w-12 h-12 rounded-xl bg-slate-900 text-white flex items-center justify-center font-black text-xl">
                    BPS
                </div>
                <div class="text-left">
                    <h2 class="text-xl font-extrabold uppercase tracking-wider text-slate-900 leading-tight">BADAN PUSAT STATISTIK</h2>
                    <p class="text-xs text-slate-600 font-medium">SISTEM INFORMASI PENILAIAN KINERJA MITRA STATISTIK (SI-PENAMI)</p>
                    <p class="text-[11px] text-slate-400">Jl. dr. Sutomo No. 6-8, Jakarta 10710 &bull; Telp (021) 3841195 &bull; bps.go.id</p>
                </div>
            </div>
        </div>

        <!-- Document Title -->
        <div class="text-center my-6">
            <h3 class="text-base sm:text-lg font-extrabold uppercase tracking-wide text-slate-900 underline decoration-2 underline-offset-4">
                LAPORAN PENETAPAN HASIL EVALUASI & REKOMENDASI KINERJA MITRA
            </h3>
            <p class="text-xs text-slate-600 mt-1.5 font-medium">
                Kegiatan: <span class="font-bold text-slate-800">{{ $period->survey_name ?? 'Evaluasi Umum Kinerja Mitra' }}</span> &bull; Periode: <span class="font-bold text-slate-800">{{ $period->name }}</span>
            </p>
            <p class="text-[11px] text-slate-400 font-mono mt-0.5">Metode SPK: Simple Additive Weighting (SAW) & Rank Order Centroid (ROC)</p>
        </div>

        <!-- Criteria Snapshot Summary -->
        <div class="mb-6 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
            <h4 class="font-bold text-slate-800 mb-2 uppercase tracking-wider text-[11px]">Kriteria Penilaian & Bobot ROC yang Digunakan:</h4>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($criteria as $c)
                @php
                    $cName = is_array($c) ? $c['name'] : $c->name;
                    $cPercent = is_array($c) ? $c['weight_percentage'] : $c->weight_percentage;
                    $cAttr = is_array($c) ? $c['attribute'] : $c->attribute;
                @endphp
                <div class="p-2 rounded-lg bg-white border border-slate-200">
                    <div class="font-semibold text-slate-900 truncate">{{ $cName }}</div>
                    <div class="text-[10px] text-slate-500 font-mono mt-0.5">
                        Bobot: <strong>{{ $cPercent }}</strong> ({{ $cAttr === 'benefit' ? 'Tinggi=Baik' : 'Rendah=Baik' }})
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Official Ranked Table -->
        <div class="mb-8">
            <table class="w-full text-left border-collapse border border-slate-300 text-xs">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 font-bold uppercase tracking-wider">
                        <th class="border border-slate-300 py-2 px-2.5 w-14 text-center">Rank</th>
                        <th class="border border-slate-300 py-2 px-2.5 w-32">NIK</th>
                        <th class="border border-slate-300 py-2 px-2.5">Nama Lengkap Mitra</th>
                        <th class="border border-slate-300 py-2 px-2.5">Wilayah Tugas</th>
                        <th class="border border-slate-300 py-2 px-2.5 text-right w-28">Nilai Akhir (V)</th>
                        <th class="border border-slate-300 py-2 px-2.5 text-center w-36">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sawResults as $res)
                    <tr class="{{ $res->rank <= 3 ? 'bg-slate-50 font-medium' : '' }}">
                        <td class="border border-slate-300 py-2 px-2.5 text-center font-bold font-mono">
                            #{{ $res->rank }}
                        </td>
                        <td class="border border-slate-300 py-2 px-2.5 font-mono text-slate-600">
                            {{ $res->mitra->nik }}
                        </td>
                        <td class="border border-slate-300 py-2 px-2.5 font-bold text-slate-900">
                            {{ $res->mitra->name }}
                        </td>
                        <td class="border border-slate-300 py-2 px-2.5 text-slate-700">
                            {{ $res->mitra->district }}
                        </td>
                        <td class="border border-slate-300 py-2 px-2.5 text-right font-bold font-mono-num text-slate-900">
                            {{ number_format((float) $res->final_score, 3, ',', '.') }}
                        </td>
                        <td class="border border-slate-300 py-2 px-2.5 text-center font-semibold {{ $res->recommendation === 'Sangat Direkomendasikan' ? 'text-emerald-800' : ($res->recommendation === 'Direkomendasikan' ? 'text-sky-800' : 'text-amber-800') }}">
                            {{ $res->recommendation }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 py-8 text-center text-slate-400">
                            Belum ada hasil kalkulasi untuk periode ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Official Signature Block for Kepala BPS -->
        <div class="flex justify-between items-end pt-6 text-xs text-slate-700">
            <div class="max-w-xs">
                <p class="font-bold text-slate-900">Catatan Pengesahan:</p>
                <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                    Hasil penilaian ini telah diverifikasi melalui algoritma multikriteria SAW secara otomatis dan bersifat objektif untuk dasar penugasan survei BPS.
                </p>
            </div>

            <div class="text-center w-64">
                <p>{{ date('d F Y') }}</p>
                <p class="font-bold text-slate-900 mt-1">Mengetahui,</p>
                <p class="font-semibold text-slate-800">Kepala Badan Pusat Statistik</p>

                <!-- Signature Space -->
                <div class="h-20 flex items-center justify-center text-slate-300 italic text-[11px]">
                    ( Tanda Tangan & Cap Resmi )
                </div>

                <p class="font-bold text-slate-900 underline decoration-1">Dr. H. Bambang Widjanarko, M.Si.</p>
                <p class="text-[11px] text-slate-500 font-mono">NIP. 19750815 199803 1 002</p>
            </div>
        </div>
    </div>
</body>
</html>
