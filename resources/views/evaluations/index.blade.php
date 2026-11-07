@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Evaluasi Nilai Mitra (Matriks X)</h1>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">
                Dynamic scoring matrix. Input values conform to active criteria in real time.
            </p>
        </div>

        <!-- Period Selector -->
        <div class="flex items-center gap-2">
            <span class="text-xs text-[#888888] dark:text-[#707070] font-mono">Period:</span>
            <form method="GET" action="{{ route('evaluations.index') }}">
                <select name="period_id" onchange="this.form.submit()"
                    class="h-8 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs font-medium text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $p->id == $period->id ? 'selected' : '' }}>
                            {{ $p->name }} {{ $p->status === 'open' ? '(Active)' : '(Closed)' }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <!-- Action Toolbar (Vercel Bar) -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-3 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="flex items-center gap-2 text-xs">
            <span class="text-[#888888] dark:text-[#707070]">Completeness:</span>
            <span class="font-mono font-medium text-[#171717] dark:text-[#ededed]">
                {{ $mitraWithCompleteScores }} / {{ $totalMitras }} complete
            </span>
            <span class="text-[#ebebeb] dark:text-[#333333]">&bull;</span>
            <span class="text-[#888888] dark:text-[#707070]">Criteria:</span>
            <span class="font-mono text-[#0070f3]">{{ $criteria->count() }} active</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('evaluations.template', $period) }}"
                class="h-8 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] flex items-center transition">
                Download CSV
            </a>

            <button type="button" onclick="document.getElementById('import-eval-modal').classList.remove('hidden')"
                class="h-8 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] flex items-center transition">
                Import CSV
            </button>

            <button type="submit" form="eval-form"
                class="h-8 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-xs font-medium text-[#171717] dark:text-[#ededed] transition">
                Save Changes
            </button>

            <form action="{{ route('calculations.process', $period) }}" method="POST">
                @csrf
                <button type="submit"
                    class="h-8 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-xs font-medium transition">
                    Run SAW &rarr;
                </button>
            </form>
        </div>
    </div>

    <!-- Dynamic Scoring Grid -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <form action="{{ route('evaluations.store-bulk') }}" method="POST" id="eval-form">
            @csrf
            <input type="hidden" name="evaluation_period_id" value="{{ $period->id }}">

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] font-mono text-[11px] bg-[#fafafa] dark:bg-[#141414]">
                            <th class="py-2.5 px-3 w-12 text-center uppercase tracking-wider">#</th>
                            <th class="py-2.5 px-3 min-w-[200px] uppercase tracking-wider">Mitra Candidate</th>

                            <!-- Dynamic Criteria Headers -->
                            @foreach($criteria as $c)
                            <th class="py-2 px-3 min-w-[150px] border-l border-[#ebebeb] dark:border-[#262626]">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium text-[#171717] dark:text-[#ededed] font-sans text-xs truncate">{{ $c->name }}</span>
                                    <span class="text-[10px] font-mono text-[#0070f3] ml-1">{{ $c->weight_percentage }}</span>
                                </div>
                                <span class="text-[10px] text-[#888888] dark:text-[#707070] font-mono block">
                                    {{ $c->attribute === 'benefit' ? 'Tinggi=Baik' : 'Rendah=Baik' }}
                                </span>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                        @forelse($mitras as $index => $mitra)
                        <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                            <td class="py-2.5 px-3 text-center font-mono text-[#888888] dark:text-[#707070]">
                                {{ $mitras->firstItem() + $index }}
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="font-medium text-[#171717] dark:text-[#ededed] block">{{ $mitra->name }}</span>
                                <span class="text-[11px] font-mono text-[#888888] dark:text-[#707070]">{{ $mitra->district }}</span>
                            </td>

                            <!-- Score Inputs -->
                            @foreach($criteria as $c)
                            @php
                                $currentScore = $evaluations[$mitra->id][$c->id]->score ?? '';
                            @endphp
                            <td class="py-1.5 px-3 border-l border-[#ebebeb] dark:border-[#262626]">
                                <input type="number" step="0.01" min="1" max="100"
                                    name="scores[{{ $mitra->id }}][{{ $c->id }}]"
                                    value="{{ old("scores.{$mitra->id}.{$c->id}", $currentScore) }}"
                                    class="w-full h-8 px-2 rounded border border-[#ebebeb] dark:border-[#262626] font-mono text-xs text-center text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition">
                            </td>
                            @endforeach
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ 2 + $criteria->count() }}" class="py-8 text-center text-xs text-[#888888] dark:text-[#707070]">
                                No active mitras found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($mitras->hasPages())
            <div class="p-3 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                {{ $mitras->links() }}
            </div>
            @endif
        </form>
    </div>

    <!-- Import Evaluation CSV Modal -->
    <div id="import-eval-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs hidden">
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-6 max-w-md w-full shadow-lg border border-[#ebebeb] dark:border-[#262626] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
                <h3 class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Import Scores from CSV</h3>
                <button type="button" onclick="document.getElementById('import-eval-modal').classList.add('hidden')" class="text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white">✕</button>
            </div>

            <form action="{{ route('evaluations.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="evaluation_period_id" value="{{ $period->id }}">

                <div>
                    <label class="block text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Select CSV File</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                        class="w-full text-xs text-[#4d4d4d] dark:text-[#a1a1a1] file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-[#ebebeb] dark:file:border-[#262626] file:text-xs file:font-medium file:bg-white dark:file:bg-[#141414] file:text-[#171717] dark:file:text-[#ededed] hover:file:bg-[#fafafa] dark:hover:file:bg-[#262626] border border-[#ebebeb] dark:border-[#262626] rounded-md p-1 bg-white dark:bg-[#141414]">
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#ebebeb] dark:border-[#262626]">
                    <button type="button" onclick="document.getElementById('import-eval-modal').classList.add('hidden')"
                        class="h-8 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-xs font-medium hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        Cancel
                    </button>
                    <button type="submit" class="h-8 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-xs font-medium">
                        Upload &amp; Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
