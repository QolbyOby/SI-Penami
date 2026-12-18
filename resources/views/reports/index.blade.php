@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-3 ">
        <div>
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Laporan &amp; Perangkingan Akhir</h1>
        </div>

        @php
            $activeFilterParams = array_filter([
                'district' => request('district'),
                'search' => request('search'),
                'min_activities' => $minActivities !== '' ? $minActivities : null,
            ], fn ($v) => $v !== null && $v !== '');

            $cumulativeExportParams = array_merge(['year' => $selectedYear], $activeFilterParams);
        @endphp
        <div class="flex flex-wrap items-center gap-2.5">
            @if(Auth::user()->isAdmin() || Auth::user()->isViewer() || Auth::user()->isPegawai())
                <a href="{{ route('workloads.index', ['year' => $selectedYear !== 'all' ? $selectedYear : date('Y')]) }}"
                    class="h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium flex items-center transition">
                    Kalender Beban Kerja
                </a>
            @endif
            @if($mode === 'cumulative')
                <a href="{{ route('reports.cumulative.export-csv', $cumulativeExportParams) }}"
                    class="h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium flex items-center transition">
                    Ekspor CSV
                </a>
                <a href="{{ route('reports.cumulative.print', $cumulativeExportParams) }}" target="_blank"
                    class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium flex items-center transition">
                    Cetak PDF Resmi
                </a>
            @elseif($mode === 'period' && $period)
                <a href="{{ route('reports.export-csv', array_merge(['period' => $period], $activeFilterParams)) }}"
                    class="h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium flex items-center transition">
                    Ekspor CSV
                </a>
                <a href="{{ route('reports.print', array_merge(['period' => $period], $activeFilterParams)) }}" target="_blank"
                    class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium flex items-center transition">
                    Cetak PDF Resmi
                </a>
            @endif
        </div>
    </div>

    <!-- Mode Switcher Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[#ebebeb] dark:border-[#262626] pb-3">
        <a href="{{ route('reports.index', ['mode' => 'cumulative', 'year' => $selectedYear, 'min_activities' => $minActivities, 'district' => request('district'), 'search' => request('search')]) }}"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-md text-sm font-medium transition border {{ $mode === 'cumulative' ? 'bg-[#171717] text-white dark:bg-white dark:text-black border-[#171717] dark:border-white' : 'bg-white dark:bg-[#0a0a0a] text-[#666666] dark:text-[#a1a1a1] border-[#ebebeb] dark:border-[#262626] hover:text-black dark:hover:text-white' }}">
            <span>Akumulatif Seluruh Mitra</span>
            <span class="px-1.5 py-0.5 rounded text-xs font-mono leading-none {{ $mode === 'cumulative' ? 'bg-white/15 dark:bg-black/10 text-white dark:text-black' : 'bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4]' }}">
                {{ $selectedYear === 'all' ? 'Semua Tahun' : $selectedYear }}
            </span>
        </a>
        <a href="{{ route('reports.index', ['mode' => 'period', 'year' => $selectedYear, 'period_id' => $period?->id, 'min_activities' => $minActivities, 'district' => request('district'), 'search' => request('search')]) }}"
            class="px-4 py-2 rounded-md text-sm font-medium transition border {{ $mode === 'period' ? 'bg-[#171717] text-white dark:bg-white dark:text-black border-[#171717] dark:border-white' : 'bg-white dark:bg-[#0a0a0a] text-[#666666] dark:text-[#a1a1a1] border-[#ebebeb] dark:border-[#262626] hover:text-black dark:hover:text-white' }}">
            Per Kegiatan Survei
        </a>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-3.5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 text-sm">
            <input type="hidden" name="mode" value="{{ $mode }}">
            @if($mode === 'period' && $period)
                <input type="hidden" name="period_id" value="{{ $period->id }}">
            @endif

            @php
                $reportYearOptions = array_merge(
                    [['value' => 'all', 'label' => 'Semua Tahun']],
                    $years->map(fn ($yr) => ['value' => (string) $yr, 'label' => 'Tahun '.$yr])->all()
                );
                $reportLoadOptions = [
                    ['value' => '', 'label' => 'Semua Beban Kegiatan'],
                    ['value' => 'gt_5', 'label' => 'Overload (> 5 Kegiatan)'],
                    ['value' => 'gte_3', 'label' => 'Sering (≥ 3 Kegiatan)'],
                    ['value' => 'gt_0', 'label' => 'Sudah Ikut (≥ 1 Kegiatan)'],
                    ['value' => '0', 'label' => 'Belum Ikut (0 / N/A)'],
                ];
                $reportDistrictOptions = array_merge(
                    [['value' => '', 'label' => 'Semua Kecamatan']],
                    collect($districts)->map(fn ($d) => ['value' => $d, 'label' => $d])->all()
                );
            @endphp

            <div class="lg:col-span-2">
                <x-select name="year" :value="$selectedYear" :options="$reportYearOptions" :mono="true" />
            </div>

            @if($mode === 'period')
            <div class="sm:col-span-2 lg:col-span-3" data-action-menu>
                <button type="button" data-action-menu-trigger data-action-menu-align="left" aria-haspopup="menu" aria-expanded="false"
                    class="w-full h-9 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414] hover:border-[#a1a1a1] dark:hover:border-[#404040] text-sm font-medium text-[#171717] dark:text-[#ededed] flex items-center justify-between gap-2 transition">
                    @if($period)
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $period->year }}</span>
                            <span class="truncate">{{ $period->survey_name }}</span>
                        </span>
                    @else
                        <span class="text-[#888888] truncate">Belum ada kegiatan pada tahun ini</span>
                    @endif
                    <svg class="w-4 h-4 text-[#888888] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                </button>

                <div data-action-menu-panel role="menu"
                    class="fixed z-50 hidden max-h-72 overflow-y-auto max-w-[calc(100vw-16px)] sm:max-w-md py-1.5 rounded-lg bg-white dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] shadow-lg text-left opacity-0 scale-95 -translate-y-1 transition duration-150 ease-out">
                    @forelse($periods as $p)
                        <a href="{{ route('reports.index', array_merge(['mode' => 'period', 'year' => $selectedYear, 'period_id' => $p->id], $activeFilterParams)) }}" role="menuitem"
                            class="flex items-center gap-2 w-full px-3 py-2 text-xs transition {{ $period && $period->id == $p->id ? 'bg-[#fafafa] dark:bg-[#1f1f1f] font-semibold text-[#171717] dark:text-white' : 'text-[#4d4d4d] dark:text-[#a1a1a1] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] hover:text-[#171717] dark:hover:text-white' }}">
                            <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $p->year }}</span>
                            <span class="truncate">{{ $p->survey_name }}</span>
                        </a>
                    @empty
                        <div class="px-3 py-2 text-xs text-[#888888]">Belum ada kegiatan pada tahun ini</div>
                    @endforelse
                </div>
            </div>
            @endif

            <div class="{{ $mode === 'period' ? 'lg:col-span-2' : 'lg:col-span-3' }}">
                <x-select name="min_activities" :value="$minActivities ?? ''" :options="$reportLoadOptions" />
            </div>

            <div class="{{ $mode === 'period' ? 'lg:col-span-2' : 'lg:col-span-3' }}">
                <x-select name="district" :value="request('district', '')" :options="$reportDistrictOptions" />
            </div>

            <div class="{{ $mode === 'period' ? 'lg:col-span-2' : 'lg:col-span-3' }}">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIK..."
                    class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-[#767676] text-sm">
            </div>

            <div class="sm:col-span-2 lg:col-span-1 flex items-center gap-1">
                <button type="submit" class="w-full h-9 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    Saring
                </button>
            </div>
        </form>
    </div>

    <!-- Ranked Table -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div tabindex="0" role="region" aria-label="Tabel Laporan Perangkingan Mitra" class="overflow-x-auto lg:overflow-visible">
            <table class="w-full text-left border-separate border-spacing-0 text-sm">
                <thead>
                    <tr class="text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs [&_th]:sticky [&_th]:top-0 lg:[&_th]:top-14 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                        <th class="py-3 px-4 w-20 text-center rounded-tl-lg">Peringkat</th>
                        <th class="py-3 px-4">Nama Mitra</th>
                        <th class="py-3 px-4">Kecamatan</th>
                        <th class="py-3 px-4 text-center w-28">
                            <span class="inline-flex items-center gap-1.5">
                                <span>Kegiatan</span>
                                <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[10px] font-mono normal-case leading-none">{{ $selectedYear === 'all' ? 'Total' : $selectedYear }}</span>
                            </span>
                        </th>
                        <th class="py-3 px-4 text-center w-24">Catatan</th>
                        <th class="py-3 px-4 text-right">{{ $mode === 'cumulative' ? 'Rata-rata V' : 'Nilai V' }}</th>
                        <th class="py-3 px-4 text-center w-56 rounded-tr-lg">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                    @if($mode === 'cumulative')
                        @forelse($cumulativeRows as $row)
                        @php
                            $m = $row->mitra;
                            $isOverload = $row->activities_count > 5;
                            $notesCount = count($mitraNotesMap[$m->id]['items'] ?? []);
                        @endphp
                        <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition {{ $row->activities_count === 0 ? 'opacity-65' : '' }}">
                            <td class="py-3.5 px-4 text-center font-mono font-medium text-base text-[#171717] dark:text-[#ededed]">
                                {{ $row->rank !== null ? $row->rank : '—' }}
                            </td>
                            <td class="py-3.5 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">
                                {{ $m->name }}
                            </td>
                            <td class="py-3.5 px-4 text-[#666666] dark:text-[#a1a1a1]">
                                {{ $m->district }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <x-badge as="button"
                                    :variant="$isOverload ? 'red' : ($row->activities_count > 0 ? 'blue' : 'neutral')"
                                    icon="calendar"
                                    :label="(string) $row->activities_count"
                                    onclick="openHistoryModal({{ $m->id }})"
                                    title="{{ $row->activities_count }} Kegiatan{{ $isOverload ? ' (Overload > 5)' : '' }} — klik untuk melihat rincian survei" />
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($notesCount > 0)
                                    <x-badge as="button" variant="blue" icon="note"
                                        :label="(string) $notesCount"
                                        onclick="openNotesModal({{ $m->id }})"
                                        title="Klik untuk membaca {{ $notesCount }} catatan narasi" />
                                @else
                                    <span class="text-xs font-mono text-[#cccccc] dark:text-[#404040]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold text-base text-[#171717] dark:text-[#ededed]">
                                {{ $row->avg_final_score !== null ? number_format((float) $row->avg_final_score, 3) : 'N/A' }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @php
                                    $recVariant = match (true) {
                                        $row->status === 'failed_minimum' => 'red',
                                        $row->status === 'na' => 'dashed',
                                        $row->recommendation === 'Sangat Layak' => 'green',
                                        $row->recommendation === 'Layak' => 'blue',
                                        default => 'amber',
                                    };
                                @endphp
                                @if($row->status === 'failed_minimum')
                                    <x-tooltip align="right" class="inline-flex">
                                        <x-badge variant="red" :label="$row->recommendation" :count="$row->failed_count > 0 ? $row->failed_count.'x' : null" class="cursor-help" />
                                        <x-slot:content>
                                            <div class="pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
                                                <p class="text-xs font-semibold text-[#ee0000]">Catatan Batas Minimum</p>
                                                <p class="text-[11px] text-[#888888] dark:text-[#707070] mt-0.5">{{ $m->name }} &bull; {{ $row->failed_count }} kegiatan di bawah batas min</p>
                                            </div>
                                            <div class="mt-2.5 space-y-2">
                                                @foreach($row->failed_details as $fd)
                                                    <div class="rounded border border-[#ee0000]/20 bg-[#f7d4d6]/20 dark:bg-[#ee0000]/10 px-2.5 py-2 text-xs">
                                                        <div class="flex items-center gap-1.5 font-medium text-[#171717] dark:text-[#ededed]">
                                                            <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[10px] font-mono leading-none">{{ $fd['year'] }}</span>
                                                            <span class="truncate">{{ $fd['survey'] }}</span>
                                                        </div>
                                                        @if(!empty($fd['notes']))
                                                            <ul class="mt-1 space-y-0.5 text-[11px] font-mono text-[#ee0000]">
                                                                @foreach($fd['notes'] as $fn)
                                                                    <li>&bull; {{ $fn }}</li>
                                                                @endforeach
                                                            </ul>
                                                        @else
                                                            <p class="mt-1 text-[11px] font-mono text-[#ee0000]">Ada kriteria di bawah batas minimum.</p>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </x-slot:content>
                                    </x-tooltip>
                                @else
                                    <x-badge :variant="$recVariant" :label="$row->recommendation" />
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                                Tidak ada data mitra Master yang sesuai dengan filter.
                            </td>
                        </tr>
                        @endforelse
                    @else
                        @forelse($sawResults as $res)
                        @php
                            $actCount = ($allYearSawResults->get($res->mitra_id) ?? collect())->count();
                            $isOverload = $actCount > 5;
                            $notesCount = count($mitraNotesMap[$res->mitra_id]['items'] ?? []);
                        @endphp
                        <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                            <td class="py-3.5 px-4 text-center font-mono font-medium text-base text-[#171717] dark:text-[#ededed]">
                                {{ $res->rank }}
                            </td>
                            <td class="py-3.5 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">
                                {{ $res->mitra->name }}
                            </td>
                            <td class="py-3.5 px-4 text-[#666666] dark:text-[#a1a1a1]">
                                {{ $res->mitra->district }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <x-badge as="button"
                                    :variant="$isOverload ? 'red' : 'blue'"
                                    icon="calendar"
                                    :label="(string) $actCount"
                                    onclick="openHistoryModal({{ $res->mitra_id }})"
                                    title="{{ $actCount }} Kegiatan{{ $isOverload ? ' (Overload > 5)' : '' }} — klik untuk melihat histori survei mitra ini" />
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($notesCount > 0)
                                    <x-badge as="button" variant="blue" icon="note"
                                        :label="(string) $notesCount"
                                        onclick="openNotesModal({{ $res->mitra_id }})"
                                        title="Klik untuk membaca {{ $notesCount }} catatan evaluasi" />
                                @else
                                    <span class="text-xs font-mono text-[#cccccc] dark:text-[#404040]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold text-base text-[#171717] dark:text-[#ededed]">
                                {{ number_format((float) $res->final_score, 3) }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @php
                                    $periodRecVariant = match (true) {
                                        $res->status === 'failed_minimum' => 'red',
                                        $res->recommendation === 'Sangat Layak' => 'green',
                                        $res->recommendation === 'Layak' => 'blue',
                                        default => 'amber',
                                    };
                                @endphp
                                @if($res->status === 'failed_minimum')
                                    @php $failedCritNotes = is_array($res->failed_criteria_notes) ? $res->failed_criteria_notes : []; @endphp
                                    <x-tooltip align="right" class="inline-flex">
                                        <x-badge variant="red" :label="$res->recommendation" :count="count($failedCritNotes) > 0 ? count($failedCritNotes) : null" class="cursor-help" />
                                        <x-slot:content>
                                            <div class="pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
                                                <p class="text-xs font-semibold text-[#ee0000]">Catatan Batas Minimum</p>
                                                <p class="text-[11px] text-[#888888] dark:text-[#707070] mt-0.5">{{ $res->mitra->name }}</p>
                                            </div>
                                            <div class="mt-2.5 rounded border border-[#ee0000]/20 bg-[#f7d4d6]/20 dark:bg-[#ee0000]/10 px-2.5 py-2 text-xs">
                                                @if($period)
                                                    <div class="flex items-center gap-1.5 font-medium text-[#171717] dark:text-[#ededed]">
                                                        <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[10px] font-mono leading-none">{{ $period->year }}</span>
                                                        <span class="truncate">{{ $period->survey_name }}</span>
                                                    </div>
                                                @endif
                                                @if(!empty($failedCritNotes))
                                                    <ul class="mt-1 space-y-0.5 text-[11px] font-mono text-[#ee0000]">
                                                        @foreach($failedCritNotes as $fn)
                                                            <li>&bull; {{ $fn }}</li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <p class="mt-1 text-[11px] font-mono text-[#ee0000]">Ada kriteria di bawah batas minimum.</p>
                                                @endif
                                            </div>
                                        </x-slot:content>
                                    </x-tooltip>
                                @else
                                    <x-badge :variant="$periodRecVariant" :label="$res->recommendation" />
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                                Belum ada data peringkat yang sesuai dengan pencarian.
                            </td>
                        </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>

        @if($mode === 'cumulative' && $cumulativeRows instanceof \Illuminate\Pagination\LengthAwarePaginator && $cumulativeRows->hasPages())
        <div class="p-4 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
            {{ $cumulativeRows->links() }}
        </div>
        @elseif($mode === 'period' && $sawResults instanceof \Illuminate\Pagination\LengthAwarePaginator && $sawResults->hasPages())
        <div class="p-4 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
            {{ $sawResults->links() }}
        </div>
        @endif
    </div>

    <!-- Panel Dasar Penentuan Kategori Rekomendasi -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] p-5 space-y-3">
        <h3 class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Dasar Penetapan Kategori Rekomendasi SPK</h3>
        <p class="text-xs text-[#888888] dark:text-[#707070]">
            Rekomendasi ditentukan dari ambang batas <strong>Cut-Off Nilai V</strong> (dapat diatur Admin di menu Kriteria) serta kelulusan <strong>Batas Minimum</strong> tiap kriteria (mitra tetap diranking sesuai Nilai V tanpa digugurkan).
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs pt-1">
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="font-mono font-semibold text-[#171717] dark:text-[#ededed] block">1. Sangat Layak</span>
                <span class="text-[#666666] dark:text-[#a1a1a1] mt-1 block">Lolos batas min &amp; Nilai V &ge; {{ number_format((float) $settings->excellent_cutoff, 3) }}</span>
            </div>
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="font-mono font-semibold text-[#171717] dark:text-[#ededed] block">2. Layak</span>
                <span class="text-[#666666] dark:text-[#a1a1a1] mt-1 block">Lolos batas min &amp; Nilai V {{ number_format((float) $settings->recommended_cutoff, 3) }} – {{ number_format((float) $settings->excellent_cutoff - 0.001, 3) }}</span>
            </div>
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="font-mono font-semibold text-[#171717] dark:text-[#ededed] block">3. Perlu Evaluasi</span>
                <span class="text-[#666666] dark:text-[#a1a1a1] mt-1 block">Lolos batas min, namun Nilai V &lt; {{ number_format((float) $settings->recommended_cutoff, 3) }}</span>
            </div>
            <div class="p-3 rounded-md border border-[#ee0000]/30 bg-[#f7d4d6]/15 dark:bg-[#ee0000]/10">
                <span class="font-mono font-semibold text-[#ee0000] block">4. Perlu Pembinaan</span>
                <span class="text-[#ee0000]/80 mt-1 block">Ada nilai kriteria di bawah batas minimum (tidak menggugurkan ranking)</span>
            </div>
            <div class="p-3 rounded-md border border-dashed border-[#a1a1a1] dark:border-[#404040] bg-[#fafafa] dark:bg-[#141414]">
                <span class="font-mono font-semibold text-[#888888] dark:text-[#707070] block">5. Belum Dinilai</span>
                <span class="text-[#888888] dark:text-[#707070] mt-1 block">Terdaftar di Master, namun 0 kegiatan pada periode ini</span>
            </div>
        </div>
    </div>

    <!-- Modal Gabungan Catatan Open-Text -->
    <x-modal id="notes-modal" title="Catatan Narasi Mitra" title-id="notes-modal-title" subtitle-id="notes-modal-subtitle"
        max-width="max-w-2xl">
        <div id="notes-modal-body" class="space-y-2.5"></div>
        <div class="pt-3 flex justify-end border-t border-[#ebebeb] dark:border-[#262626]">
            <button type="button" onclick="closeModal('notes-modal')"
                class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">
                Tutup
            </button>
        </div>
    </x-modal>

    <!-- Modal Histori Survei Mitra (Tanpa Keluar Halaman) -->
    <x-modal id="history-modal" title="Histori Kegiatan Mitra" title-id="hist-title" subtitle-id="hist-subtitle"
        max-width="max-w-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 text-sm">
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Total Kegiatan Diikuti</span>
                <span id="hist-count" class="text-xl font-mono font-semibold text-[#171717] dark:text-[#ededed]">0</span>
            </div>
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Rata-rata Skor SAW</span>
                <span id="hist-avg" class="text-xl font-mono font-semibold text-[#0070f3]">N/A</span>
            </div>
        </div>

        <div id="hist-body" class="space-y-3"></div>

        <div class="pt-3 flex justify-end border-t border-[#ebebeb] dark:border-[#262626]">
            <button type="button" onclick="closeModal('history-modal')"
                class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">
                Tutup
            </button>
        </div>
    </x-modal>
</div>

<script>
const mitraHistoriesData = @json($mitraHistories);
const mitraNotesData = @json($mitraNotesMap);
const canEvalReports = @json(Auth::user()->canEvaluate());

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function openNotesModal(mitraId) {
    const data = mitraNotesData[mitraId];
    if (!data) return;

    document.getElementById('notes-modal-title').textContent = data.mitra_name;
    document.getElementById('notes-modal-subtitle').textContent = 'NIK: ' + data.mitra_nik + ' • ' + data.mitra_district + ' • ' + (data.items ? data.items.length : 0) + ' catatan dari ' + data.total_activities + ' kegiatan';

    const body = document.getElementById('notes-modal-body');
    if (!data.items || data.items.length === 0) {
        body.innerHTML = '<div class="p-6 text-center text-sm text-[#888888] dark:text-[#707070] border border-dashed border-[#ebebeb] dark:border-[#262626] rounded-md">Belum ada catatan narasi yang diisi untuk mitra ini.</div>';
    } else {
        body.innerHTML = data.items.map(it => `
            <div class="p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <div class="flex items-center justify-between gap-2 text-xs font-mono text-[#171717] dark:text-[#ededed] mb-1">
                    <span class="inline-flex items-center gap-1.5 font-sans font-medium"><span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">${escapeHtml(it.year)}</span><span>${escapeHtml(it.survey_name)}</span></span>
                    <span class="text-[#888888] dark:text-[#707070]">${escapeHtml(it.date_range)}</span>
                </div>
                <p class="text-sm text-[#171717] dark:text-[#ededed] leading-relaxed">${escapeHtml(it.notes)}</p>
            </div>
        `).join('');
    }

    openModal('notes-modal');
}

function openHistoryModal(mitraId) {
    const data = mitraHistoriesData[mitraId];
    if (!data) return;

    document.getElementById('hist-title').textContent = data.mitra_name;
    document.getElementById('hist-subtitle').textContent = 'NIK: ' + data.mitra_nik + ' • ' + data.mitra_district + ' • ' + data.year_label;
    document.getElementById('hist-count').textContent = data.activities_count + ' Kegiatan';
    document.getElementById('hist-avg').textContent = data.avg_score;

    const body = document.getElementById('hist-body');
    if (!data.items || data.items.length === 0) {
        body.innerHTML = '<div class="p-6 text-center text-sm text-[#888888] dark:text-[#707070] border border-dashed border-[#ebebeb] dark:border-[#262626] rounded-md">Mitra ini belum terlibat dalam kegiatan evaluasi apa pun pada periode/tahun yang dipilih (Nilai: N/A).</div>';
    } else {
        body.innerHTML = data.items.map(item => {
            const scoresBadges = (item.scores || []).map(s => {
                const cls = s.is_fail
                    ? 'border-[#ee0000]/40 text-[#ee0000] bg-[#f7d4d6]/30 dark:bg-[#ee0000]/15'
                    : 'border-[#ebebeb] dark:border-[#262626] text-[#4d4d4d] dark:text-[#a1a1a1] bg-white dark:bg-[#0a0a0a]';
                return `<span class="text-xs font-mono px-2 py-0.5 rounded border ${cls}">${escapeHtml(s.name)}: <strong>${escapeHtml(s.score)}</strong></span>`;
            }).join('');

            const noteHtml = item.notes
                ? `<p class="text-xs text-[#4d4d4d] dark:text-[#a1a1a1] mt-2 pt-2 border-t border-[#ebebeb] dark:border-[#262626]"><strong>Catatan Narasi:</strong> ${escapeHtml(item.notes)}</p>`
                : '';

            const auditParts = [];
            if (item.assessed_by) auditParts.push(`Dinilai: ${escapeHtml(item.assessed_by)} (${escapeHtml(item.assessed_at)})`);
            if (item.updated_by) auditParts.push(`Diubah: ${escapeHtml(item.updated_by)} (${escapeHtml(item.updated_at_score)})`);
            const auditHtml = auditParts.length > 0
                ? `<p class="text-[11px] font-mono text-[#888888] dark:text-[#707070] mt-1">${auditParts.join(' &bull; ')}</p>`
                : '';

            const evalLinkHtml = canEvalReports
                ? `<a href="${escapeHtml(item.eval_url)}" class="text-[#0070f3] hover:underline font-mono">Buka Form Penilaian</a>`
                : '<span></span>';

            return `
                <div class="p-4 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <a href="${escapeHtml(item.period_report_url)}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#171717] dark:text-[#ededed] hover:underline" title="Buka perangkingan per kegiatan untuk periode ini">
                                <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">${escapeHtml(item.year)}</span>
                                <span>${escapeHtml(item.survey_name)}</span>
                            </a>
                            <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block mt-0.5">
                                ${escapeHtml(item.date_range)}
                            </span>
                            ${auditHtml}
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <span class="text-xs font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-[#171717] dark:text-[#ededed]">
                                Peringkat #${escapeHtml(item.rank)}
                            </span>
                            <span class="text-sm font-mono font-semibold text-[#171717] dark:text-[#ededed]">
                                V = ${escapeHtml(item.final_score)}
                            </span>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mt-3">${scoresBadges}</div>
                    ${noteHtml}
                    <div class="mt-2.5 flex items-center justify-between text-xs">
                        <span class="font-mono ${item.status === 'failed_minimum' ? 'text-[#ee0000]' : 'text-[#888888] dark:text-[#707070]'}">${escapeHtml(item.recommendation)}</span>
                        ${evalLinkHtml}
                    </div>
                </div>
            `;
        }).join('');
    }

    openModal('history-modal');
}
</script>
@endsection
