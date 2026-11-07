@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header with Actions -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Hasil Akhir & Laporan Perangkingan Mitra</h1>
            <p class="text-sm text-slate-500 mt-1">
                Urutan rekomendasi mitra statistik berdasarkan perhitungan multikriteria Simple Additive Weighting (SAW).
            </p>
        </div>

        @if($period)
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.export-csv', $period) }}"
                class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs shadow-xs flex items-center gap-2 transition">
                <span>📥 Export Data (CSV)</span>
            </a>
            <a href="{{ route('reports.print', $period) }}" target="_blank"
                class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-xs flex items-center gap-2 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Dokumen Resmi (PDF)</span>
            </a>
        </div>
        @endif
    </div>

    <!-- Filter Toolbar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-4">
                <select name="period_id" onchange="this.form.submit()" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white font-semibold">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $period && $period->id == $p->id ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari NIK atau Nama Mitra..."
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div class="sm:col-span-3">
                <select name="district" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                    <option value="">Semua Wilayah Tugas</option>
                    @foreach($districts as $d)
                        <option value="{{ $d }}" {{ request('district') === $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'district']))
                    <a href="{{ route('reports.index', ['period_id' => $period?->id]) }}" class="p-2 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 transition" title="Reset">✕</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Ranked Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider">
                        <th class="py-3.5 px-4 w-20 text-center">Peringkat</th>
                        <th class="py-3.5 px-4">NIK</th>
                        <th class="py-3.5 px-4">Nama Lengkap Mitra</th>
                        <th class="py-3.5 px-4">Wilayah Tugas</th>
                        <th class="py-3.5 px-4 text-right">Nilai Preferensi (V)</th>
                        <th class="py-3.5 px-4 text-center">Status Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sawResults as $res)
                    <tr class="hover:bg-slate-50/80 transition {{ $res->rank <= 3 ? 'bg-amber-50/20' : '' }}">
                        <td class="py-3.5 px-4 text-center">
                            @if($res->rank === 1)
                                <span class="px-2.5 py-1 rounded-full bg-amber-400 text-amber-950 font-black text-xs">🥇 #1</span>
                            @elseif($res->rank === 2)
                                <span class="px-2.5 py-1 rounded-full bg-slate-200 text-slate-800 font-bold text-xs">🥈 #2</span>
                            @elseif($res->rank === 3)
                                <span class="px-2.5 py-1 rounded-full bg-amber-600 text-white font-bold text-xs">🥉 #3</span>
                            @else
                                <span class="font-mono font-bold text-slate-600">#{{ $res->rank }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono text-xs text-slate-600">
                            {{ $res->mitra->nik }}
                        </td>
                        <td class="py-3.5 px-4 font-bold text-slate-900">
                            {{ $res->mitra->name }}
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 font-medium">
                            {{ $res->mitra->district }}
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <span class="text-base font-black font-mono-num text-sky-900">
                                {{ number_format((float) $res->final_score, 3, ',', '.') }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($res->recommendation === 'Sangat Direkomendasikan')
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                    Sangat Direkomendasikan
                                </span>
                            @elseif($res->recommendation === 'Direkomendasikan')
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800">
                                    Direkomendasikan
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                    Perlu Evaluasi
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            <p class="font-medium text-slate-600">Belum ada hasil perangkingan untuk kriteria pencarian ini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sawResults instanceof \Illuminate\Pagination\LengthAwarePaginator && $sawResults->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $sawResults->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
