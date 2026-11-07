@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Page Header (Vercel Project Header style) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-[#ebebeb]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">Project Overview</h1>
            <p class="text-xs text-[#888888] mt-0.5">
                {{ $activePeriod ? $activePeriod->name : 'No active evaluation period' }}
                @if($activePeriod && $activePeriod->survey_name)
                    &bull; <span class="font-mono text-[#4d4d4d]">{{ $activePeriod->survey_name }}</span>
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if(Auth::user()->isAdmin())
            <a href="{{ route('evaluations.index') }}"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium transition">
                <span>Score Mitras</span>
            </a>
            @endif
            <a href="{{ route('reports.index') }}"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md border border-[#ebebeb] bg-white hover:bg-[#fafafa] text-[#171717] text-xs font-medium transition">
                <span>View Full Ranking</span>
            </a>
        </div>
    </div>

    <!-- 4 Metrics Row (Vercel Analytics Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Metric 1: Total Mitras -->
        <div class="bg-white rounded-lg p-4 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-medium text-[#888888]">Active Mitras</span>
            <div class="text-2xl font-semibold tracking-tight text-[#171717] mt-1 font-mono-num">{{ $totalMitra }}</div>
            <span class="text-[11px] font-mono text-[#888888] mt-1 block">Registered candidates</span>
        </div>

        <!-- Metric 2: Criteria & ROC Weight -->
        <div class="bg-white rounded-lg p-4 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-medium text-[#888888]">Active Criteria</span>
            <div class="text-2xl font-semibold tracking-tight text-[#171717] mt-1 font-mono-num">{{ $totalCriteria }}</div>
            <span class="text-[11px] font-mono text-[#0070f3] mt-1 block">ROC Weight: {{ number_format($totalWeight * 100, 1) }}%</span>
        </div>

        <!-- Metric 3: Top Ranked Mitra -->
        <div class="bg-white rounded-lg p-4 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-medium text-[#888888]">Top Performer</span>
            <div class="text-sm font-semibold tracking-tight text-[#171717] mt-2 truncate">
                {{ $topMitras->first()?->mitra?->name ?? '—' }}
            </div>
            <span class="text-[11px] font-mono text-[#888888] mt-1 block">
                Score: {{ $topMitras->first() ? number_format((float) $topMitras->first()->final_score, 3) : '—' }} V
            </span>
        </div>

        <!-- Metric 4: Period Status -->
        <div class="bg-white rounded-lg p-4 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-medium text-[#888888]">Period Status</span>
            <div class="flex items-center gap-2 mt-2">
                <span class="w-2 h-2 rounded-full {{ $activePeriod?->status === 'open' ? 'bg-[#0070f3]' : 'bg-[#888888]' }}"></span>
                <span class="text-sm font-semibold tracking-tight text-[#171717] capitalize">
                    {{ $activePeriod ? $activePeriod->status : 'Draft' }}
                </span>
            </div>
            <span class="text-[11px] font-mono text-[#888888] mt-1 block truncate">
                {{ $activePeriod ? $activePeriod->start_date->format('M Y') : '—' }}
            </span>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Top 3 Mitras (Deployments style table) -->
        <div class="lg:col-span-2 bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#ebebeb] flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#171717]">Top Ranked Candidates</h2>
                    <p class="text-xs text-[#888888]">Highest preference values from SAW evaluation</p>
                </div>
                <a href="{{ route('reports.index') }}" class="text-xs text-[#0070f3] hover:underline font-mono">
                    View all ({{ $totalCalculated }}) &rarr;
                </a>
            </div>

            @if($topMitras->isEmpty())
                <div class="p-8 text-center text-xs text-[#888888]">
                    No evaluation results recorded for this period yet.
                </div>
            @else
                <div class="divide-y divide-[#ebebeb]">
                    @foreach($topMitras as $top)
                    <div class="px-5 py-3.5 flex items-center justify-between hover:bg-[#fafafa] transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-md bg-[#171717] text-white text-xs font-mono font-medium flex items-center justify-center shrink-0">
                                #{{ $top->rank }}
                            </span>
                            <div class="min-w-0">
                                <span class="text-sm font-medium text-[#171717] truncate block">{{ $top->mitra->name }}</span>
                                <span class="text-xs font-mono text-[#888888]">{{ $top->mitra->district }} &bull; {{ $top->mitra->nik }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <span class="text-sm font-semibold font-mono text-[#171717] block">
                                    {{ number_format((float) $top->final_score, 3) }}
                                </span>
                                <span class="text-[10px] font-mono text-[#888888]">V Score</span>
                            </div>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] bg-[#fafafa] text-[#4d4d4d]">
                                {{ $top->recommendation }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Recommendation Distribution Panel -->
        <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] p-5 space-y-4">
            <div>
                <h2 class="text-sm font-semibold text-[#171717]">Evaluation Tiers</h2>
                <p class="text-xs text-[#888888] mt-0.5">Distribution across decision thresholds</p>
            </div>

            <div class="space-y-3 pt-1">
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-[#171717] font-medium">Sangat Direkomendasikan (&ge; 0.800)</span>
                        <span class="font-mono text-[#888888]">{{ $recommendationCounts['sangat_baik'] }}</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-[#f5f5f5] overflow-hidden">
                        <div class="h-full bg-black rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['sangat_baik'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-[#171717] font-medium">Direkomendasikan (0.650 - 0.799)</span>
                        <span class="font-mono text-[#888888]">{{ $recommendationCounts['baik'] }}</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-[#f5f5f5] overflow-hidden">
                        <div class="h-full bg-[#888888] rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['baik'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-[#171717] font-medium">Perlu Evaluasi (&lt; 0.650)</span>
                        <span class="font-mono text-[#888888]">{{ $recommendationCounts['evaluasi'] }}</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-[#f5f5f5] overflow-hidden">
                        <div class="h-full bg-[#ebebeb] rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['evaluasi'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#ebebeb] text-[11px] text-[#888888] font-mono leading-relaxed">
                Total processed: {{ $totalCalculated }} records. Ranks generated via SAW vector multiplication with ROC weight assignment.
            </div>
        </div>
    </div>
</div>
@endsection
