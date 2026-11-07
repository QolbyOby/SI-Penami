@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-[#ebebeb]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">Periode Evaluasi & Survei</h1>
            <p class="text-xs text-[#888888] mt-0.5">Evaluation cycles and specific BPS survey activities.</p>
        </div>

        <button type="button" onclick="document.getElementById('create-period-modal').classList.remove('hidden')"
            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium transition">
            <span>+ New Period</span>
        </button>
    </div>

    <!-- Periods Table -->
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] uppercase tracking-wider font-mono text-[11px] bg-[#fafafa]">
                        <th class="py-2.5 px-4 w-12 text-center">#</th>
                        <th class="py-2.5 px-4">Period Name</th>
                        <th class="py-2.5 px-4">Survey Activity</th>
                        <th class="py-2.5 px-4">Timeline</th>
                        <th class="py-2.5 px-4 text-center">Status</th>
                        <th class="py-2.5 px-4 text-center">Ranked</th>
                        <th class="py-2.5 px-4 text-center w-36">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @forelse($periods as $index => $period)
                    <tr class="hover:bg-[#fafafa] transition">
                        <td class="py-3 px-4 text-center font-mono text-[#888888]">
                            {{ $index + 1 }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="font-medium text-[#171717] block">{{ $period->name }}</span>
                            @if($period->criteria_snapshot)
                                <span class="text-[10px] font-mono text-[#0070f3]">Snapshot saved</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-[#4d4d4d]">
                            {{ $period->survey_name ?? 'General Evaluation' }}
                        </td>
                        <td class="py-3 px-4 font-mono text-[#888888] text-[11px]">
                            {{ $period->start_date->format('d/m/y') }} &ndash; {{ $period->end_date->format('d/m/y') }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($period->status === 'open')
                                <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#0070f3]/30 bg-[#d3e5ff]/30 text-[#0070f3]">
                                    Open
                                </span>
                            @elseif($period->status === 'closed')
                                <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] bg-[#fafafa] text-[#888888]">
                                    Closed
                                </span>
                            @else
                                <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] bg-[#fafafa] text-[#4d4d4d]">
                                    Draft
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-[#171717]">
                            {{ $period->saw_results_count }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('evaluations.index', ['period_id' => $period->id]) }}"
                                    class="text-xs text-[#0070f3] hover:underline font-medium">
                                    Score
                                </a>
                                <span class="text-[#ebebeb]">&bull;</span>
                                <a href="{{ route('calculations.show', $period) }}"
                                    class="text-xs text-[#666666] hover:text-black font-medium">
                                    Matrix
                                </a>
                                <span class="text-[#ebebeb]">&bull;</span>
                                <form action="{{ route('periods.destroy', $period) }}" method="POST" onsubmit="return confirm('Delete period?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-[#ee0000] hover:underline">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-xs text-[#888888]">
                            No periods created yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Period Modal -->
    <div id="create-period-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs hidden">
        <div class="bg-white rounded-lg p-6 max-w-md w-full shadow-lg border border-[#ebebeb] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#ebebeb]">
                <h3 class="text-sm font-semibold text-[#171717]">New Evaluation Period</h3>
                <button type="button" onclick="document.getElementById('create-period-modal').classList.add('hidden')" class="text-[#888888] hover:text-black">✕</button>
            </div>

            <form action="{{ route('periods.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-[#4d4d4d] mb-1">Period Title <span class="text-[#ee0000]">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Evaluasi Mitra - November 2026"
                        class="w-full h-9 px-3 rounded-md border border-[#ebebeb] text-sm text-[#171717] bg-white placeholder-[#888888] focus:outline-none focus:border-black">
                </div>

                <div>
                    <label class="block text-xs font-medium text-[#4d4d4d] mb-1">Survey Activity</label>
                    <input type="text" name="survey_name" placeholder="e.g. Susenas 2026"
                        class="w-full h-9 px-3 rounded-md border border-[#ebebeb] text-sm text-[#171717] bg-white placeholder-[#888888] focus:outline-none focus:border-black">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-[#4d4d4d] mb-1">Start Date <span class="text-[#ee0000]">*</span></label>
                        <input type="date" name="start_date" value="{{ date('Y-m-01') }}" required
                            class="w-full h-9 px-2.5 rounded-md border border-[#ebebeb] text-xs font-mono text-[#171717] bg-white focus:outline-none focus:border-black">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#4d4d4d] mb-1">End Date <span class="text-[#ee0000]">*</span></label>
                        <input type="date" name="end_date" value="{{ date('Y-m-t') }}" required
                            class="w-full h-9 px-2.5 rounded-md border border-[#ebebeb] text-xs font-mono text-[#171717] bg-white focus:outline-none focus:border-black">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-[#4d4d4d] mb-1">Status</label>
                    <select name="status" class="w-full h-9 px-2.5 rounded-md border border-[#ebebeb] text-xs text-[#171717] bg-white focus:outline-none focus:border-black">
                        <option value="open">Open (Active for scoring)</option>
                        <option value="draft">Draft</option>
                        <option value="closed">Closed (Archived)</option>
                    </select>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#ebebeb]">
                    <button type="button" onclick="document.getElementById('create-period-modal').classList.add('hidden')"
                        class="h-8 px-3 rounded-md border border-[#ebebeb] text-[#666666] text-xs font-medium hover:bg-[#fafafa]">
                        Cancel
                    </button>
                    <button type="submit" class="h-8 px-3.5 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium">
                        Create Period
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
