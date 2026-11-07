@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('mitras.index') }}" class="inline-flex items-center gap-1.5 text-xs text-sky-600 hover:text-sky-700 font-semibold mb-2 transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Mitra</span>
        </a>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            {{ $isEdit ? 'Ubah Biodata Mitra Statistik' : 'Tambah Mitra Statistik Baru' }}
        </h1>
        <p class="text-sm text-slate-500 mt-1">
            Lengkapi data biodata mitra statistik BPS di bawah ini.
        </p>
    </div>

    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form action="{{ $isEdit ? route('mitras.update', $mitra) : route('mitras.store') }}" method="POST" class="space-y-5">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="nik" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    NIK (Nomor Induk Kependudukan) <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="nik" name="nik" value="{{ old('nik', $mitra->nik) }}" required maxlength="16" minlength="16"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 transition"
                    placeholder="3201010000000001">
                <p class="text-[11px] text-slate-400 mt-1">Harus berupa 16 digit angka sesuai KTP.</p>
            </div>

            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $mitra->name) }}" required
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 transition"
                    placeholder="Contoh: Ahmad Dahlan">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nomor HP / WhatsApp
                    </label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $mitra->phone) }}"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 transition"
                        placeholder="081234567890">
                </div>

                <div>
                    <label for="district" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Wilayah Tugas (Kecamatan) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="district" name="district" value="{{ old('district', $mitra->district) }}" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 transition"
                        placeholder="Contoh: Kecamatan Cibinong">
                </div>
            </div>

            <div>
                <label for="address" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Alamat Domisili
                </label>
                <textarea id="address" name="address" rows="3"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-slate-900 transition"
                    placeholder="Contoh: Jl. Raya Tegar Beriman RT 02/05...">{{ old('address', $mitra->address) }}</textarea>
            </div>

            <div class="pt-2">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $mitra->is_active ?? true) ? 'checked' : '' }}
                        class="w-5 h-5 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    <div>
                        <span class="text-sm font-semibold text-slate-900">Mitra Berstatus Aktif</span>
                        <p class="text-xs text-slate-500">Mitra aktif dapat diikutsertakan dalam penilaian periode survei BPS.</p>
                    </div>
                </label>
            </div>

            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('mitras.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-sm shadow-sm shadow-sky-600/30 transition">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Mitra' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
