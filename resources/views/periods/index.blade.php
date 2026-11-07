@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Periode Evaluasi & Survei</h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">Evaluation cycles and specific BPS survey activities.</p>
        </div>

        <button type="button" onclick="document.getElementById('create-period-modal').classList.remove('hidden')"
            class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
            <span>+ New Period</span>
        </button>
    </div>

    <!-- Periods Table -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs bg-[#fafafa] dark:bg-[#141414]">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Period Name</th>
                        <th class="py-3 px-4">Survey Activity</th>
                        <th class="py-3 px-4">Timeline</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Ranked</th>
                        <th class="py-3 px-4 text-center w-36">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @forelse($periods as $index => $period)
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                        <td class="py-3.5 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                            {{ $index + 1 }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $period->name }}</span>
                            @if($period->criteria_snapshot)
                                <span class="text-xs font-mono text-[#0070f3] mt-0.5 block">Snapshot saved</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-[#4d4d4d] dark:text-[#a1a1a1]">
                            {{ $period->survey_name ?? 'General Evaluation' }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-[#888888] dark:text-[#707070] text-xs">
                            {{ $period->start_date->format('d/m/y') }} &ndash; {{ $period->end_date->format('d/m/y') }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($period->status === 'open')
                                <span class="text-xs font-mono px-2.5 py-1 rounded border border-[#0070f3]/30 dark:border-[#0070f3]/40 bg-[#d3e5ff]/30 dark:bg-[#0070f3]/20 text-[#0070f3]">
                                    Open
                                </span>
                            @elseif($period->status === 'closed')
                                <span class="text-xs font-mono px-2.5 py-1 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#888888] dark:text-[#707070]">
                                    Closed
                                </span>
                            @else
                                <span class="text-xs font-mono px-2.5 py-1 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1]">
                                    Draft
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono text-[#171717] dark:text-[#ededed] font-medium">
                            {{ $period->saw_results_count }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex items-center gap-2.5">
                                <a href="{{ route('evaluations.index', ['period_id' => $period->id]) }}"
                                    class="text-sm text-[#0070f3] hover:underline font-medium">
                                    Score
                                </a>
                                <span class="text-[#ebebeb] dark:text-[#333333]">&bull;</span>
                                <a href="{{ route('calculations.show', $period) }}"
                                    class="text-sm text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white font-medium">
                                    Matrix
                                </a>
                                <span class="text-[#ebebeb] dark:text-[#333333]">&bull;</span>
                                <form action="{{ route('periods.destroy', $period) }}" method="POST" onsubmit="return confirm('Delete period?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-[#ee0000] hover:underline font-medium">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                            No periods created yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Period Modal -->
    <div id="create-period-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs hidden">
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-6 max-w-md w-full shadow-lg border border-[#ebebeb] dark:border-[#262626] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
                <h3 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">New Evaluation Period</h3>
                <button type="button" onclick="document.getElementById('create-period-modal').classList.add('hidden')" class="text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white">✕</button>
            </div>

            <form action="{{ route('periods.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Period Title <span class="text-[#ee0000]">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Evaluasi Mitra - November 2026"
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Survey Activity</label>
                    <input type="text" name="survey_name" placeholder="e.g. Susenas 2026"
                        class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                </div>

                <div class="grid grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Start Date <span class="text-[#ee0000]">*</span></label>
                        <input type="date" name="start_date" value="{{ date('Y-m-01') }}" required
                            class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">End Date <span class="text-[#ee0000]">*</span></label>
                        <input type="date" name="end_date" value="{{ date('Y-m-t') }}" required
                            class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Status</label>
                    <select name="status" class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
                        <option value="open">Open (Active for scoring)</option>
                        <option value="draft">Draft</option>
                        <option value="closed">Closed (Archived)</option>
                    </select>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626]">
                    <button type="button" onclick="document.getElementById('create-period-modal').classList.add('hidden')"
                        class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        Cancel
                    </button>
                    <button type="submit" class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium">
                        Create Period
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
