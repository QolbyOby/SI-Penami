@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <div class="flex items-center gap-2 text-sm text-[#888888] dark:text-[#707070] mb-1">
                <a href="{{ route('mitras.index') }}" class="hover:text-black dark:hover:text-white transition">&larr; Mitra Statistik</a>
                <span>/</span>
                <span>Riwayat Kinerja</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] flex items-center gap-3">
                <span>{{ $mitra->name }}</span>
                @if($mitra->is_active)
                    <span class="text-xs font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#171717] dark:text-[#ededed] font-normal">
                        Active
                    </span>
                @else
                    <span class="text-xs font-mono px-2 py-0.5 rounded border border-[#a1a1a1] dark:border-[#404040] text-[#888888] dark:text-[#707070] font-normal">
                        Inactive
                    </span>
                @endif
            </h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] font-mono mt-0.5">
                NIK: {{ $mitra->nik }} &bull; Wilayah: {{ $mitra->district }}
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('mitras.edit', $mitra) }}"
                class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-sm font-medium text-[#171717] dark:text-[#ededed] flex items-center transition">
                Edit Mitra
            </a>
            <a href="{{ route('evaluations.index') }}"
                class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium flex items-center transition">
                Input Nilai Baru &rarr;
            </a>
        </div>
    </div>

    <!-- Metric Cards: Historical Track Record -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- 1. Total Activities -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070] block">Kegiatan Diikuti</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] font-mono">{{ $periodsCount }}</span>
                <span class="text-xs text-[#888888] dark:text-[#707070]">Survei / Sensus BPS</span>
            </div>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-2">
                {{ $periodsCount > 1 ? 'Mitra berpengalaman (jam terbang tinggi)' : ($periodsCount === 1 ? 'Mitra baru (1 kegiatan penugasan)' : 'Belum memiliki riwayat penugasan') }}
            </p>
        </div>

        <!-- 2. Rata-rata Skor Kinerja -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070] block">Rata-rata Skor SAW</span>
            <div class="flex items-baseline gap-2 mt-2">
                @if($avgScore !== null)
                    <span class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] font-mono">{{ number_format($avgScore, 3) }}</span>
                    <span class="text-xs font-mono text-[#0070f3]">
                        {{ $avgScore >= 0.8 ? 'Sangat Baik' : ($avgScore >= 0.65 ? 'Baik' : 'Cukup') }}
                    </span>
                @else
                    <span class="text-3xl font-semibold tracking-tight text-[#888888] dark:text-[#707070] font-mono">—</span>
                    <span class="text-xs text-[#888888] dark:text-[#707070]">Belum Dinilai</span>
                @endif
            </div>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-2">
                Akumulasi rata-rata nilai preferensi di seluruh survei yang pernah diikuti.
            </p>
        </div>

        <!-- 3. Tingkat Kelulusan Syarat Minimum -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070] block">Kelulusan Syarat Minimum</span>
            <div class="flex items-baseline gap-2 mt-2">
                @if($periodsCount > 0)
                    <span class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] font-mono">
                        {{ $passedCount }} / {{ $periodsCount }}
                    </span>
                    <span class="text-xs font-mono {{ $passedCount === $periodsCount ? 'text-[#0070f3]' : 'text-[#ee0000]' }}">
                        {{ round(($passedCount / $periodsCount) * 100) }}% Lolos
                    </span>
                @else
                    <span class="text-3xl font-semibold tracking-tight text-[#888888] dark:text-[#707070] font-mono">—</span>
                @endif
            </div>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-2">
                Frekuensi mitra memenuhi batas minimum Kualitas, Kapabilitas, dan Attitude.
            </p>
        </div>
    </div>

    <!-- Profil Detail & Informasi Kontak -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <h2 class="text-base font-semibold text-[#171717] dark:text-[#ededed] mb-3">Informasi Biodata Mitra</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">NIK</span>
                <span class="font-mono text-[#171717] dark:text-[#ededed] mt-0.5 block">{{ $mitra->nik }}</span>
            </div>
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">No. Telepon / WhatsApp</span>
                <span class="font-mono text-[#171717] dark:text-[#ededed] mt-0.5 block">{{ $mitra->phone ?? '—' }}</span>
            </div>
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Kecamatan / Wilayah Tugas</span>
                <span class="text-[#171717] dark:text-[#ededed] mt-0.5 block">{{ $mitra->district }}</span>
            </div>
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Alamat Domisili</span>
                <span class="text-[#171717] dark:text-[#ededed] mt-0.5 block truncate" title="{{ $mitra->address }}">{{ $mitra->address ?? '—' }}</span>
            </div>
        </div>
    </div>

    <!-- Table: Riwayat Kinerja Per Kegiatan Survei -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Riwayat Penilaian Per Kegiatan Survei BPS</span>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Historical Event Breakdown</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs bg-[#fafafa] dark:bg-[#141414]">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Nama Kegiatan / Periode Survei</th>
                        <th class="py-3 px-4 w-28 text-center">Tanggal</th>
                        <th class="py-3 px-4 text-center">Nilai Kriteria</th>
                        <th class="py-3 px-4 text-center w-40">Status Syarat Min</th>
                        <th class="py-3 px-4 text-right w-24">Skor SAW</th>
                        <th class="py-3 px-4 text-center w-20">Peringkat</th>
                        <th class="py-3 px-4 text-center w-40">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @forelse($mitra->sawResults as $index => $res)
                    @php
                        $periodEvals = $evaluationsByPeriod[$res->evaluation_period_id] ?? collect();
                    @endphp
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                        <td class="py-3.5 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                            {{ $index + 1 }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $res->evaluationPeriod->name }}</span>
                            @if($res->evaluationPeriod->survey_name)
                                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">{{ $res->evaluationPeriod->survey_name }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono text-xs text-[#888888] dark:text-[#707070]">
                            {{ $res->calculated_at ? $res->calculated_at->format('d/m/Y') : '—' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex flex-wrap gap-1.5 justify-center max-w-xs">
                                @foreach($periodEvals as $ev)
                                    @php
                                        $cMin = (float) ($ev->criterion->min_score ?? 60);
                                        $cScore = (float) $ev->score;
                                        $cFail = ($ev->criterion->attribute === 'benefit' && $cScore < $cMin) || ($ev->criterion->attribute === 'cost' && $cScore > $cMin);
                                    @endphp
                                    <span class="text-xs font-mono px-2 py-0.5 rounded border {{ $cFail ? 'border-[#ee0000]/40 text-[#ee0000] bg-[#f7d4d6]/30 dark:bg-[#ee0000]/20 font-medium' : 'border-[#ebebeb] dark:border-[#262626] text-[#4d4d4d] dark:text-[#a1a1a1] bg-[#f5f5f5] dark:bg-[#141414]' }}" title="{{ $ev->criterion->name }}: {{ $cScore }} (Min: {{ $cMin }})">
                                        {{ Str::limit($ev->criterion->name, 10, '') }}: {{ $cScore }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($res->status === 'passed')
                                <span class="inline-flex items-center gap-1.5 text-xs font-mono px-2.5 py-1 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#171717] dark:text-[#ededed]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#0070f3]"></span>
                                    Memenuhi Syarat
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-mono px-2.5 py-1 rounded border border-[#ee0000]/30 bg-[#f7d4d6]/30 dark:bg-[#ee0000]/10 text-[#ee0000] font-medium" title="{{ implode(', ', $res->failed_criteria_notes ?? []) }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#ee0000]"></span>
                                    Gugur Syarat Min
                                </span>
                                @if(!empty($res->failed_criteria_notes))
                                    <span class="text-[10px] text-[#ee0000] font-mono block mt-0.5 truncate max-w-[160px]" title="{{ implode(', ', $res->failed_criteria_notes) }}">
                                        {{ implode(', ', $res->failed_criteria_notes) }}
                                    </span>
                                @endif
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right font-mono font-semibold text-base text-[#171717] dark:text-[#ededed]">
                            {{ number_format((float) $res->final_score, 3) }}
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono font-semibold text-[#171717] dark:text-[#ededed]">
                            #{{ $res->rank }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="text-xs font-mono px-2.5 py-1 rounded border {{ $res->status === 'failed_minimum' ? 'border-[#ee0000]/30 text-[#ee0000] bg-[#f7d4d6]/20 dark:bg-[#ee0000]/10' : 'border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1]' }}">
                                {{ $res->recommendation }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-sm text-[#888888] dark:text-[#707070]">
                            Mitra ini belum pernah mengikuti evaluasi kegiatan survei.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
