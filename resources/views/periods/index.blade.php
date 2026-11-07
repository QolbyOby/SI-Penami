@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Periode Penilaian & Survei BPS</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola siklus evaluasi berkala (bulanan/tahunan) atau berdasarkan kegiatan sensus/survei.</p>
        </div>
        <button type="button" onclick="document.getElementById('create-period-modal').classList.remove('hidden')"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-sm shadow-sm shadow-sky-600/30 transition">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Buat Periode Baru</span>
        </button>
    </div>

    <!-- Periods Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider">
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4">Nama Periode Evaluasi</th>
                        <th class="py-3.5 px-4">Kegiatan Survei</th>
                        <th class="py-3.5 px-4">Rentang Waktu</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Data Terkumpul</th>
                        <th class="py-3.5 px-4 text-center w-52">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($periods as $index => $period)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4 text-center font-mono text-xs text-slate-400">
                            {{ $index + 1 }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-bold text-slate-900 text-sm">{{ $period->name }}</span>
                            @if($period->criteria_snapshot)
                                <span class="block text-[11px] text-emerald-600 mt-0.5">✓ Snapshot Kriteria Tersimpan (Sudah Dikalkulasi)</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 font-medium">
                            {{ $period->survey_name ?? 'Evaluasi Umum BPS' }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-xs text-slate-600">
                            {{ $period->start_date->format('d M Y') }} s/d {{ $period->end_date->format('d M Y') }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($period->status === 'open')
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    ● Terbuka (Aktif)
                                </span>
                            @elseif($period->status === 'closed')
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">
                                    ○ Ditutup
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                    Draft
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="text-xs font-mono font-semibold text-slate-700">
                                {{ $period->saw_results_count }} Mitra Dirangking
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('evaluations.index', ['period_id' => $period->id]) }}" title="Input Nilai"
                                    class="px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 font-semibold text-xs transition">
                                    Input Nilai
                                </a>
                                <a href="{{ route('calculations.show', $period) }}" title="Lihat Perhitungan Matriks"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold text-xs transition">
                                    Matriks SAW
                                </a>
                                <form action="{{ route('periods.destroy', $period) }}" method="POST" onsubmit="return confirm('Hapus periode ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg transition" title="Hapus">
                                        ✕
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <p class="font-medium text-slate-600">Belum ada periode penilaian.</p>
                            <button type="button" onclick="document.getElementById('create-period-modal').classList.remove('hidden')" class="mt-2 text-xs text-sky-600 font-semibold hover:underline">
                                + Buat Periode Sekarang
                            </button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Period Modal -->
    <div id="create-period-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <h3 class="font-bold text-lg text-slate-900">Buat Periode Penilaian Baru</h3>
                <button type="button" onclick="document.getElementById('create-period-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>

            <form action="{{ route('periods.store') }}" method="POST" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Periode <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="Contoh: Evaluasi Mitra - November 2026"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Kegiatan Survei / Sensus</label>
                    <input type="text" name="survey_name" placeholder="Contoh: Survei Sosial Ekonomi Nasional (Susenas) 2026"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Tanggal Mulai <span class="text-rose-500">*</span></label>
                        <input type="date" name="start_date" value="{{ date('Y-m-01') }}" required
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Tanggal Selesai <span class="text-rose-500">*</span></label>
                        <input type="date" name="end_date" value="{{ date('Y-m-t') }}" required
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Status Periode</label>
                    <select name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                        <option value="open">Terbuka / Aktif (Dapat Diinput Nilai)</option>
                        <option value="draft">Draft</option>
                        <option value="closed">Ditutup (Arsip Selesai)</option>
                    </select>
                </div>

                <div class="pt-4 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('create-period-modal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shadow-xs">
                        Buat Periode
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
