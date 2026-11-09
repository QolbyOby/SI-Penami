@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Tahapan Perhitungan Metode SAW</h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">
                Mathematical proof and matrix transformations: Decision Matrix (X) &rarr; Normalized (R) &rarr; Preference (V).
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <form method="GET" action="{{ route('calculations.index') }}">
                <select name="period_id" onchange="this.form.submit()"
                    class="h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-medium text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $p->id == $period->id ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            <form action="{{ route('calculations.process', $period) }}" method="POST">
                @csrf
                <button type="submit"
                    class="h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    Recalculate SAW
                </button>
            </form>
        </div>
    </div>

    @if($sawResults->isEmpty())
    <div class="p-12 text-center bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] space-y-3">
        <h3 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Calculation Not Executed</h3>
        <p class="text-sm text-[#888888] dark:text-[#707070] max-w-sm mx-auto">
            Scores for this period have not been processed into the SAW engine yet.
        </p>
        <div class="pt-2">
            <form action="{{ route('calculations.process', $period) }}" method="POST">
                @csrf
                <button type="submit" class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    Run Calculation Now
                </button>
            </form>
        </div>
    </div>
    @else

    <!-- Section 0: ROC Weight Assignment -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Step 0: Rank Order Centroid (ROC) Weights</span>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">W_k = (1/K) &Sigma; (1/i)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] font-mono text-xs">
                        <th class="py-3 px-4 w-20 text-center uppercase tracking-wider">Rank</th>
                        <th class="py-3 px-4 uppercase tracking-wider">Criterion</th>
                        <th class="py-3 px-4 uppercase tracking-wider">Direction</th>
                        <th class="py-3 px-4 text-right uppercase tracking-wider">Decimal Weight</th>
                        <th class="py-3 px-4 text-right uppercase tracking-wider">Weight %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @foreach($criteria as $c)
                    @php
                        $cName = is_array($c) ? $c['name'] : $c->name;
                        $cRank = is_array($c) ? $c['priority_rank'] : $c->priority_rank;
                        $cAttr = is_array($c) ? $c['attribute'] : $c->attribute;
                        $cWeight = is_array($c) ? $c['weight'] : $c->weight;
                        $cPercent = is_array($c) ? $c['weight_percentage'] : $c->weight_percentage;
                    @endphp
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        <td class="py-3 px-4 text-center font-mono text-[#171717] dark:text-[#ededed] font-medium">#{{ $cRank }}</td>
                        <td class="py-3 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">{{ $cName }}</td>
                        <td class="py-3 px-4 text-[#666666] dark:text-[#a1a1a1] font-mono text-xs">
                            {{ $cAttr === 'benefit' ? 'Tinggi = Baik' : 'Rendah = Baik' }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-[#4d4d4d] dark:text-[#a1a1a1]">{{ number_format($cWeight, 4) }}</td>
                        <td class="py-3 px-4 text-right font-mono font-semibold text-[#171717] dark:text-[#ededed]">{{ $cPercent }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 1: Decision Matrix (X) -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Step 1: Decision Matrix (X)</span>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Raw evaluation scores</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] font-mono text-xs">
                        <th class="py-3 px-4 w-12 text-center uppercase">#</th>
                        <th class="py-3 px-4 min-w-[200px] uppercase">Candidate</th>
                        @foreach($criteria as $c)
                            <th class="py-3 px-4 text-center border-l border-[#ebebeb] dark:border-[#262626] font-sans">
                                {{ is_array($c) ? $c['name'] : $c->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @foreach($sawResults as $index => $res)
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        <td class="py-3 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">{{ $index + 1 }}</td>
                        <td class="py-3 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">{{ $res->mitra->name }}</td>
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $minScore = is_array($c) ? ($c['min_score'] ?? 60) : ($c->min_score ?? 60);
                                $attr = is_array($c) ? $c['attribute'] : $c->attribute;
                                $score = $evaluations[$res->mitra_id][$cid]->score ?? '—';
                                $isFail = is_numeric($score) && (
                                    ($attr === 'benefit' && (float)$score < (float)$minScore) ||
                                    ($attr === 'cost' && (float)$score > (float)$minScore)
                                );
                            @endphp
                            <td class="py-3 px-4 text-center font-mono text-sm border-l border-[#ebebeb] dark:border-[#262626] {{ $isFail ? 'text-[#ee0000] font-semibold bg-[#f7d4d6]/20 dark:bg-[#ee0000]/10' : 'text-[#4d4d4d] dark:text-[#a1a1a1]' }}">
                                {{ $score }}
                                @if($isFail)
                                    <span class="text-[10px] text-[#ee0000] block mt-0.5">&lt; min ({{ $minScore }})</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-[#fafafa] dark:bg-[#141414] font-mono text-xs border-t border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed]">
                        <td colspan="2" class="py-2.5 px-4 text-right uppercase text-[#888888] dark:text-[#707070]">Max (X_j):</td>
                        @foreach($criteria as $c)
                            @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                            <td class="py-2.5 px-4 text-center font-semibold border-l border-[#ebebeb] dark:border-[#262626]">
                                {{ $maxPerCriterion[$cid] ?? '—' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr class="bg-[#fafafa] dark:bg-[#141414] font-mono text-xs border-t border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed]">
                        <td colspan="2" class="py-2.5 px-4 text-right uppercase text-[#888888] dark:text-[#707070]">Min (X_j):</td>
                        @foreach($criteria as $c)
                            @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                            <td class="py-2.5 px-4 text-center font-semibold border-l border-[#ebebeb] dark:border-[#262626]">
                                {{ $minPerCriterion[$cid] ?? '—' }}
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Section 2: Normalized Matrix (R) -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Step 2: Normalized Matrix (R)</span>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">Benefit: Xij/Max &bull; Cost: Min/Xij</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] font-mono text-xs">
                        <th class="py-3 px-4 w-12 text-center uppercase">#</th>
                        <th class="py-3 px-4 min-w-[200px] uppercase">Candidate</th>
                        @foreach($criteria as $c)
                            <th class="py-3 px-4 text-center border-l border-[#ebebeb] dark:border-[#262626] font-sans">
                                {{ is_array($c) ? $c['name'] : $c->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @foreach($sawResults as $index => $res)
                    @php $norms = $res->normalized_scores ?? []; @endphp
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        <td class="py-3 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">{{ $index + 1 }}</td>
                        <td class="py-3 px-4 font-medium text-base text-[#171717] dark:text-[#ededed]">{{ $res->mitra->name }}</td>
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $normVal = isset($norms[$cid]) ? number_format((float) $norms[$cid], 3) : '—';
                            @endphp
                            <td class="py-3 px-4 text-center font-mono text-sm text-[#171717] dark:text-[#ededed] border-l border-[#ebebeb] dark:border-[#262626]">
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
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Step 3: Preference Scores (V) &amp; Ranking</span>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">V_i = &Sigma; (R_ij &times; W_j)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] font-mono text-xs">
                        <th class="py-3 px-4 w-16 text-center uppercase tracking-wider">Rank</th>
                        <th class="py-3 px-4 min-w-[200px] uppercase tracking-wider">Candidate</th>
                        <th class="py-3 px-4 uppercase tracking-wider">District</th>
                        @foreach($criteria as $c)
                            <th class="py-3 px-4 text-center border-l border-[#ebebeb] dark:border-[#262626] font-sans">
                                {{ is_array($c) ? $c['name'] : $c->name }} (R&times;W)
                            </th>
                        @endforeach
                        <th class="py-3 px-4 text-center uppercase tracking-wider">Status Syarat Min</th>
                        <th class="py-3 px-4 text-right uppercase tracking-wider bg-[#fafafa] dark:bg-[#141414] font-semibold text-[#171717] dark:text-[#ededed]">V Score</th>
                        <th class="py-3 px-4 text-center uppercase tracking-wider">Recommendation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @foreach($sawResults as $res)
                    @php $weighted = $res->weighted_scores ?? []; @endphp
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        <td class="py-3.5 px-4 text-center font-mono font-medium text-base text-[#171717] dark:text-[#ededed]">
                            #{{ $res->rank }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $res->mitra->name }}</span>
                            <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">{{ $res->mitra->nik }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-[#666666] dark:text-[#a1a1a1]">
                            {{ $res->mitra->district }}
                        </td>

                        <!-- Weighted values -->
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $wVal = isset($weighted[$cid]) ? number_format((float) $weighted[$cid], 3) : '—';
                            @endphp
                            <td class="py-3.5 px-4 text-center font-mono text-sm text-[#666666] dark:text-[#a1a1a1] border-l border-[#ebebeb] dark:border-[#262626]">
                                {{ $wVal }}
                            </td>
                        @endforeach

                        <!-- Status Syarat Min -->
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
                                    <span class="text-[10px] text-[#ee0000] font-mono block mt-0.5 truncate max-w-[200px]" title="{{ implode(', ', $res->failed_criteria_notes) }}">
                                        {{ implode(', ', $res->failed_criteria_notes) }}
                                    </span>
                                @endif
                            @endif
                        </td>

                        <!-- Final V Score -->
                        <td class="py-3.5 px-4 text-right font-mono font-semibold text-base text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414]">
                            {{ number_format((float) $res->final_score, 3) }}
                        </td>

                        <!-- Recommendation Badge -->
                        <td class="py-3.5 px-4 text-center">
                            <span class="text-xs font-mono px-2.5 py-1 rounded border {{ $res->status === 'failed_minimum' ? 'border-[#ee0000]/30 text-[#ee0000] bg-[#f7d4d6]/20 dark:bg-[#ee0000]/10' : 'border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1]' }}">
                                {{ $res->recommendation }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
