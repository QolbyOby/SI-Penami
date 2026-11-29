@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Header -->
        <div
            class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Tahapan Perhitungan
                    Metode SAW</h1>
            </div>

            <div class="flex items-center gap-2.5">
                <div class="inline-block text-left" data-action-menu>
                    <button type="button" data-action-menu-trigger aria-haspopup="menu" aria-expanded="false"
                        class="inline-flex items-center justify-between gap-2 h-9 px-3 max-w-[360px] rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414] hover:border-[#a1a1a1] dark:hover:border-[#404040] text-sm font-medium text-[#171717] dark:text-[#ededed] transition">
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $period->year }}</span>
                            <span class="truncate">{{ $period->survey_name }}</span>
                        </span>
                        <svg class="w-4 h-4 text-[#888888] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    <div data-action-menu-panel role="menu"
                        class="fixed z-50 hidden max-h-72 overflow-y-auto min-w-[280px] max-w-[calc(100vw-16px)] sm:max-w-md py-1.5 rounded-lg bg-white dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] shadow-lg text-left opacity-0 scale-95 -translate-y-1 transition duration-150 ease-out origin-top-right">
                        @foreach ($periods as $p)
                            <a href="{{ route('calculations.show', $p) }}" role="menuitem"
                                class="flex items-center gap-2 w-full px-3 py-2 text-xs transition {{ $p->id == $period->id ? 'bg-[#fafafa] dark:bg-[#1f1f1f] font-semibold text-[#171717] dark:text-white' : 'text-[#4d4d4d] dark:text-[#a1a1a1] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] hover:text-[#171717] dark:hover:text-white' }}">
                                <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $p->year }}</span>
                                <span class="truncate">{{ $p->survey_name }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <form action="{{ route('calculations.process', $period) }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                        Hitung Ulang SAW
                    </button>
                </form>
            </div>
        </div>

        @if ($sawResults->isEmpty())
            <div
                class="p-12 text-center bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] space-y-3">
                <h3 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Perhitungan Belum Dijalankan</h3>
                <p class="text-sm text-[#888888] dark:text-[#707070] max-w-sm mx-auto">
                    Nilai untuk periode ini belum diproses ke dalam mesin perhitungan SAW.
                </p>
                <div class="pt-2">
                    <form action="{{ route('calculations.process', $period) }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                            Jalankan Perhitungan Sekarang
                        </button>
                    </form>
                </div>
            </div>
        @else
            <!-- Section 0: ROC Weight Assignment -->
            <div
                class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div
                    class="px-5 py-3.5 rounded-t-lg border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
                    <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Tahap 0: Pembobotan Rank Order
                        Centroid (ROC)</span>
                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">W_k = (1/K) &Sigma; (1/i)</span>
                </div>

                <div class="overflow-x-auto lg:overflow-visible">
                    <table class="w-full text-left border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="text-[#888888] dark:text-[#707070] font-mono text-xs [&_th]:sticky [&_th]:top-14 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                                <th class="py-3 px-4 w-20 text-center uppercase tracking-wider">Prioritas</th>
                                <th class="py-3 px-4 uppercase tracking-wider">Kriteria</th>
                                <th class="py-3 px-4 uppercase tracking-wider">Arah</th>
                                <th class="py-3 px-4 text-right uppercase tracking-wider">Bobot Desimal</th>
                                <th class="py-3 px-4 text-right uppercase tracking-wider">Bobot (%)</th>
                            </tr>
                        </thead>
                        <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                            @foreach ($criteria as $c)
                                @php
                                    $cName = is_array($c) ? $c['name'] : $c->name;
                                    $cRank = is_array($c) ? $c['priority_rank'] : $c->priority_rank;
                                    $cAttr = is_array($c) ? $c['attribute'] : $c->attribute;
                                    $cWeight = is_array($c) ? $c['weight'] : $c->weight;
                                    $cPercent = is_array($c) ? $c['weight_percentage'] : $c->weight_percentage;
                                @endphp
                                <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                                    <td
                                        class="py-3 px-4 text-center font-mono text-[#171717] dark:text-[#ededed] font-medium">
                                        #{{ $cRank }}</td>
                                    <td class="py-3 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">
                                        {{ $cName }}</td>
                                    <td class="py-3 px-4 text-[#666666] dark:text-[#a1a1a1] font-mono text-xs">
                                        {{ $cAttr === 'benefit' ? 'Tinggi = Baik' : 'Rendah = Baik' }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-[#4d4d4d] dark:text-[#a1a1a1]">
                                        {{ number_format($cWeight, 4) }}</td>
                                    <td
                                        class="py-3 px-4 text-right font-mono font-semibold text-[#171717] dark:text-[#ededed]">
                                        {{ $cPercent }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section 1: Decision Matrix (X) -->
            <div
                class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div
                    class="px-5 py-3.5 rounded-t-lg border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
                    <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Tahap 1: Matriks Keputusan
                        (X)</span>
                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Nilai mentah hasil evaluasi</span>
                </div>

                <div class="overflow-x-auto">
                    <table data-sticky-scroll-header class="w-full text-left border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="text-[#888888] dark:text-[#707070] font-mono text-xs [&_th]:sticky [&_th]:top-0 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                                <th class="py-3 px-4 w-12 text-center uppercase">#</th>
                                <th class="py-3 px-4 min-w-[200px] uppercase">Kandidat Mitra</th>
                                @foreach ($criteria as $c)
                                    <th
                                        class="py-3 px-4 text-center border-l border-[#ebebeb] dark:border-[#262626] font-sans">
                                        {{ is_array($c) ? $c['name'] : $c->name }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626]">
                            @foreach ($sawResults as $index => $res)
                                <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                                    <td class="py-3 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                                        {{ $index + 1 }}</td>
                                    <td class="py-3 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">
                                        {{ $res->mitra->name }}</td>
                                    @foreach ($criteria as $c)
                                        @php
                                            $cid = is_array($c) ? $c['id'] : $c->id;
                                            $minScore = is_array($c) ? $c['min_score'] ?? 60 : $c->min_score ?? 60;
                                            $attr = is_array($c) ? $c['attribute'] : $c->attribute;
                                            $score = $evaluations->get($res->mitra_id)?->get($cid)?->score ?? '—';
                                            $isFail =
                                                is_numeric($score) &&
                                                (($attr === 'benefit' && (float) $score < (float) $minScore) ||
                                                    ($attr === 'cost' && (float) $score > (float) $minScore));
                                        @endphp
                                        <td
                                            class="py-3 px-4 text-center font-mono text-sm border-l border-[#ebebeb] dark:border-[#262626] {{ $isFail ? 'text-[#ee0000] font-semibold bg-[#f7d4d6]/20 dark:bg-[#ee0000]/10' : 'text-[#4d4d4d] dark:text-[#a1a1a1]' }}">
                                            {{ $score }}
                                            @if ($isFail)
                                                <span class="text-[10px] text-[#ee0000] block mt-0.5">&lt; min
                                                    ({{ $minScore }})</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="[&_td]:border-t [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626]">
                            <tr
                                class="bg-[#fafafa] dark:bg-[#141414] font-mono text-xs border-t border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed]">
                                <td colspan="2"
                                    class="py-2.5 px-4 text-right uppercase text-[#888888] dark:text-[#707070]">Nilai Tertinggi &mdash; Max (X_j):
                                </td>
                                @foreach ($criteria as $c)
                                    @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                                    <td
                                        class="py-2.5 px-4 text-center font-semibold border-l border-[#ebebeb] dark:border-[#262626]">
                                        {{ $maxPerCriterion[$cid] ?? '—' }}
                                    </td>
                                @endforeach
                            </tr>
                            <tr
                                class="bg-[#fafafa] dark:bg-[#141414] font-mono text-xs border-t border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed]">
                                <td colspan="2"
                                    class="py-2.5 px-4 text-right uppercase text-[#888888] dark:text-[#707070]">Nilai Terendah &mdash; Min (X_j):
                                </td>
                                @foreach ($criteria as $c)
                                    @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                                    <td
                                        class="py-2.5 px-4 text-center font-semibold border-l border-[#ebebeb] dark:border-[#262626]">
                                        {{ $minPerCriterion[$cid] ?? '—' }}
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Section 2: Normalized Matrix (R) -->
            <div
                class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div
                    class="px-5 py-3.5 rounded-t-lg border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
                    <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Tahap 2: Matriks Normalisasi
                        (R)</span>
                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Benefit: Xij/Max &bull; Cost:
                        Min/Xij</span>
                </div>

                <div class="overflow-x-auto">
                    <table data-sticky-scroll-header class="w-full text-left border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="text-[#888888] dark:text-[#707070] font-mono text-xs [&_th]:sticky [&_th]:top-0 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                                <th class="py-3 px-4 w-12 text-center uppercase">#</th>
                                <th class="py-3 px-4 min-w-[200px] uppercase">Kandidat Mitra</th>
                                @foreach ($criteria as $c)
                                    <th
                                        class="py-3 px-4 text-center border-l border-[#ebebeb] dark:border-[#262626] font-sans">
                                        {{ is_array($c) ? $c['name'] : $c->name }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626]">
                            @foreach ($sawResults as $index => $res)
                                @php $norms = $res->normalized_scores ?? []; @endphp
                                <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                                    <td class="py-3 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                                        {{ $index + 1 }}</td>
                                    <td class="py-3 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">
                                        {{ $res->mitra->name }}</td>
                                    @foreach ($criteria as $c)
                                        @php
                                            $cid = is_array($c) ? $c['id'] : $c->id;
                                            $normVal = isset($norms[$cid])
                                                ? number_format((float) $norms[$cid], 3)
                                                : '—';
                                        @endphp
                                        <td
                                            class="py-3 px-4 text-center font-mono text-sm text-[#171717] dark:text-[#ededed] border-l border-[#ebebeb] dark:border-[#262626]">
                                            {{ $normVal }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section 3: Preference Scores (V) & Rankings -->
            <div
                class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div
                    class="px-5 py-3.5 rounded-t-lg border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
                    <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Tahap 3: Nilai Preferensi (V)
                        &amp; Perangkingan</span>
                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">V_i = &Sigma; (R_ij &times;
                        W_j)</span>
                </div>

                <div class="overflow-x-auto">
                    <table data-sticky-scroll-header class="w-full text-left border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="text-[#888888] dark:text-[#707070] font-mono text-xs [&_th]:sticky [&_th]:top-0 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                                <th class="py-3 px-4 w-16 text-center uppercase tracking-wider">Peringkat</th>
                                <th class="py-3 px-4 min-w-[200px] uppercase tracking-wider">Kandidat Mitra</th>
                                <th class="py-3 px-4 uppercase tracking-wider">Kecamatan</th>
                                @foreach ($criteria as $c)
                                    <th
                                        class="py-3 px-4 text-center border-l border-[#ebebeb] dark:border-[#262626] font-sans">
                                        {{ is_array($c) ? $c['name'] : $c->name }} (R&times;W)
                                    </th>
                                @endforeach
                                <th class="py-3 px-4 text-center uppercase tracking-wider">Catatan Evaluasi</th>
                                <th
                                    class="py-3 px-4 text-right uppercase tracking-wider font-semibold text-[#171717] dark:text-[#ededed]">
                                    Nilai V</th>
                                <th class="py-3 px-4 text-center uppercase tracking-wider">Rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                            @foreach ($sawResults as $res)
                                @php
                                    $weighted = $res->weighted_scores ?? [];
                                    $calcRecVariant = match (true) {
                                        $res->status === 'failed_minimum' => 'red',
                                        $res->recommendation === 'Sangat Layak' => 'green',
                                        $res->recommendation === 'Layak' => 'blue',
                                        default => 'amber',
                                    };
                                @endphp
                                <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                                    <td
                                        class="py-3.5 px-4 text-center font-mono font-medium text-base text-[#171717] dark:text-[#ededed]">
                                        #{{ $res->rank }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span
                                            class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $res->mitra->name }}</span>
                                        <span
                                            class="text-xs font-mono text-[#888888] dark:text-[#707070]">{{ $res->mitra->nik }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#666666] dark:text-[#a1a1a1]">
                                        {{ $res->mitra->district }}
                                    </td>

                                    <!-- Weighted values -->
                                    @foreach ($criteria as $c)
                                        @php
                                            $cid = is_array($c) ? $c['id'] : $c->id;
                                            $wVal = isset($weighted[$cid])
                                                ? number_format((float) $weighted[$cid], 3)
                                                : '—';
                                        @endphp
                                        <td
                                            class="py-3.5 px-4 text-center font-mono text-sm text-[#666666] dark:text-[#a1a1a1] border-l border-[#ebebeb] dark:border-[#262626]">
                                            {{ $wVal }}
                                        </td>
                                    @endforeach

                                    <!-- Catatan Evaluasi (Badge + Modal) -->
                                    <td class="py-3.5 px-4 text-center">
                                        @if (filled($res->notes))
                                            <x-badge as="button" variant="blue" icon="note" label="1"
                                                onclick="openCalcNoteModal({{ $res->mitra_id }})"
                                                title="Klik untuk membaca catatan evaluasi" />
                                        @else
                                            <span class="text-xs font-mono text-[#cccccc] dark:text-[#404040]">&mdash;</span>
                                        @endif
                                    </td>

                                    <!-- Final V Score -->
                                    <td
                                        class="py-3.5 px-4 text-right font-mono font-semibold text-base text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414]">
                                        {{ number_format((float) $res->final_score, 3) }}
                                    </td>

                                    <!-- Recommendation Badge -->
                                    <td class="py-3.5 px-4 text-center">
                                        <x-badge :variant="$calcRecVariant"
                                            :label="$res->recommendation"
                                            :title="$res->status === 'failed_minimum' && !empty($res->failed_criteria_notes) ? implode(', ', $res->failed_criteria_notes) : null" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @php
                $calcPeriodDateRange = $period->start_date->format('d/m/Y') . ' - ' . $period->end_date->format('d/m/Y');
                $calcSurveyTitle = $period->survey_name;
                $calcNotesMap = $sawResults
                    ->filter(fn ($res) => filled($res->notes))
                    ->mapWithKeys(fn ($res) => [
                        $res->mitra_id => [
                            'mitra_name' => $res->mitra->name,
                            'mitra_nik' => $res->mitra->nik,
                            'mitra_district' => $res->mitra->district,
                            'year' => $period->year,
                            'survey_name' => $calcSurveyTitle,
                            'date_range' => $calcPeriodDateRange,
                            'notes' => $res->notes,
                        ],
                    ]);
            @endphp

            <!-- Modal Catatan Evaluasi Mitra -->
            <x-modal id="calc-notes-modal" title="Catatan Narasi Mitra" title-id="calc-notes-title"
                subtitle-id="calc-notes-subtitle" max-width="max-w-2xl">
                <div id="calc-notes-body" class="space-y-2.5"></div>
                <div class="pt-3 flex justify-end border-t border-[#ebebeb] dark:border-[#262626]">
                    <button type="button" onclick="closeModal('calc-notes-modal')"
                        class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">
                        Tutup
                    </button>
                </div>
            </x-modal>

            <script>
                const calcNotesData = @json($calcNotesMap);

                function escapeCalcHtml(str) {
                    if (str === null || str === undefined) return '';
                    return String(str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                function openCalcNoteModal(mitraId) {
                    const data = calcNotesData[mitraId];
                    if (!data) return;

                    document.getElementById('calc-notes-title').textContent = data.mitra_name;
                    document.getElementById('calc-notes-subtitle').textContent =
                        'NIK: ' + data.mitra_nik + ' • ' + data.mitra_district;

                    document.getElementById('calc-notes-body').innerHTML = `
                        <div class="p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                            <div class="flex items-center justify-between gap-2 text-xs font-mono text-[#0070f3] mb-1">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] leading-none">${escapeCalcHtml(data.year)}</span>
                                    <span>${escapeCalcHtml(data.survey_name)}</span>
                                </span>
                                <span class="text-[#888888] dark:text-[#707070]">${escapeCalcHtml(data.date_range)}</span>
                            </div>
                            <p class="text-sm text-[#171717] dark:text-[#ededed] leading-relaxed">${escapeCalcHtml(data.notes)}</p>
                        </div>
                    `;

                    openModal('calc-notes-modal');
                }
            </script>
        @endif
    </div>
@endsection
