@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Page Header (Vercel Project Header style) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Project Overview</h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">
                {{ $activePeriod ? $activePeriod->name : 'No active evaluation period' }}
                @if($activePeriod && $activePeriod->survey_name)
                    &bull; <span class="font-mono text-[#4d4d4d] dark:text-[#a1a1a1]">{{ $activePeriod->survey_name }}</span>
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            @if(Auth::user()->isAdmin())
            <a href="{{ route('evaluations.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                <span>Score Mitras</span>
            </a>
            @endif
            <a href="{{ route('reports.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium transition">
                <span>View Full Ranking</span>
            </a>
        </div>
    </div>

    <!-- 4 Metrics Row (Vercel Analytics Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Metric 1: Total Mitras -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-sm font-medium text-[#888888] dark:text-[#707070]">Active Mitras</span>
            <div class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] mt-1.5 font-mono-num">{{ $totalMitra }}</div>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070] mt-1.5 block">Registered candidates</span>
        </div>

        <!-- Metric 2: Criteria & ROC Weight -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-sm font-medium text-[#888888] dark:text-[#707070]">Active Criteria</span>
            <div class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] mt-1.5 font-mono-num">{{ $totalCriteria }}</div>
            <span class="text-xs font-mono text-[#0070f3] mt-1.5 block">ROC Weight: {{ number_format($totalWeight * 100, 1) }}%</span>
        </div>

        <!-- Metric 3: Top Ranked Mitra -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-sm font-medium text-[#888888] dark:text-[#707070]">Top Performer</span>
            <div class="text-base font-semibold tracking-tight text-[#171717] dark:text-[#ededed] mt-2 truncate">
                {{ $topMitras->first()?->mitra?->name ?? '—' }}
            </div>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070] mt-1 block">
                Score: {{ $topMitras->first() ? number_format((float) $topMitras->first()->final_score, 3) : '—' }} V
            </span>
        </div>

        <!-- Metric 4: Period Status -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-sm font-medium text-[#888888] dark:text-[#707070]">Period Status</span>
            <div class="flex items-center gap-2.5 mt-2">
                <span class="w-2.5 h-2.5 rounded-full {{ $activePeriod?->status === 'open' ? 'bg-[#0070f3]' : 'bg-[#888888]' }}"></span>
                <span class="text-base font-semibold tracking-tight text-[#171717] dark:text-[#ededed] capitalize">
                    {{ $activePeriod ? $activePeriod->status : 'Draft' }}
                </span>
            </div>
            <span class="text-xs font-mono text-[#888888] dark:text-[#707070] mt-1 block truncate">
                {{ $activePeriod ? $activePeriod->start_date->format('M Y') : '—' }}
            </span>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Top 3 Mitras (Deployments style table) -->
        <div class="lg:col-span-2 bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[#ebebeb] dark:border-[#262626] flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Top Ranked Candidates</h2>
                    <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">Highest preference values from SAW evaluation</p>
                </div>
                <a href="{{ route('reports.index') }}" class="text-xs text-[#0070f3] hover:underline font-mono">
                    View all ({{ $totalCalculated }}) &rarr;
                </a>
            </div>

            @if($topMitras->isEmpty())
                <div class="p-8 text-center text-sm text-[#888888] dark:text-[#707070]">
                    No evaluation results recorded for this period yet.
                </div>
            @else
                <div class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @foreach($topMitras as $top)
                    <div class="px-5 py-4 flex items-center justify-between hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <span class="w-7 h-7 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-xs font-mono font-medium flex items-center justify-center shrink-0">
                                #{{ $top->rank }}
                            </span>
                            <div class="min-w-0">
                                <span class="text-base font-medium text-[#171717] dark:text-[#ededed] truncate block">{{ $top->mitra->name }}</span>
                                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">{{ $top->mitra->district }} &bull; {{ $top->mitra->nik }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3.5 shrink-0">
                            <div class="text-right">
                                <span class="text-base font-semibold font-mono text-[#171717] dark:text-[#ededed] block">
                                    {{ number_format((float) $top->final_score, 3) }}
                                </span>
                                <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">V Score</span>
                            </div>
                            <span class="text-xs font-mono px-2.5 py-1 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1]">
                                {{ $top->recommendation }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Recommendation Distribution Panel -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] p-5 space-y-5">
            <div>
                <h2 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Evaluation Tiers</h2>
                <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">Distribution across decision thresholds</p>
            </div>

            <div class="space-y-4 pt-1">
                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-[#171717] dark:text-[#ededed] font-medium">Sangat Direkomendasikan (&ge; 0.800)</span>
                        <span class="font-mono text-[#888888] dark:text-[#707070]">{{ $recommendationCounts['sangat_baik'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#f5f5f5] dark:bg-[#141414] overflow-hidden">
                        <div class="h-full bg-black dark:bg-white rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['sangat_baik'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-[#171717] dark:text-[#ededed] font-medium">Direkomendasikan (0.650 - 0.799)</span>
                        <span class="font-mono text-[#888888] dark:text-[#707070]">{{ $recommendationCounts['baik'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#f5f5f5] dark:bg-[#141414] overflow-hidden">
                        <div class="h-full bg-[#888888] dark:bg-[#707070] rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['baik'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-[#171717] dark:text-[#ededed] font-medium">Perlu Evaluasi (&lt; 0.650)</span>
                        <span class="font-mono text-[#888888] dark:text-[#707070]">{{ $recommendationCounts['evaluasi'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#f5f5f5] dark:bg-[#141414] overflow-hidden">
                        <div class="h-full bg-[#ebebeb] dark:bg-[#333333] rounded-full" style="width: {{ $totalCalculated > 0 ? ($recommendationCounts['evaluasi'] / $totalCalculated * 100) : 0 }}%"></div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#ebebeb] dark:border-[#262626] text-xs text-[#888888] dark:text-[#707070] font-mono leading-relaxed">
                Total processed: {{ $totalCalculated }} records. Ranks generated via SAW vector multiplication with ROC weight assignment.
            </div>
        </div>
    </div>
</div>
@endsection
