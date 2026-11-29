@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Header -->
        <div
            class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Mitra Statistik</h1>
                <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">Direktori mitra statistik lapangan yang terdaftar
                    (total: {{ $totalAll }}).</p>
            </div>

            @if (Auth::user()->canManageMaster())
                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="openModal('import-modal')"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium transition">
                        <span>Impor CSV</span>
                    </button>
                    <button type="button" onclick="openDrawer('create-mitra-modal')"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                        <span>+ Tambah Mitra</span>
                    </button>
                </div>
            @endif
        </div>

        <!-- Filter Bar -->
        <div
            class="bg-white dark:bg-[#0a0a0a] rounded-lg p-3.5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <form method="GET" action="{{ route('mitras.index') }}"
                class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-sm">
                <div class="sm:col-span-3">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari NIK, ID Sobat, email, nama..."
                        class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white text-sm">
                </div>

                @php
                    $mitraYearOptions = array_merge(
                        [['value' => 'all', 'label' => 'Semua Tahun']],
                        $years->map(fn ($yr) => ['value' => (string) $yr, 'label' => 'Tahun '.$yr])->all()
                    );
                    $mitraLoadOptions = [
                        ['value' => '', 'label' => 'Semua Beban'],
                        ['value' => 'gt_5', 'label' => 'Overload (> 5 Kegiatan)'],
                        ['value' => 'gte_3', 'label' => 'Sering (≥ 3 Kegiatan)'],
                        ['value' => 'gt_0', 'label' => 'Pernah Ikut (≥ 1)'],
                        ['value' => '0', 'label' => 'Belum Ikut (0 / N/A)'],
                    ];
                    $mitraDistrictOptions = array_merge(
                        [['value' => '', 'label' => 'Semua Kecamatan']],
                        collect($districts)->map(fn ($d) => ['value' => $d, 'label' => $d])->all()
                    );
                    $mitraStatusOptions = [
                        ['value' => '', 'label' => 'Semua Status'],
                        ['value' => 'active', 'label' => 'Aktif'],
                        ['value' => 'inactive', 'label' => 'Nonaktif'],
                        ['value' => 'trashed', 'label' => 'Dihapus'],
                    ];
                @endphp

                <div class="sm:col-span-2">
                    <x-select name="year" :value="$selectedYear" :options="$mitraYearOptions" :mono="true" />
                </div>

                <div class="sm:col-span-2">
                    <x-select name="min_activities" :value="$minActivities ?? ''" :options="$mitraLoadOptions" />
                </div>

                <div class="sm:col-span-2">
                    <x-select name="district" :value="request('district', '')" :options="$mitraDistrictOptions" />
                </div>

                <div class="sm:col-span-2">
                    <x-select name="status" :value="request('status', '')" :options="$mitraStatusOptions" />
                </div>

                <div class="sm:col-span-1 flex items-center gap-1">
                    <button type="submit"
                        class="flex-1 h-9 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                        Saring
                    </button>
                    @if (request()->hasAny(['search', 'district', 'status', 'min_activities']) || $selectedYear !== 'all')
                        <a href="{{ route('mitras.index') }}"
                            class="h-9 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414] flex items-center justify-center transition">✕</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Data Table -->
        <div
            class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <div class="overflow-x-auto lg:overflow-visible">
                <table class="w-full text-left border-separate border-spacing-0 text-sm">
                    <thead>
                        <tr
                            class="text-[#888888] dark:text-[#707070] tracking-wider font-mono text-xs [&_th]:sticky [&_th]:top-14 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                            <th class="py-3 px-4 w-12 text-center rounded-tl-lg">No</th>
                            <th class="py-3 px-4">Nama Mitra</th>
                            <th class="py-3 px-4">Kecamatan</th>
                            <th class="py-3 px-4 text-center">Kegiatan</th>
                            <th class="py-3 px-4 text-center">Rata-rata Skor</th>
                            <th class="py-3 px-4 text-center w-28">Status</th>
                            <th class="py-3 px-4 text-center w-16 rounded-tr-lg">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                        @forelse($mitras as $index => $mitra)
                            <tr
                                class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition {{ $mitra->trashed() ? 'opacity-40' : (!$mitra->is_active ? 'opacity-60' : '') }}">
                                <td class="py-3.5 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                                    {{ $mitras->firstItem() + $index }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $mitra->name }}</span>
                                    @if ($mitra->id_sobat || $mitra->email)
                                        <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block mt-0.5">
                                            {{ $mitra->id_sobat ?: '—'}} 
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-[#4d4d4d] dark:text-[#a1a1a1]">
                                    {{ $mitra->district }}
                                </td>
                                <!-- Kegiatan Diikuti (Klik untuk Modal Histori) -->
                                <td class="py-3.5 px-4 text-center font-mono">
                                    @php $actCount = (int) ($mitra->saw_results_count ?? 0); @endphp
                                    <x-badge as="button"
                                        :variant="$actCount > 5 ? 'red' : ($actCount > 0 ? 'blue' : 'neutral')"
                                        icon="calendar"
                                        :label="(string) $actCount"
                                        onclick="openMitraHistoryModal({{ $mitra->id }})"
                                        title="{{ $actCount }} Kegiatan{{ $actCount > 5 ? ' (Overload > 5)' : '' }} — klik untuk melihat histori survei mitra ini" />
                                </td>
                                <!-- Rata-rata Skor Kinerja -->
                                <td class="py-3.5 px-4 text-center font-mono">
                                    @if ($mitra->saw_results_avg_final_score !== null)
                                        <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">
                                            {{ number_format((float) $mitra->saw_results_avg_final_score, 3) }}
                                        </span>
                                    @else
                                        <span class="text-xs text-[#888888] dark:text-[#707070]">N/A</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    @if ($mitra->trashed())
                                        <span
                                            class="text-xs font-mono text-[#ee0000] border border-[#ee0000]/30 px-2 py-0.5 rounded">Dihapus</span>
                                    @else
                                        <x-status-switch
                                            :action="route('mitras.toggle-status', $mitra)"
                                            :active="(bool) $mitra->is_active"
                                            :title="'Klik untuk '.($mitra->is_active ? 'menonaktifkan' : 'mengaktifkan').' mitra'"
                                            :can-toggle="Auth::user()->canManageMaster()" />
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <x-action-menu>
                                        <a href="{{ route('mitras.show', $mitra) }}" role="menuitem"
                                            class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#171717] dark:text-[#ededed] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                            <svg class="w-4 h-4 shrink-0 text-[#888888] dark:text-[#707070]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                <circle cx="12" cy="12" r="9" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                                            </svg>
                                            <span>Lihat Riwayat</span>
                                        </a>
                                        @if (Auth::user()->canManageMaster())
                                            @if ($mitra->trashed())
                                                <div class="my-1 border-t border-[#ebebeb] dark:border-[#262626]"></div>
                                                <form action="{{ route('mitras.restore', $mitra->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" role="menuitem"
                                                        class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#0070f3] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 1 0 2.34-5.66L4 8.7M4 4v4.7h4.7" />
                                                        </svg>
                                                        <span>Pulihkan Mitra</span>
                                                    </button>
                                                </form>
                                            @else
                                                <button type="button" onclick="openEditMitraModal({{ $mitra->id }})" role="menuitem"
                                                    class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#171717] dark:text-[#ededed] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                                    <svg class="w-4 h-4 shrink-0 text-[#888888] dark:text-[#707070]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487Z" />
                                                    </svg>
                                                    <span>Ubah Data</span>
                                                </button>
                                                <div class="my-1 border-t border-[#ebebeb] dark:border-[#262626]"></div>
                                                <form action="{{ route('mitras.destroy', $mitra) }}" method="POST"
                                                    onsubmit="return confirm('Nonaktifkan data mitra ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" role="menuitem"
                                                        class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#ee0000] hover:bg-[#f7d4d6]/25 dark:hover:bg-[#ee0000]/10 transition">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" />
                                                        </svg>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </x-action-menu>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                                    Tidak ada data mitra yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($mitras->hasPages())
                <div class="p-4 rounded-b-lg border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                    {{ $mitras->links() }}
                </div>
            @endif
        </div>

        <!-- Import CSV Modal -->
        <x-modal id="import-modal" title="Impor Data Mitra dari CSV" max-width="max-w-md">
            <div
                class="flex items-center justify-between p-3 rounded-md bg-[#fafafa] dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] text-sm">
                <span class="text-[#666666] dark:text-[#a1a1a1]">Templat format resmi:</span>
                <a href="{{ route('mitras.template') }}" class="font-mono text-[#0070f3] hover:underline font-medium">
                    Unduh .CSV
                </a>
            </div>

            <form action="{{ route('mitras.import') }}" method="POST" enctype="multipart/form-data"
                class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Pilih File
                        CSV</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                        class="w-full text-sm text-[#4d4d4d] dark:text-[#a1a1a1] file:mr-3 file:py-2 file:px-3.5 file:rounded-md file:border file:border-[#ebebeb] dark:file:border-[#262626] file:text-sm file:font-medium file:bg-white dark:file:bg-[#141414] file:text-[#171717] dark:file:text-[#ededed] hover:file:bg-[#fafafa] dark:hover:file:bg-[#262626] border border-[#ebebeb] dark:border-[#262626] rounded-md p-1.5 bg-white dark:bg-[#141414]">
                </div>

                <div
                    class="pt-3 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626]">
                    <button type="button" onclick="closeModal('import-modal')"
                        class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        Batal
                    </button>
                    <button type="submit"
                        class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium">
                        Unggah &amp; Proses
                    </button>
                </div>
            </form>
        </x-modal>

        <!-- Modal Histori Survei Mitra -->
        <x-modal id="mitra-history-modal" title="Histori Kegiatan Mitra" title-id="mh-title" subtitle-id="mh-subtitle"
            max-width="max-w-3xl">
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Total Kegiatan Diikuti</span>
                    <span id="mh-count" class="text-xl font-mono font-semibold text-[#171717] dark:text-[#ededed]">0</span>
                </div>
                <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Rata-rata Skor SAW</span>
                    <span id="mh-avg" class="text-xl font-mono font-semibold text-[#0070f3]">N/A</span>
                </div>
            </div>

            <div id="mh-body" class="space-y-3"></div>

            <div class="pt-3 flex justify-end border-t border-[#ebebeb] dark:border-[#262626]">
                <button type="button" onclick="closeModal('mitra-history-modal')"
                    class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">
                    Tutup
                </button>
            </div>
        </x-modal>

        @if (Auth::user()->canManageMaster())
            <!-- Create Mitra Drawer (Slide-over Kanan) -->
            <x-drawer id="create-mitra-modal" title="Tambah Data Mitra"
                subtitle="Daftarkan informasi profil mitra statistik baru.">
                <form action="{{ route('mitras.store') }}" method="POST" class="flex-1 flex flex-col min-h-0">
                    @csrf
                    <input type="hidden" name="_drawer" value="create-mitra-modal">

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        @if ($errors->any() && old('_drawer') === 'create-mitra-modal')
                            <div
                                class="p-3 rounded-md bg-[#f7d4d6]/30 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-xs text-[#ee0000] space-y-1">
                                <span class="font-semibold">Kesalahan validasi:</span>
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div>
                            <label for="create-mitra-nik"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                NIK (Nomor Induk Kependudukan) <span class="text-[#ee0000]">*</span>
                            </label>
                            <input type="text" id="create-mitra-nik" name="nik" value="{{ old('nik') }}" required
                                maxlength="16" minlength="16"
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="3201010000000001">
                            <span class="text-xs text-[#888888] dark:text-[#707070] font-mono mt-1 block">16 digit nomor induk
                                kependudukan unik.</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="create-mitra-id-sobat"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    ID Sobat BPS
                                </label>
                                <input type="text" id="create-mitra-id-sobat" name="id_sobat"
                                    value="{{ old('id_sobat') }}" maxlength="50"
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="SOBAT-3201-0001">
                            </div>

                            <div>
                                <label for="create-mitra-email"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    Email Sobat
                                </label>
                                <input type="email" id="create-mitra-email" name="email" value="{{ old('email') }}"
                                    maxlength="150"
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="nama@sobat.bps.go.id">
                            </div>
                        </div>

                        <div>
                            <label for="create-mitra-name"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                Nama Lengkap <span class="text-[#ee0000]">*</span>
                            </label>
                            <input type="text" id="create-mitra-name" name="name" value="{{ old('name') }}" required
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="Contoh: Ahmad Fauzi Ridwan">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="create-mitra-district"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    Kecamatan (Wilayah Tugas) <span class="text-[#ee0000]">*</span>
                                </label>
                                <input type="text" id="create-mitra-district" name="district"
                                    value="{{ old('district') }}" required
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="Contoh: Kecamatan Cibinong">
                            </div>

                            <div>
                                <label for="create-mitra-phone"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    Telepon / WhatsApp
                                </label>
                                <input type="text" id="create-mitra-phone" name="phone" value="{{ old('phone') }}"
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="081234567890">
                            </div>
                        </div>

                        <div>
                            <label for="create-mitra-address"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                Alamat Domisili
                            </label>
                            <textarea id="create-mitra-address" name="address" rows="2"
                                class="w-full p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="Contoh: Jl. Mayor Oking No. 12 RT 01/02...">{{ old('address') }}</textarea>
                        </div>

                        <div class="flex items-center gap-2.5 pt-1">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="create-mitra-active" name="is_active" value="1"
                                {{ old('is_active', true) ? 'checked' : '' }}
                                class="w-4.5 h-4.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                            <label for="create-mitra-active"
                                class="text-sm text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Mitra aktif</label>
                        </div>
                    </div>

                    <div
                        class="shrink-0 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                        <button type="button" onclick="closeDrawer('create-mitra-modal')"
                            class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                            Simpan Mitra
                        </button>
                    </div>
                </form>
            </x-drawer>

            <!-- Edit Mitra Drawer (Slide-over Kanan) -->
            <x-drawer id="edit-mitra-modal" title="Ubah Data Mitra"
                subtitle="Perbarui informasi profil mitra statistik.">
                <form id="edit-mitra-form" action="{{ old('_drawer') === 'edit-mitra-modal' ? old('_edit_action', '') : '' }}"
                    method="POST" class="flex-1 flex flex-col min-h-0">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_drawer" value="edit-mitra-modal">
                    <input type="hidden" name="_edit_action" id="edit-mitra-action"
                        value="{{ old('_drawer') === 'edit-mitra-modal' ? old('_edit_action', '') : '' }}">

                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                        @if ($errors->any() && old('_drawer') === 'edit-mitra-modal')
                            <div
                                class="p-3 rounded-md bg-[#f7d4d6]/30 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-xs text-[#ee0000] space-y-1">
                                <span class="font-semibold">Kesalahan validasi:</span>
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div>
                            <label for="edit-mitra-nik"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                NIK (Nomor Induk Kependudukan) <span class="text-[#ee0000]">*</span>
                            </label>
                            <input type="text" id="edit-mitra-nik" name="nik"
                                value="{{ old('_drawer') === 'edit-mitra-modal' ? old('nik') : '' }}" required
                                maxlength="16" minlength="16"
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="3201010000000001">
                            <span class="text-xs text-[#888888] dark:text-[#707070] font-mono mt-1 block">16 digit nomor induk
                                kependudukan unik.</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="edit-mitra-id-sobat"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    ID Sobat BPS
                                </label>
                                <input type="text" id="edit-mitra-id-sobat" name="id_sobat"
                                    value="{{ old('_drawer') === 'edit-mitra-modal' ? old('id_sobat') : '' }}"
                                    maxlength="50"
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="SOBAT-3201-0001">
                            </div>

                            <div>
                                <label for="edit-mitra-email"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    Email Sobat
                                </label>
                                <input type="email" id="edit-mitra-email" name="email"
                                    value="{{ old('_drawer') === 'edit-mitra-modal' ? old('email') : '' }}"
                                    maxlength="150"
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="nama@sobat.bps.go.id">
                            </div>
                        </div>

                        <div>
                            <label for="edit-mitra-name"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                Nama Lengkap <span class="text-[#ee0000]">*</span>
                            </label>
                            <input type="text" id="edit-mitra-name" name="name"
                                value="{{ old('_drawer') === 'edit-mitra-modal' ? old('name') : '' }}" required
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="Contoh: Ahmad Fauzi Ridwan">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="edit-mitra-district"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    Kecamatan (Wilayah Tugas) <span class="text-[#ee0000]">*</span>
                                </label>
                                <input type="text" id="edit-mitra-district" name="district"
                                    value="{{ old('_drawer') === 'edit-mitra-modal' ? old('district') : '' }}" required
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="Contoh: Kecamatan Cibinong">
                            </div>

                            <div>
                                <label for="edit-mitra-phone"
                                    class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                    Telepon / WhatsApp
                                </label>
                                <input type="text" id="edit-mitra-phone" name="phone"
                                    value="{{ old('_drawer') === 'edit-mitra-modal' ? old('phone') : '' }}"
                                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                    placeholder="081234567890">
                            </div>
                        </div>

                        <div>
                            <label for="edit-mitra-address"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                Alamat Domisili
                            </label>
                            <textarea id="edit-mitra-address" name="address" rows="2"
                                class="w-full p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="Contoh: Jl. Mayor Oking No. 12 RT 01/02...">{{ old('_drawer') === 'edit-mitra-modal' ? old('address') : '' }}</textarea>
                        </div>

                        <div class="flex items-center gap-2.5 pt-1">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="edit-mitra-active" name="is_active" value="1"
                                {{ old('_drawer') === 'edit-mitra-modal' ? (old('is_active') ? 'checked' : '') : 'checked' }}
                                class="w-4.5 h-4.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                            <label for="edit-mitra-active"
                                class="text-sm text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Mitra aktif</label>
                        </div>
                    </div>

                    <div
                        class="shrink-0 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                        <button type="button" onclick="closeDrawer('edit-mitra-modal')"
                            class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </x-drawer>
        @endif
    </div>

    @php
        $mitraEditMap = collect($mitras->items())
            ->filter(fn ($m) => ! $m->trashed())
            ->mapWithKeys(fn ($m) => [
                $m->id => [
                    'update_url' => route('mitras.update', $m),
                    'nik' => $m->nik,
                    'id_sobat' => $m->id_sobat ?? '',
                    'email' => $m->email ?? '',
                    'name' => $m->name,
                    'district' => $m->district,
                    'phone' => $m->phone ?? '',
                    'address' => $m->address ?? '',
                    'is_active' => (bool) $m->is_active,
                ],
            ]);
    @endphp

    <script>
        const mitrasHistoryMap = @json($mitraHistories);
        const mitrasEditMap = @json($mitraEditMap);

        function openEditMitraModal(mitraId) {
            const m = mitrasEditMap[mitraId];
            if (!m) return;

            document.getElementById('edit-mitra-form').action = m.update_url;
            document.getElementById('edit-mitra-action').value = m.update_url;
            document.getElementById('edit-mitra-nik').value = m.nik || '';
            document.getElementById('edit-mitra-id-sobat').value = m.id_sobat || '';
            document.getElementById('edit-mitra-email').value = m.email || '';
            document.getElementById('edit-mitra-name').value = m.name || '';
            document.getElementById('edit-mitra-district').value = m.district || '';
            document.getElementById('edit-mitra-phone').value = m.phone || '';
            document.getElementById('edit-mitra-address').value = m.address || '';
            document.getElementById('edit-mitra-active').checked = Boolean(m.is_active);
            openDrawer('edit-mitra-modal');
        }

        function escHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function openMitraHistoryModal(mitraId) {
            const data = mitrasHistoryMap[mitraId];
            if (!data) return;

            document.getElementById('mh-title').textContent = data.mitra_name;
            document.getElementById('mh-subtitle').textContent = 'NIK: ' + data.mitra_nik + ' • ' + data.mitra_district + ' • ' + data.year_label;
            document.getElementById('mh-count').textContent = data.activities_count + ' Kegiatan';
            document.getElementById('mh-avg').textContent = data.avg_score;

            const body = document.getElementById('mh-body');
            if (!data.items || data.items.length === 0) {
                body.innerHTML = '<div class="p-6 text-center text-sm text-[#888888] dark:text-[#707070] border border-dashed border-[#ebebeb] dark:border-[#262626] rounded-md">Mitra ini belum memiliki histori penilaian pada periode tersebut (Nilai: N/A).</div>';
            } else {
                body.innerHTML = data.items.map(item => {
                    const scoresHtml = (item.scores || []).map(s => {
                        const cls = s.is_fail
                            ? 'border-[#ee0000]/40 text-[#ee0000] bg-[#f7d4d6]/30 dark:bg-[#ee0000]/15'
                            : 'border-[#ebebeb] dark:border-[#262626] text-[#4d4d4d] dark:text-[#a1a1a1] bg-white dark:bg-[#0a0a0a]';
                        return `<span class="text-xs font-mono px-2 py-0.5 rounded border ${cls}">${escHtml(s.name)}: <strong>${escHtml(s.score)}</strong></span>`;
                    }).join('');

                    const noteHtml = item.notes
                        ? `<p class="text-xs text-[#4d4d4d] dark:text-[#a1a1a1] mt-2 pt-2 border-t border-[#ebebeb] dark:border-[#262626]"><strong>Catatan Narasi:</strong> ${escHtml(item.notes)}</p>`
                        : '';

                    return `
                        <div class="p-4 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <a href="${escHtml(item.matrix_url)}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#0070f3] hover:underline">
                                        <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">${escHtml(item.year)}</span>
                                        <span>${escHtml(item.survey_name)} &rarr;</span>
                                    </a>
                                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block mt-0.5">${escHtml(item.date_range)}</span>
                                </div>
                                <div class="flex items-center gap-2.5 shrink-0">
                                    <span class="text-xs font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a]">Peringkat #${escHtml(item.rank)}</span>
                                    <span class="text-sm font-mono font-semibold text-[#171717] dark:text-[#ededed]">V = ${escHtml(item.final_score)}</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-3">${scoresHtml}</div>
                            ${noteHtml}
                        </div>
                    `;
                }).join('');
            }

            openModal('mitra-history-modal');
        }

        @if ($errors->any() && in_array(old('_drawer'), ['create-mitra-modal', 'edit-mitra-modal'], true))
            document.addEventListener('DOMContentLoaded', () => {
                openDrawer(@json(old('_drawer')));
            });
        @endif
    </script>
@endsection
