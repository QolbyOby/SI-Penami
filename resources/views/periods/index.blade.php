@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Periode Evaluasi &amp; Kegiatan Survei</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <!-- Filter Tahun -->
            <form method="GET" action="{{ route('periods.index') }}" class="flex items-center gap-2">
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Tahun:</span>
                @php
                    $periodYearOptions = array_merge(
                        [['value' => 'all', 'label' => 'Semua Tahun']],
                        $years->map(fn ($yr) => ['value' => (string) $yr, 'label' => (string) $yr])->all()
                    );
                @endphp
                <x-select name="year" :value="$selectedYear" :options="$periodYearOptions"
                    :full-width="false" align="right" :mono="true" class="min-w-[130px]" />
            </form>

            @if(Auth::user()->canManageMaster())
            <button type="button" onclick="openDrawer('create-period-modal')"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                <span>+ Kegiatan / Periode Baru</span>
            </button>
            @endif
        </div>
    </div>

    @php
        $overlappingCount = collect($timelinePeriods)->filter(fn ($bar) => !empty($bar['overlaps']))->count();
    @endphp
    <!-- Pintasan Kalender & Mapping Beban Kerja -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] px-5 py-3.5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3">
            <span class="w-2.5 h-2.5 rounded-full shrink-0 mt-1.5 sm:mt-0 {{ $overlappingCount > 0 ? 'bg-[#ee0000]' : 'bg-[#0070f3]' }}"></span>
            <div>
                <p class="text-sm font-medium text-[#171717] dark:text-[#ededed]">
                    @if($overlappingCount > 0)
                        Terdeteksi {{ $overlappingCount }} kegiatan dengan irisan jadwal di Tahun {{ $timelineYear }}.
                    @else
                        Tidak ada irisan jadwal kegiatan di Tahun {{ $timelineYear }}.
                    @endif
                </p>
            </div>
        </div>
        <a href="{{ route('workloads.index', ['year' => $timelineYear]) }}"
            class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] hover:border-black dark:hover:border-white text-xs font-mono font-medium text-[#171717] dark:text-[#ededed] transition shrink-0">
            <span>Buka Kalender &amp; Mapping Beban Kerja</span>
        </a>
    </div>

    <!-- Periods Table -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div tabindex="0" role="region" aria-label="Tabel Periode Evaluasi" class="overflow-x-auto lg:overflow-visible">
            <table class="w-full text-left border-separate border-spacing-0 text-sm">
                <thead>
                    <tr class="text-[#888888] dark:text-[#707070] tracking-wider font-mono text-xs [&_th]:sticky [&_th]:top-0 lg:[&_th]:top-14 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                        <th class="py-3 px-4 w-12 text-center rounded-tl-lg">#</th>
                        <th class="py-3 px-4 w-20 text-center">Tahun</th>
                        <th class="py-3 px-4">Nama Kegiatan Survei</th>
                        <th class="py-3 px-4">Rentang Waktu</th>
                        <th class="py-3 px-4 text-center">Mitra</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Dinilai</th>
                        <th class="py-3 px-4 text-center w-16 rounded-tr-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                    @forelse($periods as $index => $period)
                    @php
                        $assignedIds = $period->assignedMitras->pluck('id')->values()->all();
                        $editPeriodData = [
                            'id' => $period->id,
                            'year' => $period->year,
                            'survey_name' => $period->survey_name,
                            'start_date' => $period->start_date->format('Y-m-d'),
                            'end_date' => $period->end_date->format('Y-m-d'),
                            'status' => $period->status,
                        ];
                    @endphp
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                        <td class="py-3.5 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                            {{ $index + 1 }}
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono font-semibold text-[#171717] dark:text-[#ededed]">
                            {{ $period->year }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $period->survey_name }}</span>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-[#888888] dark:text-[#707070] text-xs whitespace-nowrap">
                            {{ $period->start_date->translatedFormat('d M Y') }} &ndash; {{ $period->end_date->translatedFormat('d M Y') }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @php
                                $hasAssigned = $period->assigned_mitras_count > 0;
                                $mitraBadgeLabel = $hasAssigned ? (string) $period->assigned_mitras_count : 'Semua';
                                $mitraBadgeTitle = $hasAssigned
                                    ? $period->assigned_mitras_count.' mitra terpilih dari Master Data'
                                    : 'Semua mitra aktif di Master Data';
                            @endphp
                            <x-badge as="button"
                                :variant="$hasAssigned ? 'blue' : 'neutral'"
                                icon="users"
                                :label="$mitraBadgeLabel"
                                onclick="openPeriodMitrasModal({{ $period->id }})"
                                :title="$mitraBadgeTitle.' — klik untuk melihat daftar mitra'" />
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <x-status-switch
                                :action="route('periods.toggle-status', $period)"
                                :active="$period->status === 'open'"
                                :inactive-label="$period->status === 'closed' ? 'Ditutup' : 'Draf'"
                                :title="$period->status === 'open' ? 'Klik untuk menutup periode' : 'Klik untuk mengaktifkan periode'"
                                :can-toggle="Auth::user()->canManageMaster()" />
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono text-[#171717] dark:text-[#ededed] font-medium">
                            {{ $period->saw_results_count }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <x-action-menu>
                                <a href="{{ route('evaluations.index', ['period_id' => $period->id]) }}" role="menuitem"
                                    class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#0070f3] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9 2 2 4-4" />
                                    </svg>
                                    <span>{{ Auth::user()->canEvaluate() ? 'Input / Lihat Nilai' : 'Lihat Nilai' }}</span>
                                </a>
                                <a href="{{ route('calculations.show', $period) }}" role="menuitem"
                                    class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#171717] dark:text-[#ededed] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                    <svg class="w-4 h-4 shrink-0 text-[#888888] dark:text-[#707070]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <rect x="3" y="3" width="7" height="7" rx="1" />
                                        <rect x="14" y="3" width="7" height="7" rx="1" />
                                        <rect x="3" y="14" width="7" height="7" rx="1" />
                                        <rect x="14" y="14" width="7" height="7" rx="1" />
                                    </svg>
                                    <span>Lihat Matriks SAW</span>
                                </a>
                                @if(Auth::user()->canManageParticipants())
                                <button type="button" role="menuitem"
                                    onclick='openAssignMitrasModal(@json($period->id), @json($period->survey_name), @json($assignedIds))'
                                    class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#171717] dark:text-[#ededed] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                    <svg class="w-4 h-4 shrink-0 text-[#888888] dark:text-[#707070]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                    </svg>
                                    <span>Kelola Peserta</span>
                                </button>
                                @endif
                                @if(Auth::user()->canManageMaster())
                                <button type="button" role="menuitem"
                                    onclick='openEditPeriodModal(@json($editPeriodData))'
                                    class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#171717] dark:text-[#ededed] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                    <svg class="w-4 h-4 shrink-0 text-[#888888] dark:text-[#707070]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487Z" />
                                    </svg>
                                    <span>Ubah Periode</span>
                                </button>
                                <div class="my-1 border-t border-[#ebebeb] dark:border-[#262626]"></div>
                                <form action="{{ route('periods.destroy', $period) }}" method="POST" onsubmit="return confirm('Hapus periode kegiatan ini?')">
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
                            </x-action-menu>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                            Belum ada periode evaluasi yang dibuat.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@php
    $currentYearNow = (int) date('Y');
    $minPeriodYear = min(2020, (int) ($years->min() ?? $currentYearNow));
    $maxPeriodYear = max($currentYearNow + 5, (int) ($years->max() ?? $currentYearNow));
    $periodYearChoices = range($maxPeriodYear, $minPeriodYear);
@endphp

<!-- Create Period Drawer (Slide-over Kanan 2 Kotak: Kiri Fit-Content, Kanan Full-Height) -->
<div id="create-period-modal" data-drawer data-open="false" class="fixed inset-0 z-50 overflow-hidden" aria-hidden="true">
    <div data-drawer-backdrop onclick="closeDrawer('create-period-modal')" class="fixed inset-0 bg-black/80"></div>
    <div data-drawer-panel
        class="fixed inset-y-0 right-0 w-full max-w-4xl h-[100dvh] p-2 sm:p-4 pointer-events-none">
        <form action="{{ route('periods.store') }}" method="POST"
            class="h-full flex flex-col lg:grid lg:grid-cols-12 gap-3.5 overflow-y-auto lg:overflow-hidden">
            @csrf

            <!-- Kotak Kiri: Informasi Periode / Kegiatan (Height Sesuai Konten) -->
            <div
                class="pointer-events-auto lg:col-span-6 lg:self-start rounded-xl bg-white dark:bg-[#0a0a0a] border border-[#ebebeb] dark:border-[#262626] shadow-2xl overflow-hidden flex flex-col shrink-0">
                <div class="flex items-center justify-between px-5 py-4 border-b border-[#ebebeb] dark:border-[#262626]">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-[#171717] dark:text-[#ededed] truncate">
                            Buat Periode &amp; Kegiatan Baru
                        </h3>
                        <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5 truncate">
                            Atur tahun, nama kegiatan, rentang tanggal, dan status.
                        </p>
                    </div>
                    <button type="button" onclick="closeDrawer('create-period-modal')"
                        class="lg:hidden p-1.5 rounded-md text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] transition shrink-0"
                        aria-label="Tutup">✕</button>
                </div>

                <div class="px-5 py-4 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="create-period-year" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Tahun <span class="text-[#ee0000]">*</span></label>
                            <select id="create-period-year" name="year" required
                                onchange="syncPeriodDateBounds('create-period-year', 'create-period-start', 'create-period-end', true)"
                                class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
                                @foreach($periodYearChoices as $yrOpt)
                                    <option value="{{ $yrOpt }}" {{ $yrOpt === $currentYearNow ? 'selected' : '' }}>{{ $yrOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Nama Kegiatan Survei BPS <span class="text-[#ee0000]">*</span></label>
                            <input type="text" name="survey_name" required placeholder="Contoh: Susenas Maret 2026"
                                class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-[#767676]">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="create-period-start" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Tanggal Mulai <span class="text-[#ee0000]">*</span></label>
                            <input type="date" id="create-period-start" name="start_date"
                                min="{{ $currentYearNow }}-01-01" max="{{ $currentYearNow }}-12-31" required
                                onchange="syncPeriodDateBounds('create-period-year', 'create-period-start', 'create-period-end', false)"
                                class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
                        </div>
                        <div>
                            <label for="create-period-end" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Tanggal Selesai <span class="text-[#ee0000]">*</span></label>
                            <input type="date" id="create-period-end" name="end_date"
                                min="{{ $currentYearNow }}-01-01" max="{{ $currentYearNow }}-12-31" required
                                class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Status</label>
                        <select name="status" class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
                            <option value="open">Aktif (Dibuka untuk penilaian)</option>
                            <option value="draft">Draf</option>
                            <option value="closed">Ditutup (Arsip)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Kotak Kanan: Pilih Peserta dari Master Mitra (Full Height) -->
            <div
                class="pointer-events-auto lg:col-span-6 flex-1 lg:flex-none lg:h-full min-h-[280px] lg:min-h-0 rounded-xl bg-white dark:bg-[#0a0a0a] border border-[#ebebeb] dark:border-[#262626] shadow-2xl overflow-hidden flex flex-col">
                <div class="shrink-0 flex items-center justify-between gap-2 px-5 py-4 border-b border-[#ebebeb] dark:border-[#262626]">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-[#171717] dark:text-[#ededed] truncate">
                            Pilih Peserta Mitra
                        </h3>
                        <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5 truncate">
                            Centang mitra yang dilibatkan pada kegiatan ini.
                        </p>
                    </div>
                    <button type="button" onclick="closeDrawer('create-period-modal')"
                        class="hidden lg:inline-flex p-1.5 rounded-md text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#141414] transition shrink-0"
                        aria-label="Tutup">✕</button>
                </div>

                <div class="flex-1 flex flex-col min-h-0 px-5 py-4 space-y-2.5">
                    <div class="shrink-0 flex items-center justify-between gap-2">
                        <span class="text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1]">Daftar Mitra Aktif</span>
                        <label for="create-mitra-select-all"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white cursor-pointer select-none">
                            <input type="checkbox" id="create-mitra-select-all"
                                onchange="toggleCreateSelectAll(this.checked)"
                                class="w-3.5 h-3.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white bg-white dark:bg-[#141414]">
                            <span>Pilih Semua</span>
                        </label>
                    </div>

                    <input type="text" placeholder="Cari nama atau kecamatan di Master..." oninput="filterMitraCheckboxes(this, 'create-mitra-list')"
                        class="shrink-0 w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414] focus:outline-none focus:border-[#767676]">

                    <div id="create-mitra-list" class="flex-1 min-h-0 overflow-y-auto divide-y divide-[#ebebeb] dark:divide-[#262626] border border-[#ebebeb] dark:border-[#262626] rounded-md bg-[#fafafa] dark:bg-[#141414]">
                        @foreach($masterMitras as $mm)
                            <label data-search="{{ strtolower($mm->name.' '.$mm->district) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-xs cursor-pointer hover:bg-white dark:hover:bg-[#1c1c1c]">
                                <input type="checkbox" name="mitra_ids[]" value="{{ $mm->id }}"
                                    onchange="syncCreateSelectAllState()"
                                    class="w-4 h-4 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white bg-white dark:bg-[#141414]">
                                <span class="font-medium text-[#171717] dark:text-[#ededed] flex-1 truncate">{{ $mm->name }}</span>
                                <span class="font-mono text-[#888888] dark:text-[#707070]">{{ $mm->district }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="shrink-0 px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                    <span id="create-mitra-counter" class="text-xs font-mono text-[#888888] dark:text-[#707070]">0 mitra dipilih</span>
                    <div class="flex items-center gap-2.5">
                        <button type="button" onclick="closeDrawer('create-period-modal')"
                            class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                            Batal
                        </button>
                        <button type="submit" class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                            Simpan Periode
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Edit Period Drawer (Slide-over Kanan) -->
<x-drawer id="edit-period-modal" title="Ubah Periode & Status Kegiatan" max-width="max-w-md">
    <form id="edit-period-form" method="POST" class="flex-1 flex flex-col min-h-0">
        @csrf
        @method('PUT')
        <div class="flex-1 flex flex-col min-h-0 overflow-y-auto px-4 sm:px-6 py-4 sm:py-5 space-y-4">
            <div class="shrink-0 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div>
                    <label for="edit-period-year" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Tahun <span class="text-[#ee0000]">*</span></label>
                    <select name="year" id="edit-period-year" required
                        onchange="syncPeriodDateBounds('edit-period-year', 'edit-period-start', 'edit-period-end', true)"
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
                        @foreach($periodYearChoices as $yrOpt)
                            <option value="{{ $yrOpt }}">{{ $yrOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Nama Kegiatan Survei <span class="text-[#ee0000]">*</span></label>
                    <input type="text" name="survey_name" id="edit-period-survey" required
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Tanggal Mulai <span class="text-[#ee0000]">*</span></label>
                    <input type="date" name="start_date" id="edit-period-start" required
                        onchange="syncPeriodDateBounds('edit-period-year', 'edit-period-start', 'edit-period-end', false)"
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676] disabled:opacity-50 disabled:cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Tanggal Selesai <span class="text-[#ee0000]">*</span></label>
                    <input type="date" name="end_date" id="edit-period-end" required
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676] disabled:opacity-50 disabled:cursor-not-allowed">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Status</label>
                <select name="status" id="edit-period-status" class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
                    <option value="open">Aktif (Dibuka untuk penilaian)</option>
                    <option value="draft">Draf</option>
                    <option value="closed">Ditutup (Arsip)</option>
                </select>
            </div>
        </div>

        <div class="shrink-0 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
            <button type="button" onclick="closeDrawer('edit-period-modal')"
                class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                Batal
            </button>
            <button type="submit" class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</x-drawer>

<!-- Assign Mitras from Master Drawer (Slide-over Kanan) -->
<x-drawer id="assign-mitras-modal" title="Pilih Peserta dari Master Mitra" subtitle-id="assign-mitras-subtitle">
    <form id="assign-mitras-form" method="POST" class="flex-1 flex flex-col min-h-0">
        @csrf
        <div class="flex-1 flex flex-col min-h-0 px-6 py-5 space-y-3">
            <div class="shrink-0 flex items-center justify-between gap-2">
                <span class="text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1]">Daftar Mitra Aktif</span>
                <label for="assign-mitra-select-all"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white cursor-pointer select-none">
                    <input type="checkbox" id="assign-mitra-select-all"
                        onchange="toggleAllMitras('assign-mitra-list', this.checked)"
                        class="w-3.5 h-3.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white bg-white dark:bg-[#141414]">
                    <span>Pilih Semua</span>
                </label>
            </div>

            <input type="text" id="assign-mitra-search" placeholder="Cari nama atau kecamatan di Master..."
                oninput="filterMitraCheckboxes(this, 'assign-mitra-list')"
                class="shrink-0 w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">

            <div id="assign-mitra-list" class="flex-1 min-h-0 overflow-y-auto divide-y divide-[#ebebeb] dark:divide-[#262626] border border-[#ebebeb] dark:border-[#262626] rounded-md bg-[#fafafa] dark:bg-[#141414]">
                @foreach($masterMitras as $mm)
                    <label data-search="{{ strtolower($mm->name.' '.$mm->district) }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 text-sm cursor-pointer hover:bg-white dark:hover:bg-[#1c1c1c]">
                        <input type="checkbox" name="mitra_ids[]" value="{{ $mm->id }}"
                            onchange="updateSelectedMitraCounter()"
                            class="w-4 h-4 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white bg-white dark:bg-[#141414]">
                        <div class="min-w-0 flex-1">
                            <span class="font-medium text-[#171717] dark:text-[#ededed] block truncate">{{ $mm->name }}</span>
                            <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">{{ $mm->district }}</span>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="shrink-0 px-6 py-4 flex items-center justify-between border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
            <span id="assign-mitra-counter" class="text-xs font-mono text-[#0070f3]">0 mitra dipilih</span>
            <div class="flex items-center gap-2.5">
                <button type="button" onclick="closeDrawer('assign-mitras-modal')"
                    class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                    Batal
                </button>
                <button type="submit" class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    Simpan Peserta
                </button>
            </div>
        </div>
    </form>
</x-drawer>

<!-- Modal Daftar Peserta Mitra per Periode -->
<x-modal id="period-mitras-modal" title="Daftar Peserta Mitra" title-id="pm-title" subtitle-id="pm-subtitle"
    max-width="max-w-2xl">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 text-xs font-mono">
            <span id="pm-count-badge"
                class="px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#171717] dark:text-[#ededed] font-semibold">
                0 Mitra
            </span>
            <span id="pm-scored-badge" class="text-[#888888] dark:text-[#707070]">0 dinilai</span>
        </div>
        <input type="text" id="pm-search" oninput="filterPeriodMitrasList()" placeholder="Cari nama atau kecamatan..."
            class="w-full sm:w-64 h-8.5 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-[#767676]">
    </div>

    <div id="pm-list"
        class="max-h-[55vh] overflow-y-auto divide-y divide-[#ebebeb] dark:divide-[#262626] border border-[#ebebeb] dark:border-[#262626] rounded-md bg-white dark:bg-[#0a0a0a]">
    </div>

    <div class="pt-1 flex items-center justify-between gap-2.5  dark:border-[#262626]">
        @if(Auth::user()->canManageParticipants())
            <button type="button" id="pm-manage-btn" onclick="openAssignFromPeriodMitrasModal()"
                class="h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-sm font-medium text-[#171717] dark:text-[#ededed] transition">
                Kelola Peserta
            </button>
        @else
            <span></span>
        @endif
        <button type="button" onclick="closeModal('period-mitras-modal')"
            class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">
            Tutup
        </button>
    </div>
</x-modal>

@php
    $periodsUpdateUrlTpl = route('periods.update', ['period' => '__ID__']);
    $periodsAssignUrlTpl = route('periods.assign-mitras', ['period' => '__ID__']);
    $masterMitrasPayload = $masterMitras->map(fn ($m) => [
        'id' => $m->id,
        'name' => $m->name,
        'district' => $m->district,
        'url' => route('mitras.show', $m),
    ])->values()->all();

    $periodMitrasMap = $periods->mapWithKeys(fn ($p) => [
        $p->id => [
            'id' => $p->id,
            'year' => $p->year,
            'survey_name' => $p->survey_name,
            'date_range' => $p->start_date->translatedFormat('d M Y').' – '.$p->end_date->translatedFormat('d M Y'),
            'is_restricted' => $p->assigned_mitras_count > 0,
            'assigned_ids' => $p->assignedMitras->pluck('id')->values()->all(),
            'scored_ids' => $p->sawResults->pluck('mitra_id')->values()->all(),
            'mitras' => $p->assigned_mitras_count > 0
                ? $p->assignedMitras->sortBy('name')->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'district' => $m->district,
                    'url' => route('mitras.show', $m),
                ])->values()->all()
                : null,
        ],
    ]);
@endphp
<script>
const periodsUpdateUrlTemplate = @json($periodsUpdateUrlTpl);
const periodsAssignUrlTemplate = @json($periodsAssignUrlTpl);
const masterMitrasPayload = @json($masterMitrasPayload);
const periodMitrasMap = @json($periodMitrasMap);
let activePeriodMitrasId = null;

function escPeriodHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function openPeriodMitrasModal(periodId) {
    const data = periodMitrasMap[periodId];
    if (!data) return;

    activePeriodMitrasId = periodId;
    const list = data.is_restricted ? (data.mitras || []) : masterMitrasPayload;
    const scoredSet = new Set((data.scored_ids || []).map(Number));

    document.getElementById('pm-title').textContent = data.survey_name;
    document.getElementById('pm-subtitle').textContent =
        `${data.year} • ${data.date_range} • ` + (data.is_restricted ? 'Peserta terpilih' : 'Semua mitra aktif Master Data');
    document.getElementById('pm-count-badge').textContent =
        data.is_restricted ? `${list.length} Mitra Terpilih` : `Semua (${list.length} Mitra Aktif)`;
    document.getElementById('pm-scored-badge').textContent = `${scoredSet.size} sudah dinilai`;

    const searchInput = document.getElementById('pm-search');
    searchInput.value = '';

    const container = document.getElementById('pm-list');
    if (list.length === 0) {
        container.innerHTML = '<div class="p-6 text-center text-sm text-[#888888] dark:text-[#707070]">Belum ada mitra peserta pada kegiatan ini.</div>';
    } else {
        container.innerHTML = list.map((m, idx) => {
            const isScored = scoredSet.has(Number(m.id));
            const statusHtml = isScored
                ? '<span class="shrink-0 text-[11px] font-mono px-2 py-0.5 rounded border border-[#0070f3]/30 bg-[#d3e5ff]/30 dark:bg-[#0070f3]/15 text-[#0070f3]">Dinilai</span>'
                : '<span class="shrink-0 text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#888888] dark:text-[#707070]">Belum</span>';
            const searchKey = `${m.name || ''} ${m.district || ''}`.toLowerCase();

            return `
                <div data-pm-row data-search="${escPeriodHtml(searchKey)}"
                    class="flex items-center justify-between gap-3 px-3.5 py-2.5 hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-6 text-center font-mono text-xs text-[#888888] dark:text-[#707070] shrink-0">${idx + 1}</span>
                        <div class="min-w-0">
                            <a href="${escPeriodHtml(m.url)}" class="text-sm font-medium text-[#171717] dark:text-[#ededed] hover:text-[#0070f3] block truncate">
                                ${escPeriodHtml(m.name)}
                            </a>
                            <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block truncate">
                                ${escPeriodHtml(m.district)}
                            </span>
                        </div>
                    </div>
                    ${statusHtml}
                </div>
            `;
        }).join('');
    }

    openModal('period-mitras-modal');
}

function filterPeriodMitrasList() {
    const q = (document.getElementById('pm-search')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#pm-list [data-pm-row]').forEach((row) => {
        const key = row.getAttribute('data-search') || '';
        row.classList.toggle('hidden', q !== '' && !key.includes(q));
    });
}

function openAssignFromPeriodMitrasModal() {
    const data = periodMitrasMap[activePeriodMitrasId];
    if (!data) return;
    closeModal('period-mitras-modal');
    openAssignMitrasModal(data.id, data.survey_name, data.assigned_ids || []);
}

function syncPeriodDateBounds(yearId, startId, endId, adjustValues = false, hintId = null) {
    const yearInput = document.getElementById(yearId);
    const startInput = document.getElementById(startId);
    const endInput = document.getElementById(endId);
    const hintEl = hintId ? document.getElementById(hintId) : null;
    if (!yearInput || !startInput || !endInput) return;

    const year = parseInt(yearInput.value, 10);
    if (!Number.isInteger(year) || year < 2020 || year > 2100) {
        startInput.value = '';
        endInput.value = '';
        startInput.removeAttribute('min');
        startInput.removeAttribute('max');
        endInput.removeAttribute('min');
        endInput.removeAttribute('max');
        startInput.disabled = true;
        endInput.disabled = true;
        if (hintEl) {
            hintEl.textContent = 'Pilih tahun terlebih dahulu untuk memilih tanggal mulai & selesai.';
        }
        return;
    }

    startInput.disabled = false;
    endInput.disabled = false;

    const minDate = `${year}-01-01`;
    const maxDate = `${year}-12-31`;

    const clampToYear = (val) => {
        if (!val || !/^\d{4}-\d{2}-\d{2}$/.test(val)) return val;
        const [, mm, dd] = val.split('-');
        const maxDay = new Date(year, parseInt(mm, 10), 0).getDate();
        const clampedDay = String(Math.min(parseInt(dd, 10), maxDay)).padStart(2, '0');
        return `${year}-${mm}-${clampedDay}`;
    };

    if (adjustValues) {
        if (startInput.value && !startInput.value.startsWith(`${year}-`)) {
            startInput.value = clampToYear(startInput.value);
        }
        if (endInput.value && !endInput.value.startsWith(`${year}-`)) {
            endInput.value = clampToYear(endInput.value);
        }
    }

    startInput.min = minDate;
    startInput.max = maxDate;
    endInput.max = maxDate;
    endInput.min = (startInput.value && startInput.value >= minDate && startInput.value <= maxDate)
        ? startInput.value
        : minDate;

    if (endInput.value && startInput.value && endInput.value < startInput.value) {
        endInput.value = startInput.value;
    }

    if (hintEl) {
        hintEl.textContent = `Tanggal dikunci pada tahun ${year} (01/01/${year} – 31/12/${year}).`;
    }
}

function openEditPeriodModal(data) {
    document.getElementById('edit-period-form').action = periodsUpdateUrlTemplate.replace('__ID__', data.id);
    const editYearSelect = document.getElementById('edit-period-year');
    const yearStr = String(data.year);
    if (!Array.from(editYearSelect.options).some(opt => opt.value === yearStr)) {
        const opt = document.createElement('option');
        opt.value = yearStr;
        opt.textContent = yearStr;
        editYearSelect.appendChild(opt);
    }
    editYearSelect.value = yearStr;
    document.getElementById('edit-period-survey').value = data.survey_name ?? '';
    document.getElementById('edit-period-start').value = data.start_date;
    document.getElementById('edit-period-end').value = data.end_date;
    document.getElementById('edit-period-status').value = data.status;
    syncPeriodDateBounds('edit-period-year', 'edit-period-start', 'edit-period-end', false);
    openDrawer('edit-period-modal');
}

let assignPreSelectAllSet = null;

function openAssignMitrasModal(periodId, title, assignedIds) {
    assignPreSelectAllSet = null;
    document.getElementById('assign-mitras-form').action = periodsAssignUrlTemplate.replace('__ID__', periodId);
    document.getElementById('assign-mitras-subtitle').textContent = title;
    document.getElementById('assign-mitra-search').value = '';
    const list = document.getElementById('assign-mitra-list');
    const selectedSet = new Set((assignedIds || []).map(Number));
    list.querySelectorAll('label').forEach(label => label.classList.remove('hidden'));
    list.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        cb.checked = selectedSet.has(Number(cb.value));
    });
    updateSelectedMitraCounter();
    openDrawer('assign-mitras-modal');
}

function filterMitraCheckboxes(input, listId) {
    const q = input.value.toLowerCase().trim();
    const list = document.getElementById(listId);
    list.querySelectorAll('label').forEach(label => {
        const text = label.getAttribute('data-search') || '';
        label.classList.toggle('hidden', q !== '' && !text.includes(q));
    });
    if (listId === 'create-mitra-list') {
        syncCreateSelectAllState();
    } else if (listId === 'assign-mitra-list') {
        updateSelectedMitraCounter();
    }
}

function toggleCreateSelectAll(checked) {
    const checkboxes = document.querySelectorAll('#create-mitra-list label:not(.hidden) input[type="checkbox"]');
    checkboxes.forEach(cb => {
        cb.checked = checked;
    });
    syncCreateSelectAllState();
}

function syncCreateSelectAllState() {
    const selectAll = document.getElementById('create-mitra-select-all');
    const counter = document.getElementById('create-mitra-counter');
    const visible = Array.from(document.querySelectorAll('#create-mitra-list label:not(.hidden) input[type="checkbox"]'));
    const allChecked = document.querySelectorAll('#create-mitra-list input[type="checkbox"]:checked').length;

    if (selectAll) {
        const visibleChecked = visible.filter(cb => cb.checked).length;
        selectAll.checked = visible.length > 0 && visibleChecked === visible.length;
        selectAll.indeterminate = visibleChecked > 0 && visibleChecked < visible.length;
    }

    if (counter) {
        counter.textContent = allChecked > 0 ? `${allChecked} mitra dipilih` : '0 mitra dipilih';
        counter.className = allChecked > 0
            ? 'text-xs font-mono text-[#0070f3]'
            : 'text-xs font-mono text-[#888888] dark:text-[#707070]';
    }
}

function toggleAllMitras(listId, checked) {
    const list = document.getElementById(listId);
    const checkboxes = Array.from(list.querySelectorAll('label:not(.hidden) input[type="checkbox"]'));
    if (checked) {
        assignPreSelectAllSet = new Set(
            checkboxes.filter(cb => cb.checked).map(cb => Number(cb.value))
        );
        checkboxes.forEach(cb => {
            cb.checked = true;
        });
    } else if (assignPreSelectAllSet && assignPreSelectAllSet.size > 0) {
        checkboxes.forEach(cb => {
            cb.checked = assignPreSelectAllSet.has(Number(cb.value));
        });
        assignPreSelectAllSet = null;
    } else {
        checkboxes.forEach(cb => {
            cb.checked = false;
        });
        assignPreSelectAllSet = null;
    }
    updateSelectedMitraCounter();
}

function updateSelectedMitraCounter() {
    const selectAll = document.getElementById('assign-mitra-select-all');
    const visible = Array.from(document.querySelectorAll('#assign-mitra-list label:not(.hidden) input[type="checkbox"]'));
    const count = document.querySelectorAll('#assign-mitra-list input[type="checkbox"]:checked').length;

    if (selectAll) {
        const visibleChecked = visible.filter(cb => cb.checked).length;
        selectAll.checked = visible.length > 0 && visibleChecked === visible.length;
        selectAll.indeterminate = visibleChecked > 0 && visibleChecked < visible.length;
    }

    const counter = document.getElementById('assign-mitra-counter');
    if (counter) {
        counter.textContent = count > 0 ? `${count} mitra dipilih` : '0 mitra dipilih';
        counter.className = count > 0
            ? 'text-xs font-mono text-[#0070f3]'
            : 'text-xs font-mono text-[#888888] dark:text-[#707070]';
    }
}
</script>
@endsection
