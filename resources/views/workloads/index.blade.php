@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-3">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">
                Kalender Kegiatan &amp; Pemerataan Beban Kerja Mitra
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <form method="GET" action="{{ route('workloads.index') }}" class="inline-flex items-center gap-2">
                @if($selectedMitraId !== null)
                    <input type="hidden" name="mitra_id" value="{{ $selectedMitraId }}">
                @endif
                @if($selectedDistrict !== '')
                    <input type="hidden" name="district" value="{{ $selectedDistrict }}">
                @endif
                @if($loadStatus !== 'all')
                    <input type="hidden" name="load_status" value="{{ $loadStatus }}">
                @endif
                @if($search !== '')
                    <input type="hidden" name="search" value="{{ $search }}">
                @endif
                @php
                    $workloadYearOptions = $years->map(fn ($yr) => ['value' => $yr, 'label' => (string) $yr])->all();
                @endphp
                <x-select name="year" :value="$selectedYear" :options="$workloadYearOptions"
                    :full-width="false" align="right" :mono="true" class="min-w-[92px]" />
            </form>

            @if(Auth::user()->isAdmin())
                <a href="{{ route('periods.index', ['year' => $selectedYear]) }}"
                    class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-sm font-medium text-[#171717] dark:text-[#ededed] transition">
                    <span>Kelola Periode &amp; Peserta</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 4 Summary KPI Cards (Statis) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between gap-8">
            <span class="inline-flex items-center gap-1.5 text-xs font-mono tracking-wider text-[#888888] dark:text-[#707070]">
                <span>Kegiatan Survei</span>
                <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] leading-none">{{ $selectedYear }}</span>
            </span>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-mono font-semibold text-[#171717] dark:text-[#ededed]">{{ $summary['total_periods'] }}</span>
                <span class="text-xs font-mono {{ $summary['overlap_pairs'] > 0 ? 'text-[#ee0000]' : 'text-[#0070f3]' }}">
                    {{ $summary['overlap_pairs'] }} irisan jadwal
                </span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between gap-8">
            <span class="text-xs font-mono tracking-wider text-[#888888] dark:text-[#707070] block">Mitra Overload (&gt; 5 Kegiatan)</span>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-mono font-semibold text-[#ee0000]">{{ $summary['overload_count'] }}</span>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">
                    {{ $summary['conflict_mitra_count'] }} bentrok jadwal
                </span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between gap-8">
            <span class="text-xs font-mono tracking-wider text-[#888888] dark:text-[#707070] block">Mitra Beban Normal (1–5)</span>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-mono font-semibold text-[#0070f3]">{{ $summary['normal_count'] }}</span>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">dari {{ $summary['total_mitras'] }} Master</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between gap-8">
            <span class="text-xs font-mono tracking-wider text-[#888888] dark:text-[#707070] block">Belum Dilibatkan (0 / N/A)</span>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-mono font-semibold text-[#171717] dark:text-[#ededed]">{{ $summary['unassigned_count'] }}</span>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Siap pemerataan tugas</span>
            </div>
        </div>
    </div>

    <!-- Section 1: Kalender Jadwal & Deteksi Irisan Kegiatan (Gantt Chart Jan-Des) -->
    <div id="kalender-jadwal" class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden scroll-mt-6">
        <div class="px-5 py-3.5 border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">
                    @if($selectedMitra)
                        Kalender Event &amp; Irisan: {{ $selectedMitra->name }} — Tahun {{ $selectedYear }}
                    @else
                        Kalender Jadwal &amp; Deteksi Irisan Kegiatan — Tahun {{ $selectedYear }}
                    @endif
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form method="GET" action="{{ route('workloads.index') }}#kalender-jadwal" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="year" value="{{ $selectedYear }}">
                    @if($selectedDistrict !== '')
                        <input type="hidden" name="district" value="{{ $selectedDistrict }}">
                    @endif
                    @if($loadStatus !== 'all')
                        <input type="hidden" name="load_status" value="{{ $loadStatus }}">
                    @endif
                    @if($search !== '')
                        <input type="hidden" name="search" value="{{ $search }}">
                    @endif

                    @php
                        $calendarMitraOptions = array_merge(
                            [['value' => '', 'label' => 'Semua Kegiatan', 'count' => $periods->count()]],
                            $masterMitras->map(fn ($mm) => ['value' => $mm->id, 'label' => $mm->name])->all()
                        );
                    @endphp
                    <x-select name="mitra_id" :value="$selectedMitraId ?? ''" :options="$calendarMitraOptions"
                        size="sm" :full-width="false" align="right" class="min-w-[200px] max-w-[240px]" />
                    @if($selectedMitraId !== null)
                        <a href="{{ route('workloads.index', array_filter(['year' => $selectedYear, 'district' => $selectedDistrict !== '' ? $selectedDistrict : null, 'load_status' => $loadStatus !== 'all' ? $loadStatus : null, 'search' => $search !== '' ? $search : null])) }}#kalender-jadwal"
                            class="h-8 px-2.5 inline-flex items-center rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-xs font-mono text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white transition">
                            Reset
                        </a>
                    @endif
                </form>

                <div class="hidden sm:block h-4 w-px bg-[#ebebeb] dark:bg-[#262626]"></div>

                <div class="flex items-center gap-3 text-xs font-mono">
                    <span class="inline-flex items-center gap-1.5 text-[#4d4d4d] dark:text-[#a1a1a1]">
                        <span class="w-2.5 h-2.5 rounded-xs bg-[#0070f3]"></span> Normal
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[#ee0000]">
                        <span class="w-2.5 h-2.5 rounded-xs bg-[#ee0000]"></span> Beririsan Jadwal
                    </span>
                </div>
            </div>
        </div>

        <div class="p-5 overflow-x-auto">
            @if(empty($timelinePeriods))
                <p class="text-sm text-center text-[#888888] dark:text-[#707070] py-4">
                    Belum ada kegiatan pada tahun {{ $selectedYear }}.
                </p>
            @else
                @php
                    $idMonthsFull = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                    $idMonthsShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
                @endphp
                <div class="min-w-[1320px] space-y-2.5 pb-4">
                    <!-- Header Bulan -->
                    <div class="flex items-center gap-4 pb-2.5 border-b border-[#ebebeb] dark:border-[#262626]">
                        <div class="w-80 shrink-0 pr-4 text-xs font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070]">
                            Kegiatan Survei
                        </div>
                        <div class="flex-1 min-w-[980px] grid grid-cols-12 text-center text-[11px] font-mono uppercase text-[#888888] dark:text-[#707070]">
                            @foreach($idMonthsFull as $mon)
                                <div class="border-l border-[#ebebeb] dark:border-[#262626] first:border-l-0 px-1 py-0.5">{{ $mon }}</div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Baris Kegiatan -->
                    @foreach($timelinePeriods as $idx => $bar)
                        @php
                            $p = $bar['period'];
                            $hasOverlap = !empty($bar['overlaps']);
                            $participantCount = $p->participant_count ?? 0;
                            $startLabel = $p->start_date->format('d').' '.($idMonthsShort[(int) $p->start_date->format('n')] ?? $p->start_date->format('M'));
                            $endLabel = $p->end_date->format('d').' '.($idMonthsShort[(int) $p->end_date->format('n')] ?? $p->end_date->format('M'));
                            $barDateRange = $startLabel.' – '.$endLabel;
                            $fullDateRange = $startLabel.' '.$p->start_date->format('Y').' – '.$endLabel.' '.$p->end_date->format('Y');
                        @endphp
                        <div class="flex items-center gap-4 py-1.5 border-b border-[#ebebeb]/50 dark:border-[#262626]/50 last:border-b-0">
                            <div class="w-80 shrink-0 pr-4 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="shrink-0 text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#fafafa] dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1]">
                                        K{{ $idx + 1 }}
                                    </span>
                                    <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] truncate" title="{{ $p->survey_name }}">
                                        {{ $p->survey_name }}
                                    </span>
                                    @if($hasOverlap)
                                        <span class="inline-flex items-center gap-1 shrink-0 text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f7d4d6]/40 dark:bg-[#ee0000]/15 text-[#ee0000] border border-[#ee0000]/30">
                                            <span>Irisan</span>
                                            <span class="px-1 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[10px] leading-none">{{ count($bar['overlaps']) }}</span>
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs font-mono text-[#888888] dark:text-[#707070] mt-0.5 flex flex-wrap gap-x-2">
                                    <span>{{ $fullDateRange }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $participantCount > 0 ? $participantCount.' mitra' : 'Belum ada peserta' }}</span>
                                </div>
                            </div>

                            <div class="flex-1 min-w-[980px]">
                                <div class="relative h-9 rounded-md bg-[#fafafa] dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626]">
                                    <div class="absolute inset-0 grid grid-cols-12 pointer-events-none rounded-md overflow-hidden">
                                        @for($m = 0; $m < 12; $m++)
                                            <div class="border-l border-[#ebebeb]/70 dark:border-[#262626]/70 first:border-l-0"></div>
                                        @endfor
                                    </div>
                                    <div tabindex="0"
                                        data-timeline-bar
                                        data-float-tip
                                        data-float-tip-follow="x"
                                        data-float-tip-prefer="top"
                                        data-float-tip-width="w-80 sm:w-96"
                                        class="absolute top-1 bottom-1 min-w-fit px-2.5 rounded flex items-center text-xs font-mono text-white whitespace-nowrap cursor-pointer transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-[#171717]/30 dark:focus:ring-white/30 {{ $hasOverlap ? 'bg-[#ee0000]/90 dark:bg-[#ee0000]/85 shadow-xs' : 'bg-[#0070f3]/90 shadow-xs' }}"
                                        style="left: {{ $bar['left_pct'] }}%; width: {{ $bar['width_pct'] }}%;">
                                        <span>{{ $barDateRange }}</span>

                                        <!-- Hover Tooltip Detail Jadwal & Irisan (dirender lewat global floating popover) -->
                                        <div class="hidden" data-float-tip-content>
                                            <div class="flex items-start justify-between gap-2 pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
                                                <div class="min-w-0">
                                                    <span class="text-xs font-mono font-semibold text-[#0070f3]">K{{ $idx + 1 }}</span>
                                                    <p class="text-sm font-semibold leading-snug text-[#171717] dark:text-[#ededed]">
                                                        {{ $p->survey_name }}
                                                    </p>
                                                </div>
                                                @if($hasOverlap)
                                                    <span class="shrink-0 text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f7d4d6]/40 dark:bg-[#ee0000]/20 text-[#ee0000] border border-[#ee0000]/30">
                                                        {{ count($bar['overlaps']) }} Irisan
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="mt-2 flex items-center justify-between text-xs font-mono text-[#666666] dark:text-[#a1a1a1]">
                                                <span>{{ $fullDateRange }}</span>
                                                <span>{{ $participantCount > 0 ? $participantCount.' mitra' : 'Belum ada peserta' }}</span>
                                            </div>

                                            @if($hasOverlap)
                                                <div class="mt-2.5 pt-2 border-t border-[#ebebeb] dark:border-[#262626] space-y-1.5">
                                                    <span class="text-[11px] font-mono uppercase tracking-wider text-[#ee0000] font-semibold block">
                                                        Jadwal Beririsan &amp; Petugas Bentrok
                                                    </span>
                                                    @foreach($bar['overlaps'] as $ov)
                                                        <div class="text-[11px] font-mono text-[#ee0000] leading-relaxed bg-[#f7d4d6]/25 dark:bg-[#ee0000]/10 rounded px-2 py-1 border border-[#ee0000]/20">
                                                            <p>&bull; Irisan dengan <strong>{{ $ov['name'] }}</strong> ({{ $ov['overlap_range'] }})</p>
                                                            @if(!empty($ov['shared_mitras']))
                                                                <p class="text-[#4d4d4d] dark:text-[#d4d4d4] mt-0.5">
                                                                    {{ count($ov['shared_mitras']) }} petugas bentrok: {{ implode(', ', array_slice($ov['shared_mitras'], 0, 5)) }}{{ count($ov['shared_mitras']) > 5 ? ', +'.(count($ov['shared_mitras']) - 5).' lainnya' : '' }}
                                                                </p>
                                                            @else
                                                                <p class="text-[#888888] dark:text-[#a1a1a1] mt-0.5">Belum ada petugas yang bentrok di kedua kegiatan.</p>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="mt-2.5 pt-2 border-t border-[#ebebeb] dark:border-[#262626] text-[11px] font-mono text-[#0070f3]">
                                                    Tidak ada irisan jadwal dengan kegiatan lain.
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Section 2: Matriks Mapping Petugas x Kegiatan Survei -->
    <div id="matriks-mapping" class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] scroll-mt-6">
        <div class="px-5 py-3.5 rounded-t-lg border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-[#171717] dark:text-[#ededed] inline-flex items-center gap-2">
                    <span>Matriks Mapping Petugas &times; Kegiatan Survei</span>
                    <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-xs font-mono leading-none">{{ $selectedYear }}</span>
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-[11px] font-mono">
                <span class="inline-flex items-center gap-1 text-[#0070f3]">
                    <span class="px-1.5 py-0.5 rounded bg-[#d3e5ff]/40 dark:bg-[#0070f3]/20 border border-[#0070f3]/15">&#10003;</span> Terlibat Normal
                </span>
                <span class="inline-flex items-center gap-1 text-[#ee0000]">
                    <span class="px-1.5 py-0.5 rounded bg-[#f7d4d6]/40 dark:bg-[#ee0000]/20 border border-[#ee0000]/15">!</span> Bentrok Irisan
                </span>
                <span class="inline-flex items-center gap-1 text-[#888888] dark:text-[#707070]">
                    <span>&mdash;</span> Tidak Terlibat
                </span>
            </div>
        </div>

        <!-- Filter Khusus Tabel Mapping Petugas -->
        <form method="GET" action="{{ route('workloads.index') }}#matriks-mapping"
            class="px-5 py-3.5 border-b border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            @if($selectedMitraId !== null)
                <input type="hidden" name="mitra_id" value="{{ $selectedMitraId }}">
            @endif

            @php
                $workloadDistrictOptions = array_merge(
                    [['value' => '', 'label' => 'Semua Kecamatan']],
                    collect($districts)->map(fn ($dist) => ['value' => $dist, 'label' => $dist])->all()
                );
                $workloadStatusOptions = [
                    ['value' => 'all', 'label' => 'Semua Beban Kerja', 'count' => $summary['total_mitras']],
                    ['value' => 'overload', 'label' => 'Overload (> 5 Kegiatan)', 'count' => $summary['overload_count']],
                    ['value' => 'normal', 'label' => 'Normal (1–5 Kegiatan)', 'count' => $summary['normal_count']],
                    ['value' => 'optimal', 'label' => 'Optimal (3–5 Kegiatan)'],
                    ['value' => 'light', 'label' => 'Ringan (1–2 Kegiatan)'],
                    ['value' => 'unassigned', 'label' => 'Belum Dilibatkan (0 / N/A)', 'count' => $summary['unassigned_count']],
                    ['value' => 'conflict', 'label' => 'Bentrok Jadwal Irisan', 'count' => $summary['conflict_mitra_count']],
                ];
            @endphp

            <div class="lg:col-span-3">
                <label class="block text-xs font-mono text-[#888888] dark:text-[#707070] mb-1">Wilayah</label>
                <x-select name="district" :value="$selectedDistrict" :options="$workloadDistrictOptions" />
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-mono text-[#888888] dark:text-[#707070] mb-1">Status Beban Kerja</label>
                <x-select name="load_status" :value="$loadStatus" :options="$workloadStatusOptions" />
            </div>

            <div class="lg:col-span-4">
                <label class="block text-xs font-mono text-[#888888] dark:text-[#707070] mb-1">Cari Nama</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Ketik nama atau NIK..."
                    class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
            </div>

            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit"
                    class="flex-1 h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    Terapkan
                </button>
                @if($selectedDistrict !== '' || $loadStatus !== 'all' || $search !== '')
                    <a href="{{ route('workloads.index', array_filter(['year' => $selectedYear, 'mitra_id' => $selectedMitraId])) }}#matriks-mapping"
                        class="h-9 px-3 inline-flex items-center rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs font-mono text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table data-sticky-scroll-header class="w-full text-left border-separate border-spacing-0 text-sm">
                <thead>
                    <tr class="text-[#888888] dark:text-[#707070] tracking-wider font-mono text-xs [&_th]:sticky [&_th]:top-0 [&_th]:z-20 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                        <th class="py-3 px-3 w-10 text-center">#</th>
                        <th class="left-0 !z-30 py-3 px-4 min-w-[220px] border-r border-[#ebebeb] dark:border-[#262626] shadow-[4px_0_8px_-4px_rgba(0,0,0,0.08)] dark:shadow-[4px_0_10px_-4px_rgba(0,0,0,0.5)]">Mitra Statistik (Master)</th>
                        @foreach($periods as $idx => $p)
                            <th class="py-3 px-2 text-center uppercase min-w-[78px]" title="{{ ($p->survey_name).' ('.$p->start_date->format('d/m/Y').' - '.$p->end_date->format('d/m/Y').')' }}">
                                <div class="text-[#171717] dark:text-[#ededed]">K{{ $idx + 1 }}</div>
                                <div class="text-[10px] font-normal text-[#888888] dark:text-[#707070] truncate max-w-[74px] mx-auto">
                                    {{ $p->start_date->format('M') }}
                                </div>
                            </th>
                        @endforeach
                        <th class="py-3 px-3 text-center whitespace-nowrap">Total Beban</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Rata-rata SAW</th>
                        <th class="py-3 px-4 min-w-[180px]">Status &amp; Pemerataan</th>
                    </tr>
                </thead>
                <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                    @forelse($mitraRows as $idx => $row)
                        @php
                            $rowNum = ($mitraRows->currentPage() - 1) * $mitraRows->perPage() + $idx + 1;
                        @endphp
                        <tr class="group hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                            <td class="py-3 px-3 text-center font-mono text-xs text-[#888888] dark:text-[#707070]">
                                {{ $rowNum }}
                            </td>
                            <td class="sticky left-0 z-10 py-3 px-4 bg-white dark:bg-[#0a0a0a] group-hover:bg-[#fafafa] dark:group-hover:bg-[#141414] border-r border-[#ebebeb] dark:border-[#262626] shadow-[4px_0_8px_-4px_rgba(0,0,0,0.08)] dark:shadow-[4px_0_10px_-4px_rgba(0,0,0,0.5)] transition-colors">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('mitras.show', $row->mitra_id) }}" class="font-medium text-[#171717] dark:text-[#ededed] hover:text-[#0070f3] block">
                                        {{ $row->mitra->name }}
                                    </a>
                                    <a href="{{ route('workloads.index', ['year' => $selectedYear, 'mitra_id' => $row->mitra_id]) }}"
                                        class="shrink-0 text-[10px] font-mono px-1.5 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] hover:border-[#0070f3] text-[#0070f3]"
                                        title="Fokuskan kalender ke kegiatan mitra ini">
                                        Kalender
                                    </a>
                                </div>
                                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">
                                    {{ $row->mitra->district }}
                                </span>
                            </td>

                            @foreach($periods as $p)
                                @php
                                    $cell = $row->participated_periods[$p->id] ?? null;
                                @endphp
                                <td class="py-3 px-2 text-center font-mono text-xs">
                                    @if($cell)
                                        @php $cellLabel = $cell['final_score'] !== null ? number_format($cell['final_score'], 2) : 'Aktif'; @endphp
                                        @if($cell['is_conflict'])
                                            <x-badge variant="red" size="xs" icon="alert"
                                                :label="$cellLabel"
                                                title="Terlibat di jadwal yang beririsan ({{ $p->survey_name }})" />
                                        @else
                                            <x-badge variant="blue" size="xs" icon="check"
                                                :label="$cellLabel"
                                                title="{{ $p->survey_name }}" />
                                        @endif
                                    @else
                                        <span class="text-[#cccccc] dark:text-[#404040]">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach

                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <div class="inline-flex flex-col items-center gap-1.5 min-w-[104px]">
                                    @if($row->activity_count > 0)
                                        <x-badge as="button"
                                            :variant="$row->load_category === 'overload' ? 'red' : 'blue'"
                                            icon="calendar"
                                            :label="$row->activity_count.' Kegiatan'"
                                            onclick="openHistoryModal({{ $row->mitra_id }})"
                                            title="Klik untuk melihat histori kegiatan mitra ini" />
                                    @else
                                        <x-badge as="button"
                                            variant="dashed"
                                            icon="calendar"
                                            label="0 (N/A)"
                                            onclick="openHistoryModal({{ $row->mitra_id }})"
                                            title="Belum terlibat kegiatan — klik untuk melihat detail" />
                                    @endif
                                    <div class="w-24 h-1.5 rounded-full bg-[#ebebeb] dark:bg-[#262626] overflow-hidden" title="Kapasitas beban {{ $row->activity_count }}/5 kegiatan optimal">
                                        <div class="h-full rounded-full {{ $row->load_category === 'overload' ? 'bg-[#ee0000]' : ($row->load_category === 'optimal' ? 'bg-[#0070f3]' : ($row->load_category === 'light' ? 'bg-emerald-500' : 'bg-[#a1a1a1]')) }}"
                                            style="width: {{ $row->capacity_pct }}%"></div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-3 text-center font-mono text-xs font-semibold text-[#171717] dark:text-[#ededed]">
                                {{ $row->avg_score !== null ? number_format($row->avg_score, 3) : 'N/A' }}
                            </td>

                            <td class="py-3 px-4">
                                <div class="flex flex-col gap-1">
                                    @if($row->load_category === 'overload')
                                        <span class="inline-flex w-fit text-[11px] font-mono px-2 py-0.5 rounded border border-[#ee0000]/40 bg-[#f7d4d6]/30 dark:bg-[#ee0000]/15 text-[#ee0000] font-medium">
                                            Overload (&gt; 5 Kegiatan)
                                        </span>
                                    @elseif($row->load_category === 'optimal')
                                        <span class="inline-flex w-fit text-[11px] font-mono px-2 py-0.5 rounded border border-[#0070f3]/30 bg-[#d3e5ff]/25 dark:bg-[#0070f3]/15 text-[#0070f3] font-medium">
                                            Optimal (3–5 Kegiatan)
                                        </span>
                                    @elseif($row->load_category === 'light')
                                        <span class="inline-flex w-fit text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1] font-medium">
                                            Ringan (1–2 Kegiatan)
                                        </span>
                                    @else
                                        <span class="inline-flex w-fit text-[11px] font-mono px-2 py-0.5 rounded border border-dashed border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070]">
                                            Belum Dilibatkan (N/A)
                                        </span>
                                    @endif

                                    @if($row->conflict_count > 0)
                                        <span class="text-[11px] font-mono text-[#ee0000]">
                                            &bull; {{ $row->conflict_count }} pasang jadwal bentrok
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 6 + $periods->count() }}" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                                Tidak ada mitra yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mitraRows->hasPages())
            <div class="px-5 py-3 rounded-b-lg border-t border-[#ebebeb] dark:border-[#262626]">
                {{ $mitraRows->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Histori Survei Mitra -->
    <x-modal id="history-modal" title="Histori Beban Kegiatan" title-id="hist-title" subtitle-id="hist-subtitle"
        max-width="max-w-3xl">
        <div class="grid grid-cols-3 gap-3 text-sm">
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Total Kegiatan</span>
                <span id="hist-count" class="text-xl font-mono font-semibold text-[#171717] dark:text-[#ededed]">0</span>
            </div>
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Bentrok Jadwal</span>
                <span id="hist-conflicts" class="text-xl font-mono font-semibold text-[#ee0000]">0</span>
            </div>
            <div class="p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Rata-rata SAW</span>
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
const workloadHistoriesData = @json($mitraHistories);
const canEvalUser = @json(Auth::user()->canEvaluate());

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function openHistoryModal(mitraId) {
    const data = workloadHistoriesData[mitraId];
    if (!data) return;

    document.getElementById('hist-title').textContent = data.mitra_name;
    document.getElementById('hist-subtitle').textContent = 'NIK: ' + data.mitra_nik + ' • ' + data.mitra_district + ' • ' + data.year_label;
    document.getElementById('hist-count').textContent = data.activities_count + ' Kegiatan';
    document.getElementById('hist-conflicts').textContent = data.conflict_count + ' Pasang';
    document.getElementById('hist-avg').textContent = data.avg_score;

    const body = document.getElementById('hist-body');
    if (!data.items || data.items.length === 0) {
        body.innerHTML = '<div class="p-6 text-center text-sm text-[#888888] dark:text-[#707070] border border-dashed border-[#ebebeb] dark:border-[#262626] rounded-md">Mitra ini belum dilibatkan dalam kegiatan survei apa pun pada tahun yang dipilih (N/A). Direkomendasikan untuk penugasan pemerataan.</div>';
    } else {
        body.innerHTML = data.items.map(item => {
            const scoresBadges = (item.scores || []).map(s => {
                const cls = s.is_fail
                    ? 'border-[#ee0000]/40 text-[#ee0000] bg-[#f7d4d6]/30 dark:bg-[#ee0000]/15'
                    : 'border-[#ebebeb] dark:border-[#262626] text-[#4d4d4d] dark:text-[#a1a1a1] bg-white dark:bg-[#0a0a0a]';
                return `<span class="text-xs font-mono px-2 py-0.5 rounded border ${cls}">${escapeHtml(s.name)}: <strong>${escapeHtml(s.score)}</strong></span>`;
            }).join('');

            const conflictBadge = item.is_conflict
                ? '<span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#ee0000]/40 bg-[#f7d4d6]/30 text-[#ee0000]">Jadwal Beririsan</span>'
                : '';

            const noteHtml = item.notes
                ? `<p class="text-xs text-[#4d4d4d] dark:text-[#a1a1a1] mt-2 pt-2 border-t border-[#ebebeb] dark:border-[#262626]"><strong>Catatan Narasi:</strong> ${escapeHtml(item.notes)}</p>`
                : '';

            const evalLink = canEvalUser
                ? `<a href="${escapeHtml(item.eval_url)}" class="text-[#0070f3] hover:underline font-mono">Buka Form Penilaian &rarr;</a>`
                : '<span></span>';

            const rankText = item.rank ? `Peringkat #${escapeHtml(item.rank)}` : 'Belum Diranking';

            return `
                <div class="p-4 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <a href="${escapeHtml(item.matrix_url)}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#0070f3] hover:underline">
                                <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">${escapeHtml(item.year)}</span>
                                <span>${escapeHtml(item.survey_name)} &rarr;</span>
                            </a>
                            <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block mt-0.5">
                                ${escapeHtml(item.date_range)}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            ${conflictBadge}
                            <span class="text-xs font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-[#171717] dark:text-[#ededed]">
                                ${rankText}
                            </span>
                            <span class="text-sm font-mono font-semibold text-[#171717] dark:text-[#ededed]">
                                V = ${escapeHtml(item.final_score)}
                            </span>
                        </div>
                    </div>
                    ${scoresBadges ? `<div class="flex flex-wrap gap-1.5 mt-3">${scoresBadges}</div>` : ''}
                    ${noteHtml}
                    <div class="mt-2.5 flex items-center justify-between text-xs">
                        <span class="font-mono ${item.status === 'failed_minimum' ? 'text-[#ee0000]' : 'text-[#888888] dark:text-[#707070]'}">${escapeHtml(item.recommendation)}</span>
                        ${evalLink}
                    </div>
                </div>
            `;
        }).join('');
    }

    openModal('history-modal');
}
</script>
@endsection
