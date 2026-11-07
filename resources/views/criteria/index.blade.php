@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header with Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kriteria & Pembobotan Otomatis (ROC)</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola kriteria penilaian kinerja mitra. Bobot dihitung otomatis oleh metode <strong>Rank Order Centroid (ROC)</strong> berdasarkan urutan prioritas.
            </p>
        </div>
        <a href="{{ route('criteria.create') }}"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-sm shadow-sm shadow-sky-600/30 transition">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Kriteria Baru</span>
        </a>
    </div>

    <!-- Educational ROC Card & Status Total Bobot -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- ROC Info Card -->
        <div class="md:col-span-2 bg-gradient-to-r from-sky-900 via-sky-800 to-slate-900 rounded-2xl p-5 text-white shadow-sm flex flex-col justify-between">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0 text-sky-300 font-bold">
                    ROC
                </div>
                <div>
                    <h3 class="font-bold text-base text-white">Pembobotan Bebas Bingung dengan Metode ROC</h3>
                    <p class="text-xs text-sky-100/90 mt-1 leading-relaxed">
                        Anda tidak perlu menghitung persentase bobot secara manual. Cukup tentukan urutan kepentingan kriteria (<strong>Prioritas 1 = Paling Penting</strong>, <strong>Prioritas 2</strong>, dst.). Sistem otomatis mengonversinya menjadi bobot matematis yang selalu berjumlah tepat <strong>100% (1,0000)</strong>.
                    </p>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-white/10 flex flex-wrap items-center gap-4 text-xs text-sky-200">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Total Kriteria Aktif: <strong>{{ $activeCriteria->count() }} Kriteria</strong>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-sky-400"></span> Prioritas Tertinggi: <strong>{{ $activeCriteria->first()?->name ?? '-' }}</strong>
                </span>
            </div>
        </div>

        <!-- Total Weight Status Card -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Validasi Bobot</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-black text-slate-900 font-mono-num">{{ number_format($totalActiveWeight * 100, 1, ',', '.') }}%</span>
                    <span class="text-xs font-mono text-slate-500">({{ number_format($totalActiveWeight, 4) }})</span>
                </div>
            </div>

            <div class="mt-4">
                @if(abs($totalActiveWeight - 1.0) < 0.0001 && $activeCriteria->isNotEmpty())
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Bobot Valid & Siap Dihitung</span>
                    </div>
                @else
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Belum Ada Kriteria Aktif</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Criteria Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/50">
            <div>
                <h3 class="font-bold text-base text-slate-900">Daftar Kriteria Penilaian</h3>
                <p class="text-xs text-slate-500">Urutan prioritas menentukan porsi bobot yang diperoleh masing-masing kriteria.</p>
            </div>
            <span class="text-xs text-slate-500">
                Gunakan tombol <span class="font-bold text-slate-700">▲ ▼</span> untuk menaikkan/menurunkan prioritas secara instan.
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider">
                        <th class="py-3.5 px-4 w-28 text-center">Prioritas</th>
                        <th class="py-3.5 px-4">Nama Kriteria</th>
                        <th class="py-3.5 px-4">Sifat Penilaian (Arah Pengaruh)</th>
                        <th class="py-3.5 px-4 text-right">Bobot Otomatis (ROC)</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($criteria as $index => $item)
                    <tr class="hover:bg-slate-50/80 transition {{ ! $item->is_active ? 'opacity-50 bg-slate-50/50' : '' }}">
                        <!-- Priority & Reorder Controls -->
                        <td class="py-3.5 px-4 text-center">
                            @if($item->is_active)
                            <div class="inline-flex items-center gap-1.5">
                                <span class="w-7 h-7 rounded-lg bg-sky-100 text-sky-800 font-bold text-xs flex items-center justify-center font-mono-num">
                                    #{{ $item->priority_rank }}
                                </span>
                                <div class="flex flex-col gap-0.5">
                                    <form action="{{ route('criteria.move-up', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Naikkan Prioritas" class="p-0.5 text-slate-400 hover:text-sky-600 disabled:opacity-20" {{ $item->priority_rank <= 1 ? 'disabled' : '' }}>
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                                        </button>
                                    </form>
                                    <form action="{{ route('criteria.move-down', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Turunkan Prioritas" class="p-0.5 text-slate-400 hover:text-sky-600 disabled:opacity-20" {{ $item->priority_rank >= $activeCriteria->count() ? 'disabled' : '' }}>
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @else
                                <span class="text-xs text-slate-400 italic">Nonaktif</span>
                            @endif
                        </td>

                        <!-- Name & Description -->
                        <td class="py-3.5 px-4 font-medium text-slate-900">
                            <div class="font-semibold text-slate-900 text-sm">{{ $item->name }}</div>
                            @if($item->description)
                                <p class="text-xs text-slate-500 mt-0.5 max-w-md line-clamp-1">{{ $item->description }}</p>
                            @endif
                            @if($item->subCriteria->isNotEmpty())
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @foreach($item->subCriteria as $sub)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] bg-slate-100 text-slate-600 border border-slate-200">
                                            {{ $sub->label }} ({{ $sub->value }})
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>

                        <!-- Attribute with Human Explanation -->
                        <td class="py-3.5 px-4">
                            @if($item->attribute === 'benefit')
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                                    <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                    </svg>
                                    <span>Semakin Tinggi Semakin Baik</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 ml-1">Nilai besar menambah skor</div>
                            @else
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                                    <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/>
                                    </svg>
                                    <span>Semakin Rendah Semakin Baik</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 ml-1">Nilai kecil/sedikit lebih bagus</div>
                            @endif
                        </td>

                        <!-- Weight (ROC) -->
                        <td class="py-3.5 px-4 text-right">
                            <span class="text-base font-bold text-slate-900 font-mono-num">{{ $item->weight_percentage }}</span>
                            <span class="text-xs text-slate-500 font-mono block">({{ number_format((float) $item->weight, 4) }})</span>
                        </td>

                        <!-- Status Toggle -->
                        <td class="py-3.5 px-4 text-center">
                            <form action="{{ route('criteria.toggle-status', $item) }}" method="POST">
                                @csrf
                                <button type="submit" title="Klik untuk ubah status"
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold transition {{ $item->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                    {{ $item->is_active ? '● Aktif' : '○ Nonaktif' }}
                                </button>
                            </form>
                        </td>

                        <!-- Actions -->
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('criteria.edit', $item) }}" title="Ubah Kriteria"
                                    class="p-1.5 text-slate-600 hover:text-sky-600 hover:bg-slate-100 rounded-lg transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>

                                <form action="{{ route('criteria.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kriteria ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus Kriteria"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                                </svg>
                            </div>
                            <p class="font-medium text-slate-600">Belum ada kriteria yang tersimpan.</p>
                            <a href="{{ route('criteria.create') }}" class="mt-2 inline-block text-xs text-sky-600 hover:underline font-semibold">
                                + Tambah Kriteria Sekarang
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
