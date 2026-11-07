@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header & Period Switcher -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Formulir Penilaian Mitra Dinamis</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kolom penilaian otomatis menyesuaikan dengan jumlah dan nama kriteria yang aktif di sistem.
            </p>
        </div>

        <!-- Period Selector -->
        <div class="flex items-center gap-3">
            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Periode:</span>
            <form method="GET" action="{{ route('evaluations.index') }}" class="flex items-center gap-2">
                <select name="period_id" onchange="this.form.submit()"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-900 bg-white shadow-xs focus:ring-2 focus:ring-sky-500">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $p->id == $period->id ? 'selected' : '' }}>
                            {{ $p->name }} {{ $p->status === 'open' ? '(Aktif)' : '(Ditutup)' }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <!-- Progress & Action Bar -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold shrink-0">
                📊
            </div>
            <div>
                <div class="text-xs font-semibold text-slate-500">Kelengkapan Data Penilaian</div>
                <div class="text-sm font-bold text-slate-900">
                    {{ $mitraWithCompleteScores }} dari {{ $totalMitras }} Mitra memiliki nilai lengkap
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Download Template Button -->
            <a href="{{ route('evaluations.template', $period) }}"
                class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition">
                <span>📥 Unduh Template CSV</span>
            </a>

            <!-- Import CSV Button -->
            <button type="button" onclick="document.getElementById('import-eval-modal').classList.remove('hidden')"
                class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition">
                <span>📤 Import Nilai CSV</span>
            </button>

            <!-- Calculate Button -->
            <form action="{{ route('calculations.process', $period) }}" method="POST">
                @csrf
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Hitung Perangkingan SAW</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Scoring Form & Matrix Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <form action="{{ route('evaluations.store-bulk') }}" method="POST" id="eval-form">
            @csrf
            <input type="hidden" name="evaluation_period_id" value="{{ $period->id }}">

            <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/60">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Matriks Input Nilai (Matriks X)</h3>
                    <p class="text-xs text-slate-500">
                        Isi nilai untuk setiap kriteria (minimal angka 1 s/d 100). Tekan tombol <strong>Simpan Perubahan</strong> untuk menyimpan.
                    </p>
                </div>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm shadow-sky-600/30 flex items-center justify-center gap-2 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    <span>Simpan Perubahan Nilai</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-200 text-slate-700">
                            <th class="py-3 px-3 w-12 text-center font-bold">No</th>
                            <th class="py-3 px-3 min-w-[200px] font-bold">Nama Mitra & Wilayah</th>

                            <!-- Dynamic Criteria Headers -->
                            @foreach($criteria as $c)
                            <th class="py-3 px-3 min-w-[170px] border-l border-slate-200">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ $c->name }}</span>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-bold">
                                        {{ $c->weight_percentage }}
                                    </span>
                                </div>
                                <div class="mt-1">
                                    @if($c->attribute === 'benefit')
                                        <span class="inline-flex items-center gap-1 text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                            🟢 Tinggi = Baik
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] text-amber-700 font-semibold bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200">
                                            🟠 Rendah = Baik
                                        </span>
                                    @endif
                                </div>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($mitras as $index => $mitra)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-3 text-center font-mono text-slate-400">
                                {{ $mitras->firstItem() + $index }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $mitra->name }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $mitra->nik }} &bull; {{ $mitra->district }}</div>
                            </td>

                            <!-- Dynamic Score Inputs -->
                            @foreach($criteria as $c)
                            @php
                                $currentScore = $evaluations[$mitra->id][$c->id]->score ?? '';
                            @endphp
                            <td class="py-2.5 px-3 border-l border-slate-100">
                                <input type="number" step="0.01" min="1" max="100"
                                    name="scores[{{ $mitra->id }}][{{ $c->id }}]"
                                    value="{{ old("scores.{$mitra->id}.{$c->id}", $currentScore) }}"
                                    placeholder="Skor..."
                                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 font-mono font-semibold text-slate-900 text-center bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition">
                            </td>
                            @endforeach
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ 2 + $criteria->count() }}" class="py-12 text-center text-slate-400">
                                Belum ada data mitra aktif. Silakan tambahkan data mitra terlebih dahulu.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($mitras->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $mitras->links() }}
            </div>
            @endif
        </form>
    </div>

    <!-- Import Evaluation CSV Modal -->
    <div id="import-eval-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <h3 class="font-bold text-lg text-slate-900">Import Nilai Evaluasi (CSV)</h3>
                <button type="button" onclick="document.getElementById('import-eval-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>

            <p class="text-xs text-slate-500 mt-3 leading-relaxed">
                Unggah file CSV dengan kolom nilai yang sesuai kriteria aktif pada periode ini.
            </p>

            <form action="{{ route('evaluations.import') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="evaluation_period_id" value="{{ $period->id }}">

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Pilih File CSV Nilai</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                        class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 border border-slate-300 rounded-xl p-1.5">
                </div>

                <div class="pt-3 flex items-center justify-end gap-2">
                    <button type="button" onclick="document.getElementById('import-eval-modal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shadow-xs">
                        Import Nilai
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
