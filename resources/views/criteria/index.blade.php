@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Kriteria & Pembobotan Otomatis (ROC)</h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">
                Evaluation criteria weights computed via Rank Order Centroid based on priority ordering.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <span class="text-sm font-mono px-3 py-1.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-[#171717] dark:text-[#ededed]">
                Total: <strong class="font-semibold">{{ number_format($totalActiveWeight * 100, 1) }}%</strong>
            </span>
            <a href="{{ route('criteria.create') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                <span>+ Add Criterion</span>
            </a>
        </div>
    </div>

    <!-- Criteria Table Card (Vercel Data Table style) -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs bg-[#fafafa] dark:bg-[#141414]">
                        <th class="py-3 px-4 w-20 text-center">Rank</th>
                        <th class="py-3 px-4">Name</th>
                        <th class="py-3 px-4">Direction</th>
                        <th class="py-3 px-4 text-center">Batas Min</th>
                        <th class="py-3 px-4 text-right">ROC Weight</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center w-32">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @forelse($criteria as $item)
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition {{ ! $item->is_active ? 'opacity-40' : '' }}">
                        <!-- Priority & Reorder Controls -->
                        <td class="py-3.5 px-4 text-center">
                            @if($item->is_active)
                            <div class="inline-flex items-center gap-1 font-mono">
                                <span class="font-semibold text-sm text-[#171717] dark:text-[#ededed]">#{{ $item->priority_rank }}</span>
                                <div class="flex flex-col ml-1">
                                    <form action="{{ route('criteria.move-up', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Move Up" class="text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white disabled:opacity-20 leading-none text-xs" {{ $item->priority_rank <= 1 ? 'disabled' : '' }}>
                                            &utrif;
                                        </button>
                                    </form>
                                    <form action="{{ route('criteria.move-down', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Move Down" class="text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white disabled:opacity-20 leading-none text-xs" {{ $item->priority_rank >= $activeCriteria->count() ? 'disabled' : '' }}>
                                            &dtrif;
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @else
                                <span class="text-xs text-[#888888] dark:text-[#707070] font-mono">—</span>
                            @endif
                        </td>

                        <!-- Name & Subcriteria -->
                        <td class="py-3.5 px-4">
                            <span class="text-base font-medium text-[#171717] dark:text-[#ededed] block">{{ $item->name }}</span>
                            @if($item->description)
                                <span class="text-xs text-[#888888] dark:text-[#707070] block truncate max-w-md mt-0.5">{{ $item->description }}</span>
                            @endif
                            @if($item->subCriteria->isNotEmpty())
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach($item->subCriteria as $sub)
                                        <span class="text-xs font-mono px-2 py-0.5 rounded bg-[#f5f5f5] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1] border border-[#ebebeb] dark:border-[#262626]">
                                            {{ $sub->label }}: {{ $sub->value }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>

                        <!-- Direction Badge -->
                        <td class="py-3.5 px-4">
                            @if($item->attribute === 'benefit')
                                <span class="inline-flex items-center gap-1.5 text-xs font-mono px-2.5 py-1 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#171717] dark:text-[#ededed]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#0070f3]"></span>
                                    Tinggi = Baik
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-mono px-2.5 py-1 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#888888]"></span>
                                    Rendah = Baik
                                </span>
                            @endif
                        </td>

                        <!-- Batas Minimum -->
                        <td class="py-3.5 px-4 text-center font-mono">
                            @if($item->min_score !== null)
                                <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#171717] dark:text-[#ededed]">
                                    &ge; {{ number_format((float) $item->min_score, 1) }}
                                </span>
                            @else
                                <span class="text-xs text-[#888888] dark:text-[#707070]">—</span>
                            @endif
                        </td>

                        <!-- Weight -->
                        <td class="py-3.5 px-4 text-right font-mono">
                            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">{{ $item->weight_percentage }}</span>
                            <span class="text-xs text-[#888888] dark:text-[#707070] block mt-0.5">({{ number_format((float) $item->weight, 4) }})</span>
                        </td>

                        <!-- Status -->
                        <td class="py-3.5 px-4 text-center">
                            <form action="{{ route('criteria.toggle-status', $item) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="text-xs font-mono px-2.5 py-1 rounded border transition {{ $item->is_active ? 'border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414] text-black dark:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#262626]' : 'border-dashed border-[#a1a1a1] dark:border-[#404040] text-[#888888] dark:text-[#707070]' }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>

                        <!-- Actions -->
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex items-center gap-2.5">
                                <a href="{{ route('criteria.edit', $item) }}" class="text-sm text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white font-medium">
                                    Edit
                                </a>
                                <span class="text-[#ebebeb] dark:text-[#333333]">&bull;</span>
                                <form action="{{ route('criteria.destroy', $item) }}" method="POST" onsubmit="return confirm('Delete criterion?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-[#ee0000] hover:underline">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                            No criteria defined yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
