<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Resmi Penilaian Kinerja Mitra BPS — {{ $period->name }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body { font-family: 'Geist', -apple-system, sans-serif; color: #171717; }
        .font-mono { font-family: 'Geist Mono', monospace; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .print-page { box-shadow: none !important; border: none !important; max-width: 100% !important; margin: 0 !important; padding: 1.5cm !important; }
        }
    </style>
</head>
<body class="bg-[#fafafa] min-h-screen py-8 px-4 antialiased">

    <!-- Floating Action Toolbar (Hidden in Print) -->
    <div class="no-print max-w-4xl mx-auto mb-6 flex items-center justify-between bg-white p-3 rounded-lg shadow-xs border border-[#ebebeb]">
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.index') }}" class="h-8 px-3 rounded-md border border-[#ebebeb] text-xs font-medium text-[#4d4d4d] hover:bg-[#fafafa] flex items-center transition">
                &larr; Back to Dashboard
            </a>
            <span class="text-xs text-[#888888] font-mono">Official PDF Printout Preview</span>
        </div>
        <button type="button" onclick="window.print()" class="h-8 px-4 rounded-md bg-black hover:bg-neutral-800 text-white font-medium text-xs transition">
            Print Document (PDF)
        </button>
    </div>

    <!-- Official Paper Document -->
    <div class="print-page max-w-4xl mx-auto bg-white p-10 rounded-lg shadow-[0_1px_3px_rgba(0,0,0,0.05)] border border-[#ebebeb]">
        <!-- BPS Official Letterhead -->
        <div class="text-center pb-4 border-b-2 border-black">
            <h2 class="text-base font-bold uppercase tracking-wider text-black">BADAN PUSAT STATISTIK</h2>
            <p class="text-xs text-[#4d4d4d] mt-0.5">SISTEM INFORMASI PENILAIAN KINERJA MITRA STATISTIK (SI-PENAMI)</p>
            <p class="text-[11px] text-[#888888] font-mono mt-0.5">Jl. dr. Sutomo No. 6-8, Jakarta 10710 &bull; bps.go.id</p>
        </div>

        <!-- Document Title -->
        <div class="text-center my-6">
            <h3 class="text-sm font-bold uppercase tracking-wider text-black underline underline-offset-4">
                LAPORAN PENETAPAN HASIL EVALUASI &amp; PERANGKINGAN MITRA
            </h3>
            <p class="text-xs text-[#4d4d4d] mt-1.5">
                Kegiatan: <span class="font-medium text-black">{{ $period->survey_name ?? 'Evaluasi Umum' }}</span> &bull; Periode: <span class="font-medium text-black">{{ $period->name }}</span>
            </p>
            <p class="text-[11px] text-[#888888] font-mono mt-0.5">Metode SPK: Simple Additive Weighting (SAW) &amp; Rank Order Centroid (ROC)</p>
        </div>

        <!-- Criteria Snapshot -->
        <div class="mb-5 p-3 rounded-md border border-[#ebebeb] bg-[#fafafa] text-xs">
            <span class="font-mono text-[10px] uppercase text-[#888888] block mb-1.5">Kriteria &amp; Bobot ROC yang Digunakan:</span>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($criteria as $c)
                @php
                    $cName = is_array($c) ? $c['name'] : $c->name;
                    $cPercent = is_array($c) ? $c['weight_percentage'] : $c->weight_percentage;
                    $cAttr = is_array($c) ? $c['attribute'] : $c->attribute;
                @endphp
                <div class="p-2 rounded border border-[#ebebeb] bg-white">
                    <span class="font-medium text-[#171717] block truncate">{{ $cName }}</span>
                    <span class="text-[10px] font-mono text-[#888888]">{{ $cPercent }} ({{ $cAttr === 'benefit' ? 'Tinggi' : 'Rendah' }})</span>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Official Ranked Table -->
        <div class="mb-8">
            <table class="w-full text-left border-collapse border border-[#ebebeb] text-xs">
                <thead>
                    <tr class="bg-[#fafafa] text-[#171717] font-semibold font-mono text-[11px]">
                        <th class="border border-[#ebebeb] py-2 px-3 w-14 text-center">Rank</th>
                        <th class="border border-[#ebebeb] py-2 px-3 w-36">NIK</th>
                        <th class="border border-[#ebebeb] py-2 px-3 font-sans">Nama Lengkap Mitra</th>
                        <th class="border border-[#ebebeb] py-2 px-3 font-sans">Wilayah Tugas</th>
                        <th class="border border-[#ebebeb] py-2 px-3 text-right w-28">Nilai V</th>
                        <th class="border border-[#ebebeb] py-2 px-3 text-center w-36 font-sans">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @forelse($sawResults as $res)
                    <tr>
                        <td class="border border-[#ebebeb] py-2 px-3 text-center font-mono font-medium text-[#171717]">
                            #{{ $res->rank }}
                        </td>
                        <td class="border border-[#ebebeb] py-2 px-3 font-mono text-[#666666]">
                            {{ $res->mitra->nik }}
                        </td>
                        <td class="border border-[#ebebeb] py-2 px-3 font-medium text-[#171717]">
                            {{ $res->mitra->name }}
                        </td>
                        <td class="border border-[#ebebeb] py-2 px-3 text-[#4d4d4d]">
                            {{ $res->mitra->district }}
                        </td>
                        <td class="border border-[#ebebeb] py-2 px-3 text-right font-mono font-medium text-[#171717]">
                            {{ number_format((float) $res->final_score, 3) }}
                        </td>
                        <td class="border border-[#ebebeb] py-2 px-3 text-center text-[#4d4d4d] text-[11px]">
                            {{ $res->recommendation }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="border border-[#ebebeb] py-6 text-center text-[#888888]">
                            Belum ada hasil kalkulasi untuk periode ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Official Signature Block -->
        <div class="flex justify-between items-end pt-6 text-xs text-[#4d4d4d]">
            <div class="max-w-xs text-[11px] text-[#888888] leading-relaxed">
                Penetapan nilai preferensi dihitung secara terotomatisasi menggunakan algoritma SAW yang objektif berbasis data kinerja lapangan.
            </div>

            <div class="text-center w-64">
                <p>{{ date('d F Y') }}</p>
                <p class="font-medium text-[#171717] mt-1">Kepala Badan Pusat Statistik</p>

                <!-- Signature Space -->
                <div class="h-20 flex items-center justify-center text-[#888888] text-[10px] font-mono">
                    ( Tanda Tangan &amp; Cap Resmi )
                </div>

                <p class="font-bold text-[#171717] underline decoration-1">Dr. H. Bambang Widjanarko, M.Si.</p>
                <p class="text-[11px] font-mono text-[#888888]">NIP. 19750815 199803 1 002</p>
            </div>
        </div>
    </div>
</body>
</html>
