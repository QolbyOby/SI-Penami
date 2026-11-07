@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Data Mitra Statistik (Alternatif)</h1>
            <p class="text-sm text-slate-500 mt-1">Daftar mitra statistik BPS yang terdaftar sebagai kandidat penilaian kinerja.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('import-modal').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-sm shadow-xs transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Import CSV / Excel</span>
            </button>
            <a href="{{ route('mitras.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-sm shadow-sm shadow-sky-600/30 transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
                <span>Tambah Mitra Baru</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('mitras.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-5">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari NIK, Nama Mitra, atau Wilayah..."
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

            <div class="sm:col-span-2">
                <select name="status" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    <option value="trashed" {{ request('status') === 'trashed' ? 'selected' : '' }}>Terhapus</option>
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'district', 'status']))
                    <a href="{{ route('mitras.index') }}" class="p-2 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 transition" title="Reset Filter">✕</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider">
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4">NIK</th>
                        <th class="py-3.5 px-4">Nama Lengkap</th>
                        <th class="py-3.5 px-4">Wilayah Tugas</th>
                        <th class="py-3.5 px-4">No. HP</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($mitras as $index => $mitra)
                    <tr class="hover:bg-slate-50/80 transition {{ $mitra->trashed() ? 'opacity-40 bg-rose-50/20' : (! $mitra->is_active ? 'opacity-60 bg-slate-50' : '') }}">
                        <td class="py-3.5 px-4 text-center font-mono text-xs text-slate-400">
                            {{ $mitras->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-4 font-mono font-medium text-slate-800 text-xs">
                            {{ $mitra->nik }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-semibold text-slate-900">{{ $mitra->name }}</span>
                            @if($mitra->address)
                                <p class="text-xs text-slate-400 line-clamp-1 mt-0.5">{{ $mitra->address }}</p>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 font-medium">
                            {{ $mitra->district }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-xs text-slate-600">
                            {{ $mitra->phone ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($mitra->trashed())
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Dihapus</span>
                            @else
                                <form action="{{ route('mitras.toggle-status', $mitra) }}" method="POST">
                                    @csrf
                                    <button type="submit" title="Klik untuk ubah status"
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold transition {{ $mitra->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                        {{ $mitra->is_active ? '● Aktif' : '○ Nonaktif' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                @if($mitra->trashed())
                                    <form action="{{ route('mitras.restore', $mitra->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Pulihkan Data" class="text-xs font-semibold text-sky-600 hover:underline">
                                            Pulihkan
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('mitras.edit', $mitra) }}" title="Ubah Data"
                                        class="p-1.5 text-slate-600 hover:text-sky-600 hover:bg-slate-100 rounded-lg transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                    <form action="{{ route('mitras.destroy', $mitra) }}" method="POST" onsubmit="return confirm('Nonaktifkan mitra ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Nonaktifkan (Soft Delete)"
                                            class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <p class="font-medium text-slate-600">Tidak ada data mitra yang sesuai pencarian.</p>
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
    </div>

    <!-- Import CSV Modal -->
    <div id="import-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <h3 class="font-bold text-lg text-slate-900">Import Data Mitra Statistik</h3>
                <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>

            <p class="text-xs text-slate-500 mt-3 leading-relaxed">
                Unggah file CSV berisi data mitra statistik untuk memproses ratusan hingga 1.000 data sekaligus secara cepat.
            </p>

            <div class="mt-4 p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                <span class="text-slate-600 font-medium">Unduh format template resmi:</span>
                <a href="{{ route('mitras.template') }}" class="font-bold text-sky-600 hover:underline">
                    📥 Download Template CSV
                </a>
            </div>

            <form action="{{ route('mitras.import') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Pilih File CSV</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                        class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 border border-slate-300 rounded-xl p-1.5">
                </div>

                <div class="pt-3 flex items-center justify-end gap-2">
                    <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shadow-xs">
                        Mulai Import Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
