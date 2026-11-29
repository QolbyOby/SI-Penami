@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 ">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Ringkasan Sistem</h1>
        </div>

        <div class="flex items-center gap-2.5">
            @if(Auth::user()->canEvaluate())
            <a href="{{ route('evaluations.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                <span>Input Nilai Mitra</span>
            </a>
            @endif
            @if(!Auth::user()->isPegawai())
            <a href="{{ route('reports.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium transition">
                <span>Lihat Peringkat Lengkap</span>
            </a>
            @else
            <a href="{{ route('calculations.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium transition">
                <span>Lihat Matriks SAW</span>
            </a>
            @endif
        </div>
    </div>

    <!-- 3 Kartu Metrik -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Metrik 1: Mitra Aktif -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between gap-8">
            <span class="text-xs font-mono tracking-wider text-[#888888] dark:text-[#707070] block">Mitra Aktif</span>
            <div class="flex items-baseline justify-between gap-2">
                <span class="text-2xl font-mono font-semibold text-[#171717] dark:text-[#ededed]">{{ $totalMitra }}</span>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">
                    {{ $unassignedMitraCount > 0 ? $unassignedMitraCount.' belum dilibatkan' : 'Semua sudah terlibat' }}
                </span>
            </div>
        </div>

        <!-- Metrik 2: Semua Kegiatan Survei -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between gap-8">
            <span class="text-xs font-mono tracking-wider text-[#888888] dark:text-[#707070] block">Kegiatan Survei</span>
            <div class="flex items-baseline justify-between gap-2">
                <span class="text-2xl font-mono font-semibold text-[#171717] dark:text-[#ededed]">{{ $allPeriodsCount }}</span>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">
                    <span class="text-[#0070f3]">{{ $openPeriodsCount }} aktif</span> &bull; {{ $closedPeriodsCount }} ditutup
                </span>
            </div>
        </div>

        <!-- Metrik 3: Mitra Overload & Bentrok Jadwal -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col justify-between gap-8">
            <span class="text-xs font-mono tracking-wider text-[#888888] dark:text-[#707070] block">Mitra Overload (&gt; 5)</span>
            <div class="flex items-baseline justify-between gap-2">
                <span class="text-2xl font-mono font-semibold {{ $overloadCount > 0 ? 'text-[#ee0000]' : 'text-[#171717] dark:text-[#ededed]' }}">{{ $overloadCount }}</span>
                <span class="text-xs font-mono {{ $conflictMitraCount > 0 ? 'text-[#ee0000]' : 'text-[#888888] dark:text-[#707070]' }}">
                    {{ $conflictMitraCount > 0 ? $conflictMitraCount.' bentrok jadwal' : 'Tidak ada bentrok' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Top 3 Mitras (Podium) -->
        <div class="lg:col-span-2 bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-[#ebebeb] dark:border-[#262626] flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Peringkat Mitra Terbaik</h2>
                </div>
                <a href="{{ Auth::user()->isPegawai() ? route('calculations.index') : route('reports.index') }}" class="inline-flex items-center gap-1.5 text-xs text-[#0070f3] hover:underline font-mono">
                    <span>Lihat semua</span>
                    <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] leading-none">{{ $totalCalculated }}</span>
                </a>
            </div>

            @if($topMitras->isEmpty())
                <div class="flex-1 flex items-center justify-center p-8 text-center text-sm text-[#888888] dark:text-[#707070]">
                    Belum ada hasil evaluasi yang tercatat untuk periode ini.
                </div>
            @else
                @php
                    $topList = $topMitras->values();
                    $podiumSlots = [
                        [
                            'item' => $topList->get(1),
                            'place' => 2,
                            'order' => 'order-2 sm:order-1',
                            'barHeight' => 'h-31 sm:h-35',
                            'avatarRing' => '',
                        ],
                        [
                            'item' => $topList->get(0),
                            'place' => 1,
                            'order' => 'order-1 sm:order-2',
                            'barHeight' => 'h-39 sm:h-47',
                            'avatarRing' => 'ring-4 ring-[#171717]/10 dark:ring-white/15',
                        ],
                        [
                            'item' => $topList->get(2),
                            'place' => 3,
                            'order' => 'order-3 sm:order-3',
                            'barHeight' => 'h-23 sm:h-27',
                            'avatarRing' => '',
                        ],
                    ];
                @endphp

                <div class="flex-1 flex flex-col justify-end px-5 sm:px-8 pt-7 pb-6">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5 items-end border-b border-[#ebebeb] dark:border-[#262626]">
                        @foreach($podiumSlots as $slot)
                            @php
                                $item = $slot['item'];
                                $initials = $item
                                    ? collect(preg_split('/\s+/', trim($item->mitra->name)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                        ->implode('')
                                    : '—';
                                $recVariant = $item ? match (true) {
                                    $item->status === 'failed_minimum' => 'red',
                                    $item->recommendation === 'Sangat Layak' => 'green',
                                    $item->recommendation === 'Layak' => 'blue',
                                    default => 'amber',
                                } : 'neutral';
                            @endphp
                            <div class="{{ $slot['order'] }} flex flex-col items-center">
                                <!-- Info Mitra di atas Balok Podium -->
                                <div class="flex flex-col items-center text-center mb-3.5 w-full px-1">
                                    <div class="relative mb-2">
                                        @if($slot['place'] === 1 && $item)
                                            <svg class="w-4 h-4 text-amber-500 mx-auto mb-1" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M5 16 3 7l5.5 4L12 5l3.5 6L21 7l-2 9H5Zm0 2h14v2H5v-2Z" />
                                            </svg>
                                        @endif
                                        <div class="w-11 h-11 rounded-full border text-xs font-mono font-semibold flex items-center justify-center bg-[#171717] dark:bg-white border-[#171717] dark:border-white text-white dark:text-black {{ $slot['avatarRing'] }}">
                                            {{ $initials }}
                                        </div>
                                    </div>

                                    @if($item)
                                        @if(!Auth::user()->isPegawai())
                                            <a href="{{ route('mitras.show', $item->mitra_id) }}"
                                                class="text-sm font-semibold text-[#171717] dark:text-[#ededed] hover:text-[#0070f3] transition truncate w-full"
                                                title="{{ $item->mitra->name }}">
                                                {{ $item->mitra->name }}
                                            </a>
                                        @else
                                            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed] truncate w-full"
                                                title="{{ $item->mitra->name }}">
                                                {{ $item->mitra->name }}
                                            </span>
                                        @endif
                                        <span class="text-[11px] font-mono text-[#888888] dark:text-[#707070] truncate w-full mt-0.5">
                                            {{ $item->mitra->district }}
                                        </span>
                                        <div class="mt-2">
                                            <x-badge size="xs" :variant="$recVariant" :label="$item->recommendation" />
                                        </div>
                                    @else
                                        <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Belum terisi</span>
                                    @endif
                                </div>

                                <!-- Balok Persegi Panjang Podium -->
                                <div class="w-full {{ $slot['barHeight'] }} rounded-xl bg-[#171717] dark:bg-white border border-b-0 border-[#171717] dark:border-white text-white dark:text-[#0a0a0a] shadow-sm flex flex-col items-center justify-center px-3 transition">
                                    <span class="text-2xl sm:text-3xl font-mono font-bold tracking-tight leading-none">
                                        #{{ $item ? $item->rank : $slot['place'] }}
                                    </span>
                                    <span class="mt-2 text-xs font-mono text-white/75 dark:text-black/70">
                                        {{ $item ? number_format((float) $item->final_score, 3).' V' : '—' }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Recommendation Distribution Panel -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] p-5 space-y-5">
            <div>
                <h2 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Kategori Rekomendasi</h2>
                <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">Distribusi berdasarkan ambang batas keputusan</p>
            </div>

            <div class="space-y-4 pt-1">
                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-[#171717] dark:text-[#ededed] font-medium">Sangat Layak (&ge; {{ number_format((float) $settings->excellent_cutoff, 3) }})</span>
                        <span class="font-mono text-[#888888] dark:text-[#707070]">{{ $recommendationCounts['sangat_baik'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#f5f5f5] dark:bg-[#141414] overflow-hidden">
                        <div class="h-full bg-black dark:bg-white rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['sangat_baik'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-[#171717] dark:text-[#ededed] font-medium">Layak ({{ number_format((float) $settings->recommended_cutoff, 3) }} - {{ number_format((float) $settings->excellent_cutoff - 0.001, 3) }})</span>
                        <span class="font-mono text-[#888888] dark:text-[#707070]">{{ $recommendationCounts['baik'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#f5f5f5] dark:bg-[#141414] overflow-hidden">
                        <div class="h-full bg-[#888888] dark:bg-[#707070] rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['baik'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-[#171717] dark:text-[#ededed] font-medium">Perlu Evaluasi (&lt; {{ number_format((float) $settings->recommended_cutoff, 3) }})</span>
                        <span class="font-mono text-[#888888] dark:text-[#707070]">{{ $recommendationCounts['evaluasi'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#f5f5f5] dark:bg-[#141414] overflow-hidden">
                        <div class="h-full bg-[#ebebeb] dark:bg-[#333333] rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['evaluasi'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-[#ee0000] font-medium">Perlu Pembinaan</span>
                        <span class="font-mono text-[#ee0000]">{{ $recommendationCounts['pembinaan'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#f5f5f5] dark:bg-[#141414] overflow-hidden">
                        <div class="h-full bg-[#ee0000] rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['pembinaan'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
