@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-2 border-b border-[#ebebeb]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">Tahapan Perhitungan Metode SAW</h1>
            <p class="text-xs text-[#888888] mt-0.5">
                Mathematical proof and matrix transformations: Decision Matrix (X) &rarr; Normalized (R) &rarr; Preference (V).
            </p>
        </div>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('calculations.index') }}">
                <select name="period_id" onchange="this.form.submit()"
                    class="h-8 px-2.5 rounded-md border border-[#ebebeb] text-xs font-medium text-[#171717] bg-white focus:outline-none focus:border-black">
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
                    class="h-8 px-3 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium transition">
                    Recalculate SAW
                </button>
            </form>
        </div>
    </div>

    @if($sawResults->isEmpty())
    <div class="p-12 text-center bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] space-y-3">
        <h3 class="text-sm font-semibold text-[#171717]">Calculation Not Executed</h3>
        <p class="text-xs text-[#888888] max-w-sm mx-auto">
            Scores for this period have not been processed into the SAW engine yet.
        </p>
        <div class="pt-2">
            <form action="{{ route('calculations.process', $period) }}" method="POST">
                @csrf
                <button type="submit" class="h-8 px-3.5 rounded-md bg-black text-white text-xs font-medium hover:bg-neutral-800 transition">
                    Run Calculation Now
                </button>
            </form>
        </div>
    </div>
    @else

    <!-- Section 0: ROC Weight Assignment -->
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-4 py-3 border-b border-[#ebebeb] bg-[#fafafa] flex items-center justify-between">
            <span class="text-xs font-semibold text-[#171717]">Step 0: Rank Order Centroid (ROC) Weights</span>
            <span class="text-[11px] font-mono text-[#888888]">W_k = (1/K) &Sigma; (1/i)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] font-mono text-[11px]">
                        <th class="py-2 px-4 w-20 text-center uppercase tracking-wider">Rank</th>
                        <th class="py-2 px-4 uppercase tracking-wider">Criterion</th>
                        <th class="py-2 px-4 uppercase tracking-wider">Direction</th>
                        <th class="py-2 px-4 text-right uppercase tracking-wider">Decimal Weight</th>
                        <th class="py-2 px-4 text-right uppercase tracking-wider">Weight %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @foreach($criteria as $c)
                    @php
                        $cName = is_array($c) ? $c['name'] : $c->name;
                        $cRank = is_array($c) ? $c['priority_rank'] : $c->priority_rank;
                        $cAttr = is_array($c) ? $c['attribute'] : $c->attribute;
                        $cWeight = is_array($c) ? $c['weight'] : $c->weight;
                        $cPercent = is_array($c) ? $c['weight_percentage'] : $c->weight_percentage;
                    @endphp
                    <tr class="hover:bg-[#fafafa]">
                        <td class="py-2 px-4 text-center font-mono text-[#171717]">#{{ $cRank }}</td>
                        <td class="py-2 px-4 font-medium text-[#171717]">{{ $cName }}</td>
                        <td class="py-2 px-4 text-[#666666] font-mono text-[11px]">
                            {{ $cAttr === 'benefit' ? 'Tinggi = Baik' : 'Rendah = Baik' }}
                        </td>
                        <td class="py-2 px-4 text-right font-mono text-[#4d4d4d]">{{ number_format($cWeight, 4) }}</td>
                        <td class="py-2 px-4 text-right font-mono font-medium text-[#171717]">{{ $cPercent }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 1: Decision Matrix (X) -->
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-4 py-3 border-b border-[#ebebeb] bg-[#fafafa] flex items-center justify-between">
            <span class="text-xs font-semibold text-[#171717]">Step 1: Decision Matrix (X)</span>
            <span class="text-[11px] font-mono text-[#888888]">Raw evaluation scores</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] font-mono text-[11px]">
                        <th class="py-2 px-4 w-12 text-center uppercase">#</th>
                        <th class="py-2 px-4 min-w-[180px] uppercase">Candidate</th>
                        @foreach($criteria as $c)
                            <th class="py-2 px-4 text-center border-l border-[#ebebeb] font-sans">
                                {{ is_array($c) ? $c['name'] : $c->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @foreach($sawResults as $index => $res)
                    <tr class="hover:bg-[#fafafa]">
                        <td class="py-2 px-4 text-center font-mono text-[#888888]">{{ $index + 1 }}</td>
                        <td class="py-2 px-4 font-medium text-[#171717]">{{ $res->mitra->name }}</td>
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $score = $evaluations[$res->mitra_id][$cid]->score ?? '—';
                            @endphp
                            <td class="py-2 px-4 text-center font-mono text-[#4d4d4d] border-l border-[#ebebeb]">
                                {{ $score }}
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-[#fafafa] font-mono text-[11px] border-t border-[#ebebeb] text-[#171717]">
                        <td colspan="2" class="py-2 px-4 text-right uppercase text-[#888888]">Max (X_j):</td>
                        @foreach($criteria as $c)
                            @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                            <td class="py-2 px-4 text-center font-semibold border-l border-[#ebebeb]">
                                {{ $maxPerCriterion[$cid] ?? '—' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr class="bg-[#fafafa] font-mono text-[11px] border-t border-[#ebebeb] text-[#171717]">
                        <td colspan="2" class="py-2 px-4 text-right uppercase text-[#888888]">Min (X_j):</td>
                        @foreach($criteria as $c)
                            @php $cid = is_array($c) ? $c['id'] : $c->id; @endphp
                            <td class="py-2 px-4 text-center font-semibold border-l border-[#ebebeb]">
                                {{ $minPerCriterion[$cid] ?? '—' }}
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Section 2: Normalized Matrix (R) -->
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-4 py-3 border-b border-[#ebebeb] bg-[#fafafa] flex items-center justify-between">
            <span class="text-xs font-semibold text-[#171717]">Step 2: Normalized Matrix (R)</span>
            <span class="text-[11px] font-mono text-[#888888]">Benefit: Xij/Max &bull; Cost: Min/Xij</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] font-mono text-[11px]">
                        <th class="py-2 px-4 w-12 text-center uppercase">#</th>
                        <th class="py-2 px-4 min-w-[180px] uppercase">Candidate</th>
                        @foreach($criteria as $c)
                            <th class="py-2 px-4 text-center border-l border-[#ebebeb] font-sans">
                                {{ is_array($c) ? $c['name'] : $c->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @foreach($sawResults as $index => $res)
                    @php $norms = $res->normalized_scores ?? []; @endphp
                    <tr class="hover:bg-[#fafafa]">
                        <td class="py-2 px-4 text-center font-mono text-[#888888]">{{ $index + 1 }}</td>
                        <td class="py-2 px-4 font-medium text-[#171717]">{{ $res->mitra->name }}</td>
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $normVal = isset($norms[$cid]) ? number_format((float) $norms[$cid], 3) : '—';
                            @endphp
                            <td class="py-2 px-4 text-center font-mono text-[#171717] border-l border-[#ebebeb]">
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
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="px-4 py-3 border-b border-[#ebebeb] bg-[#fafafa] flex items-center justify-between">
            <span class="text-xs font-semibold text-[#171717]">Step 3: Preference Scores (V) &amp; Ranking</span>
            <span class="text-[11px] font-mono text-[#888888]">V_i = &Sigma; (R_ij &times; W_j)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] font-mono text-[11px]">
                        <th class="py-2 px-4 w-16 text-center uppercase tracking-wider">Rank</th>
                        <th class="py-2 px-4 min-w-[180px] uppercase tracking-wider">Candidate</th>
                        <th class="py-2 px-4 uppercase tracking-wider">District</th>
                        @foreach($criteria as $c)
                            <th class="py-2 px-4 text-center border-l border-[#ebebeb] font-sans">
                                {{ is_array($c) ? $c['name'] : $c->name }} (R&times;W)
                            </th>
                        @endforeach
                        <th class="py-2 px-4 text-right uppercase tracking-wider bg-[#fafafa] font-semibold text-[#171717]">V Score</th>
                        <th class="py-2 px-4 text-center uppercase tracking-wider">Recommendation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @foreach($sawResults as $res)
                    @php $weighted = $res->weighted_scores ?? []; @endphp
                    <tr class="hover:bg-[#fafafa]">
                        <td class="py-2.5 px-4 text-center font-mono font-medium text-[#171717]">
                            #{{ $res->rank }}
                        </td>
                        <td class="py-2.5 px-4">
                            <span class="font-medium text-[#171717] block">{{ $res->mitra->name }}</span>
                            <span class="text-[11px] font-mono text-[#888888]">{{ $res->mitra->nik }}</span>
                        </td>
                        <td class="py-2.5 px-4 text-[#666666]">
                            {{ $res->mitra->district }}
                        </td>

                        <!-- Weighted values -->
                        @foreach($criteria as $c)
                            @php
                                $cid = is_array($c) ? $c['id'] : $c->id;
                                $wVal = isset($weighted[$cid]) ? number_format((float) $weighted[$cid], 3) : '—';
                            @endphp
                            <td class="py-2.5 px-4 text-center font-mono text-[#666666] border-l border-[#ebebeb]">
                                {{ $wVal }}
                            </td>
                        @endforeach

                        <!-- Final V Score -->
                        <td class="py-2.5 px-4 text-right font-mono font-semibold text-[#171717] bg-[#fafafa]">
                            {{ number_format((float) $res->final_score, 3) }}
                        </td>

                        <!-- Recommendation Badge -->
                        <td class="py-2.5 px-4 text-center">
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] bg-[#fafafa] text-[#4d4d4d]">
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
