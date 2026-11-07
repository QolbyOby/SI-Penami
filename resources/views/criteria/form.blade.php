@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('criteria.index') }}" class="inline-flex items-center gap-1.5 text-xs text-sky-600 hover:text-sky-700 font-semibold mb-2 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Daftar Kriteria</span>
            </a>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $isEdit ? 'Ubah Kriteria Penilaian' : 'Tambah Kriteria Penilaian Baru' }}
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Isi form di bawah ini. Anda tidak perlu memasukkan kode atau menghitung bobot manual; sistem akan menghitungnya secara otomatis.
            </p>
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form action="{{ $isEdit ? route('criteria.update', $criterion) : route('criteria.store') }}" method="POST" class="space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Nama Kriteria -->
            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Nama Kriteria <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $criterion->name) }}" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 transition"
                    placeholder="Contoh: Kualitas & Kelengkapan Data Hasil Survei">
                <p class="text-xs text-slate-400 mt-1.5">Nama aspek atau indikator kinerja yang dinilai dari mitra statistik.</p>
            </div>

            <!-- 2. Prioritas Kepentingan (ROC) -->
            <div>
                <label for="priority_rank" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Tingkat Kepentingan / Urutan Prioritas <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <select id="priority_rank" name="priority_rank" required
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 bg-white transition">
                        @for($p = 1; $p <= $maxPriority; $p++)
                            <option value="{{ $p }}" {{ old('priority_rank', $criterion->priority_rank) == $p ? 'selected' : '' }}>
                                Prioritas #{{ $p }} {{ $p === 1 ? '— (Paling Utama / Tertinggi)' : ($p === 2 ? '— (Penting Kedua)' : '') }}
                            </option>
                        @endfor
                    </select>

                    <div class="p-3 rounded-xl bg-sky-50 border border-sky-100 text-xs text-sky-900">
                        <span class="font-bold">✨ Otomatis ROC:</span> Prioritas #1 akan otomatis memperoleh porsi bobot persentase terbesar dari total 100%.
                    </div>
                </div>
            </div>

            <!-- 3. Sifat Penilaian (Visual Radio Cards - Menggantikan Benefit/Cost) -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Sifat Penilaian (Arah Pengaruh Angka) <span class="text-rose-500">*</span>
                </label>
                <p class="text-xs text-slate-500 mb-3">Tentukan bagaimana angka nilai yang diberikan akan mempengaruhi kelayakan mitra:</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Option 1: Benefit -->
                    <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition select-none group has-checked:border-emerald-500 has-checked:bg-emerald-50/40 border-slate-200 hover:border-slate-300">
                        <div class="flex items-center justify-between mb-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                                🟢 TINGGI = BAIK
                            </span>
                            <input type="radio" name="attribute" value="benefit" {{ old('attribute', $criterion->attribute) === 'benefit' ? 'checked' : '' }}
                                class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 border-slate-300">
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm">Semakin TINGGI Semakin Baik</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Pilih ini jika nilai angka yang <strong>besar</strong> menunjukkan prestasi atau kinerja yang bagus.
                        </p>
                        <div class="mt-3 text-[11px] font-medium text-emerald-700 bg-white/80 p-2 rounded-lg border border-emerald-100">
                            Contoh: Kualitas Data, Kecepatan, Kedisiplinan, Attitude.
                        </div>
                    </label>

                    <!-- Option 2: Cost -->
                    <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition select-none group has-checked:border-amber-500 has-checked:bg-amber-50/40 border-slate-200 hover:border-slate-300">
                        <div class="flex items-center justify-between mb-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
                                🟠 RENDAH = BAIK
                            </span>
                            <input type="radio" name="attribute" value="cost" {{ old('attribute', $criterion->attribute) === 'cost' ? 'checked' : '' }}
                                class="w-4 h-4 text-amber-600 focus:ring-amber-500 border-slate-300">
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm">Semakin RENDAH Semakin Baik</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Pilih ini jika nilai angka yang <strong>kecil / sedikit</strong> justru menandakan kinerja yang lebih baik.
                        </p>
                        <div class="mt-3 text-[11px] font-medium text-amber-700 bg-white/80 p-2 rounded-lg border border-amber-100">
                            Contoh: Jumlah Kesalahan/Error Data, Jumlah Hari Terlambat.
                        </div>
                    </label>
                </div>
            </div>

            <!-- 4. Keterangan / Petunjuk Penilaian -->
            <div>
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Petunjuk Cara Menilai (Opsional)
                </label>
                <textarea id="description" name="description" rows="3"
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 transition"
                    placeholder="Contoh: Berikan skor 1-100 berdasarkan hasil verifikasi pengawas tim survei...">{{ old('description', $criterion->description) }}</textarea>
            </div>

            <!-- 5. Status Aktif -->
            <div class="pt-2">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $criterion->is_active ?? true) ? 'checked' : '' }}
                        class="w-5 h-5 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    <div>
                        <span class="text-sm font-semibold text-slate-900">Aktifkan Kriteria Ini</span>
                        <p class="text-xs text-slate-500">Kriteria aktif akan diikutsertakan dalam pembobotan ROC dan formulir penilaian.</p>
                    </div>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('criteria.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-sm shadow-sm shadow-sky-600/30 transition">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tambahkan Kriteria' }}
                </button>
            </div>
        </form>
    </div>

    @if($isEdit)
    <!-- Sub-Criteria Section (Guidelines) -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-4">
        <div>
            <h3 class="font-bold text-base text-slate-900">Panduan Skala Nilai (Sub-Kriteria)</h3>
            <p class="text-xs text-slate-500 mt-0.5">Definisikan pilihan skala penilaian agar penilai memiliki acuan seragam saat memberi nilai.</p>
        </div>

        <!-- Add Sub-criteria Form -->
        <form action="{{ route('criteria.sub-criteria.store', $criterion) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end p-4 rounded-2xl bg-slate-50 border border-slate-200">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Skala</label>
                <input type="text" name="label" required placeholder="Contoh: Sangat Baik (90-100)"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nilai Angka (Wajib > 0)</label>
                <input type="number" step="0.01" min="0.01" name="value" required placeholder="Contoh: 100"
                    class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-sky-500">
            </div>
            <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                + Tambah Panduan
            </button>
        </form>

        <!-- Sub-criteria List -->
        <div class="divide-y divide-slate-100">
            @forelse($criterion->subCriteria as $sub)
            <div class="py-2.5 flex items-center justify-between text-xs">
                <span class="font-medium text-slate-800">{{ $sub->label }}</span>
                <div class="flex items-center gap-3">
                    <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $sub->value }}</span>
                    <form action="{{ route('sub-criteria.destroy', $sub) }}" method="POST" onsubmit="return confirm('Hapus panduan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-slate-400 hover:text-rose-600 transition">✕</button>
                    </form>
                </div>
            </div>
            @empty
            <p class="text-xs text-slate-400 py-2">Belum ada panduan sub-kriteria. Form penilaian akan menerima input angka bebas.</p>
            @endforelse
        </div>
    </div>
    @endif
</div>
@endsection
