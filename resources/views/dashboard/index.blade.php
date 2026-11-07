@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Welcome Hero Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-sky-950 to-slate-900 p-6 sm:p-8 text-white shadow-md border border-slate-800">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-500/20 text-sky-300 text-xs font-semibold border border-sky-500/30 mb-3">
                    🏢 Badan Pusat Statistik (BPS) &bull; Sistem Penunjang Keputusan
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                    Sistem Penilaian Kinerja Mitra Statistik (SI-PENAMI)
                </h1>
                <p class="text-slate-300 text-sm mt-2 max-w-2xl leading-relaxed">
                    Evaluasi objektif kinerja mitra sensus dan survei menggunakan metode pembobotan <strong>Rank Order Centroid (ROC)</strong> dan engine multikriteria <strong>Simple Additive Weighting (SAW)</strong>.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                @if(Auth::user()->isAdmin())
                <a href="{{ route('evaluations.index') }}" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-semibold text-xs shadow-md transition text-center">
                    + Input Nilai Mitra
                </a>
                @endif
                <a href="{{ route('reports.index') }}" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-xs border border-white/20 transition text-center">
                    Lihat Perangkingan
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Mitra -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-xl shrink-0">
                👥
            </div>
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Mitra Aktif</span>
                <div class="text-2xl font-black text-slate-900 mt-0.5 font-mono-num">{{ $totalMitra }}</div>
                <span class="text-[11px] text-slate-500">Kandidat Evaluasi</span>
            </div>
        </div>

        <!-- 2. Total Kriteria -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-xl shrink-0">
                📋
            </div>
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kriteria Aktif</span>
                <div class="text-2xl font-black text-slate-900 mt-0.5 font-mono-num">{{ $totalCriteria }}</div>
                <span class="text-[11px] text-slate-500">Indikator Penilaian</span>
            </div>
        </div>

        <!-- 3. Status Bobot ROC -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xl shrink-0">
                ⚖️
            </div>
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bobot ROC</span>
                <div class="text-2xl font-black text-slate-900 mt-0.5 font-mono-num">
                    {{ number_format($totalWeight * 100, 1, ',', '.') }}%
                </div>
                <span class="text-[11px] text-emerald-600 font-semibold">Otomatis Terjamin 100%</span>
            </div>
        </div>

        <!-- 4. Periode Aktif -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-xl shrink-0">
                📅
            </div>
            <div class="min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Periode Berjalan</span>
                <div class="text-sm font-bold text-slate-900 mt-0.5 truncate">
                    {{ $activePeriod ? $activePeriod->name : 'Belum Ada' }}
                </div>
                <span class="text-[11px] text-slate-500 truncate block">
                    {{ $activePeriod ? $activePeriod->survey_name : 'Silakan Buat Periode' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Top 3 Mitra Terbaik (Podium) & Ringkasan Rekomendasi -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Top 3 Podium Cards -->
        <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Top 3 Mitra Terbaik</h2>
                    <p class="text-xs text-slate-500">Berdasarkan perolehan nilai preferensi SAW tertinggi periode ini.</p>
                </div>
                <a href="{{ route('reports.index') }}" class="text-xs text-sky-600 hover:underline font-semibold">
                    Lihat Semua Peringkat →
                </a>
            </div>

            @if($topMitras->isEmpty())
                <div class="py-12 text-center text-slate-400">
                    <p class="text-sm font-medium text-slate-600">Belum ada hasil perangkingan untuk periode ini.</p>
                    <p class="text-xs text-slate-400 mt-1">Jalankan perhitungan SAW setelah mengisi seluruh nilai mitra.</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    @foreach($topMitras as $top)
                    <div class="relative rounded-2xl p-4 border transition text-center flex flex-col justify-between {{ $top->rank === 1 ? 'bg-gradient-to-b from-amber-50/80 to-white border-amber-300 shadow-sm' : ($top->rank === 2 ? 'bg-gradient-to-b from-slate-50 to-white border-slate-300' : 'bg-gradient-to-b from-orange-50/50 to-white border-orange-200') }}">
                        <!-- Crown / Medal Badge -->
                        <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                            @if($top->rank === 1)
                                <span class="px-3 py-0.5 rounded-full bg-amber-400 text-amber-950 font-black text-xs shadow-xs">
                                    🥇 Peringkat 1
                                </span>
                            @elseif($top->rank === 2)
                                <span class="px-3 py-0.5 rounded-full bg-slate-300 text-slate-800 font-bold text-xs shadow-xs">
                                    🥈 Peringkat 2
                                </span>
                            @else
                                <span class="px-3 py-0.5 rounded-full bg-amber-600 text-white font-bold text-xs shadow-xs">
                                    🥉 Peringkat 3
                                </span>
                            @endif
                        </div>

                        <div class="pt-4">
                            <div class="w-14 h-14 rounded-full mx-auto flex items-center justify-center font-bold text-lg text-white mb-2 shadow-xs {{ $top->rank === 1 ? 'bg-gradient-to-tr from-amber-500 to-yellow-400' : ($top->rank === 2 ? 'bg-gradient-to-tr from-slate-600 to-slate-400' : 'bg-gradient-to-tr from-amber-700 to-amber-500') }}">
                                {{ strtoupper(substr($top->mitra->name, 0, 1)) }}
                            </div>
                            <h3 class="font-bold text-slate-900 text-sm truncate">{{ $top->mitra->name }}</h3>
                            <p class="text-[11px] text-slate-500 font-mono">{{ $top->mitra->nik }}</p>
                            <p class="text-xs text-slate-600 mt-1 font-medium">{{ $top->mitra->district }}</p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100">
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Nilai Preferensi (V)</span>
                            <div class="text-2xl font-black text-slate-900 font-mono-num">
                                {{ number_format((float) $top->final_score, 3, ',', '.') }}
                            </div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                {{ $top->recommendation }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Rekomendasi Kinerja Distribution Card -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between space-y-4">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h2 class="text-lg font-bold text-slate-900">Distribusi Kelayakan</h2>
                    <span class="text-xs font-mono text-slate-500">{{ $totalCalculated }} Mitra</span>
                </div>
                <p class="text-xs text-slate-500 mt-2">Kategori rekomendasi mitra berdasarkan skor preferensi akhir.</p>

                <div class="mt-5 space-y-3">
                    <!-- Sangat Direkomendasikan -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-emerald-700">Sangat Direkomendasikan (≥ 0,800)</span>
                            <span class="font-mono text-slate-900">{{ $recommendationCounts['sangat_baik'] }}</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['sangat_baik'] / $totalCalculated * 100) : 0 }}%"></div>
                        </div>
                    </div>

                    <!-- Direkomendasikan -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-sky-700">Direkomendasikan (0,650 - 0,799)</span>
                            <span class="font-mono text-slate-900">{{ $recommendationCounts['baik'] }}</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-sky-500 rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['baik'] / $totalCalculated * 100) : 0 }}%"></div>
                        </div>
                    </div>

                    <!-- Perlu Evaluasi -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-amber-700">Perlu Evaluasi (< 0,650)</span>
                            <span class="font-mono text-slate-900">{{ $recommendationCounts['evaluasi'] }}</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-amber-500 rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['evaluasi'] / $totalCalculated * 100) : 0 }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                <span class="font-bold text-slate-800">Catatan Kebijakan BPS:</span>
                Mitra dengan kategori <em>Sangat Direkomendasikan</em> diprioritaskan untuk penugasan kegiatan sensus/survei strategis berikutnya.
            </div>
        </div>
    </div>
</div>
@endsection
