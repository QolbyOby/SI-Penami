@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header & Period Switcher -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Transparansi Tahapan Perhitungan SAW</h1>
            <p class="text-sm text-slate-500 mt-1">
                Rincian pembuktian matematis langkah demi langkah dari Matriks Keputusan (X), Normalisasi (R), hingga Preferensi Akhir (V).
            </p>
        </div>

        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('calculations.index') }}" class="flex items-center gap-2">
                <select name="period_id" onchange="this.form.submit()"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-900 bg-white shadow-xs focus:ring-2 focus:ring-sky-500">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $p->id == $period->id ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <form action="{{ route('calculations.process', $period) }}" method="POST">
                @csrf
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm shadow-sky-600/30 flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Hitung Ulang SAW</span>
                </button>
            </form>
        </div>
    </div>

    @if($sawResults->isEmpty())
    <!-- Empty Calculation Notice -->
    <div class="p-12 text-center bg-white rounded-3xl border border-slate-200/80 shadow-xs">
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4 text-2xl font-black">
            !
        </div>
        <h3 class="text-lg font-bold text-slate-900">Perhitungan Belum Dijalankan</h3>
        <p class="text-sm text-slate-500 max-w-md mx-auto mt-1">
            Data nilai mitra pada periode ini belum dikalkulasi. Pastikan nilai sudah diisi lengkap, lalu klik tombol di bawah untuk menjalankan engine SAW.
        </p>
        <div class="mt-6 flex items-center justify-center gap-3">
            <a href="{{ route('evaluations.index', ['period_id' => $period->id]) }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                Periksa Formulir Nilai
            </a>
            <form action="{{ route('calculations.process', $period) }}" method="POST">
                @csrf
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm transition">
                    Jalankan Perhitungan SAW Sekarang
                </button>
            </form>
        </div>
    </div>
    @else

    <!-- Tahap 0: Tabel Bobot ROC -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-800 font-bold text-xs flex items-center justify-center">0</span>
            <div>
                <h3 class="font-bold text-base text-slate-900">Pembobotan Kriteria dengan Metode ROC (Rank Order Centroid)</h3>
                <p class="text-xs text-slate-500">Bobot dihitung secara objektif berdasarkan tingkat prioritas kriteria aktif.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-slate-700 font-bold">
                        <th class="py-2.5 px-3 w-24 text-center">Urutan Prioritas</th>
                        <th class="py-2.5 px-3">Nama Kriteria</th>
                        <th class="py-2.5 px-3">Arah Penilaian</th>
                        <th class="py-2.5 px-3 text-right">Nilai Bobot Desimal</th>
                        <th class="py-2.5 px-3 text-right">Persentase Bobot (Wj)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($criteria as $c)
                    @php
                        $cName = is_array($c) ? $c['name'] : $c->name;
                        $cRank = is_array($c) ? $c['priority_rank'] : $c->priority_rank;
                        $cAttr = is_array($c) ? $c['attribute'] : $c->attribute;
                        $cWeight = is_array($c) ? $c['weight'] : $c->weight;
                        $cPercent = is_array($c) ? $c['weight_percentage'] : $c->weight_percentage;
                    @endphp
                    <tr>
                        <td class="py-2.5 px-3 text-center font-bold text-sky-800 font-mono">#{{ $cRank }}</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $cName }}</td>
                        <td class="py-2.5 px-3">
                            @if($cAttr === 'benefit')
                                <span class="text-emerald-700 font-semibold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                    🟢 Semakin Tinggi Semakin Baik
                                </span>
                            @else
                                <span class="text-amber-700 font-semibold bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                                    🟠 Semakin Rendah Semakin Baik
                                </span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono font-medium text-slate-700">{{ number_format($cWeight, 4) }}</td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">{{ $cPercent }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tahap 1: Matriks Keputusan (X) -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-800 font-bold text-xs flex items-center justify-center">1</span>
            <div>
                <h3 class="font-bold text-base text-slate-900">Tahap 1: Pembentukan Matriks Keputusan (X)</h3>
                <p class="text-xs text-slate-500">Nilai kinerja asli tiap alternatif mitra pada masing-masing kriteria.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-slate-700 font-bold">
                        <th class="py-2.5 px-3 w-12 text-center">No</th>
                        <th class="py-2.5 px-3 min-w-[180px]">Nama Mitra</th>
                        @foreach($criteria as $c)
                            <th class="py-2.5 px-3 text-center border-l border-slate-200">
                                {{ is_array($c) ? $c['name'] : $c->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($sawResults as $index => $res)
                    <tr class="hover:bg-slate-50">
                        <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ $index + 1 }}</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $res->mitra->name }}</td>
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $score = $evaluations[$res->mitra_id][$cid]->score ?? '-';
                            @endphp
                            <td class="py-2.5 px-3 text-center font-mono font-medium text-slate-800 border-l border-slate-100">
                                {{ $score }}
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-emerald-50/80 font-bold border-t-2 border-emerald-200 text-emerald-900">
                        <td colspan="2" class="py-2.5 px-3 text-right uppercase tracking-wider">Nilai Maksimum (Max Xj):</td>
                        @foreach($criteria as $c)
                            @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                            <td class="py-2.5 px-3 text-center font-mono border-l border-emerald-100">
                                {{ $maxPerCriterion[$cid] ?? '-' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr class="bg-amber-50/80 font-bold border-t border-amber-200 text-amber-900">
                        <td colspan="2" class="py-2.5 px-3 text-right uppercase tracking-wider">Nilai Minimum (Min Xj):</td>
                        @foreach($criteria as $c)
                            @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                            <td class="py-2.5 px-3 text-center font-mono border-l border-amber-100">
                                {{ $minPerCriterion[$cid] ?? '-' }}
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Tahap 2: Matriks Normalisasi (R) -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-800 font-bold text-xs flex items-center justify-center">2</span>
            <div>
                <h3 class="font-bold text-base text-slate-900">Tahap 2: Matriks Normalisasi (R)</h3>
                <p class="text-xs text-slate-500">
                    Benefit = Xij / Max(Xj) &bull; Cost = Min(Xj) / Xij. Seluruh nilai dibulatkan akurat <strong>3 angka di belakang koma</strong>.
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-slate-700 font-bold">
                        <th class="py-2.5 px-3 w-12 text-center">No</th>
                        <th class="py-2.5 px-3 min-w-[180px]">Nama Mitra</th>
                        @foreach($criteria as $c)
                            <th class="py-2.5 px-3 text-center border-l border-slate-200">
                                {{ is_array($c) ? $c['name'] : $c->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($sawResults as $index => $res)
                    @php $norms = $res->normalized_scores ?? []; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ $index + 1 }}</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $res->mitra->name }}</td>
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $normVal = isset($norms[$cid]) ? number_format((float) $norms[$cid], 3, ',', '.') : '-';
                            @endphp
                            <td class="py-2.5 px-3 text-center font-mono font-semibold text-sky-900 border-l border-slate-100">
                                {{ $normVal }}
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tahap 3: Perhitungan Nilai Preferensi (V) & Ranking Akhir -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-800 font-bold text-xs flex items-center justify-center">3</span>
            <div>
                <h3 class="font-bold text-base text-slate-900">Tahap 3: Perhitungan Nilai Preferensi (V) & Perangkingan</h3>
                <p class="text-xs text-slate-500">Perkalian nilai normalisasi dengan bobot kriteria: V_i = ∑ (R_ij × W_j).</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-slate-700 font-bold">
                        <th class="py-3 px-3 w-16 text-center">Peringkat</th>
                        <th class="py-3 px-3 min-w-[180px]">Nama Mitra</th>
                        <th class="py-3 px-3">Wilayah Tugas</th>
                        @foreach($criteria as $c)
                            <th class="py-3 px-3 text-center border-l border-slate-200">
                                {{ is_array($c) ? $c['name'] : $c->name }} (R×W)
                            </th>
                        @endforeach
                        <th class="py-3 px-3 text-right bg-sky-50/60 font-bold text-sky-950">Nilai Akhir (V)</th>
                        <th class="py-3 px-3 text-center">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($sawResults as $res)
                    @php $weighted = $res->weighted_scores ?? []; @endphp
                    <tr class="hover:bg-slate-50 {{ $res->rank <= 3 ? 'bg-amber-50/20' : '' }}">
                        <td class="py-3 px-3 text-center">
                            @if($res->rank === 1)
                                <span class="w-7 h-7 rounded-full bg-amber-400 text-white font-black text-xs inline-flex items-center justify-center shadow-xs">🥇</span>
                            @elseif($res->rank === 2)
                                <span class="w-7 h-7 rounded-full bg-slate-300 text-slate-800 font-black text-xs inline-flex items-center justify-center shadow-xs">🥈</span>
                            @elseif($res->rank === 3)
                                <span class="w-7 h-7 rounded-full bg-amber-600 text-white font-black text-xs inline-flex items-center justify-center shadow-xs">🥉</span>
                            @else
                                <span class="font-mono font-bold text-slate-600">#{{ $res->rank }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <span class="font-bold text-slate-900">{{ $res->mitra->name }}</span>
                            <span class="block text-[11px] font-mono text-slate-400">{{ $res->mitra->nik }}</span>
                        </td>
                        <td class="py-3 px-3 text-slate-600 font-medium">
                            {{ $res->mitra->district }}
                        </td>

                        <!-- Weighted Scores per Criterion -->
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $wVal = isset($weighted[$cid]) ? number_format((float) $weighted[$cid], 3, ',', '.') : '-';
                            @endphp
                            <td class="py-3 px-3 text-center font-mono text-slate-600 border-l border-slate-100">
                                {{ $wVal }}
                            </td>
                        @endforeach

                        <!-- Final V Score -->
                        <td class="py-3 px-3 text-right bg-sky-50/40">
                            <span class="text-sm font-black font-mono-num text-sky-900">
                                {{ number_format((float) $res->final_score, 3, ',', '.') }}
                            </span>
                        </td>

                        <!-- Recommendation Badge -->
                        <td class="py-3 px-3 text-center">
                            @if($res->recommendation === 'Sangat Direkomendasikan')
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                    Sangat Direkomendasikan
                                </span>
                            @elseif($res->recommendation === 'Direkomendasikan')
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800">
                                    Direkomendasikan
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                    Perlu Evaluasi
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
